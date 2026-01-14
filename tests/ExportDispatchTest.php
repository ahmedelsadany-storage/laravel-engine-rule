<?php

namespace Storageitsolutions\LaravelRuleEngine\Tests;

use Storageitsolutions\LaravelRuleEngine\Builders\ActionBuilder as A;
use Storageitsolutions\LaravelRuleEngine\Builders\ConditionBuilder as C;
use Storageitsolutions\LaravelRuleEngine\Builders\RuleBuilder;
use Storageitsolutions\LaravelRuleEngine\Facades\RuleEngine;
use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\ShippingAwb;

class ExportDispatchTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('rule-engine.api_middleware', ['api']);
        $app['config']->set('rule-engine.events', ['created','updated','deleted','export']);
        $app['config']->set('rule-engine.ui.actions_class', \Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\UiActions::class);
        $app['config']->set('rule-engine.ui.models', [
            'shipping_awbs' => ShippingAwb::class,
        ]);
    }

    public function test_manual_export_dispatch_runs_rules_and_returns_results(): void
    {
        // create export rule
        RuleBuilder::make('Export fees')
            ->on(ShippingAwb::class, 'export')
            ->priority(1)
            ->conditions(
                C::cmp(C::field('after.shipping_company'), '==', C::literal('smsa'))
            )
            ->actions(
                A::callback('cashback', ['amount' => 30, 'currency' => 'SAR'])
            )
            ->validateAndSave();

        $awb = ShippingAwb::query()->create(['shipping_company' => 'smsa']);

        $runs = RuleEngine::dispatch($awb, 'export', ['log_runs' => false]);

        $this->assertCount(1, $runs);
        $this->assertTrue($runs[0]['matched']);
        // action results queued? In test env queue_actions false, so should be immediate array
        $this->assertIsArray($runs[0]['action_results']);
    }
}
