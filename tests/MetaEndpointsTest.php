<?php

namespace Storageitsolutions\LaravelRuleEngine\Tests;

use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\ShippingAwb;
use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\UiActions;
use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\UiCallbacks;

class MetaEndpointsTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('rule-engine.api_middleware', ['api']); // no auth in tests

        $app['config']->set('rule-engine.ui.models', [
            'shipping_awbs' => ShippingAwb::class,
        ]);

        $app['config']->set('rule-engine.ui.actions_class', UiActions::class);
        $app['config']->set('rule-engine.ui.callbacks_class', UiCallbacks::class);
    }

    public function test_models_endpoint_returns_allowlisted_models(): void
    {
        $res = $this->getJson('/rule-engine/meta/models');
        $res->assertStatus(200);
        $res->assertJsonFragment(['key' => 'shipping_awbs']);
    }

    public function test_fields_endpoint_returns_columns(): void
    {
        $res = $this->getJson('/rule-engine/meta/models/shipping_awbs/fields');
        $res->assertStatus(200);
        $res->assertJsonFragment(['name' => 'shipper_city']);
    }

    public function test_operators_endpoint(): void
    {
        $res = $this->getJson('/rule-engine/meta/operators');
        $res->assertStatus(200);
        $res->assertJsonFragment(['label' => 'Equals']);
    }

    public function test_actions_and_callbacks_endpoints(): void
    {
        $a = $this->getJson('/rule-engine/meta/actions');
        $a->assertStatus(200)->assertJsonFragment(['name' => 'cashback']);

        $c = $this->getJson('/rule-engine/meta/callbacks');
        $c->assertStatus(200)->assertJsonFragment(['name' => 'vip_cities']);
    }
}
