<?php

namespace App\Http\Controllers\Order;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $orders = Order::query()
            ->with(['warehouse', 'items.product'])
            ->when(request('status'), fn($q) => $q->where('status', request('status')))
            ->when(request('type'), fn($q) => $q->where('type', request('type')))
            ->when(request('warehouse_id'), fn($q) => $q->where('warehouse_id', request('warehouse_id')))
            ->orderBy('created_at', 'desc')
            ->paginate(request('per_page', 15));

        return response()->json($orders);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => 'required|in:purchase,sale,transfer,adjustment',
            'warehouse_id' => 'required|exists:warehouses,id',
            'warehouse_destination_id' => 'nullable|exists:warehouses,id',
            'customer_name' => 'nullable|string|max:255',
            'customer_email' => 'nullable|email',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.notes' => 'nullable|string',
        ]);

        $order = Order::create([
            'order_number' => Order::generateOrderNumber($validated['type']),
            'type' => $validated['type'],
            'status' => Order::STATUS_PENDING,
            'warehouse_id' => $validated['warehouse_id'],
            'warehouse_destination_id' => $validated['warehouse_destination_id'] ?? null,
            'customer_name' => $validated['customer_name'] ?? null,
            'customer_email' => $validated['customer_email'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'total_amount' => 0,
            'created_by' => auth()->id(),
        ]);

        $totalAmount = 0;

        foreach ($validated['items'] as $item) {
            $totalPrice = $item['quantity'] * $item['unit_price'];
            $totalAmount += $totalPrice;

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'total_price' => $totalPrice,
                'notes' => $item['notes'] ?? null,
            ]);
        }

        $order->update(['total_amount' => $totalAmount]);

        return response()->json($order->load('items.product'), 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Order $order)
    {
        $order->load(['warehouse', 'warehouseDestination', 'items.product', 'creator']);

        return response()->json($order);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Order $order)
    {
        if ($order->status === Order::STATUS_COMPLETED) {
            return response()->json(['message' => 'Cannot update completed order'], 422);
        }

        $validated = $request->validate([
            'customer_name' => 'nullable|string|max:255',
            'customer_email' => 'nullable|email',
            'notes' => 'nullable|string',
            'status' => 'sometimes|in:pending,processing,completed,cancelled',
        ]);

        $order->update($validated);

        return response()->json($order->load('items.product'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Order $order)
    {
        if ($order->status === Order::STATUS_COMPLETED) {
            return response()->json(['message' => 'Cannot delete completed order'], 422);
        }

        $order->delete();

        return response()->json(['message' => 'Order deleted successfully']);
    }

    /**
     * Complete an order
     */
    public function complete(Order $order)
    {
        if ($order->status === Order::STATUS_COMPLETED) {
            return response()->json(['message' => 'Order already completed'], 422);
        }

        if ($order->status === Order::STATUS_CANCELLED) {
            return response()->json(['message' => 'Cannot complete cancelled order'], 422);
        }

        // Aquí se procesarían los movimientos de stock
        // Por ahora solo actualizamos el estado

        $order->update([
            'status' => Order::STATUS_COMPLETED,
            'completed_at' => now(),
        ]);

        return response()->json($order->load('items.product'));
    }

    /**
     * Cancel an order
     */
    public function cancel(Order $order)
    {
        if ($order->status === Order::STATUS_COMPLETED) {
            return response()->json(['message' => 'Cannot cancel completed order'], 422);
        }

        if ($order->status === Order::STATUS_CANCELLED) {
            return response()->json(['message' => 'Order already cancelled'], 422);
        }

        $order->update(['status' => Order::STATUS_CANCELLED]);

        return response()->json($order->load('items.product'));
    }
}

