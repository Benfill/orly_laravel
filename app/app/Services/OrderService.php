<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use DomainException;

class OrderService
{
    /**
     * Create an order from a customer's cart
     */
    public function createOrderFromCart(int $customerId, string $paymentMethod): Order
    {
        return DB::transaction(function () use ($customerId, $paymentMethod) {
            $cart = Cart::where('customer_id', $customerId)->with('items.product')->first();

            if (!$cart || $cart->items->isEmpty()) {
                throw new DomainException('Cart is empty.');
            }

            foreach ($cart->items as $item) {
                if ($item->quantity > $item->product->stock) {
                    throw new DomainException("Not enough stock for {$item->product->name}.");
                }
            }

            // Calculate total
            $total = $cart->items->sum(fn($item) => $item->quantity * $item->product->price);

            // Create order
            $order = Order::create([
                'customer_id' => $customerId,
                'status' => 'pending',
                'total_amount' => $total,
            ]);

            // Create order items
            foreach($cart->items as $cartItem) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $cartItem->product->id,
                    'quantity' => $cartItem->quantity,
                    'price' => $cartItem->product->price,
                ]);
            }

            // Create payment record (initial status: pending)
            Payment::create([
                'order_id' => $order->id,
                'amount' => $total,
                'payment_method' => $paymentMethod,
                'status' => 'pending',
            ]);

            // Clear cart
            $cart->items()->delete();

            return $order;
        });
    }

    /**
     * Update payment status
     */
    public function processPayment(int $orderId, bool $success, ?string $transactionId = null)
    {
        $payment = Payment::where('order_id', $orderId)->firstOrFail();
        $order = $payment->order;

        if ($payment->status === 'paid') {
            throw new DomainException('This order is already paid.');
        }

        if ($success) {
            $payment->update([
                'status' => 'paid',
                'transaction_id' => $transactionId,
                'paid_at' => now(),
            ]);

            $order->update(['status' => 'completed']);
            $order->refresh();
        } else {
            $payment->update(['status' => 'failed']);
            $payment->refresh();
            $order->update(['status' => 'failed']);
            $order->refresh();
        }

        return $payment;
    }

    /**
     * Get order with items and payment, if this user may see it
     */
    public function getOrderDetails(int $orderId, User $user): Order
    {
        return Order::with(['items.product', 'payment'])
            ->unless($user->is_staff, fn ($query) => $query->whereRelation('customer', 'user_id', $user->id))
            ->findOrFail($orderId);
    }
}
