<?php

namespace Storageitsolutions\LaravelRuleEngine\Tests\Fixtures;

use Storageitsolutions\LaravelRuleEngine\Callbacks\AbstractRuleCallbacks;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

class UiCallbacks extends AbstractRuleCallbacks
{
    public function vip_cities(RuleContext $ctx, array $params): mixed
    {
        return ['الرياض'];
    }
}
