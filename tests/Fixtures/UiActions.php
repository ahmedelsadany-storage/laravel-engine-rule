<?php

namespace Storageitsolutions\LaravelRuleEngine\Tests\Fixtures;

use Storageitsolutions\LaravelRuleEngine\RuleContext;

class UiActions
{
    public function cashback(RuleContext $ctx, array $params): array
    {
        return ['ok' => true];
    }

    public function notify(RuleContext $ctx, array $params): array
    {
        return ['sent' => true];
    }
}
