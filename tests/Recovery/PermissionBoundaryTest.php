<?php
namespace Tests\Recovery;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
class PermissionBoundaryTest extends TestCase
{
    use RefreshDatabase;
    public function test_catalog_edit_requires_the_seeded_edit_permission(): void
    {
        $this->seed(RolePermissionSeeder::class);$manager=User::factory()->create();$manager->assignRole('manager');$operator=User::factory()->create();$operator->assignRole('operator');
        $brand=DB::table('product_brands')->insertGetId(['name'=>'Marca','slug'=>'marca']);$tag=DB::table('product_tags')->insertGetId(['name'=>'Etiqueta','slug'=>'etiqueta']);$attr=DB::table('product_attributes')->insertGetId(['name'=>'Color','slug'=>'color']);
        foreach (['/brands/'.$brand.'/edit','/tags/'.$tag.'/edit','/attributes/'.$attr.'/edit'] as $uri) {$this->actingAs($operator)->get($uri)->assertForbidden();$this->actingAs($manager)->get($uri)->assertOk();}
        $this->actingAs($operator)->put('/brands/'.$brand,['name'=>'Otra'])->assertForbidden();
        $this->actingAs($manager)->put('/brands/'.$brand,['name'=>'Otra'])->assertRedirect();$this->assertDatabaseHas('product_brands',['id'=>$brand,'name'=>'Otra']);
    }
    public function test_dispatch_requires_ship_permission_not_just_edit_order(): void
    {
        $this->seed(RolePermissionSeeder::class);$u=User::factory()->create();$u->givePermissionTo('edit sales orders');$t=['created_at'=>now(),'updated_at'=>now()];$w=DB::table('warehouses')->insertGetId(['code'=>'W','name'=>'Depósito']+$t);$c=DB::table('customers')->insertGetId(['code'=>'C','name'=>'Cliente']+$t);$order=DB::table('sales_orders')->insertGetId(['order_number'=>'SO','customer_id'=>$c,'warehouse_id'=>$w,'status'=>'CONFIRMED']+$t);
        $this->actingAs($u)->post(route('sales.orders.complete',$order),[])->assertForbidden();$this->assertDatabaseCount('shipments',0);
    }
    public function test_closing_other_sessions_rehashes_password_and_preserves_current_session(): void
    {
        $u=User::factory()->create(); $old=$u->getAuthPassword();
        $this->actingAs($u)->post(route('security.logout-other-devices'),['password'=>'wrong'])->assertSessionHasErrors('password');
        $this->assertSame($old, $u->fresh()->getAuthPassword());
        $this->post(route('security.logout-other-devices'),['password'=>'password'])->assertSessionHas('success');
        $this->assertNotSame($old, $u->fresh()->getAuthPassword());
        $this->get(route('security.index'))->assertOk();
    }
}
