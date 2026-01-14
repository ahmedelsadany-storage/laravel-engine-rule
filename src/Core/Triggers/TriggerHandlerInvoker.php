<?php

namespace Storageitsolutions\LaravelRuleEngine\Core\Triggers;

use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class TriggerHandlerInvoker
{
    /**
     * @return array<int,RuleContext>
     */
    public function invoke(?string $handler, RuleContext $ctx, array $triggerDef): array
    {
        if (!$handler) return [$ctx];

        if (!str_contains($handler, '@')) {
            throw new \InvalidArgumentException("Invalid trigger handler format: {$handler}");
        }

        [$class, $method] = explode('@', $handler, 2);

        if (!$class || !$method) {
            throw new \InvalidArgumentException("Invalid trigger handler: {$handler}");
        }

        $instance = app($class);

        if (!method_exists($instance, $method)) {
            throw new \InvalidArgumentException("Trigger handler method not found: {$handler}");
        }

        $result = $instance->{$method}($ctx, $triggerDef);

        if ($result instanceof RuleContext) return [$result];

        if (is_array($result)) {
            $out = [];
            foreach ($result as $item) {
                if ($item instanceof RuleContext) $out[] = $item;
            }
            return $out ?: [$ctx];
        }

        // null or any other
        return [$ctx];
    }
}
