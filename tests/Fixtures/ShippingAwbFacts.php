<?php

namespace Storageitsolutions\LaravelRuleEngine\Tests\Fixtures;

use Storageitsolutions\LaravelRuleEngine\Attributes\RuleFact;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class ShippingAwbFacts
{
    #[RuleFact(key: 'awb.type', label: 'AWB Type', type: 'text', models: [ShippingAwb::class])]
    public function type(RuleContext $ctx, array $params = []): mixed
    {
        return $ctx->after['type'] ?? null;
    }

    #[RuleFact(key: 'awb.price', label: 'Price', type: 'number', models: [ShippingAwb::class])]
    public function price(RuleContext $ctx, array $params = []): mixed
    {
        return $ctx->after['price'] ?? null;
    }

    #[RuleFact(key: 'awb.user_id', label: 'User ID', type: 'number', models: [ShippingAwb::class])]
    public function userId(RuleContext $ctx, array $params = []): mixed
    {
        return $ctx->after['user_id'] ?? null;
    }
}
