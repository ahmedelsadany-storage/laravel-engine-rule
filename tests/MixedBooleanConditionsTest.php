<?php

namespace Storageitsolutions\LaravelRuleEngine\Tests;

use Storageitsolutions\LaravelRuleEngine\Facades\RuleEngine;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationEvent;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationRule;
use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\ShippingAwb;
use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\ShippingAwbFacts;

class MixedBooleanConditionsTest extends TestCase
{
    public function test_it_supports_mixed_and_or_between_conditions_with_and_precedence(): void
    {
        // Register facts for this test
        config()->set('rule-engine.fact_classes', [ShippingAwbFacts::class]);

        // Register automation event (trigger key = event)
        AutomationEvent::query()->create([
            'event' => 'awb.created',
            'name' => 'AWB Created',
            'description' => 'Fires when ShippingAwb created',
            'parameters' => [
                'sources' => [
                    ['type' => 'eloquent', 'model' => ShippingAwb::class, 'event' => 'created'],
                ],
                'facts' => ['awb.type','awb.price','awb.user_id'],
            ],
            'availableActions' => [],
            'enabled' => true,
        ]);

        // Rule: (type == cod AND price > 3000) OR (user_id == 50)
        AutomationRule::query()->create([
            'name' => 'Mixed boolean test',
            'event' => 'awb.created',
            'owner_id' => 'tenant_1',
            'enabled' => true,
            'priority' => 10,
            'conditions' => [
                [
                    'left' => ['type' => 'fact', 'name' => 'awb.type'],
                    'op' => '==',
                    'right' => ['type' => 'literal', 'value' => 'cod'],
                ],
                [
                    'bool' => 'and',
                    'left' => ['type' => 'fact', 'name' => 'awb.price'],
                    'op' => '>',
                    'right' => ['type' => 'literal', 'value' => 3000],
                ],
                [
                    'bool' => 'or',
                    'left' => ['type' => 'fact', 'name' => 'awb.user_id'],
                    'op' => '==',
                    'right' => ['type' => 'literal', 'value' => 50],
                ],
            ],
            'actions' => [],
        ]);

        // Case A: should match because first AND term matches
        $awbA = ShippingAwb::query()->create(['type' => 'cod', 'price' => 4000, 'user_id' => 999]);
        $outA = RuleEngine::dispatch($awbA, 'created', ['run_actions' => false, 'log_runs' => false]);
        $this->assertCount(1, $outA);
        $this->assertTrue($outA[0]['matched']);

        // Case B: should match because OR term matches (user_id == 50)
        $awbB = ShippingAwb::query()->create(['type' => 'cc', 'price' => 10, 'user_id' => 50]);
        $outB = RuleEngine::dispatch($awbB, 'created', ['run_actions' => false, 'log_runs' => false]);
        $this->assertCount(1, $outB);
        $this->assertTrue($outB[0]['matched']);

        // Case C: should NOT match
        $awbC = ShippingAwb::query()->create(['type' => 'cc', 'price' => 10, 'user_id' => 999]);
        $outC = RuleEngine::dispatch($awbC, 'created', ['run_actions' => false, 'log_runs' => false]);
        $this->assertCount(1, $outC);
        $this->assertFalse($outC[0]['matched']);
    }
}
