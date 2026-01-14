<?php

namespace Storageitsolutions\LaravelRuleEngine\Tests;

use Storageitsolutions\LaravelRuleEngine\Builders\ConditionBuilder as C;
use Storageitsolutions\LaravelRuleEngine\Core\ConditionEvaluator;
use Storageitsolutions\LaravelRuleEngine\Registries\CallbackRegistry;
use Storageitsolutions\LaravelRuleEngine\RuleContext;
use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\ShippingAwb;
use Storageitsolutions\LaravelRuleEngine\Tests\Fixtures\TestCallbacks;

class ConditionEvaluatorTest extends TestCase
{
    public function test_callback_operand_works(): void
    {
        app(CallbackRegistry::class)->useCallbacks(new TestCallbacks());

        $awb = new ShippingAwb(['type' => 'cod']);

        $ctx = new RuleContext(
            event: 'created',
            modelType: ShippingAwb::class,
            model: $awb,
            before: null,
            after: ['type' => 'cod'],
            meta: [],
        );

        $conditions = C::cmp(
            C::field('after.type'),
            '==',
            C::callback('allowed_payment_type', ['return' => 'cod'])
        );

        $eval = app(ConditionEvaluator::class);

        $this->assertTrue($eval->matches($ctx, $conditions));
    }

    public function test_equals_is_value_only_numeric_string_equals_number(): void
    {
        $awb = new ShippingAwb(['price' => 50]);

        $ctx = new RuleContext(
            event: 'created',
            modelType: ShippingAwb::class,
            model: $awb,
            before: null,
            after: ['price' => 50],
            meta: [],
        );

        $conditions = C::cmp(
            C::literal("50"),
            '==',
            C::field('after.price')
        );

        $eval = app(ConditionEvaluator::class);

        $this->assertTrue($eval->matches($ctx, $conditions));
    }
}
