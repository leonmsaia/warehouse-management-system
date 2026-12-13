<?php
namespace Tests\Recovery;
use App\Models\User;
use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Purchases\Services\ReceiptService;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\SalesOrderService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class NewWarehouseFeaturesTest extends TestCase {
 use RefreshDatabase;
 private function admin(): void { $this->seed(RolePermissionSeeder::class);$u=User::factory()->create();$u->assignRole('admin');$this->actingAs($u); }
 public function test_import_preview_validation_confirmation_and_permissions(): void {
  $this->admin();
  $this->get('/products/import')->assertOk()->assertSee('Importar productos');
  $file=UploadedFile::fake()->createWithContent('products.csv',"sku;name;barcode;unit_of_measure;min_stock\nP1;Producto;123;unidad;2\nP2;Otro;;kg;0\n");
  $this->post('/products/import/preview',['file'=>$file])->assertOk()->assertSee('2 productos válidos');
  $this->assertDatabaseMissing('products',['sku'=>'P1']);
  $this->post('/products/import/confirm')->assertSessionHas('success');
  $this->assertDatabaseHas('products',['sku'=>'P1','barcode'=>'123','track_inventory'=>1]);
  $this->assertDatabaseHas('products',['sku'=>'P2','barcode'=>null]);
  $this->post('/products/import/confirm')->assertSessionHasErrors();
  $file=UploadedFile::fake()->createWithContent('products.csv',"sku;name;barcode;unit_of_measure;min_stock\nP3;A;;unidad;0\nP3;B;;unidad;0\n");
  $this->post('/products/import/preview',['file'=>$file])->assertOk()->assertSee('duplicado');
  $this->post('/products/import/confirm')->assertSessionHasErrors();
  $this->assertDatabaseMissing('products',['sku'=>'P3']);
  $this->actingAs(User::factory()->create())->get('/products/import')->assertForbidden();
 }
 public function test_picking_checks_current_allocations_and_does_not_dispatch(): void {
  $this->admin();$t=['created_at'=>now(),'updated_at'=>now()];
  $supplier=DB::table('suppliers')->insertGetId(['code'=>'S','name'=>'Supplier']+$t);$customer=DB::table('customers')->insertGetId(['code'=>'C','name'=>'Customer']+$t);$w=DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Warehouse']+$t);$loc=DB::table('locations')->insertGetId(['code'=>'L','warehouse_id'=>$w]+$t);$p=DB::table('products')->insertGetId(['sku'=>'P','barcode'=>'123','name'=>'Product']+$t);
  $po=DB::table('purchase_orders')->insertGetId(['po_number'=>'PO','supplier_id'=>$supplier,'warehouse_id'=>$w,'status'=>'CONFIRMED']+$t);DB::table('purchase_order_items')->insert(['purchase_order_id'=>$po,'product_id'=>$p,'location_id'=>$loc,'quantity'=>'2.50']+$t);$r=app(ReceiptService::class);$receipt=$r->createFromPurchaseOrder(PurchaseOrder::findOrFail($po));$r->receive($receipt);
  $so=DB::table('sales_orders')->insertGetId(['order_number'=>'SO','customer_id'=>$customer,'warehouse_id'=>$w,'status'=>'DRAFT','requested_ship_date'=>now()->toDateString()]+$t);DB::table('sales_order_items')->insert(['order_id'=>$so,'product_id'=>$p,'quantity'=>'2.50']+$t);app(SalesOrderService::class)->confirm(SalesOrder::findOrFail($so));
  $this->get("/sales/orders/$so/picking")->assertOk()->assertSee('Preparación de SO');$a=DB::table('lot_allocations')->where('sales_order_id',$so)->first();$lot=DB::table('lot_balances')->join('lots','lots.id','=','lot_balances.lot_id')->where('lot_balances.id',$a->balance_id)->value('lot_number');
  $this->post("/sales/orders/$so/picking/claim")->assertSessionHas('success');
  $revision=DB::table('picking_sessions')->where('sales_order_id',$so)->value('revision');
  $payload=['revision'=>$revision,'allocation_id'=>$a->id,'location'=>'L','product'=>'WRONG','lot'=>$lot,'quantity'=>'2.50'];
  $this->post("/sales/orders/$so/picking/line",$payload)->assertSessionHasErrors();
  $payload['product']='123';$this->post("/sales/orders/$so/picking/line",$payload)->assertSessionHas('success');
  DB::table('lots')->where('lot_number',$lot)->update(['expiry_date'=>now()->subDay()->toDateString()]);
  $payload['revision']++;$this->post("/sales/orders/$so/picking/line",$payload)->assertSessionHasErrors();
  $this->assertDatabaseCount('shipments',0);$this->assertDatabaseHas('stocks',['product_id'=>$p,'qty_reserved'=>'2.50']);
  $this->get("/products/$p/label")->assertOk()->assertSee('JsBarcode');$this->get("/locations/$loc/label")->assertOk()->assertSee('Ubicación');
  $this->actingAs(User::factory()->create())->get("/products/$p/label")->assertForbidden();
 }
}
