<?php

namespace Storageitsolutions\LaravelRuleEngine\Tests;

use Storageitsolutions\LaravelRuleEngine\Core\RuleValidator;

class TriggerLimitsTest extends TestCase
{
    public function test_trigger_limits_rejects_disallowed_action(): void
    {
        config()->set('rule-engine.trigger_limits', [
            'X@created' => [
                'operand_types' => ['field','literal'],
                'operators' => ['=='],
                'action_names' => ['only_this'],
            ],
        ]);

        $validator = new RuleValidator();

        $conditions = [
            'left' => ['type' => 'field', 'path' => 'after.x'],
            'op' => '==',
            'right' => ['type' => 'literal', 'value' => 'y'],
        ];

        $actions = [
            ['type' => 'callback', 'name' => 'cashback_action', 'params' => ['amount' => 20]],
        ];

        $this->assertFalse($validator->isRuleAllowed($conditions, $actions, 'X', 'created'));
    }
}
