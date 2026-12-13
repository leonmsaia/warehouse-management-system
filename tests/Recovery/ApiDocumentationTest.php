<?php
namespace Tests\Recovery;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class ApiDocumentationTest extends TestCase
{
    use RefreshDatabase;
    public function test_authenticated_page_lists_registered_endpoints_and_examples(): void
    {
        $this->get('/documentation/api')->assertRedirect('/login');
        $user=User::factory()->create();
        $this->actingAs($user)->get('/documentation/api')->assertOk()
            ->assertSee('Documentación API')->assertSee('/api/v1/stock/movements')
            ->assertSee('/api/v1/outbound-orders/{order}/picking/line')->assertSee('/api/v1/outbound-orders/{order}/dispatch')->assertSee('Idempotency-Key')
            ->assertSee('Authorization: Bearer')->assertSee('Buscar por método o ruta');
        $this->get('/dashboard')->assertOk()->assertSee('Documentación API');
    }
}
