<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        parent::actingAs($user, $guard);
        $this->withSession(['password_hash_web' => $this->app['auth']->guard('web')->hashPasswordForCookie($user->getAuthPassword())]);
        return $this;
    }

    protected function preparePicking(int $orderId): void
    {
        $userId = auth()->id() ?? \App\Models\User::factory()->create()->id;
        $service = app(\App\Modules\Warehouse\Services\PickingService::class);
        $state = $service->claim($orderId, $userId);
        foreach ($state['lines'] as $line) {
            $state = $service->update($orderId, $userId, $state['session']->revision, $line->id, $line->location, $line->sku, $line->lot_number, $line->reserved, null);
        }
    }

    public function createApplication()
    {
        // Refuse to bootstrap Laravel unless the dedicated test connection is selected.
        if (getenv('APP_ENV') !== 'testing' || getenv('DB_CONNECTION') !== 'mysql'
            || getenv('DB_HOST') !== '127.0.0.1' || getenv('DB_PORT') !== '3306'
            || getenv('DB_DATABASE') !== 'wms_isolated_test' || getenv('DB_USERNAME') !== 'wms_test') {
            throw new RuntimeException('Tests require the isolated WMS test database. Use docker compose -f docker/testing/compose.yaml run --rm tests.');
        }

        return parent::createApplication();
    }
}
