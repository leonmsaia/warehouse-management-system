<?php

namespace App\Modules\Purchases\Services;

use App\Modules\Purchases\Models\Receipt;
use App\Modules\Warehouse\Models\Lot;
use App\Modules\Warehouse\Services\InventoryService;
use App\Helpers\LotNumberHelper;
use Illuminate\Support\Facades\DB;

class ReceiptService
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    /**
     * Create receipt from purchase order
     */
    public function createFromPurchaseOrder(\App\Modules\Purchases\Models\PurchaseOrder $purchaseOrder): Receipt
    {
        return DB::transaction(function () use ($purchaseOrder) {
            $receipt = Receipt::create([
                'receipt_number' => \App\Helpers\DocumentNumberHelper::generateReceiptNumber(),
                'purchase_order_id' => $purchaseOrder->id,
                'warehouse_id' => $purchaseOrder->warehouse_id,
                'receipt_date' => now(),
                'status' => 'DRAFT',
                'created_by' => auth()->id(),
            ]);

            // Create receipt items from PO items that haven't been fully received
            foreach ($purchaseOrder->items as $poItem) {
                $qtyToReceive = $poItem->quantity - $poItem->quantity_received;
                if ($qtyToReceive <= 0) continue;


                \App\Modules\Purchases\Models\ReceiptItem::create([
                    'receipt_id' => $receipt->id,
                    'purchase_order_item_id' => $poItem->id,
                    'product_id' => $poItem->product_id,
                    'location_id' => $poItem->location_id,
                    'quantity' => $qtyToReceive,
                ]);
            }

            return $receipt->fresh();
        });
    }

    /**
     * Receive goods, create lots, and update stock
     */
    public function receive(Receipt $receipt, ?array $quantities = null, array $expiryDates = []): Receipt
    {
        if ($receipt->status !== 'DRAFT') {
            throw new \Exception("Only DRAFT receipts can be received");
        }

        return DB::transaction(function () use ($receipt, $quantities, $expiryDates) {
            $receipt = Receipt::whereKey($receipt->id)->lockForUpdate()->firstOrFail();
            if ($receipt->status !== 'DRAFT') throw new \RuntimeException('Receipt already processed');
            $receipt->load('items.product', 'items.location', 'purchaseOrder', 'warehouse');
            if ($receipt->items->isEmpty()) throw new \RuntimeException('Cannot receive an empty receipt');
            $po = \App\Modules\Purchases\Models\PurchaseOrder::whereKey($receipt->purchase_order_id)->lockForUpdate()->firstOrFail();
            if (!in_array($po->status, ['CONFIRMED', 'PARTIALLY_RECEIVED'], true)) throw new \RuntimeException('La orden ya no admite recepciones');
            $receipt->setRelation('purchaseOrder', $po);
            if ($quantities !== null) {
                $expected = $receipt->items->pluck('id')->map(fn ($id) => (string) $id)->sort()->values()->all();
                $submitted = collect(array_keys($quantities))->map(fn ($id) => (string) $id)->sort()->values()->all();
                if ($expected !== $submitted || array_diff(array_keys($expiryDates), $expected)) throw new \RuntimeException('Los artículos de la recepción no coinciden');
                foreach ($receipt->items as $item) {
                    $quantity = $quantities[$item->id];
                    if (!is_numeric($quantity) || $quantity < 0 || round((float) $quantity, 2) != $quantity) throw new \RuntimeException('Cantidad inválida');
                    $item->quantity = $quantity;
                    $item->save();
                }
                if ($receipt->items->sum('quantity') <= 0) throw new \RuntimeException('Ingresá al menos una cantidad mayor que cero');
            }

            foreach ($receipt->items as $item) {
                $poItem = \App\Modules\Purchases\Models\PurchaseOrderItem::whereKey($item->purchase_order_item_id)->lockForUpdate()->firstOrFail();
                if ($item->quantity < 0 || $poItem->quantity_received + $item->quantity > $poItem->quantity) throw new \RuntimeException('Invalid or excessive receipt quantity');
                if ($item->quantity == 0) continue;
                if ($item->product->track_inventory) {
                    // Create lot for this receipt item
                    $lot = Lot::create([
                        'lot_number' => LotNumberHelper::generate(),
                        'purchase_order_id' => $receipt->purchase_order_id,
                        'receipt_id' => $receipt->id,
                        'product_id' => $item->product_id,
                        'warehouse_id' => $receipt->warehouse_id,
                        'location_id' => $item->location_id,
                        'quantity' => $item->quantity,
                        'received_date' => $receipt->receipt_date ?? now(),
                        'expiry_date' => $expiryDates[$item->id] ?? null,
                        'created_by' => auth()->id(),
                        'notes' => "Receipt {$receipt->receipt_number}",
                    ]);

                    // A location may hold several lots; preserve legacy stock as unknown origin.
                    $stock = \App\Modules\Warehouse\Models\Stock::firstOrCreate(
                        ['product_id' => $item->product_id, 'location_id' => $item->location_id],
                        ['qty_on_hand' => 0, 'qty_reserved' => 0]
                    );
                    $stock = \App\Modules\Warehouse\Models\Stock::whereKey($stock->id)->lockForUpdate()->firstOrFail();
                    $balances = app(\App\Modules\Warehouse\Services\LotBalanceService::class);
                    $balances->ensureReconciled($stock);
                    $stock->increment('qty_on_hand', $item->quantity);

                    // Create stock movement
                    $movement = \App\Modules\Warehouse\Models\StockMovement::create([
                        'type' => 'RECEIPT',
                        'product_id' => $item->product_id,
                        'to_location_id' => $item->location_id,
                        'quantity' => $item->quantity,
                        'reference_type' => \App\Modules\Purchases\Models\Receipt::class,
                        'reference_id' => $receipt->id,
                        'user_id' => auth()->id(),
                        'notes' => "Receipt {$receipt->receipt_number} - Lot {$lot->lot_number}",
                    ]);
                    $balances->receive($stock, $lot->id, $item->quantity, $movement->id);
                }
            }

            // Update PO status
            $po = $receipt->purchaseOrder;
            $po->load('items');
            $totalReceived = $po->items->sum('quantity_received') + $receipt->items->sum('quantity');
            $totalOrdered = $po->items->sum('quantity');

            if ($totalReceived >= $totalOrdered) {
                $po->update(['status' => 'RECEIVED']);
            } else {
                $po->update(['status' => 'PARTIALLY_RECEIVED']);
            }

            // Update PO items
            foreach ($receipt->items as $item) {
                $poItem = $item->purchaseOrderItem;
                $poItem->increment('quantity_received', $item->quantity);
            }

            $receipt->update([
                'status' => 'RECEIVED',
                'received_at' => now(),
            ]);

            return $receipt->fresh();
        });
    }
}
