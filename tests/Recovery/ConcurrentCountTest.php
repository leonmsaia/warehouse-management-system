<?php
namespace Tests\Recovery;

use App\Modules\Warehouse\Models\Stock;
use App\Modules\Warehouse\Services\InventoryService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ConcurrentCountTest extends TestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();
        \Illuminate\Foundation\Testing\RefreshDatabaseState::$migrated = false;
    }


    public function test_two_simultaneous_counts_cannot_overwrite_each_other(): void
    {
        if (DB::connection()->getDatabaseName() !== 'wms_isolated_test') $this->markTestSkipped('isolated test database required');
        $this->artisan('migrate:fresh', ['--force' => true])->assertSuccessful();
        if (!function_exists('pcntl_fork')) $this->markTestSkipped('pcntl unavailable');
        $t=['created_at'=>now(),'updated_at'=>now()];
        $warehouse=DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Depósito']+$t);
        $location=DB::table('locations')->insertGetId(['code'=>'L','warehouse_id'=>$warehouse]+$t);
        $product=DB::table('products')->insertGetId(['sku'=>'P','name'=>'Producto']+$t);
        $id=DB::table('stocks')->insertGetId(['product_id'=>$product,'location_id'=>$location,'qty_on_hand'=>'2.00','qty_reserved'=>'0.00']+$t);
        DB::table('lot_balances')->insert(['stock_id'=>$id,'lot_id'=>null,'on_hand'=>'2.00','reserved'=>'0.00']+$t);
        DB::disconnect();
        $children=[];
        foreach ([1.0, 0.5] as $counted) {
            $pair=stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, STREAM_IPPROTO_IP);
            $pid=pcntl_fork();
            if ($pid === 0) {
                fclose($pair[0]); fread($pair[1], 1); fclose($pair[1]); DB::purge();
                try { app(InventoryService::class)->countStock(Stock::findOrFail($id),2.0,0.0,$counted,'Conteo simultáneo'); exit(0); }
                catch (\RuntimeException $e) { exit(str_contains($e->getMessage(),'cambió') ? 10 : 20); }
                catch (\Throwable $e) { exit(21); }
            }
            if ($pid < 0) throw new \RuntimeException('Fork failed');
            fclose($pair[1]); $children[]=[$pid,$pair[0]];
        }
        foreach ($children as [$pid,$socket]) { fwrite($socket,'x'); fclose($socket); }
        $codes=[]; foreach ($children as [$pid,$socket]) { pcntl_waitpid($pid,$status); $codes[]=pcntl_wexitstatus($status); }
        DB::purge(); sort($codes); $this->assertSame([0,10],$codes);
        $this->assertSame(1,DB::table('stock_counts')->count());
        $this->assertSame(1,DB::table('stock_movements')->count());
    }
}
