<?php

namespace App\Modules\Warehouse\Services;

use App\Modules\Warehouse\Models\Stock;
use App\Modules\Warehouse\Models\StockMovement;
use App\Modules\Warehouse\Models\Location;
use App\Modules\Catalog\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class InventoryService
{
    /**
     * Reserve stock for an order
     */
    public function reserveStock(Product $product, Location $location, float $quantity, $reference): bool
    {
        if (!$reference) throw new \InvalidArgumentException('La reserva requiere una referencia');
        return $this->reserveStockById($product->id, $location->id, $quantity, get_class($reference), $reference->id);
    }

    public function releaseStock(Product $product, Location $location, float $quantity, $reference): bool
    {
        if (!$reference) throw new \InvalidArgumentException('La liberación requiere una referencia');
        return $this->releaseStockById($product->id, $location->id, $quantity, get_class($reference), $reference->id);
    }

    public function receiveStock(Product $product, Location $location, float $quantity, $reference = null): bool
    {
        return $this->changeStock($product, $location, $quantity, 'RECEIPT', $reference);
    }

    public function adjustStock(Product $product, Location $location, float $quantity, string $type = 'ADJUSTMENT_IN', $reference = null, ?string $notes = null): bool
    {
        if (!in_array($type, ['ADJUSTMENT_IN', 'ADJUSTMENT_OUT'], true)) throw new \InvalidArgumentException('Tipo de ajuste inválido');
        return $this->changeStock($product, $location, $quantity, $type, $reference, $notes);
    }

    private function changeStock(Product $product, Location $location, float $quantity, string $type, $reference, ?string $notes = null): bool
    {
        if ($quantity <= 0) throw new \InvalidArgumentException('La cantidad debe ser positiva');
        return DB::transaction(function () use ($product, $location, $quantity, $type, $reference, $notes) {
            $stock = Stock::firstOrCreate(['product_id'=>$product->id,'location_id'=>$location->id], ['qty_on_hand'=>0,'qty_reserved'=>0]);
            $stock = Stock::whereKey($stock->id)->lockForUpdate()->firstOrFail();
            $balances = app(LotBalanceService::class); $balances->ensureReconciled($stock);
            $out = $type === 'ADJUSTMENT_OUT';
            if ($out && $stock->qty_available < $quantity) throw new \RuntimeException('Stock disponible insuficiente');
            $movement = $this->createMovement(type:$type, product:$product, fromLocation:$out ? $location : null, toLocation:$out ? null : $location, quantity:$quantity, reference:$reference, notes:$notes);
            if ($out) { $balances->removeAvailable($stock,$quantity,$movement->id); $stock->decrement('qty_on_hand',$quantity); }
            else { $balances->addUnknown($stock,$quantity,$movement->id); $stock->increment('qty_on_hand',$quantity); }
            return true;
        });
    }

    public function countStock(Stock $stock, float $expected, float $expectedReserved, float $counted, string $reason, ?int $expectedMovementId = null): void
    {
        DB::transaction(function () use ($stock, $expected, $expectedReserved, $counted, $reason, $expectedMovementId) {
            $stock = Stock::whereKey($stock->id)->lockForUpdate()->firstOrFail();
            if ((int) round($stock->qty_on_hand * 100) !== (int) round($expected * 100) || (int) round($stock->qty_reserved * 100) !== (int) round($expectedReserved * 100)) {
                throw new \RuntimeException('El stock cambió durante el conteo. Actualizá la pantalla y volvé a contar.');
            }
            $lastMovement = (int) StockMovement::where('product_id', $stock->product_id)->where(function ($q) use ($stock) { $q->where('from_location_id', $stock->location_id)->orWhere('to_location_id', $stock->location_id); })->max('id');
            if ($expectedMovementId !== null && $lastMovement !== $expectedMovementId) throw new \RuntimeException('Hubo movimientos durante el conteo. Actualizá la pantalla y volvé a contar.');
            if ($counted < $stock->qty_reserved) throw new \RuntimeException('La cantidad contada no puede ser menor que la cantidad reservada.');
            app(LotBalanceService::class)->ensureReconciled($stock);
            $id = DB::table('stock_counts')->insertGetId(['stock_id'=>$stock->id, 'expected_quantity'=>$expected, 'reserved_quantity'=>$expectedReserved, 'counted_quantity'=>$counted, 'reason'=>$reason, 'user_id'=>auth()->id(), 'created_at'=>now(), 'updated_at'=>now()]);
            $difference = round($counted - (float) $stock->qty_on_hand, 2);
            if ($difference != 0) $this->adjustStock($stock->product, $stock->location, abs($difference), $difference > 0 ? 'ADJUSTMENT_IN' : 'ADJUSTMENT_OUT', null, "Conteo #{$id}: {$reason}");
        });
    }

    public function transferStock(Product $product, Location $fromLocation, Location $toLocation, float $quantity, $reference = null, ?string $notes = null): bool
    {
        if ($quantity <= 0 || $fromLocation->id === $toLocation->id) throw new \InvalidArgumentException('Transferencia inválida');
        return DB::transaction(function () use ($product, $fromLocation, $toLocation, $quantity, $reference, $notes) {
            Stock::firstOrCreate(['product_id'=>$product->id,'location_id'=>$toLocation->id], ['qty_on_hand'=>0,'qty_reserved'=>0]);
            $locked=Stock::where('product_id',$product->id)->whereIn('location_id',[$fromLocation->id,$toLocation->id])->orderBy('id')->lockForUpdate()->get()->keyBy('location_id');
            $from=$locked->get($fromLocation->id); $to=$locked->get($toLocation->id);
            if (!$from || $from->qty_available < $quantity) throw new \RuntimeException('Stock disponible insuficiente');
            $balances=app(LotBalanceService::class); $balances->ensureReconciled($from); $balances->ensureReconciled($to);
            $movement=$this->createMovement(type:'TRANSFER',product:$product,fromLocation:$fromLocation,toLocation:$toLocation,quantity:$quantity,reference:$reference,notes:$notes);
            $balances->removeAvailable($from,$quantity,$movement->id,$to);
            $from->decrement('qty_on_hand',$quantity); $to->increment('qty_on_hand',$quantity);
            return true;
        });
    }

    /**
     * Create a stock movement record
     */
    protected function createMovement(
        string $type,
        Product $product,
        ?Location $fromLocation = null,
        ?Location $toLocation = null,
        float $quantity,
        $reference = null,
        ?string $notes = null
    ): StockMovement {
        return StockMovement::create([
            'type' => $type,
            'product_id' => $product->id,
            'from_location_id' => $fromLocation?->id,
            'to_location_id' => $toLocation?->id,
            'quantity' => $quantity,
            'reference_type' => $reference ? get_class($reference) : null,
            'reference_id' => $reference?->id,
            'user_id' => auth()->id(),
            'notes' => $notes,
        ]);
    }

    /**
     * Get available stock for a product in a location
     */
    public function getAvailableStock($product, $location): float
    {
        $productId = is_object($product) ? $product->id : $product;
        $locationId = is_object($location) ? $location->id : $location;

        $stock = Stock::where('product_id', $productId)
            ->where('location_id', $locationId)
            ->first();

        return $stock ? $stock->qty_available : 0;
    }

    /**
     * Reserve stock (by IDs)
     */
    public function reserveStockById(int $productId, int $locationId, float $quantity, string $referenceType, int $referenceId, ?int $userId = null, ?string $notes = null, ?int $balanceId = null): bool
    {
        if ($quantity <= 0 || $referenceType !== \App\Modules\Sales\Models\SalesOrder::class) throw new \InvalidArgumentException('Reserva inválida');
        return DB::transaction(function () use ($productId, $locationId, $quantity, $referenceType, $referenceId, $userId, $notes, $balanceId) {
            $stock = Stock::where('product_id', $productId)
                ->where('location_id', $locationId)
                ->lockForUpdate()
                ->first();

            if (!$stock) {
                $stock = Stock::create([
                    'product_id' => $productId,
                    'location_id' => $locationId,
                    'qty_on_hand' => 0,
                    'qty_reserved' => 0,
                ]);
            }

            if ($stock->qty_available < $quantity) {
                throw new \Exception("Insufficient stock. Available: {$stock->qty_available}, Required: {$quantity}");
            }

            $balances = app(LotBalanceService::class);
            $balances->ensureReconciled($stock);
            $stock->increment('qty_reserved', $quantity);

            $movement = StockMovement::create([
                'type' => 'RESERVATION',
                'product_id' => $productId,
                'from_location_id' => $locationId,
                'quantity' => $quantity,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'user_id' => $userId ?? auth()->id(),
                'notes' => $notes,
            ]);

            $balances->reserve($stock, $referenceId, $quantity, $movement->id, $balanceId);
            return true;
        });
    }

    /**
     * Release stock (by IDs)
     */
    public function releaseStockById(int $productId, int $locationId, float $quantity, string $referenceType, int $referenceId, ?int $userId = null, ?string $notes = null): bool
    {
        if ($quantity <= 0 || $referenceType !== \App\Modules\Sales\Models\SalesOrder::class) throw new \InvalidArgumentException('Reserva inválida');
        return DB::transaction(function () use ($productId, $locationId, $quantity, $referenceType, $referenceId, $userId, $notes) {
            $stock = Stock::where('product_id', $productId)
                ->where('location_id', $locationId)
                ->lockForUpdate()
                ->first();

            if (!$stock || $stock->qty_reserved < $quantity) {
                throw new \Exception("Cannot release more than reserved");
            }

            $balances = app(LotBalanceService::class);
            $balances->ensureReconciled($stock);
            $stock->decrement('qty_reserved', $quantity);

            $movement = StockMovement::create([
                'type' => 'RELEASE',
                'product_id' => $productId,
                'from_location_id' => $locationId,
                'quantity' => $quantity,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'user_id' => $userId ?? auth()->id(),
                'notes' => $notes,
            ]);

            $balances->consume($stock, $referenceId, $quantity, $movement->id, false);
            return true;
        });
    }

    /**
     * Receive stock (by IDs)
     */
    public function receiveStockById(int $productId, int $locationId, float $quantity, string $referenceType, int $referenceId, ?int $userId = null, ?string $notes = null): bool
    {
        $reference = (new $referenceType)->findOrFail($referenceId);
        return $this->receiveStock(Product::findOrFail($productId), Location::findOrFail($locationId), $quantity, $reference);
    }

    /**
     * Ship stock (by IDs)
     */
    public function shipStock(int $productId, int $locationId, float $quantity, string $referenceType, int $referenceId, ?int $userId = null, ?string $notes = null, ?int $balanceId = null): bool
    {
        return DB::transaction(function () use ($productId, $locationId, $quantity, $referenceType, $referenceId, $userId, $notes, $balanceId) {
            $stock = Stock::where('product_id', $productId)
                ->where('location_id', $locationId)
                ->lockForUpdate()
                ->first();

            if ($quantity <= 0 || !$stock || $stock->qty_on_hand < $quantity || $stock->qty_reserved < $quantity) {
                throw new \Exception("Insufficient reserved stock to ship");
            }

            $balances = app(LotBalanceService::class);
            $balances->ensureReconciled($stock);
            $orderId = \App\Modules\Sales\Models\Shipment::findOrFail($referenceId)->sales_order_id;

            // When shipping, we need to:
            // 1. Reduce qty_on_hand by the full quantity (because reserved stock is part of on_hand)
            // 2. Reduce qty_reserved by the amount that was reserved
            $reservedToRelease = min($quantity, $stock->qty_reserved);
            
            // Always reduce on_hand by the full quantity being shipped
            $stock->decrement('qty_on_hand', $quantity);
            
            // Reduce reserved by the amount that was actually reserved
            if ($reservedToRelease > 0) {
                $stock->decrement('qty_reserved', $reservedToRelease);
            }

            $movement = StockMovement::create([
                'type' => 'SHIPMENT',
                'product_id' => $productId,
                'from_location_id' => $locationId,
                'quantity' => $quantity,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'user_id' => $userId ?? auth()->id(),
                'notes' => $notes,
            ]);

            $balances->consume($stock, $orderId, $quantity, $movement->id, true, $balanceId);
            return true;
        });
    }
}

