<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\OrderService;
use DomainException;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class OrderController extends Controller
{
    protected $orderService;

    public function __construct(OrderService $orderService)
    {
        $this->orderService = $orderService;
    }

    /**
     * Place order from authenticated user's cart
     */
    public function placeOrder(Request $request)
    {
        $validated = $request->validate([
            'payment_method' => 'required|string|in:credit_card,paypal,cash',
        ]);

        $customerId = $this->customer($request)->id;

        try {
            $order = $this->orderService->createOrderFromCart($customerId, $validated['payment_method']);
            return response()->json($order, 201);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    /**
     * Record the result of a payment. Staff only: no payment provider confirms it yet.
     */
    public function processPayment(Request $request, int $orderId)
    {
        $validated = $request->validate([
            'success' => 'required|boolean',
            'transaction_id' => 'nullable|string',
        ]);

        try {
            $payment = $this->orderService->processPayment($orderId, $validated['success'], $validated['transaction_id'] ?? null);
            return response()->json($payment);
        } catch (ModelNotFoundException) {
            return response()->json(['message' => 'Order not found'], 404);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }
    }

    /**
     * Get order details. Customers only find their own orders.
     */
    public function show(Request $request, int $orderId)
    {
        try {
            $order = $this->orderService->getOrderDetails($orderId, $request->user());
            return response()->json($order);
        } catch (ModelNotFoundException) {
            return response()->json(['message' => 'Order not found'], 404);
        }
    }
}
