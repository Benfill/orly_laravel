<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use Tests\TestCase;

class ShopAccessTest extends TestCase
{
    use RefreshDatabase;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        // Temporary Passport keys, so the tests need no key files
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($key, $private);
        config(['passport.private_key' => $private, 'passport.public_key' => openssl_pkey_get_details($key)['key']]);

        $category = Category::create(['name' => 'Books']);
        $this->product = Product::create([
            'name' => 'Laravel', 'price' => 20, 'stock' => 5, 'category_id' => $category->id,
        ]);
    }

    private function user(string $name, bool $staff = false): User
    {
        $user = User::create([
            'username' => $name, 'email' => "$name@example.com", 'password' => 'password', 'is_staff' => $staff,
        ]);

        if (!$staff) {
            Customer::create(['user_id' => $user->id]);
        }

        return $user;
    }

    private function orderFor(User $user): Order
    {
        $order = Order::create([
            'customer_id' => $user->customer->id, 'status' => 'pending', 'total_amount' => 20,
        ]);
        Payment::create([
            'order_id' => $order->id, 'amount' => 20, 'payment_method' => 'cash', 'status' => 'pending',
        ]);

        return $order;
    }

    public function test_guests_cannot_use_cart_or_orders(): void
    {
        $this->getJson('/api/cart')->assertUnauthorized();
        $this->postJson('/api/orders')->assertUnauthorized();
        $this->getJson('/api/orders/1')->assertUnauthorized();
        $this->postJson('/api/orders/1/payment')->assertUnauthorized();
    }

    public function test_customers_only_see_their_own_orders(): void
    {
        $owner = $this->user('owner');
        $order = $this->orderFor($owner);

        Passport::actingAs($owner);
        $this->getJson("/api/orders/$order->id")->assertOk()->assertJsonPath('id', $order->id);

        Passport::actingAs($this->user('other'));
        $this->getJson("/api/orders/$order->id")->assertNotFound();

        Passport::actingAs($this->user('staff', true));
        $this->getJson("/api/orders/$order->id")->assertOk();
    }

    public function test_only_staff_record_a_payment(): void
    {
        $owner = $this->user('owner');
        $order = $this->orderFor($owner);

        foreach ([$owner, $this->user('other')] as $customer) {
            Passport::actingAs($customer);
            $this->postJson("/api/orders/$order->id/payment", ['success' => true])->assertForbidden();
        }
        $this->assertSame('pending', $order->payment->fresh()->status);

        Passport::actingAs($this->user('staff', true));
        $this->postJson("/api/orders/$order->id/payment", ['success' => true, 'transaction_id' => 'T1'])->assertOk();
        $payment = $order->payment->fresh();
        $this->assertSame(['paid', 'T1'], [$payment->status, $payment->transaction_id]);
        $this->assertNotNull($payment->paid_at);

        // A paid order cannot be changed back
        $this->postJson("/api/orders/$order->id/payment", ['success' => false])->assertConflict();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->postJson('/api/orders/999/payment', ['success' => true])->assertNotFound();
    }

    public function test_cart_and_checkout(): void
    {
        Passport::actingAs($this->user('buyer'));

        $this->postJson('/api/orders', ['payment_method' => 'cash'])->assertStatus(400);
        $this->postJson('/api/cart/items', ['product_id' => $this->product->id, 'quantity' => 1])->assertCreated();
        $this->postJson('/api/cart/items', ['product_id' => $this->product->id, 'quantity' => 1])->assertCreated();
        $cart = $this->getJson('/api/cart')->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.quantity', 2);
        $item = $cart->json('items.0.id');

        $this->putJson("/api/cart/items/$item", ['quantity' => 6])->assertUnprocessable();
        $this->putJson("/api/cart/items/$item", ['quantity' => 0])->assertUnprocessable();
        $this->putJson("/api/cart/items/$item", ['quantity' => 3])->assertOk();

        // The total comes from the products, never from the request
        $this->postJson('/api/orders', ['payment_method' => 'cash', 'total_amount' => 1, 'status' => 'completed'])
            ->assertCreated()->assertJsonPath('total_amount', 60)->assertJsonPath('status', 'pending');
        $this->assertEquals(60, Payment::first()->amount);
        $this->getJson('/api/cart')->assertJsonCount(0, 'items');
    }

    public function test_checkout_fails_when_stock_ran_out(): void
    {
        Passport::actingAs($this->user('buyer'));
        $this->postJson('/api/cart/items', ['product_id' => $this->product->id, 'quantity' => 3])->assertCreated();
        $this->product->update(['stock' => 2]);

        $this->postJson('/api/orders', ['payment_method' => 'cash'])->assertStatus(400);
        $this->assertSame(0, Order::count());
    }

    public function test_customers_cannot_change_another_cart(): void
    {
        Passport::actingAs($this->user('owner'));
        $item = $this->postJson('/api/cart/items', ['product_id' => $this->product->id, 'quantity' => 1])->json('items.0.id');

        Passport::actingAs($this->user('other'));
        $this->putJson("/api/cart/items/$item", ['quantity' => 2])->assertNotFound();
        $this->deleteJson("/api/cart/items/$item")->assertNotFound();
        $this->getJson('/api/cart')->assertJsonCount(0, 'items');

        Passport::actingAs(User::firstWhere('username', 'owner'));
        $this->deleteJson("/api/cart/items/$item")->assertOk()->assertJsonCount(0, 'items');
    }

    public function test_management_routes_are_staff_only(): void
    {
        Passport::actingAs($this->user('customer'));
        $this->getJson('/api/users')->assertForbidden();
        $this->postJson('/api/products')->assertForbidden();
        $this->deleteJson("/api/products/{$this->product->id}")->assertForbidden();
        $this->postJson('/api/categories')->assertForbidden();

        Passport::actingAs($this->user('staff', true));
        $this->getJson('/api/users')->assertOk();
        $this->getJson('/api/cart')->assertForbidden();
        $this->postJson('/api/users', [
            'username' => 'new', 'email' => 'new@example.com', 'is_staff' => true,
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertCreated();
        $this->assertFalse(User::firstWhere('username', 'new')->is_staff);
    }

    public function test_register_login_and_attempt_limit(): void
    {
        app(ClientRepository::class)->createPersonalAccessGrantClient('test', 'users');

        $this->postJson('/api/register', [
            'username' => 'anna', 'email' => 'anna@example.com', 'is_staff' => true,
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertCreated();
        $this->assertFalse(User::firstWhere('username', 'anna')->is_staff);

        $token = $this->postJson('/api/login', ['email' => 'anna@example.com', 'password' => 'password'])
            ->assertOk()->getCookie('access_token', false)->getValue();
        $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('username', 'anna');

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/login', ['email' => 'anna@example.com', 'password' => 'wrong']);
        }
        $this->postJson('/api/login', ['email' => 'anna@example.com', 'password' => 'wrong'])->assertTooManyRequests();
    }
}
