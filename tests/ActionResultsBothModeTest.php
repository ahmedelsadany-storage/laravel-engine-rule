<?php

namespace Storageitsolutions\LaravelRuleEngine\Tests;

use Storageitsolutions\LaravelRuleEngine\Builders\ActionBuilder as A;
use Storageitsolutions\LaravelRuleEngine\Builders\ConditionBuilder as C;
use Storageitsolutions\LaravelRuleEngine\Builders\RuleBuilder;
use Storageitsolutions\LaravelRuleEngine\Facades\RuleEngine;
use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\ShippingAwb;
use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\UiActions;

class ActionResultsBothModeTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('rule-engine.api_middleware', ['api']);
        $app['config']->set('rule-engine.events', ['created','updated','deleted','export']);
        $app['config']->set('rule-engine.ui.actions_class', UiActions::class);
        $app['config']->set('rule-engine.action_results.mode', 'both');
        $app['config']->set('rule-engine.action_results.merge_policy', 'overwrite');
    }

    public function test_both_mode_returns_merged_and_by_action(): void
    {
        RuleBuilder::make('Both actions')
            ->on(ShippingAwb::class, 'export')
            ->priority(1)
            ->conditions(C::cmp(C::field('after.shipping_company'), '==', C::literal('smsa')))
            ->actions(
                A::callback('cashback', ['amount' => 30]),
                A::callback('notify', ['channel' => 'ops']),
            )
            ->validateAndSave();

        $awb = ShippingAwb::query()->create(['shipping_company' => 'smsa']);

        $runs = RuleEngine::dispatch($awb, 'export', ['log_runs' => false]);

        $this->assertTrue($runs[0]['matched']);
        $this->assertIsArray($runs[0]['action_results']);
        $this->assertArrayHasKey('merged', $runs[0]['action_results']);
        $this->assertArrayHasKey('by_action', $runs[0]['action_results']);
        $this->assertArrayHasKey('ok', $runs[0]['action_results']['merged']);
        $this->assertArrayHasKey('sent', $runs[0]['action_results']['merged']);
        $this->assertIsArray($runs[0]['action_results']['by_action']);
    }
}
