<?php

namespace Storageitsolutions\LaravelRuleEngine\Tests\Fixtures;

use Storageitsolutions\LaravelRuleEngine\Callbacks\AbstractRuleCallbacks;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

class TestCallbacks extends AbstractRuleCallbacks
{
    public static array $hits = [];

    public function allowed_payment_type(RuleContext $ctx, array $params): mixed
    {
        return $params['return'] ?? 'cod';
    }

    public function cashback_action(RuleContext $ctx, array $params): array
    {
        self::$hits[] = [
            'event' => $ctx->event,
            'model' => $ctx->modelType,
            'amount' => $params['amount'] ?? null,
            'currency' => $params['currency'] ?? null,
        ];
        return ['ok' => true];
    }
}
