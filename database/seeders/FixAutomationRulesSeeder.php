<?php

namespace Storageitsolutions\LaravelRuleEngine\Database\Seeders;

use Illuminate\Database\Seeder;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationRule;

class FixAutomationRulesSeeder extends Seeder
{
    public function run(): void
    {
        $rules = AutomationRule::query()
            ->where('event', 'awb.created')
            ->whereNull('deletedAt')
            ->get();

        foreach ($rules as $rule) {
            $needsFix = false;
            $conditions = $rule->conditions;
            $actions = $rule->actions;

            // Fix conditions: convert old format to new format
            if (is_array($conditions)) {
                // Check if it's a boolean node with "conditions" instead of "rules"
                if (isset($conditions['operator']) && isset($conditions['conditions']) && !isset($conditions['rules'])) {
                    $conditions['rules'] = $this->fixConditionsArray($conditions['conditions']);
                    unset($conditions['conditions']);
                    $needsFix = true;
                } elseif (array_is_list($conditions)) {
                    // Array of leaf nodes - convert old format to new format
                    $conditions = $this->fixConditionsArray($conditions);
                    $needsFix = true;
                }
            }

            // Fix actions: convert old format to new format
            $actionsNeedsFix = false;
            if (is_array($actions)) {
                $fixedActions = [];
                foreach ($actions as $action) {
                    if (isset($action['type']) && $action['type'] === 'send_notification' && !isset($action['name'])) {
                        $fixedActions[] = [
                            'type' => 'action',
                            'name' => 'send_notification',
                            'params' => [
                                'email' => $action['email'] ?? 'admin@example.com',
                                'title' => $action['title'] ?? 'Notification',
                                'description' => $action['message'] ?? $action['description'] ?? 'A rule was triggered.',
                            ],
                        ];
                        $actionsNeedsFix = true;
                    } else {
                        $fixedActions[] = $action;
                    }
                }
                if ($actionsNeedsFix) {
                    $actions = $fixedActions;
                    $needsFix = true;
                }
            }

            if ($needsFix) {
                $rule->conditions = $conditions;
                $rule->actions = $actions;
                $rule->save();
                $this->command?->info("Fixed rule ID {$rule->id}: {$rule->name}");
            }
        }
    }

    private function fixConditionsArray(array $conditions): array
    {
        $fixed = [];
        
        foreach ($conditions as $cond) {
            if (!is_array($cond)) {
                $fixed[] = $cond;
                continue;
            }

            // If it's a boolean node with "conditions" instead of "rules"
            if (isset($cond['operator']) && isset($cond['conditions']) && !isset($cond['rules'])) {
                $fixed[] = [
                    'operator' => strtoupper($cond['operator']),
                    'rules' => $this->fixConditionsArray($cond['conditions']),
                ];
                continue;
            }

            // If it's an old format leaf node: {"field": "...", "conditionOperator": "...", "value": "..."}
            if (isset($cond['field']) && isset($cond['conditionOperator']) && isset($cond['value'])) {
                $field = $cond['field'];
                $op = $this->convertOperator($cond['conditionOperator']);
                $value = $cond['value'];

                $fixed[] = [
                    'left' => ['type' => 'fact', 'name' => $field],
                    'op' => $op,
                    'right' => ['type' => 'literal', 'value' => $value],
                ];
                continue;
            }

            // Already in correct format or unknown format
            $fixed[] = $cond;
        }

        return $fixed;
    }

    private function convertOperator(string $oldOp): string
    {
        $map = [
            'equals' => '==',
            'not_equals' => '!=',
            'greater_than' => '>',
            'less_than' => '<',
            'greater_than_or_equal' => '>=',
            'less_than_or_equal' => '<=',
            'in' => 'in',
            'not_in' => 'not in',
            'contains' => 'contains',
            'starts_with' => 'starts_with',
            'ends_with' => 'ends_with',
            'is_empty' => 'is_empty',
            'is_not_empty' => 'is_not_empty',
        ];

        return $map[strtolower($oldOp)] ?? $oldOp;
    }
}

