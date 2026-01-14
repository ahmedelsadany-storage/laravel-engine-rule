<?php

namespace Storageitsolutions\LaravelRuleEngine\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationEvent;
use Storageitsolutions\LaravelRuleEngine\Registries\FactRegistry;
use Storageitsolutions\LaravelRuleEngine\Registries\ActionRegistry;
use Storageitsolutions\LaravelRuleEngine\Core\Operators\OperatorAliases;

class ConfigBasedAutomationSeeder extends Seeder
{
    public function run(): void
    {
        if (!Schema::hasTable('automation_events')) {
            $this->command?->warn('automation_events table does not exist. Run migrations first.');
            return;
        }

        $factRegistry = app(FactRegistry::class);
        $actionRegistry = app(ActionRegistry::class);
        
        // Get all triggers from config
        $triggers = config('rule-engine.triggers', []);
        
        if (empty($triggers)) {
            $this->command?->warn('No triggers found in config. Add triggers to config/rule-engine.php');
            return;
        }

        // Get first user ID for seeding
        $userId = \App\Models\User::query()->first()?->id ?? 1;

        // Get operators config
        $operatorsConfig = config('rule-engine.operators', []);
        
        // Helper function to get available operators for a fact type
        // Returns both symbols (for internal use) and aliases (for UI)
        $getOperatorsForFactType = function(string $factType) use ($operatorsConfig): array {
            $availableOps = [];
            $aliases = OperatorAliases::all();
            $reverseAliases = array_flip($aliases); // Map symbol => alias
            
            foreach ($operatorsConfig as $opSymbol => $opMeta) {
                $accepts = $opMeta['accepts'] ?? [];
                if (in_array($factType, $accepts, true)) {
                    // Convert symbol to alias if available, otherwise use symbol
                    $alias = $reverseAliases[$opSymbol] ?? $opSymbol;
                    $availableOps[] = $alias;
                }
            }
            return $availableOps;
        };

        foreach ($triggers as $triggerKey => $triggerDef) {
            if (!is_array($triggerDef)) {
                continue;
            }

            // Skip inactive triggers
            if (isset($triggerDef['is_active']) && !$triggerDef['is_active']) {
                continue;
            }

            $label = $triggerDef['label'] ?? $triggerKey;
            $sources = $triggerDef['sources'] ?? [];
            $factKeys = $triggerDef['facts'] ?? [];
            $actionNames = $triggerDef['actions'] ?? [];

            // Build facts array with metadata (including operators)
            $facts = [];
            
            foreach ($factKeys as $factKey) {
                $factMeta = $factRegistry->meta($factKey);
                
                if ($factMeta) {
                    $factType = $factMeta['type'] ?? 'text';
                    $factLabel = $factMeta['label'] ?? ['en' => $factKey, 'ar' => $factKey];
                    
                    // Normalize label to array format
                    if (is_string($factLabel)) {
                        $factLabel = ['en' => $factLabel, 'ar' => $factLabel];
                    }
                    
                    // Determine if fact has callback (check if it's enum type or has callback)
                    $hasCallback = ($factType === 'enum') || isset($factMeta['callable']);
                    
                    // Get available operators for this fact type
                    $availableOps = $getOperatorsForFactType($factType);
                    
                    $fact = [
                        'key' => $factKey,
                        'label' => $factLabel,
                        'type' => $factType,
                        'has_callback' => $hasCallback,
                    ];
                    
                    // Add operators directly to fact object
                    if (!empty($availableOps)) {
                        $fact['operators'] = $availableOps;
                    }
                    
                    $facts[] = $fact;
                } else {
                    // Fact not found in registry, but still add it with defaults
                    $availableOps = ['equals', 'not_equals', 'in', 'not_in'];
                    $facts[] = [
                        'key' => $factKey,
                        'label' => ['en' => $factKey, 'ar' => $factKey],
                        'type' => 'text',
                        'has_callback' => false,
                        'operators' => $availableOps,
                    ];
                }
            }

            // Get all available actions (from registry)
            $allActions = $actionRegistry->names();
            
            // Filter actions if specific actions are defined for this trigger
            $availableActions = !empty($actionNames) 
                ? array_intersect($actionNames, $allActions)
                : $allActions;

            // Build value_callbacks if defined in trigger config
            $valueCallbacks = [];
            if (isset($triggerDef['value_callbacks']) && is_array($triggerDef['value_callbacks'])) {
                $valueCallbacks = $triggerDef['value_callbacks'];
            } else {
                // Auto-detect callbacks for enum facts
                foreach ($facts as $fact) {
                    if ($fact['has_callback'] && isset($fact['key'])) {
                        // Try to infer callback path from fact key
                        // Example: awb.shipping_company -> api:awb_callbacks:/v1/automation-rules/callbacks/shipping-companies
                        $factKey = $fact['key'];
                        if (str_contains($factKey, '.')) {
                            $parts = explode('.', $factKey);
                            $fieldName = end($parts);
                            // Convert snake_case to kebab-case for URL
                            $fieldNameKebab = str_replace('_', '-', $fieldName);
                            // Pluralize if needed
                            $fieldNamePlural = $fieldNameKebab . 's';
                            $valueCallbacks[$factKey] = "api:awb_callbacks:/v1/automation-rules/callbacks/{$fieldNamePlural}";
                        }
                    }
                }
            }

            // Build parameters array
            $parameters = [
                'sources' => $sources,
                'facts' => $facts,
            ];
            
            if (!empty($valueCallbacks)) {
                $parameters['value_callbacks'] = $valueCallbacks;
            }

            // Build name and description (support multi-language)
            $name = is_array($triggerDef['name'] ?? null) 
                ? $triggerDef['name'] 
                : ['en' => $label, 'ar' => $label];
                
            $description = is_array($triggerDef['description'] ?? null)
                ? $triggerDef['description']
                : ['en' => "Fires when {$label}", 'ar' => "يعمل عند {$label}"];

            // Create or update automation event
            AutomationEvent::query()->updateOrCreate(
                ['event' => $triggerKey, 'user_id' => $userId, 'deletedAt' => null],
                [
                    'name' => $name,
                    'description' => $description,
                    'parameters' => $parameters,
                    'availableActions' => array_values($availableActions),
                    'enabled' => $triggerDef['enabled'] ?? true,
                ]
            );

            $this->command?->info("Seeded automation event: {$triggerKey}");
        }

        $this->command?->info('Config-based automation events seeded successfully.');
    }
}
