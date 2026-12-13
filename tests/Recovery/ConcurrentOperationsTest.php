<?php
namespace Tests\Recovery;
use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Purchases\Models\Receipt;
use App\Modules\Purchases\Services\ReceiptService;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Services\SalesOrderService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class ConcurrentOperationsTest extends TestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();
        \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated = false;
    }

    private function prepareDb(): void {
        if (DB::connection()->getDatabaseName() !== 'wms_isolated_test' || !function_exists('pcntl_fork')) $this->markTestSkipped('isolated database and pcntl required');
        $this->artisan('migrate:fresh',['--force'=>true])->assertSuccessful();
    }
    private function parallel(array $callbacks): array {
        DB::disconnect(); $children=[];
        foreach ($callbacks as $callback) {
            $pair=stream_socket_pair(STREAM_PF_UNIX,STREAM_SOCK_STREAM,STREAM_IPPROTO_IP); $pid=pcntl_fork();
            if ($pid===0) { fclose($pair[0]); fread($pair[1],1); fclose($pair[1]); DB::purge(); try {$callback(); exit(0);} catch (\RuntimeException $e) {exit(10);} catch (\Throwable $e) {exit(20);} }
            if ($pid<0) throw new \RuntimeException('fork failed'); fclose($pair[1]); $children[]=[$pid,$pair[0]];
        }
        foreach ($children as [$pid,$socket]) {fwrite($socket,'x');fclose($socket);} $codes=[];
        foreach ($children as [$pid,$socket]) {pcntl_waitpid($pid,$status);$codes[]=pcntl_wexitstatus($status);} DB::purge();sort($codes);return $codes;
    }
    public function test_competing_orders_do_not_reserve_same_stock(): void {
        $this->prepareDb();$t=['created_at'=>now(),'updated_at'=>now()];
        $warehouse=DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Warehouse']+$t);$location=DB::table('locations')->insertGetId(['code'=>'L','warehouse_id'=>$warehouse]+$t);
        $product=DB::table('products')->insertGetId(['sku'=>'P','name'=>'Product']+$t);$customer=DB::table('customers')->insertGetId(['code'=>'C','name'=>'Customer']+$t);
        $stock=DB::table('stocks')->insertGetId(['product_id'=>$product,'location_id'=>$location,'qty_on_hand'=>1,'qty_reserved'=>0]+$t);DB::table('lot_balances')->insert(['stock_id'=>$stock,'lot_id'=>null,'on_hand'=>1,'reserved'=>0]+$t);
        $ids=[];foreach (['A','B'] as $n) {$id=DB::table('sales_orders')->insertGetId(['order_number'=>$n,'customer_id'=>$customer,'warehouse_id'=>$warehouse,'status'=>'DRAFT']+$t); DB::table('sales_order_items')->insert(['order_id'=>$id,'product_id'=>$product,'quantity'=>1]+$t);$ids[]=$id;}
        $codes=$this->parallel(array_map(fn($id)=>fn()=>app(SalesOrderService::class)->confirm(SalesOrder::findOrFail($id)),$ids));
        $this->assertSame([0,10],$codes);$this->assertDatabaseHas('stocks',['id'=>$stock,'qty_on_hand'=>'1.00','qty_reserved'=>'1.00']);$this->assertSame(1,DB::table('sales_orders')->where('status','CONFIRMED')->count());
    }
    public function test_simultaneous_receipts_create_distinct_lot_numbers(): void {
        $this->prepareDb();$t=['created_at'=>now(),'updated_at'=>now()];
        $warehouse=DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Warehouse']+$t);$location=DB::table('locations')->insertGetId(['code'=>'L','warehouse_id'=>$warehouse]+$t);$supplier=DB::table('suppliers')->insertGetId(['code'=>'S','name'=>'Supplier']+$t);
        $ids=[];foreach (['A','B'] as $n) {$product=DB::table('products')->insertGetId(['sku'=>$n,'name'=>'Product']+$t);$po=DB::table('purchase_orders')->insertGetId(['po_number'=>$n,'supplier_id'=>$supplier,'warehouse_id'=>$warehouse,'status'=>'CONFIRMED']+$t);DB::table('purchase_order_items')->insert(['purchase_order_id'=>$po,'product_id'=>$product,'location_id'=>$location,'quantity'=>1]+$t);$ids[]=app(ReceiptService::class)->createFromPurchaseOrder(PurchaseOrder::findOrFail($po))->id;}
        $codes=$this->parallel(array_map(fn($id)=>fn()=>app(ReceiptService::class)->receive(Receipt::findOrFail($id)),$ids));
        $this->assertSame([0,0],$codes);$this->assertSame(2,DB::table('lots')->count());$this->assertCount(2,DB::table('lots')->distinct()->pluck('lot_number'));
    }
    public function test_concurrent_api_retries_create_a_single_movement(): void {
        $this->prepareDb();$this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $user=\App\Models\User::factory()->create();$user->assignRole('admin');$token=$user->createToken('integration',['adjust stock'],now()->addDay())->plainTextToken;
        $t=['created_at'=>now(),'updated_at'=>now()];$warehouse=DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Warehouse']+$t);$location=DB::table('locations')->insertGetId(['code'=>'L','warehouse_id'=>$warehouse]+$t);$product=DB::table('products')->insertGetId(['sku'=>'P','name'=>'Product']+$t);
        $callback=function()use($token,$location,$product){
            app('auth')->forgetGuards();$body=json_encode(['type'=>'ADJUSTMENT_IN','product_id'=>$product,'location_id'=>$location,'quantity'=>'1.25','reason'=>'Conteo']);
            $request=\Illuminate\Http\Request::create('/api/v1/stock/movements','POST',[],[],[],['CONTENT_TYPE'=>'application/json','HTTP_ACCEPT'=>'application/json','HTTP_AUTHORIZATION'=>'Bearer '.$token,'HTTP_IDEMPOTENCY_KEY'=>'concurrent-test-key'],$body);
            $response=app(\Illuminate\Contracts\Http\Kernel::class)->handle($request);if($response->getStatusCode()!==200)throw new \LogicException('unexpected HTTP status '.$response->getStatusCode());
        };
        $this->assertSame([0,0],$this->parallel([$callback,$callback]));
        $this->assertDatabaseCount('stock_movements',1);$this->assertDatabaseHas('stocks',['product_id'=>$product,'qty_on_hand'=>'1.25']);
    }
}
