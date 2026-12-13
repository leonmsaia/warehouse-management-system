<?php

namespace App\Modules\Purchases\Services;

use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Warehouse\Models\Lot;
use App\Modules\Warehouse\Models\Stock;
use App\Modules\Warehouse\Models\StockMovement;
use App\Helpers\LotNumberHelper;
use Illuminate\Support\Facades\DB;

class PurchaseOrderService
{
    /**
     * Confirm a purchase order (only changes status, does not receive stock)
     */
    public function confirm(PurchaseOrder $order): PurchaseOrder
    {
        if ($order->status !== 'DRAFT') {
            throw new \Exception("Only DRAFT orders can be confirmed");
        }

        $order->update([
            'status' => 'CONFIRMED',
            'confirmed_at' => now(),
        ]);

        return $order->fresh();
    }

    /**
     * Cancel a purchase order
     */
    public function cancel(PurchaseOrder $order): PurchaseOrder
    {
        if (in_array($order->status, ['RECEIVED', 'CANCELLED'])) {
            throw new \Exception("Cannot cancel a {$order->status} order");
        }

        $order->update(['status' => 'CANCELLED']);

        return $order->fresh();
    }
}

