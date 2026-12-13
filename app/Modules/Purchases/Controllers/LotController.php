<?php

namespace App\Modules\Purchases\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Warehouse\Models\Lot;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class LotController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('view purchase orders');

        $query = Lot::with(['product', 'warehouse', 'location', 'purchaseOrder.supplier']);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('lot_number', 'like', "%{$search}%")
                  ->orWhereHas('product', function ($q) use ($search) {
                      $q->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%");
                  })
                  ->orWhereHas('purchaseOrder', function ($q) use ($search) {
                      $q->where('po_number', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->has('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }

        $lots = $query->latest('received_date')->paginate(20);
        $warehouses = \App\Modules\Warehouse\Models\Warehouse::all();

        return view('purchases.lots.index', compact('lots', 'warehouses'));
    }

    public function show(Lot $lot): View
    {
        $this->authorize('view purchase orders');

        $lot->load(['product', 'warehouse', 'location', 'purchaseOrder.supplier', 'receipt', 'balances']);

        return view('purchases.lots.show', compact('lot'));
    }

}

