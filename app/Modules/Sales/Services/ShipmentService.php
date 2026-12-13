<?php

namespace App\Modules\Sales\Services;

use App\Modules\Sales\Models\Shipment;
use App\Modules\Sales\Models\ShipmentItem;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Warehouse\Services\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ShipmentService
{
    public function __construct(
        private InventoryService $inventoryService
    ) {}

    /**
     * Ship a shipment (confirm shipment)
     */
    public function ship(Shipment $shipment): void
    {
        if ($shipment->status !== 'DRAFT' && $shipment->status !== 'PICKING') {
            throw new \Exception('Only DRAFT or PICKING shipments can be shipped');
        }

        DB::transaction(function () use ($shipment) {
            $order = SalesOrder::whereKey($shipment->sales_order_id)->lockForUpdate()->firstOrFail();
            if (!in_array($order->status, ['CONFIRMED', 'PARTIALLY_SHIPPED'], true)) throw new \RuntimeException('La orden no admite despachos.');
            $shipment = Shipment::whereKey($shipment->id)->lockForUpdate()->firstOrFail();
            if (!in_array($shipment->status, ['DRAFT', 'PICKING'], true)) throw new \RuntimeException('Shipment already processed');
            foreach ($shipment->items as $item) {
                $orderItem = $item->salesOrderItem;
                if (!$orderItem || $orderItem->order_id !== $shipment->sales_order_id || $orderItem->product_id !== $item->product_id || $item->quantity <= 0) throw new \RuntimeException('Invalid shipment item');
                if (!$item->product->track_inventory) {
                    if ($item->location_id !== null || $item->quantity > $orderItem->quantity - $orderItem->quantity_shipped) throw new \RuntimeException('Invalid untracked shipment quantity');
                    $orderItem->increment('quantity_shipped', $item->quantity);
                    continue;
                }
                if ($orderItem->quantity_reserved < $item->quantity) {
                    throw new \Exception('Shipment exceeds this order item reservation');
                }
                $reservedHere = \App\Modules\Warehouse\Models\StockMovement::where('type', 'RESERVATION')
                    ->where('reference_type', SalesOrder::class)->where('reference_id', $shipment->sales_order_id)
                    ->where('product_id', $item->product_id)->where('from_location_id', $item->location_id)->sum('quantity');
                $shippedHere = \App\Modules\Warehouse\Models\StockMovement::where('type', 'SHIPMENT')
                    ->where('reference_type', Shipment::class)->where('product_id', $item->product_id)
                    ->where('from_location_id', $item->location_id)
                    ->whereIn('reference_id', Shipment::where('sales_order_id', $shipment->sales_order_id)->select('id'))->sum('quantity');
                if ($reservedHere - $shippedHere < $item->quantity) {
                    throw new \Exception('Shipment exceeds this order reservation at the location');
                }

                if (!$item->picking_balance_id) throw new \RuntimeException('El despacho requiere una preparación por lote.');
                $prepared = DB::table('picking_lines as pl')->join('lot_allocations as a','a.id','=','pl.allocation_id')
                    ->join('lot_balances as b','b.id','=','a.balance_id')->join('stocks as st','st.id','=','b.stock_id')
                    ->where('a.sales_order_id',$order->id)->where('a.balance_id',$item->picking_balance_id)
                    ->where('st.product_id',$item->product_id)->where('st.location_id',$item->location_id)
                    ->select('pl.id','pl.picking_session_id','pl.picked','a.id as allocation_id','a.reserved')->lockForUpdate()->first();
                if (!$prepared || (float)$prepared->picked < (float)$item->quantity || (float)$prepared->reserved < (float)$item->quantity) throw new \RuntimeException('El despacho supera la cantidad preparada o reservada.');

                // Ship stock (decrease on hand, reduce reserved)
                // shipStock already handles reducing qty_reserved and qty_on_hand
                $this->inventoryService->shipStock(
                    $item->product_id,
                    $item->location_id,
                    $item->quantity,
                    \App\Modules\Sales\Models\Shipment::class,
                    $shipment->id,
                    auth()->id(),
                    "Shipment {$shipment->shipment_number}",
                    $item->picking_balance_id
                );
                DB::table('picking_lines')->where('id',$prepared->id)->decrement('picked',$item->quantity);
                DB::table('picking_sessions')->where('id',$prepared->picking_session_id)->increment('revision');
                DB::table('picking_events')->insert(['picking_session_id'=>$prepared->picking_session_id,'allocation_id'=>$prepared->allocation_id,'user_id'=>auth()->id(),'action'=>'dispatch','quantity'=>$item->quantity,'created_at'=>now(),'updated_at'=>now()]);

                // Update sales order item shipped quantity
                $orderItem = $item->salesOrderItem;
                $orderItem->quantity_shipped += $item->quantity;
                
                // Reduce reserved quantity (shipStock already reduced it in stock, but we need to update the order item)
                if ($orderItem->quantity_reserved > 0) {
                    $releaseQty = min($item->quantity, $orderItem->quantity_reserved);
                    $orderItem->quantity_reserved -= $releaseQty;
                }
                
                $orderItem->save();
            }

            // Update shipment status
            $shipment->status = 'SHIPPED';
            $shipment->ship_date = now();
            $shipment->save();

            // Update sales order status
            $salesOrder = $shipment->salesOrder;
            $totalOrdered = $salesOrder->items->sum('quantity');
            $totalShipped = $salesOrder->items->sum('quantity_shipped');

            if ($totalShipped >= $totalOrdered) {
                $salesOrder->status = 'SHIPPED';
            } else {
                $salesOrder->status = 'PARTIALLY_SHIPPED';
            }
            $salesOrder->save();

            Log::info("Shipment {$shipment->shipment_number} shipped successfully");
        });
    }

    /**
     * Cancel a shipment
     */
    public function cancel(Shipment $shipment): void
    {
        if ($shipment->status === 'SHIPPED') {
            throw new \Exception('Cannot cancel a shipped shipment');
        }

        $shipment->status = 'CANCELLED';
        $shipment->save();
    }
}

