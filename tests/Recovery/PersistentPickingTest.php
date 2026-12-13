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
use Tests\TestCase;
class PersistentPickingTest extends TestCase {
 use RefreshDatabase;
 public function test_partial_picking_tracks_operator_and_dispatches_exact_lot():void {
  $this->seed(RolePermissionSeeder::class);$u=User::factory()->create();$u->assignRole('admin');$other=User::factory()->create();$other->assignRole('admin');$this->actingAs($u);$t=['created_at'=>now(),'updated_at'=>now()];
  $supplier=DB::table('suppliers')->insertGetId(['code'=>'S','name'=>'Proveedor']+$t);$customer=DB::table('customers')->insertGetId(['code'=>'C','name'=>'Cliente']+$t);$w=DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Depósito']+$t);$loc=DB::table('locations')->insertGetId(['code'=>'L','warehouse_id'=>$w]+$t);$p=DB::table('products')->insertGetId(['sku'=>'P','barcode'=>'123','name'=>'Producto']+$t);
  foreach([0,1] as $i){$po=DB::table('purchase_orders')->insertGetId(['po_number'=>'PO'.$i,'supplier_id'=>$supplier,'warehouse_id'=>$w,'status'=>'CONFIRMED']+$t);DB::table('purchase_order_items')->insert(['purchase_order_id'=>$po,'product_id'=>$p,'location_id'=>$loc,'quantity'=>'2.00']+$t);$rs=app(ReceiptService::class);$r=$rs->createFromPurchaseOrder(PurchaseOrder::findOrFail($po));$rs->receive($r);}
  $order=DB::table('sales_orders')->insertGetId(['order_number'=>'SO','customer_id'=>$customer,'warehouse_id'=>$w,'status'=>'DRAFT','requested_ship_date'=>now()->toDateString()]+$t);$item=DB::table('sales_order_items')->insertGetId(['order_id'=>$order,'product_id'=>$p,'quantity'=>'4.00']+$t);$orders=app(SalesOrderService::class);$orders->confirm(SalesOrder::findOrFail($order));$picking=app(PickingService::class);
  try{$orders->complete(SalesOrder::findOrFail($order),[$item=>'1.00']);$this->fail('despacho sin preparación');}catch(\RuntimeException $e){$this->assertStringContainsString('preparado',$e->getMessage());}
  $state=$picking->claim($order,$u->id);$this->assertEquals($u->id,$state['session']->assigned_user_id);
  try{$picking->claim($order,$other->id);$this->fail('dos operadores');}catch(\Illuminate\Validation\ValidationException $e){$this->assertStringContainsString('otro operador',$e->getMessage());}
  $line=$state['lines'][1];$state=$picking->update($order,$u->id,$state['session']->revision,$line->id,'L','123',$line->lot_number,'1.25','Faltan unidades');
  try{$picking->update($order,$u->id,1,$line->id,'L','123',$line->lot_number,'1.00',null);$this->fail('revisión vieja');}catch(\Illuminate\Validation\ValidationException $e){$this->assertStringContainsString('cambiaron',$e->getMessage());}
  $this->get("/sales/orders/$order/picking")->assertOk()->assertSee('1.25')->assertSee('Faltan unidades');
  $orders->complete(SalesOrder::findOrFail($order),[$item=>'0.75']);
  $this->assertDatabaseHas('lot_balances',['id'=>$line->balance_id,'reserved'=>'1.25','on_hand'=>'1.25']);$this->assertDatabaseHas('picking_lines',['allocation_id'=>$line->id,'picked'=>'0.50']);
  $this->assertDatabaseHas('shipment_items',['picking_balance_id'=>$line->balance_id,'quantity'=>'0.75']);
  $otherLine=$state['lines'][0];$this->assertDatabaseHas('lot_balances',['id'=>$otherLine->balance_id,'reserved'=>'2.00','on_hand'=>'2.00']);
  $state=$picking->state($order);$picking->release($order,$u->id,$state['session']->revision);$picking->claim($order,$other->id);$this->assertDatabaseCount('picking_events',5);
 }
}
