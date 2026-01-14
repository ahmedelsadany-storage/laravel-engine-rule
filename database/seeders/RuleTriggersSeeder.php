<?php

namespace Storageitsolutions\LaravelRuleEngine\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Storageitsolutions\LaravelRuleEngine\Models\RuleTrigger;

class RuleTriggersSeeder extends Seeder
{
    /**
     * Seeds rule_triggers from config('rule-engine.triggers').
     *
     * Usage:
     *   php artisan db:seed --class="Vendor\\RuleEngine\\Database\\Seeders\\RuleTriggersSeeder"
     */
    public function run(): void
    {
        if (!Schema::hasTable('rule_triggers')) {
            $this->command?->warn('rule_triggers table does not exist. Run migrations first.');
            return;
        }

        $triggers = (array) config('rule-engine.triggers', []);
        if (!$triggers) {
            $this->command?->warn('No triggers found in config(rule-engine.triggers).');
            return;
        }

        foreach ($triggers as $key => $def) {
            if (!is_string($key) || $key === '' || !is_array($def)) continue;

            $label = (string)($def['label'] ?? $key);

            RuleTrigger::query()->updateOrCreate(
                ['key' => $key],
                [
                    'label' => $label,
                    'definition' => $def,
                    'is_active' => (bool)($def['is_active'] ?? true),
                ]
            );
        }

        $this->command?->info('Rule triggers synced from config.');
    }
}
