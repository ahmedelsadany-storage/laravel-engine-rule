<?php

namespace Storageitsolutions\LaravelRuleEngine\Tests;

use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\ShippingAwb;
use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\UiActions;
use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\UiCallbacks;

class TriggerSchemaMetaTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('rule-engine.api_middleware', ['api']);
        $app['config']->set('rule-engine.ui.models', [
            'shipping_awbs' => ShippingAwb::class,
        ]);
        $app['config']->set('rule-engine.ui.actions_class', UiActions::class);
        $app['config']->set('rule-engine.ui.callbacks_class', UiCallbacks::class);

        // limit created trigger to certain ops/actions
        $app['config']->set('rule-engine.trigger_limits', [
            ShippingAwb::class.'@created' => [
                'operand_types' => ['field','literal'],
                'operators' => ['==','in'],
                'action_names' => ['cashback'],
            ],
        ]);
    }

    public function test_triggers_endpoint_lists_model_events(): void
    {
        $res = $this->getJson('/rule-engine/meta/triggers');
        $res->assertStatus(200);
        $res->assertJsonFragment(['event' => 'created']);
        $res->assertJsonFragment(['model_key' => 'shipping_awbs']);
    }

    public function test_trigger_schema_merges_and_filters(): void
    {
        $res = $this->getJson('/rule-engine/meta/trigger-schema?model_key=shipping_awbs&event=created');
        $res->assertStatus(200);

        // allowed operand types
        $res->assertJsonFragment(['operand_types' => ['field','literal']]);

        // operators filtered to == and in
        $res->assertJsonMissing(['label' => 'Greater than']); // '>' should be filtered out
        $res->assertJsonFragment(['label' => 'Equals']);
        $res->assertJsonFragment(['label' => 'In']);

        // actions filtered to cashback only
        $json = $res->json();
        $names = array_map(fn($a) => $a['name'], $json['actions']);
        $this->assertSame(['cashback'], $names);
    }
}
