<?php

namespace Storageitsolutions\LaravelRuleEngine\Callbacks;

use Storageitsolutions\LaravelRuleEngine\RuleContext;

/**
 * Extend this in your app and register it with RuleEngine::useCallbacks(new YourCallbacks()).
 *
 * - Value callbacks: return a scalar/array used in conditions operands
 * - Action callbacks: perform side effects
 *
 * Rule JSON stores only method names, not code.
 */
abstract class AbstractRuleCallbacks
{
    // Example value callback:
    // public function allowed_payment_type(RuleContext $ctx, array $params): mixed { return 'cod'; }

    // Example action callback:
    // public function cashback(RuleContext $ctx, array $params): array { return ['ok' => true]; }
}
