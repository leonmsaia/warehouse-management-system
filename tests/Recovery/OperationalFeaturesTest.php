<?php
namespace Tests\Recovery;
use App\Models\User;
use App\Modules\Warehouse\Models\Stock;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class OperationalFeaturesTest extends TestCase
{
    use RefreshDatabase;
    public function test_dashboard_filters_warehouse_and_hides_unauthorized_sections(): void
    {
        $this->seed(RolePermissionSeeder::class);$admin=User::factory()->create();$admin->assignRole('admin');$unprivileged=User::factory()->create();$t=['created_at'=>now(),'updated_at'=>now()];
        $w1=DB::table('warehouses')->insertGetId(['code'=>'W1','name'=>'Uno']+$t);$w2=DB::table('warehouses')->insertGetId(['code'=>'W2','name'=>'Dos']+$t);$c=DB::table('customers')->insertGetId(['code'=>'C','name'=>'Cliente']+$t);$s=DB::table('suppliers')->insertGetId(['code'=>'S','name'=>'Proveedor']+$t);
        foreach ([[$w1,'A'],[$w2,'B']] as [$w,$key]) {DB::table('sales_orders')->insert(['order_number'=>$key,'customer_id'=>$c,'warehouse_id'=>$w,'status'=>'CONFIRMED']+$t);DB::table('purchase_orders')->insert(['po_number'=>$key,'supplier_id'=>$s,'warehouse_id'=>$w,'status'=>'CONFIRMED','expected_date'=>now()->subDay()]+$t);}
        $resp=$this->actingAs($admin)->get('/dashboard?warehouse_id='.$w1)->assertOk()->assertSee('Salidas pendientes')->assertSee('Entradas demoradas');$this->assertSame(1,$resp->viewData('summary')['outbound']);$this->assertSame(1,$resp->viewData('summary')['overdue']);
        $this->actingAs($unprivileged)->get('/dashboard')->assertOk()->assertDontSee('Salidas pendientes')->assertDontSee('Stock bajo');
    }
    public function test_csv_exports_are_filtered_authorized_and_escape_spreadsheet_formulae(): void
    {
        $this->seed(RolePermissionSeeder::class);$admin=User::factory()->create();$admin->assignRole('admin');$unprivileged=User::factory()->create();$t=['created_at'=>now(),'updated_at'=>now()];$w1=DB::table('warehouses')->insertGetId(['code'=>'W1','name'=>'Uno']+$t);$w2=DB::table('warehouses')->insertGetId(['code'=>'W2','name'=>'Dos']+$t);$p=DB::table('products')->insertGetId(['sku'=>'=DANGER','name'=>'+Formula','min_stock'=>2]+$t);
        foreach ([[$w1,'L1'],[$w2,'L2']] as [$w,$code]) {$l=DB::table('locations')->insertGetId(['code'=>$code,'warehouse_id'=>$w]+$t);$id=DB::table('stocks')->insertGetId(['product_id'=>$p,'location_id'=>$l,'qty_on_hand'=>'1.00','qty_reserved'=>'0.00']+$t);DB::table('lot_balances')->insert(['stock_id'=>$id,'lot_id'=>null,'on_hand'=>'1.00','reserved'=>0]+$t);DB::table('stock_movements')->insert(['type'=>'ADJUSTMENT_IN','product_id'=>$p,'to_location_id'=>$l,'quantity'=>1,'notes'=>'=1+1']+$t);}
        $this->get('/stock/export')->assertRedirect('/login');$this->actingAs($unprivileged)->get('/stock/export')->assertForbidden();
        $response=$this->actingAs($admin)->get('/stock/export?warehouse_id='.$w1)->assertOk();$csv=$response->streamedContent();$this->assertStringContainsString("'=DANGER",$csv);$this->assertStringContainsString("'+Formula",$csv);$this->assertStringContainsString('L1',$csv);$this->assertStringNotContainsString('L2',$csv);
        $csv=$this->get('/stock/movements/export?warehouse_id='.$w1)->assertOk()->streamedContent();$this->assertStringContainsString("'=1+1",$csv);$this->assertStringContainsString('L1',$csv);$this->assertStringNotContainsString('L2',$csv);
    }
}
