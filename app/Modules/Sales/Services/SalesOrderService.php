<?php

namespace App\Modules\Sales\Services;

use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Warehouse\Services\InventoryService;
use App\Modules\Warehouse\Models\Location;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SalesOrderService
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    /**
     * Confirm a sales order and reserve stock
     */
    public function confirm(SalesOrder $order): SalesOrder
    {
        if ($order->status !== 'DRAFT') {
            throw new \Exception("Only DRAFT orders can be confirmed");
        }

        return DB::transaction(function () use ($order) {
            $order = SalesOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($order->status !== 'DRAFT') throw new \RuntimeException('Order already processed');
            $order->load('items.product', 'warehouse.locations');

            // Get picking location for the warehouse
            $pickingLocation = $order->warehouse->locations()
                ->where('type', 'picking')
                ->where('status', 'active')
                ->first();
            
            if (!$pickingLocation) {
                // Try to get any active location
                $pickingLocation = $order->warehouse->locations()
                    ->where('status', 'active')
                    ->first();
            }

            if (!$pickingLocation && $order->items->contains(fn ($item) => $item->product->track_inventory)) {
                throw new \Exception("No active picking location found for warehouse");
            }

            // Lock stocks in a stable order before ranking lots across locations.
            $productIds = $order->items->where('product.track_inventory', true)->pluck('product_id')->unique()->sort()->values();
            $stocks = \App\Modules\Warehouse\Models\Stock::whereIn('product_id', $productIds)
                ->whereHas('location', fn ($q) => $q->where('warehouse_id', $order->warehouse_id)->where('status', 'active'))
                ->orderBy('id')->lockForUpdate()->get();
            foreach ($stocks as $stock) app(\App\Modules\Warehouse\Services\LotBalanceService::class)->ensureReconciled($stock);
            foreach ($order->items as $item) {
                if (!$item->product->track_inventory) continue;
                $remaining = (int) round((float) $item->quantity * 100);
                $balances = DB::table('lot_balances as b')->join('stocks as s','s.id','=','b.stock_id')
                    ->join('locations as loc','loc.id','=','s.location_id')->leftJoin('lots as l','l.id','=','b.lot_id')
                    ->where('s.product_id', $item->product_id)->where('loc.warehouse_id', $order->warehouse_id)->where('loc.status','active')
                    ->whereColumn('b.on_hand','>','b.reserved')
                    ->where(fn ($q) => $q->whereNull('l.expiry_date')->orWhereDate('l.expiry_date','>=',now()->toDateString()))
                    ->orderByRaw('l.expiry_date IS NULL')->orderBy('l.expiry_date')->orderBy('b.id')
                    ->select('b.id', 'b.on_hand', 'b.reserved', 's.location_id')->lockForUpdate()->get();
                $available = $balances->sum(fn ($b) => (int) round(((float) $b->on_hand - (float) $b->reserved) * 100));
                if ($available < $remaining) throw new \RuntimeException("Stock habilitado insuficiente para {$item->product->name}; los lotes vencidos no se pueden reservar.");
                foreach ($balances as $balance) {
                    $units = min($remaining, (int) round(((float) $balance->on_hand - (float) $balance->reserved) * 100));
                    if ($units <= 0) continue;
                    $this->inventoryService->reserveStockById($item->product_id, $balance->location_id, $units / 100, SalesOrder::class, $order->id, auth()->id(), "Reserva {$order->order_number}", $balance->id);
                    $remaining -= $units;
                    if (!$remaining) break;
                }
                $item->quantity_reserved = $item->quantity;
                $item->save();
            }

            $order->update([
                'status' => 'CONFIRMED',
                'confirmed_at' => now(),
            ]);

            return $order->fresh();
        });
    }

    /**
     * Cancel a sales order and release reserved stock
     */
    public function cancel(SalesOrder $order): SalesOrder
    {
        if (in_array($order->status, ['SHIPPED', 'CANCELLED'])) {
            throw new \Exception("Cannot cancel a {$order->status} order");
        }

        return DB::transaction(function () use ($order) {
            $order = SalesOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (in_array($order->status, ['SHIPPED', 'CANCELLED'], true)) throw new \RuntimeException('Order already processed');
            $order->load('items.product', 'warehouse.locations');
            $allocations = DB::table('lot_allocations as a')
                ->join('lot_balances as b', 'b.id', '=', 'a.balance_id')
                ->join('stocks as st', 'st.id', '=', 'b.stock_id')
                ->where('a.sales_order_id', $order->id)->where('a.reserved', '>', 0)
                ->select('st.product_id', 'st.location_id')->selectRaw('SUM(a.reserved) as quantity')
                ->groupBy('st.product_id', 'st.location_id')->get();
            foreach ($allocations as $allocation) {
                $this->inventoryService->releaseStockById($allocation->product_id, $allocation->location_id, $allocation->quantity, SalesOrder::class, $order->id, auth()->id(), "Cancellation {$order->order_number}");
            }
            foreach ($order->items as $item) { $item->quantity_reserved = 0; $item->save(); }

            $order->update(['status' => 'CANCELLED']);

            return $order->fresh();
        });
    }

    /**
     * Complete a logistics order by creating and dispatching its shipment
     */
    public function complete(SalesOrder $order, ?array $quantities = null, ?array $expectedShipped = null): SalesOrder
    {
        if (!in_array($order->status, ['CONFIRMED', 'PARTIALLY_SHIPPED'], true)) {
            throw new \Exception("La orden no admite despachos");
        }

        return DB::transaction(function () use ($order, $quantities, $expectedShipped) {
            $order = SalesOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if (!in_array($order->status, ['CONFIRMED', 'PARTIALLY_SHIPPED'], true)) throw new \RuntimeException('Order already processed');
            $order->load('items.product', 'warehouse.locations');
            if ($quantities !== null) {
                $expected = $order->items->pluck('id')->map(fn ($id) => (string) $id)->sort()->values()->all();
                $actual = collect(array_keys($quantities))->map(fn ($id) => (string) $id)->sort()->values()->all();
                if ($expected !== $actual) throw new \RuntimeException('Los artículos del despacho no coinciden con la orden.');
                if ($expectedShipped !== null) {
                    $submitted = collect(array_keys($expectedShipped))->map(fn ($id) => (string) $id)->sort()->values()->all();
                    if ($expected !== $submitted) throw new \RuntimeException('La versión del despacho no coincide con la orden.');
                    foreach ($order->items as $item) {
                        $value = $expectedShipped[$item->id];
                        if (!is_numeric($value) || (int) round((float) $value * 100) !== (int) round((float) $item->quantity_shipped * 100)) throw new \RuntimeException('La orden cambió. Actualizá la pantalla antes de despachar.');
                    }
                }
            }
            $total = 0;
            foreach ($order->items as $item) {
                $max = $item->product->track_inventory ? (float) $item->quantity_reserved : (float) $item->quantity - (float) $item->quantity_shipped;
                $q = $quantities === null ? $max : $quantities[$item->id];
                if (!is_numeric($q) || $q < 0 || round((float) $q, 2) != $q || (int) round((float) $q * 100) > (int) round($max * 100)) throw new \RuntimeException('Cantidad de despacho inválida o superior a lo pendiente.');
                $total += (int) round((float) $q * 100);
            }
            if ($total <= 0) throw new \RuntimeException('Indicá al menos una cantidad mayor que cero.');

            $allocations = DB::table('lot_allocations as a')
                ->join('lot_balances as b', 'b.id', '=', 'a.balance_id')
                ->join('stocks as st', 'st.id', '=', 'b.stock_id')
                ->join('picking_lines as pl', 'pl.allocation_id', '=', 'a.id')
                ->join('locations as loc', 'loc.id', '=', 'st.location_id')
                ->where('a.sales_order_id', $order->id)->where('a.reserved', '>', 0)->where('pl.picked', '>', 0)
                ->select('a.id as allocation_id', 'a.balance_id', 'a.reserved', 'pl.picked', 'st.product_id', 'st.location_id')
                ->orderByRaw("CASE WHEN loc.type = 'shipping' THEN 0 ELSE 1 END")->orderBy('a.id')->lockForUpdate()->get();
            $remainingByProduct = [];
            foreach ($allocations as $allocation) {
                if ((float) $allocation->picked > (float) $allocation->reserved) throw new \RuntimeException('La preparación supera la reserva actual; revisá el picking.');
                $remainingByProduct[$allocation->product_id][] = ['balance_id'=>$allocation->balance_id,'location_id'=>$allocation->location_id,'quantity'=>(float)$allocation->picked];
            }

            // Create Shipment
            $shipment = \App\Modules\Sales\Models\Shipment::create([
                'shipment_number' => \App\Helpers\DocumentNumberHelper::generateShipmentNumber(),
                'sales_order_id' => $order->id,
                'warehouse_id' => $order->warehouse_id,
                'ship_date' => now(),
                'status' => 'DRAFT',
                'created_by' => auth()->id(),
            ]);

            // Create ShipmentItems from order items
            foreach ($order->items as $orderItem) {
                if (!$orderItem->product->track_inventory) {
                    $quantity = $quantities === null ? $orderItem->quantity - $orderItem->quantity_shipped : (float) $quantities[$orderItem->id];
                    if ($quantity > 0) \App\Modules\Sales\Models\ShipmentItem::create(['shipment_id'=>$shipment->id, 'sales_order_item_id'=>$orderItem->id, 'product_id'=>$orderItem->product_id, 'location_id'=>null, 'quantity'=>$quantity]);
                    continue;
                }
                $qtyToShip = $quantities === null ? (float) $orderItem->quantity_reserved : (float) $quantities[$orderItem->id];
                foreach ($remainingByProduct[$orderItem->product_id] ?? [] as $idx => $allocation) {
                    if ($qtyToShip <= 0) break;
                    $qty = min($qtyToShip, $allocation['quantity']);
                    if ($qty <= 0) continue;
                    \App\Modules\Sales\Models\ShipmentItem::create([
                        'shipment_id'=>$shipment->id, 'sales_order_item_id'=>$orderItem->id,
                        'product_id'=>$orderItem->product_id, 'location_id'=>$allocation['location_id'],
                        'picking_balance_id'=>$allocation['balance_id'], 'quantity'=>$qty,
                    ]);
                    $remainingByProduct[$orderItem->product_id][$idx]['quantity'] -= $qty;
                    $qtyToShip -= $qty;
                }
                if ($qtyToShip > 0.00001) throw new \RuntimeException('La cantidad supera lo preparado; completá el picking antes de despachar.');
            }

            // Use ShipmentService to ship (this will handle stock correctly)
            $shipmentService = app(\App\Modules\Sales\Services\ShipmentService::class);
            $shipmentService->ship($shipment);

            // Order status is already updated by ShipmentService
            return $order->fresh();
        });
    }
}

