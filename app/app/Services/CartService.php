<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Validation\ValidationException;

class CartService
{
    public function getCart(Customer $customer): Cart
    {
        return Cart::firstOrCreate(['customer_id' => $customer->id])->load('items.product');
    }

    public function addItem(Customer $customer, int $productId, int $quantity): Cart
    {
        $cart = $this->getCart($customer);
        $product = Product::findOrFail($productId);
        $item = $cart->items()->firstOrNew(['product_id' => $product->id]);

        $this->fillItem($item, $product, ($item->quantity ?? 0) + $quantity);

        return $this->getCart($customer);
    }

    public function updateItem(Customer $customer, int $itemId, int $quantity): Cart
    {
        // Searching inside the cart keeps other customers' items out of reach
        $item = $this->getCart($customer)->items()->findOrFail($itemId);

        $this->fillItem($item, $item->product, $quantity);

        return $this->getCart($customer);
    }

    public function removeItem(Customer $customer, int $itemId): Cart
    {
        $this->getCart($customer)->items()->findOrFail($itemId)->delete();

        return $this->getCart($customer);
    }

    private function fillItem($item, Product $product, int $quantity): void
    {
        if ($quantity > $product->stock) {
            throw ValidationException::withMessages([
                'quantity' => ["Only {$product->stock} in stock."],
            ]);
        }

        $item->fill(['quantity' => $quantity, 'price' => $product->price])->save();
    }
}
