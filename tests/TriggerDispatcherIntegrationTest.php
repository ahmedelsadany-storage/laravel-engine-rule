<?php

namespace Storageitsolutions\LaravelRuleEngine\Tests;

use Storageitsolutions\LaravelRuleEngine\Builders\ActionBuilder as A;
use Storageitsolutions\LaravelRuleEngine\Builders\ConditionBuilder as C;
use Storageitsolutions\LaravelRuleEngine\Builders\RuleBuilder;
use Storageitsolutions\LaravelRuleEngine\Facades\RuleEngine;
use Storageitsolutions\LaravelRuleEngine\Models\RuleRun;
use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\ShippingAwb;
use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\TestCallbacks;

class TriggerDispatcherIntegrationTest extends TestCase
{
    public function test_it_auto_runs_on_eloquent_created_event_and_logs_run(): void
    {
        TestCallbacks::$hits = [];

        // Register callbacks instance (value callbacks if needed)
        RuleEngine::useCallbacks(new TestCallbacks());

        // Register an action handler (can be closure OR call into callbacks class)
        RuleEngine::actions()->register('cashback_action', function($ctx, array $params) {
            return (new TestCallbacks())->cashback_action($ctx, $params);
        });

        // Create rule in DB
        RuleBuilder::make('Cashback for Riyadh/Dammam + smsa')
            ->on(ShippingAwb::class, 'created')
            ->priority(10)
            ->conditions(
                C::and(
                    C::cmp(C::field('after.shipper_city'), 'in', C::literal(['الرياض','الدمام'])),
                    C::cmp(C::field('after.shipping_company'), '==', C::literal('smsa')),
                )
            )
            ->actions(
                A::callback('cashback_action', ['amount' => 20, 'currency' => 'SAR'])
            )
            ->validateAndSave();

        // Fire created event by creating model
        ShippingAwb::query()->create([
            'shipper_city' => 'الرياض',
            'shipping_company' => 'smsa',
        ]);

        $this->assertCount(1, TestCallbacks::$hits);
        $this->assertSame(20, TestCallbacks::$hits[0]['amount']);

        $this->assertSame(1, RuleRun::query()->count());
        $run = RuleRun::query()->first();
        $this->assertTrue($run->matched);
        $this->assertNull($run->error);
    }
}
