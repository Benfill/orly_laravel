<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use Illuminate\Http\Request;

/**
 * Every action works on the signed-in customer's own cart.
 */
class CartController extends Controller
{
    protected $cartService;

    public function __construct(CartService $cartService)
    {
        $this->cartService = $cartService;
    }

    public function show(Request $request)
    {
        return response()->json($this->cartService->getCart($this->customer($request)));
    }

    public function addItem(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        $cart = $this->cartService->addItem(
            $this->customer($request),
            $validated['product_id'],
            $validated['quantity']
        );

        return response()->json($cart, 201);
    }

    public function updateItem(Request $request, int $itemId)
    {
        $validated = $request->validate(['quantity' => 'required|integer|min:1']);

        return response()->json(
            $this->cartService->updateItem($this->customer($request), $itemId, $validated['quantity'])
        );
    }

    public function removeItem(Request $request, int $itemId)
    {
        return response()->json($this->cartService->removeItem($this->customer($request), $itemId));
    }
}
