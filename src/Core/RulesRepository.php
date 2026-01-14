<?php

namespace Storageitsolutions\LaravelRuleEngine\Core;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Collection;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationRule;
use Storageitsolutions\LaravelRuleEngine\Models\Rule;

final class RulesRepository
{
    /**
     * Legacy: Model@event rules (rules table).
     *
     * @return Collection<int, Rule>
     */
    public function getActiveRulesFor(string $modelClass, string $event)
    {
        $cacheKey = "rule_engine:rules:{$modelClass}@{$event}";

        return Cache::remember($cacheKey, 30, function () use ($modelClass, $event) {
            return Rule::query()
                ->where('is_active', true)
                ->where('model', $modelClass)
                ->where('event', $event)
                ->orderBy('priority', 'asc')
                // ->orderBy('id')
                ->get();
        });
    }

    /**
     * Preferred: Trigger-key rules.
     *
     * If automation_rules table exists, it will be used (enabled + not deleted).
     * Otherwise, fallback to rules.trigger_key (is_active).
     *
     * Note: automation_rules.priority is ASC (lower first). legacy rules.priority is ASC.
     *
     * @return Collection<int, mixed>
     */
    public function getActiveRulesForTrigger(string $triggerKey)
    {
        $cacheKey = "rule_engine:rules:trigger:{$triggerKey}";

        return Cache::remember($cacheKey, 30, function () use ($triggerKey) {
            // 1) automation_rules (DB-first)
            try {
                if (Schema::hasTable('automation_rules')) {
                    return AutomationRule::query()
                        ->where('enabled', true)
                        ->where('event', $triggerKey)
                        ->orderBy('priority')
                        ->orderBy('id')
                        ->get();
                }
            } catch (\Throwable $e) {
                // ignore and fallback
            }

            // 2) legacy rules table
            return Rule::query()
                ->where('is_active', true)
                ->where('trigger_key', $triggerKey)
                ->orderBy('priority')
                ->orderBy('id')
                ->get();
        });
    }

    public function flushCacheFor(string $modelClass, string $event): void
    {
        Cache::forget("rule_engine:rules:{$modelClass}@{$event}");
    }

    public function flushCacheForTrigger(string $triggerKey): void
    {
        Cache::forget("rule_engine:rules:trigger:{$triggerKey}");
    }
}
