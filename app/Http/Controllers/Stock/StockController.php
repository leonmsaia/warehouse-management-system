<?php

namespace App\Http\Controllers\Stock;

use App\Http\Controllers\Controller;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\Product;
use Illuminate\Http\Request;

class StockController extends Controller
{
    /**
     * Display a listing of stock.
     */
    public function index()
    {
        $stocks = Stock::query()
            ->with(['warehouse', 'product'])
            ->when(request('warehouse_id'), fn($q) => $q->where('warehouse_id', request('warehouse_id')))
            ->when(request('product_id'), fn($q) => $q->where('product_id', request('product_id')))
            ->paginate(request('per_page', 15));

        return response()->json($stocks);
    }

    /**
     * Get stock by warehouse
     */
    public function byWarehouse(Warehouse $warehouse)
    {
        $stocks = $warehouse->stocks()
            ->with('product')
            ->paginate(request('per_page', 15));

        return response()->json([
            'warehouse' => $warehouse,
            'stocks' => $stocks,
        ]);
    }

    /**
     * Get stock by product
     */
    public function byProduct(Product $product)
    {
        $stocks = $product->stocks()
            ->with('warehouse')
            ->get();

        return response()->json([
            'product' => $product,
            'stocks' => $stocks,
        ]);
    }

    /**
     * Create a stock movement
     */
    public function createMovement(Request $request)
    {
        $validated = $request->validate([
            'warehouse_id' => 'required|exists:warehouses,id',
            'product_id' => 'required|exists:products,id',
            'type' => 'required|in:entry,exit,transfer,adjustment,reservation,release',
            'quantity' => 'required|integer',
            'unit_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'reference_type' => 'nullable|string',
            'reference_id' => 'nullable|integer',
        ]);

        $warehouse = Warehouse::findOrFail($validated['warehouse_id']);
        $product = Product::findOrFail($validated['product_id']);

        // Obtener o crear stock
        $stock = Stock::firstOrCreate(
            [
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
            ],
            ['quantity' => 0, 'reserved_quantity' => 0]
        );

        // Actualizar cantidad según el tipo de movimiento
        switch ($validated['type']) {
            case 'entry':
            case 'adjustment':
                $stock->increment('quantity', $validated['quantity']);
                break;
            case 'exit':
                if ($stock->available_quantity < $validated['quantity']) {
                    return response()->json([
                        'message' => 'Insufficient stock',
                        'available' => $stock->available_quantity,
                        'required' => $validated['quantity'],
                    ], 422);
                }
                $stock->decrement('quantity', $validated['quantity']);
                break;
            case 'reservation':
                if ($stock->available_quantity < $validated['quantity']) {
                    return response()->json([
                        'message' => 'Insufficient stock for reservation',
                        'available' => $stock->available_quantity,
                        'required' => $validated['quantity'],
                    ], 422);
                }
                $stock->increment('reserved_quantity', $validated['quantity']);
                break;
            case 'release':
                $stock->decrement('reserved_quantity', min($validated['quantity'], $stock->reserved_quantity));
                break;
        }

        $stock->update(['last_movement_at' => now()]);

        // Crear registro de movimiento
        $movement = StockMovement::create([
            ...$validated,
            'created_by' => auth()->id(),
        ]);

        return response()->json([
            'message' => 'Stock movement created successfully',
            'movement' => $movement,
            'stock' => $stock->fresh(),
        ], 201);
    }
}

