<?php
namespace Tests\Recovery;
use App\Models\User;
use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Purchases\Services\ReceiptService;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\SalesOrderService;
use App\Modules\Warehouse\Services\PickingService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;
class ScanAndStagingTest extends TestCase {
 use RefreshDatabase;
 public function test_scan_stage_partial_dispatch_and_cancel_keep_balances_and_reservations():void {
  $this->seed(RolePermissionSeeder::class);$u=User::factory()->create();$u->assignRole('admin');$this->actingAs($u);$t=['created_at'=>now(),'updated_at'=>now()];
  $supplier=DB::table('suppliers')->insertGetId(['code'=>'S','name'=>'Proveedor']+$t);$customer=DB::table('customers')->insertGetId(['code'=>'C','name'=>'Cliente']+$t);$w=DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Depósito']+$t);$loc=DB::table('locations')->insertGetId(['code'=>'A','warehouse_id'=>$w,'type'=>'storage']+$t);$dest=DB::table('locations')->insertGetId(['code'=>'OUT','warehouse_id'=>$w,'type'=>'shipping']+$t);$p=DB::table('products')->insertGetId(['sku'=>'P','barcode'=>'123','name'=>'Producto']+$t);
  $po=DB::table('purchase_orders')->insertGetId(['po_number'=>'PO','supplier_id'=>$supplier,'warehouse_id'=>$w,'status'=>'CONFIRMED']+$t);DB::table('purchase_order_items')->insert(['purchase_order_id'=>$po,'product_id'=>$p,'location_id'=>$loc,'quantity'=>'2.50']+$t);$rs=app(ReceiptService::class);$receipt=$rs->createFromPurchaseOrder(PurchaseOrder::findOrFail($po));$rs->receive($receipt);
  $order=DB::table('sales_orders')->insertGetId(['order_number'=>'SO','customer_id'=>$customer,'warehouse_id'=>$w,'status'=>'DRAFT','requested_ship_date'=>now()->toDateString()]+$t);$item=DB::table('sales_order_items')->insertGetId(['order_id'=>$order,'product_id'=>$p,'quantity'=>'2.50']+$t);$orders=app(SalesOrderService::class);$orders->confirm(SalesOrder::findOrFail($order));$s=app(PickingService::class);$state=$s->claim($order,$u->id);$line=$state['lines'][0];
  try{$s->scan($order,$u->id,$state['session']->revision,$line->id,'A','BAD',$line->lot_number);$this->fail('lectura inválida');}catch(ValidationException $e){$this->assertStringContainsString('no coinciden',$e->getMessage());}
  $payload=['revision'=>$state['session']->revision,'allocation_id'=>$line->id,'location'=>'A','product'=>'123','lot'=>$line->lot_number];
  $state=$this->postJson("/sales/orders/$order/picking/scan",$payload)->assertOk()->json();$this->assertEquals('1.00',$state['lines'][0]['picked']);
  $this->postJson("/sales/orders/$order/picking/scan",$payload)->assertStatus(422);
  $state=$s->state($order);$apiPayload=['revision'=>$state['session']->revision,'allocation_id'=>$line->id,'location'=>'A','product'=>'123','lot'=>$line->lot_number];$token=$u->createToken('scanner',['ship shipments'],now()->addDay())->plainTextToken;
  app('auth')->forgetGuards();$this->withHeaders(['Authorization'=>'Bearer '.$token,'Idempotency-Key'=>'scan-test-0001'])->postJson("/api/v1/outbound-orders/$order/picking/scan",$apiPayload)->assertOk();
  app('auth')->forgetGuards();$this->withHeaders(['Authorization'=>'Bearer '.$token,'Idempotency-Key'=>'scan-test-0001'])->postJson("/api/v1/outbound-orders/$order/picking/scan",$apiPayload)->assertOk()->assertHeader('Idempotency-Replayed','true');
  $this->flushHeaders();app('auth')->forgetGuards();$this->actingAs($u);$state=$s->state($order);$this->assertEquals('2.00',$state['lines'][0]->picked);
  try{$s->scan($order,$u->id,$state['session']->revision,$line->id,'A','123',$line->lot_number);$this->fail('exceso');}catch(ValidationException $e){$this->assertStringContainsString('supera',$e->getMessage());}
  try{$s->stage($order,$u->id,$state['session']->revision,$line->id,$loc,'1.50');$this->fail('origen como destino');}catch(ValidationException $e){$this->assertStringContainsString('ubicación de despacho',$e->getMessage());}
  $state=$s->stage($order,$u->id,$state['session']->revision,$line->id,$dest,'1.50');$staged=$state['lines']->firstWhere('location','OUT');$this->assertEquals('1.50',$staged->picked);$this->assertEquals($line->lot_number,$staged->lot_number);
  $this->assertDatabaseHas('stocks',['product_id'=>$p,'location_id'=>$loc,'qty_on_hand'=>'1.00','qty_reserved'=>'1.00']);$this->assertDatabaseHas('stocks',['product_id'=>$p,'location_id'=>$dest,'qty_on_hand'=>'1.50','qty_reserved'=>'1.50']);
  $orders->complete(SalesOrder::findOrFail($order),[$item=>'1.00']);$this->assertDatabaseHas('shipment_items',['location_id'=>$dest,'picking_balance_id'=>$staged->balance_id,'quantity'=>'1.00']);
  $this->assertDatabaseHas('stocks',['product_id'=>$p,'location_id'=>$dest,'qty_on_hand'=>'0.50','qty_reserved'=>'0.50']);
  $orders->cancel(SalesOrder::findOrFail($order));$this->assertDatabaseHas('stocks',['product_id'=>$p,'location_id'=>$dest,'qty_on_hand'=>'0.50','qty_reserved'=>'0.00']);$this->assertDatabaseHas('stocks',['product_id'=>$p,'location_id'=>$loc,'qty_on_hand'=>'1.00','qty_reserved'=>'0.00']);
  foreach(DB::table('stocks')->where('product_id',$p)->get() as $stock) app(\App\Modules\Warehouse\Services\LotBalanceService::class)->ensureReconciled(\App\Modules\Warehouse\Models\Stock::findOrFail($stock->id));
  $this->assertDatabaseHas('picking_events',['action'=>'stage_out','quantity'=>'1.50']);$this->assertDatabaseHas('stock_movements',['type'=>'TRANSFER','from_location_id'=>$loc,'to_location_id'=>$dest,'quantity'=>'1.50']);
 }
}
