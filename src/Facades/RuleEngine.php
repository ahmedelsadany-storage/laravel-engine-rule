<?php

namespace Storageitsolutions\LaravelRuleEngine\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * @method static \Storageitsolutions\LaravelRuleEngine\Registries\ActionRegistry actions()
 * @method static void useCallbacks(\Storageitsolutions\LaravelRuleEngine\Callbacks\AbstractRuleCallbacks $callbacks)
 * @method static \Storageitsolutions\LaravelRuleEngine\Registries\CallbackRegistry callbacks()
 * @method static array dispatch(\Illuminate\Database\Eloquent\Model $model, string $event, array $meta = [], ?array $before = null, ?array $after = null)
 * @method static array dispatchEvent(string $triggerKey, array $payload = [], array $meta = [])
 */
class RuleEngine extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'rule-engine';
    }
}