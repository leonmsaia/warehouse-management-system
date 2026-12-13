<?php
namespace Tests\Recovery;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class AccessMatrixTest extends TestCase
{
    use RefreshDatabase;
    public function test_core_screens_by_seeded_role_and_guests(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin=User::factory()->create();$admin->assignRole('admin');$manager=User::factory()->create();$manager->assignRole('manager');$operator=User::factory()->create();$operator->assignRole('operator');
        $readOnly=User::factory()->create();
        $common=['/dashboard','/products','/tags','/brands','/attributes','/customers','/suppliers','/warehouses','/stock','/sales/orders','/purchases/orders','/purchases/lots','/sales/shipments','/purchases/receipts','/profile','/security'];
        foreach ($common as $url) foreach ([$admin,$manager,$operator] as $u) $this->actingAs($u)->get($url)->assertOk();
        foreach (['/products/create','/warehouses/create','/users','/settings'] as $url) $this->actingAs($admin)->get($url)->assertOk();
        foreach (['/users','/settings'] as $url) foreach ([$manager,$operator,$readOnly] as $u) $this->actingAs($u)->get($url)->assertForbidden();
        foreach (['/products/create','/warehouses/create'] as $url) $this->actingAs($operator)->get($url)->assertForbidden();
        $this->actingAs($operator)->get('/stock/movements/create')->assertOk();
    }
    public function test_guests_and_unprivileged_users_cannot_change_stock_or_orders(): void
    {
        $this->seed(RolePermissionSeeder::class);$u=User::factory()->create();$t=['created_at'=>now(),'updated_at'=>now()];
        $w=DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Depósito']+$t);$l=DB::table('locations')->insertGetId(['code'=>'L','warehouse_id'=>$w]+$t);$p=DB::table('products')->insertGetId(['sku'=>'P','name'=>'Producto']+$t);$c=DB::table('customers')->insertGetId(['code'=>'C','name'=>'Cliente']+$t);
        $o=DB::table('sales_orders')->insertGetId(['order_number'=>'SO','customer_id'=>$c,'warehouse_id'=>$w,'status'=>'DRAFT']+$t);
        $payload=['type'=>'ADJUSTMENT_IN','product_id'=>$p,'location_id'=>$l,'quantity'=>'1','reason'=>'Conteo'];
        $this->post('/stock/movements',$payload)->assertRedirect('/login');$this->actingAs($u)->post('/stock/movements',$payload)->assertForbidden();
        $this->post('/sales/orders/'.$o.'/confirm')->assertForbidden();$this->post('/sales/orders/'.$o.'/complete')->assertForbidden();
        $this->assertDatabaseCount('stock_movements',0);$this->assertDatabaseCount('shipments',0);
    }
}
