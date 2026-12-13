<?php
namespace App\Modules\Warehouse\Services;

use App\Modules\Warehouse\Models\Stock;
use Illuminate\Support\Facades\DB;

class LotBalanceService
{
    private function units($value): int { return (int) round((float) $value * 100); }
    private function amount(int $units): string { return number_format($units / 100, 2, '.', ''); }
    public function ensureReconciled(Stock $stock): void
    {
        $b = DB::table('lot_balances')->where('stock_id', $stock->id)->selectRaw('COALESCE(SUM(on_hand),0) as hand, COALESCE(SUM(reserved),0) as reserved')->first();
        if ($this->units($b->hand) !== $this->units($stock->qty_on_hand) || $this->units($b->reserved) !== $this->units($stock->qty_reserved)) throw new \RuntimeException('Stock por lote desincronizado; se requiere conciliación');
    }
    public function receive(Stock $stock, int $lotId, $quantity, int $movementId): void
    {
        $id = DB::table('lot_balances')->insertGetId(['stock_id'=>$stock->id, 'lot_id'=>$lotId, 'on_hand'=>$quantity, 'reserved'=>0, 'created_at'=>now(), 'updated_at'=>now()]);
        DB::table('lot_movement_lines')->insert(['movement_id'=>$movementId,'balance_id'=>$id,'quantity'=>$quantity,'created_at'=>now(),'updated_at'=>now()]);
    }
    public function reserve(Stock $stock, int $orderId, $quantity, int $movementId, ?int $balanceId = null): void
    {
        $remaining=$this->units($quantity);
        $query=DB::table('lot_balances')->leftJoin('lots', 'lots.id', '=', 'lot_balances.lot_id')->where('lot_balances.stock_id',$stock->id)->where(function ($q) { $q->whereNull('lots.expiry_date')->orWhereDate('lots.expiry_date', '>=', now()->toDateString()); });
        if ($balanceId !== null) $query->where('lot_balances.id', $balanceId);
        $balances=$query->orderByRaw('lots.expiry_date IS NULL')->orderBy('lots.expiry_date')->orderBy('lot_balances.id')->select('lot_balances.*')->lockForUpdate()->get();
        foreach ($balances as $balance) {
            $n=min($remaining,$this->units($balance->on_hand)-$this->units($balance->reserved));
            if ($n<=0) continue;
            DB::table('lot_balances')->where('id',$balance->id)->increment('reserved',$this->amount($n));
            $row=DB::table('lot_allocations')->where('balance_id',$balance->id)->where('sales_order_id',$orderId)->lockForUpdate()->first();
            if ($row) DB::table('lot_allocations')->where('id',$row->id)->increment('reserved',$this->amount($n));
            else DB::table('lot_allocations')->insert(['balance_id'=>$balance->id,'sales_order_id'=>$orderId,'reserved'=>$this->amount($n),'created_at'=>now(),'updated_at'=>now()]);
            DB::table('lot_movement_lines')->insert(['movement_id'=>$movementId,'balance_id'=>$balance->id,'quantity'=>$this->amount($n),'created_at'=>now(),'updated_at'=>now()]);
            $remaining-=$n; if (!$remaining) break;
        }
        if ($remaining) throw new \RuntimeException('Stock por lote insuficiente');
    }
    public function consume(Stock $stock, int $orderId, $quantity, int $movementId, bool $ship, ?int $balanceId = null): void
    {
        $remaining=$this->units($quantity);
        $rows=DB::table('lot_allocations')->join('lot_balances','lot_balances.id','=','lot_allocations.balance_id')->where('lot_balances.stock_id',$stock->id)->where('lot_allocations.sales_order_id',$orderId)->where('lot_allocations.reserved','>',0)->when($balanceId !== null, fn($q) => $q->where('lot_balances.id',$balanceId))->leftJoin('lots','lots.id','=','lot_balances.lot_id')->orderBy('lot_allocations.id')->lockForUpdate()->select('lot_allocations.*','lots.expiry_date')->get();
        foreach ($rows as $row) {
            $n=min($remaining,$this->units($row->reserved)); if ($n<=0) continue;
            if ($ship && $row->expiry_date !== null && $row->expiry_date < now()->toDateString()) throw new \RuntimeException('No se puede despachar un lote vencido. Cancelá o liberá la reserva y volvé a prepararla.');
            DB::table('lot_allocations')->where('id',$row->id)->decrement('reserved',$this->amount($n));
            DB::table('lot_balances')->where('id',$row->balance_id)->decrement('reserved',$this->amount($n));
            if ($ship) DB::table('lot_balances')->where('id',$row->balance_id)->decrement('on_hand',$this->amount($n));
            DB::table('lot_movement_lines')->insert(['movement_id'=>$movementId,'balance_id'=>$row->balance_id,'quantity'=>$this->amount($n),'created_at'=>now(),'updated_at'=>now()]);
            $remaining-=$n; if (!$remaining) break;
        }
        if ($remaining) throw new \RuntimeException('Reserva por lote insuficiente');
    }
    public function addUnknown(Stock $stock, $quantity, int $movementId): void
    {
        $balance = DB::table('lot_balances')->where('stock_id', $stock->id)->whereNull('lot_id')->lockForUpdate()->first();
        if ($balance) { DB::table('lot_balances')->where('id', $balance->id)->increment('on_hand', $quantity); $id = $balance->id; }
        else $id = DB::table('lot_balances')->insertGetId(['stock_id'=>$stock->id, 'lot_id'=>null, 'on_hand'=>$quantity, 'reserved'=>0, 'created_at'=>now(), 'updated_at'=>now()]);
        DB::table('lot_movement_lines')->insert(['movement_id'=>$movementId, 'balance_id'=>$id, 'quantity'=>$quantity, 'created_at'=>now(), 'updated_at'=>now()]);
    }
    public function removeAvailable(Stock $stock, $quantity, int $movementId, ?Stock $destination = null): void
    {
        $remaining = $this->units($quantity);
        $rows = DB::table('lot_balances')->where('stock_id',$stock->id)->orderByRaw('lot_id IS NULL')->orderBy('id')->lockForUpdate()->get();
        foreach ($rows as $row) {
            $n = min($remaining, $this->units($row->on_hand)-$this->units($row->reserved));
            if ($n<=0) continue;
            DB::table('lot_balances')->where('id',$row->id)->decrement('on_hand',$this->amount($n));
            DB::table('lot_movement_lines')->insert(['movement_id'=>$movementId,'balance_id'=>$row->id,'quantity'=>$this->amount($n),'created_at'=>now(),'updated_at'=>now()]);
            if ($destination) {
                $query = DB::table('lot_balances')->where('stock_id',$destination->id);
                $row->lot_id === null ? $query->whereNull('lot_id') : $query->where('lot_id',$row->lot_id);
                $dest = $query->lockForUpdate()->first();
                if ($dest) DB::table('lot_balances')->where('id',$dest->id)->increment('on_hand',$this->amount($n));
                else DB::table('lot_balances')->insert(['stock_id'=>$destination->id,'lot_id'=>$row->lot_id,'on_hand'=>$this->amount($n),'reserved'=>0,'created_at'=>now(),'updated_at'=>now()]);
            }
            $remaining -= $n; if (!$remaining) break;
        }
        if ($remaining) throw new \RuntimeException('Stock disponible por lote insuficiente');
    }

}
