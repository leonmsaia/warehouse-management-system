<?php
namespace Tests\Recovery;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class ApiV1Test extends TestCase
{
    use RefreshDatabase;
    private function credentials(array $abilities): array { $this->seed(RolePermissionSeeder::class);$u=User::factory()->create();$u->assignRole('admin');return [$u,$u->createToken('test',$abilities,now()->addDay())->plainTextToken]; }
    private function send(string $token,string $method,string $uri,array $body=[],?string $key=null) { app('auth')->forgetGuards(); $this->flushHeaders(); return $this->withHeaders(['Authorization'=>'Bearer '.$token,'Idempotency-Key'=>$key??'request-'.bin2hex(random_bytes(8))])->json($method,'/api/v1'.$uri,$body); }
    public function test_authentication_abilities_expiry_and_idempotent_movement(): void {
        [$u,$token]=$this->credentials(['view stock','adjust stock']);$t=['created_at'=>now(),'updated_at'=>now()];$w=DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Warehouse']+$t);$l=DB::table('locations')->insertGetId(['code'=>'L','warehouse_id'=>$w]+$t);$p=DB::table('products')->insertGetId(['sku'=>'P','name'=>'Product']+$t);
        $this->getJson('/api/v1/stock')->assertUnauthorized();$this->send($token,'GET','/products')->assertForbidden();$this->send($token,'GET','/stock')->assertOk();
        $payload=['type'=>'ADJUSTMENT_IN','product_id'=>$p,'location_id'=>$l,'quantity'=>'1.25','reason'=>'Conteo inicial'];
        $this->send($token,'POST','/stock/movements',$payload,'same-key-0001')->assertOk();
        $this->send($token,'POST','/stock/movements',$payload,'same-key-0001')->assertOk()->assertHeader('Idempotency-Replayed','true');
        $payload['quantity']='2.00';$this->send($token,'POST','/stock/movements',$payload,'same-key-0001')->assertStatus(409);
        $this->assertDatabaseCount('stock_movements',1);$this->assertDatabaseHas('stocks',['product_id'=>$p,'qty_on_hand'=>'1.25']);
        $expired=$u->createToken('expired',['view stock'],now()->subDay())->plainTextToken;$this->send($expired,'GET','/stock')->assertUnauthorized();
        app('auth')->forgetGuards();$this->flushHeaders();$this->withToken($token)->postJson('/api/v1/stock/movements',$payload)->assertStatus(400);
    }
    public function test_inbound_to_partial_dispatch_via_api(): void {
        [$u,$token]=$this->credentials(['view stock','view purchase orders','create purchase orders','confirm purchase orders','create receipts','view receipts','receive receipts','view sales orders','create sales orders','confirm sales orders','ship shipments','view shipments']);
        $t=['created_at'=>now(),'updated_at'=>now()];$w=DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Warehouse']+$t);$l=DB::table('locations')->insertGetId(['code'=>'L','warehouse_id'=>$w]+$t);$p=DB::table('products')->insertGetId(['sku'=>'P','name'=>'Product']+$t);$s=DB::table('suppliers')->insertGetId(['code'=>'S','name'=>'Supplier']+$t);$c=DB::table('customers')->insertGetId(['code'=>'C','name'=>'Customer']+$t);
        $in=$this->send($token,'POST','/inbound-orders',['supplier_id'=>$s,'warehouse_id'=>$w,'expected_date'=>now()->toDateString(),'items'=>[['product_id'=>$p,'location_id'=>$l,'quantity'=>'2.50']]])->assertCreated()->json('data.id');
        $this->send($token,'POST',"/inbound-orders/$in/confirm")->assertOk();$receipt=$this->send($token,'POST',"/inbound-orders/$in/receipts")->assertCreated()->json('data');$item=$receipt['items'][0]['id'];
        $this->send($token,'POST',"/receipts/{$receipt['id']}/receive",['quantities'=>[$item=>'2.50'],'expiry_dates'=>[$item=>now()->addDays(20)->toDateString()]])->assertOk();
        $order=$this->send($token,'POST','/outbound-orders',['customer_id'=>$c,'warehouse_id'=>$w,'requested_ship_date'=>now()->toDateString(),'items'=>[['product_id'=>$p,'quantity'=>'2.50']]])->assertCreated()->json('data');
        $this->send($token,'POST',"/outbound-orders/{$order['id']}/confirm")->assertOk();$line=$order['items'][0]['id'];
        $pick=$this->send($token,'POST',"/outbound-orders/{$order['id']}/picking/claim")->assertOk()->json();
        $allocation=$pick['lines'][0];
        $this->send($token,'POST',"/outbound-orders/{$order['id']}/picking/line",['revision'=>$pick['session']['revision'],'allocation_id'=>$allocation['id'],'location'=>$allocation['location'],'product'=>$allocation['sku'],'lot'=>$allocation['lot_number'],'quantity'=>'2.50'])->assertOk();
        $this->send($token,'POST',"/outbound-orders/{$order['id']}/dispatch",['quantities'=>[$line=>'1.00'],'expected_shipped'=>[$line=>'0.00']])->assertOk()->assertJsonPath('data.status','PARTIALLY_SHIPPED');
        $this->send($token,'POST',"/outbound-orders/{$order['id']}/dispatch",['quantities'=>[$line=>'1.50'],'expected_shipped'=>[$line=>'1.00']])->assertOk()->assertJsonPath('data.status','SHIPPED');
        $this->send($token,'GET','/shipments')->assertOk()->assertJsonCount(2,'data');$this->assertDatabaseHas('stocks',['product_id'=>$p,'qty_on_hand'=>'0.00','qty_reserved'=>'0.00']);
    }
    public function test_catalog_crud_attribute_links_and_permission_changes(): void {
        [$u,$token]=$this->credentials(['view products','create products','edit products','delete products']);
        $product=$this->send($token,'POST','/products',['sku'=>'P1','name'=>'Producto','unit_of_measure'=>'UN'])->assertCreated()->json('data.id');
        $attribute=$this->send($token,'POST','/attributes',['name'=>'Tamaño'])->assertCreated()->json('data.id');
        $value=$this->send($token,'POST',"/attributes/$attribute/values",['value'=>'Grande'])->assertCreated()->json('data.id');
        $this->send($token,'PUT',"/products/$product/attributes",['attributes'=>[['attribute_id'=>$attribute,'value_id'=>$value]]])->assertOk();
        $this->assertDatabaseHas('product_attribute_pivot',['product_id'=>$product,'attribute_id'=>$attribute,'attribute_value_id'=>$value]);
        $this->send($token,'PATCH',"/products/$product",['name'=>'Actualizado'])->assertOk()->assertJsonPath('data.name','Actualizado');
        $this->send($token,'GET',"/products/$product")->assertOk()->assertJsonPath('data.sku','P1');
        $request=['name'=>'Etiqueta'];$this->send($token,'POST','/tags',$request,'role-change-1')->assertCreated();
        $u->removeRole('admin');
        $this->send($token,'POST','/tags',$request,'role-change-1')->assertStatus(409);
        $this->send($token,'GET','/products')->assertForbidden();
    }
}
