<?php

namespace Storageitsolutions\LaravelRuleEngine\Tests;

use Illuminate\Support\Facades\Queue;
use Storageitsolutions\LaravelRuleEngine\Builders\ActionBuilder as A;
use Storageitsolutions\LaravelRuleEngine\Builders\ConditionBuilder as C;
use Storageitsolutions\LaravelRuleEngine\Builders\RuleBuilder;
use Storageitsolutions\LaravelRuleEngine\Facades\RuleEngine;
use Storageitsolutions\LaravelRuleEngine\Jobs\RunRuleActionsJob;
use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\ShippingAwb;
use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\TestCallbacks;

class QueuedActionsTest extends TestCase
{
    public function test_actions_are_dispatched_to_queue_when_enabled(): void
    {
        TestCallbacks::$hits = [];

        config()->set('rule-engine.queue_actions', true);

        Queue::fake();

        RuleEngine::useCallbacks(new TestCallbacks());

        // action exists as callbacks METHOD (no registry needed)
        RuleBuilder::make('Queued cashback')
            ->on(ShippingAwb::class, 'created')
            ->priority(1)
            ->conditions(
                C::cmp(C::field('after.shipping_company'), '==', C::literal('smsa'))
            )
            ->actions(
                A::callback('cashback_action', ['amount' => 99, 'currency' => 'SAR'])
            )
            ->validateAndSave();

        ShippingAwb::query()->create([
            'shipping_company' => 'smsa',
        ]);

        Queue::assertPushed(RunRuleActionsJob::class, 1);

        // Since it's queued (and queue is faked), it should not have executed now
        $this->assertCount(0, TestCallbacks::$hits);
    }
}
