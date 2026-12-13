<?php

namespace App\Modules\Sales\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sales\Models\Shipment;
use App\Modules\Sales\Services\ShipmentService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class ShipmentController extends Controller
{
    public function __construct(
        private ShipmentService $shipmentService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('view shipments');

        $query = Shipment::with(['salesOrder.customer', 'warehouse']);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('shipment_number', 'like', "%{$search}%")
                  ->orWhereHas('salesOrder', function ($q) use ($search) {
                      $q->where('order_number', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $shipments = $query->latest()->paginate(20);

        return view('sales.shipments.index', compact('shipments'));
    }

    public function show(Shipment $shipment): View
    {
        $this->authorize('view shipments');

        $shipment->load(['salesOrder.customer', 'warehouse', 'items.product', 'items.location']);

        $lotLines = \Illuminate\Support\Facades\DB::table('stock_movements as m')
            ->join('lot_movement_lines as ml', 'ml.movement_id', '=', 'm.id')
            ->join('lot_balances as lb', 'lb.id', '=', 'ml.balance_id')
            ->leftJoin('lots as l', 'l.id', '=', 'lb.lot_id')
            ->join('products as p', 'p.id', '=', 'm.product_id')
            ->where('m.type', 'SHIPMENT')->where('m.reference_type', Shipment::class)->where('m.reference_id', $shipment->id)
            ->select('p.name as product', 'l.lot_number', 'ml.quantity')->get();
        return view('sales.shipments.show', compact('shipment', 'lotLines'));
    }

    public function ship(Shipment $shipment): RedirectResponse
    {
        $this->authorize('ship shipments');

        try {
            $this->shipmentService->ship($shipment);

            return redirect()->route('sales.shipments.show', $shipment)
                ->with('success', 'Shipment shipped successfully.');
        } catch (\Exception $e) {
            return redirect()->route('sales.shipments.show', $shipment)
                ->with('error', $e->getMessage());
        }
    }
}

