<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Triggers;

use Storageitsolutions\LaravelRuleEngine\RuleContext;

abstract class AbstractTriggerHandler
{
    protected function withEntity(RuleContext $ctx, string $key, mixed $value): RuleContext
    {
        $ctx->entities[$key] = $value;
        return $ctx;
    }

    protected function withMeta(RuleContext $ctx, string $key, mixed $value): RuleContext
    {
        $ctx->meta[$key] = $value;
        return $ctx;
    }
}
