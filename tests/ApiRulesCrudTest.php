<?php

namespace Storageitsolutions\LaravelRuleEngine\Tests;

use Storageitsolutions\LaravelRuleEngine\Builders\ActionBuilder as A;
use Storageitsolutions\LaravelRuleEngine\Builders\ConditionBuilder as C;
use Storageitsolutions\LaravelRuleEngine\Facades\RuleEngine;
use Storageitsolutions\LaravelRuleEngine\Models\Rule;
use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\TestCallbacks;

class ApiRulesCrudTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        // Disable auth in tests
        $app['config']->set('rule-engine.api_middleware', ['api']);
    }

    public function test_create_rule_via_api(): void
    {
        RuleEngine::useCallbacks(new TestCallbacks());

        $payload = [
            'name' => 'API create',
            'model' => 'Vendor\\RuleEngine\\Tests\\Fixtures\\ShippingAwb',
            'event' => 'created',
            'priority' => 5,
            'stop_on_match' => true,
            'is_active' => true,
            'conditions' => C::cmp(C::field('after.shipping_company'), '==', C::literal('smsa')),
            'actions' => [
                A::callback('cashback_action', ['amount' => 10, 'currency' => 'SAR']),
            ],
        ];

        $res = $this->postJson('/rule-engine/rules', $payload);
        $res->assertStatus(201);
        $this->assertSame(1, Rule::query()->count());
    }

    public function test_update_rule_via_api_patch(): void
    {
        RuleEngine::useCallbacks(new TestCallbacks());

        $rule = Rule::query()->create([
            'name' => 'Old',
            'model' => 'Vendor\\RuleEngine\\Tests\\Fixtures\\ShippingAwb',
            'event' => 'created',
            'priority' => 100,
            'stop_on_match' => false,
            'is_active' => true,
            'conditions' => C::cmp(C::field('after.shipping_company'), '==', C::literal('smsa')),
            'actions' => [A::callback('cashback_action', ['amount' => 10])],
        ]);

        $res = $this->patchJson('/rule-engine/rules/'.$rule->id, [
            'name' => 'New Name',
            'priority' => 1,
        ]);

        $res->assertStatus(200);
        $this->assertSame('New Name', $rule->refresh()->name);
        $this->assertSame(1, $rule->refresh()->priority);
    }
}
