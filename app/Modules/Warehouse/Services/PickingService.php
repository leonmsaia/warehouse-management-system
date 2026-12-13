<?php
namespace App\Modules\Warehouse\Services;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class PickingService {
 private function fail(string $m): never { throw ValidationException::withMessages(['picking'=>$m]); }
 public function lines(int $id) {
  return DB::table('lot_allocations as a')->join('lot_balances as b','b.id','=','a.balance_id')->join('stocks as s','s.id','=','b.stock_id')->join('products as p','p.id','=','s.product_id')->join('locations as loc','loc.id','=','s.location_id')->leftJoin('lots as l','l.id','=','b.lot_id')->leftJoin('picking_lines as pl','pl.allocation_id','=','a.id')->where('a.sales_order_id',$id)->where('a.reserved','>',0)->select('a.id','a.balance_id','a.reserved','s.product_id','s.location_id','p.name','p.sku','p.barcode','loc.code as location','l.lot_number','l.expiry_date','pl.picked','pl.note')->orderBy('loc.code')->orderBy('p.sku')->orderBy('a.id')->get();
 }
 public function state(int $id): array {
  $session=DB::table('picking_sessions as ps')->leftJoin('users as u','u.id','=','ps.assigned_user_id')->where('ps.sales_order_id',$id)->select('ps.*','u.name as assignee')->first();
  $events=$session ? DB::table('picking_events as e')->leftJoin('users as u','u.id','=','e.user_id')->where('e.picking_session_id',$session->id)->select('e.action','e.allocation_id','e.quantity','e.note','e.created_at','u.name as operator')->orderByDesc('e.id')->limit(50)->get() : collect();
  return ['session'=>$session,'lines'=>$this->lines($id),'events'=>$events];
 }
 private function event($session,int $user,string $action,?int $allocation=null,$quantity=null,?string $note=null): void {
  DB::table('picking_events')->insert(['picking_session_id'=>$session->id,'allocation_id'=>$allocation,'user_id'=>$user,'action'=>$action,'quantity'=>$quantity,'note'=>$note,'created_at'=>now(),'updated_at'=>now()]);
 }
 public function claim(int $orderId,int $user): array {
  DB::transaction(function() use($orderId,$user){
   $order=SalesOrder::whereKey($orderId)->lockForUpdate()->firstOrFail();
   if(!in_array($order->status,['CONFIRMED','PARTIALLY_SHIPPED'],true)) $this->fail('La orden no admite preparación.');
   $s=DB::table('picking_sessions')->where('sales_order_id',$orderId)->lockForUpdate()->first();
   if (!$s) {$id=DB::table('picking_sessions')->insertGetId(['sales_order_id'=>$orderId,'assigned_user_id'=>$user,'revision'=>1,'created_at'=>now(),'updated_at'=>now()]);$s=DB::table('picking_sessions')->where('id',$id)->first();$this->event($s,$user,'claim');}
   elseif ($s->assigned_user_id && $s->assigned_user_id!=$user) $this->fail('La preparación está asignada a otro operador.');
   elseif (!$s->assigned_user_id) {DB::table('picking_sessions')->where('id',$s->id)->update(['assigned_user_id'=>$user,'revision'=>$s->revision+1,'updated_at'=>now()]);$this->event($s,$user,'claim');}
  });return $this->state($orderId);
 }
 public function release(int $orderId,int $user,int $revision): array {
  DB::transaction(function()use($orderId,$user,$revision){
   SalesOrder::whereKey($orderId)->lockForUpdate()->firstOrFail();$s=DB::table('picking_sessions')->where('sales_order_id',$orderId)->lockForUpdate()->first();
   $supervisor=\App\Models\User::findOrFail($user)->hasAnyRole(['admin','manager']);
   if(!$s || !$s->assigned_user_id || ($s->assigned_user_id!=$user && !$supervisor) || $s->revision!=$revision) $this->fail('La asignación cambió o no tenés permiso. Actualizá la pantalla.');
   $action=$s->assigned_user_id==$user ? 'release' : 'supervisor_release';
   DB::table('picking_sessions')->where('id',$s->id)->update(['assigned_user_id'=>null,'revision'=>$s->revision+1,'updated_at'=>now()]);$this->event($s,$user,$action);
  });return $this->state($orderId);
 }
 public function update(int $orderId,int $user,int $revision,int $allocation,string $location,string $product,?string $lot,$quantity,?string $note,string $action='set_quantity'): array {
  DB::transaction(function()use($orderId,$user,$revision,$allocation,$location,$product,$lot,$quantity,$note,$action){
   $order=SalesOrder::whereKey($orderId)->lockForUpdate()->firstOrFail();
   if(!in_array($order->status,['CONFIRMED','PARTIALLY_SHIPPED'],true)) $this->fail('La orden no admite preparación.');
   $s=DB::table('picking_sessions')->where('sales_order_id',$orderId)->lockForUpdate()->first();
   if(!$s || $s->assigned_user_id!=$user || $s->revision!=$revision) $this->fail('La asignación o el avance cambiaron. Actualizá la pantalla.');
   $a=$this->lines($orderId)->firstWhere('id',$allocation);if(!$a) $this->fail('La reserva cambió o ya no existe.');
   if (trim($location)!==$a->location || !in_array(trim($product),array_filter([$a->sku,$a->barcode],fn($x)=>$x!==null && $x!==''),true) || trim($lot ?? '')!==($a->lot_number ?? '')) $this->fail('La ubicación, el producto o el lote no coinciden con la reserva.');
   $units=(int)round((float)$quantity*100);$available=(int)round((float)$a->reserved*100);
   if($units<0 || $units>$available) $this->fail('La cantidad supera la reserva actual.');
   if($units && $a->expiry_date && $a->expiry_date < today()->toDateString()) $this->fail('No se puede preparar un lote vencido.');
   $existing=DB::table('picking_lines')->where('allocation_id',$allocation)->lockForUpdate()->first();
   $values=['picking_session_id'=>$s->id,'picked'=>number_format($units/100,2,'.',''),'note'=>$note,'updated_by'=>$user,'updated_at'=>now()];
   if($existing) DB::table('picking_lines')->where('id',$existing->id)->update($values);
   else DB::table('picking_lines')->insert(['allocation_id'=>$allocation,'created_at'=>now()]+$values);
   DB::table('picking_sessions')->where('id',$s->id)->update(['revision'=>$s->revision+1,'updated_at'=>now()]);$this->event($s,$user,$action,$allocation,$quantity,$note);
  });return $this->state($orderId);
 }
 public function scan(int $orderId,int $user,int $revision,int $allocation,string $location,string $product,?string $lot): array {
  return DB::transaction(function()use($orderId,$user,$revision,$allocation,$location,$product,$lot){
   SalesOrder::whereKey($orderId)->lockForUpdate()->firstOrFail();
   $line=$this->lines($orderId)->firstWhere('id',$allocation);if(!$line) $this->fail('La reserva cambió o ya no existe.');
   $quantity=number_format((float)($line->picked ?? 0)+1,2,'.','');
   return $this->update($orderId,$user,$revision,$allocation,$location,$product,$lot,$quantity,$line->note,'scan_unit');
  });
 }
 public function stage(int $orderId,int $user,int $revision,int $allocation,int $destination,$quantity): array {
  DB::transaction(function()use($orderId,$user,$revision,$allocation,$destination,$quantity){
   $order=SalesOrder::whereKey($orderId)->lockForUpdate()->firstOrFail();
   if(!in_array($order->status,['CONFIRMED','PARTIALLY_SHIPPED'],true)) $this->fail('La orden no admite preparación.');
   $session=DB::table('picking_sessions')->where('sales_order_id',$orderId)->lockForUpdate()->first();
   if(!$session || $session->assigned_user_id!=$user || $session->revision!=$revision) $this->fail('La asignación o el avance cambiaron. Actualizá la pantalla.');
   $line=$this->lines($orderId)->firstWhere('id',$allocation);
   if(!$line) $this->fail('La reserva cambió o ya no existe.');
   $dest=\App\Modules\Warehouse\Models\Location::whereKey($destination)->where('warehouse_id',$order->warehouse_id)->where('type','shipping')->where('status','active')->first();
   if(!$dest || $dest->id==$line->location_id) $this->fail('Elegí otra ubicación de despacho activa del mismo depósito.');
   $units=(int)round((float)$quantity*100);
   if($units<=0 || $units>(int)round((float)($line->picked ?? 0)*100) || $units>(int)round((float)$line->reserved*100)) $this->fail('La cantidad a trasladar supera lo preparado o reservado.');
   if($line->expiry_date && $line->expiry_date<today()->toDateString()) $this->fail('No se puede trasladar un lote vencido para despacho.');
   $amount=number_format($units/100,2,'.','');
   $source=\App\Modules\Warehouse\Models\Stock::where('product_id',$line->product_id)->where('location_id',$line->location_id)->firstOrFail();
   $target=\App\Modules\Warehouse\Models\Stock::firstOrCreate(['product_id'=>$line->product_id,'location_id'=>$dest->id],['qty_on_hand'=>0,'qty_reserved'=>0]);
   $stocks=\App\Modules\Warehouse\Models\Stock::whereIn('id',[$source->id,$target->id])->orderBy('id')->lockForUpdate()->get()->keyBy('id');$source=$stocks[$source->id];$target=$stocks[$target->id];
   $balanceService=app(LotBalanceService::class);$balanceService->ensureReconciled($source);$balanceService->ensureReconciled($target);
   $srcBalance=DB::table('lot_balances')->where('id',$line->balance_id)->where('stock_id',$source->id)->lockForUpdate()->first();
   $srcAllocation=DB::table('lot_allocations')->where('id',$allocation)->where('sales_order_id',$orderId)->lockForUpdate()->first();
   $srcPick=DB::table('picking_lines')->where('allocation_id',$allocation)->lockForUpdate()->first();
   if(!$srcBalance || !$srcAllocation || !$srcPick || (float)$srcBalance->on_hand<(float)$amount || (float)$srcBalance->reserved<(float)$amount || (float)$srcAllocation->reserved<(float)$amount || (float)$srcPick->picked<(float)$amount) $this->fail('El stock preparado cambió. Actualizá la pantalla.');
   $q=DB::table('lot_balances')->where('stock_id',$target->id);$srcBalance->lot_id===null?$q->whereNull('lot_id'):$q->where('lot_id',$srcBalance->lot_id);$destBalance=$q->lockForUpdate()->first();
   if(!$destBalance){$id=DB::table('lot_balances')->insertGetId(['stock_id'=>$target->id,'lot_id'=>$srcBalance->lot_id,'on_hand'=>0,'reserved'=>0,'created_at'=>now(),'updated_at'=>now()]);$destBalance=DB::table('lot_balances')->where('id',$id)->first();}
   $destAlloc=DB::table('lot_allocations')->where('sales_order_id',$orderId)->where('balance_id',$destBalance->id)->lockForUpdate()->first();
   if(!$destAlloc){$id=DB::table('lot_allocations')->insertGetId(['sales_order_id'=>$orderId,'balance_id'=>$destBalance->id,'reserved'=>0,'created_at'=>now(),'updated_at'=>now()]);$destAlloc=DB::table('lot_allocations')->where('id',$id)->first();}
   $destPick=DB::table('picking_lines')->where('allocation_id',$destAlloc->id)->lockForUpdate()->first();
   if(!$destPick){$id=DB::table('picking_lines')->insertGetId(['picking_session_id'=>$session->id,'allocation_id'=>$destAlloc->id,'picked'=>0,'updated_by'=>$user,'created_at'=>now(),'updated_at'=>now()]);$destPick=DB::table('picking_lines')->where('id',$id)->first();}
   $source->decrement('qty_on_hand',$amount);$source->decrement('qty_reserved',$amount);$target->increment('qty_on_hand',$amount);$target->increment('qty_reserved',$amount);
   DB::table('lot_balances')->where('id',$srcBalance->id)->decrement('on_hand',$amount);DB::table('lot_balances')->where('id',$srcBalance->id)->decrement('reserved',$amount);
   DB::table('lot_balances')->where('id',$destBalance->id)->increment('on_hand',$amount);DB::table('lot_balances')->where('id',$destBalance->id)->increment('reserved',$amount);
   DB::table('lot_allocations')->where('id',$allocation)->decrement('reserved',$amount);DB::table('lot_allocations')->where('id',$destAlloc->id)->increment('reserved',$amount);
   DB::table('picking_lines')->where('id',$srcPick->id)->decrement('picked',$amount,['updated_by'=>$user,'updated_at'=>now()]);DB::table('picking_lines')->where('id',$destPick->id)->increment('picked',$amount,['updated_by'=>$user,'updated_at'=>now()]);
   $common=['product_id'=>$line->product_id,'quantity'=>$amount,'reference_type'=>SalesOrder::class,'reference_id'=>$orderId,'user_id'=>$user,'created_at'=>now(),'updated_at'=>now()];
   $transfer=DB::table('stock_movements')->insertGetId(['type'=>'TRANSFER','from_location_id'=>$source->location_id,'to_location_id'=>$dest->id,'notes'=>'Traslado de picking a despacho']+$common);
   DB::table('lot_movement_lines')->insert(['movement_id'=>$transfer,'balance_id'=>$srcBalance->id,'quantity'=>$amount,'created_at'=>now(),'updated_at'=>now()]);
   $release=DB::table('stock_movements')->insertGetId(['type'=>'RELEASE','from_location_id'=>$source->location_id,'notes'=>'Reserva trasladada a despacho']+$common);
   $reserve=DB::table('stock_movements')->insertGetId(['type'=>'RESERVATION','from_location_id'=>$dest->id,'notes'=>'Reserva trasladada desde ubicación de origen']+$common);
   foreach ([[$release,$srcBalance->id],[$reserve,$destBalance->id]] as [$move,$balance]) DB::table('lot_movement_lines')->insert(['movement_id'=>$move,'balance_id'=>$balance,'quantity'=>$amount,'created_at'=>now(),'updated_at'=>now()]);
   $this->event($session,$user,'stage_out',$allocation,$amount,'Destino '.$dest->code);$this->event($session,$user,'stage_in',$destAlloc->id,$amount,'Origen '.$line->location);
   DB::table('picking_sessions')->where('id',$session->id)->update(['revision'=>$session->revision+1,'updated_at'=>now()]);
  });return $this->state($orderId);
 }

}
