<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationEvent;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationRule;

class AwbBootstrapV1Controller extends Controller
{
    public function __invoke(Request $request)
    {
        $data = $request->validate([
            'model' => ['nullable','string'],
            'create_sample_rule' => ['nullable','boolean'],
            'sample_owner_id' => ['nullable','string'],
        ]);

        $model = $data['model'] ?? 'App\\Models\\ShippingAwb';
        $createRule = (bool)($data['create_sample_rule'] ?? false);
        $ownerId = $data['sample_owner_id'] ?? 'tenant_123';

        $facts = [
            ['key' => 'awb.shipping_city', 'label' => 'Shipping City', 'type' => 'text', 'has_callback' => false],
            ['key' => 'awb.consignee_city', 'label' => 'Consignee City', 'type' => 'text', 'has_callback' => false],
            ['key' => 'awb.shipping_company', 'label' => 'Shipping Company', 'type' => 'enum', 'has_callback' => true],
            ['key' => 'awb.issue_fees', 'label' => 'Issue Fees', 'type' => 'boolean', 'has_callback' => false],
            ['key' => 'awb.payment_type', 'label' => 'Payment Type', 'type' => 'enum', 'has_callback' => true],
            ['key' => 'awb.user_id', 'label' => 'User ID', 'type' => 'number', 'has_callback' => false],
        ];

        $operatorsByFact = [
            'awb.shipping_city' => ['equals','not_equals','in','not_in','contains','starts_with','ends_with','is_empty','is_not_empty'],
            'awb.consignee_city' => ['equals','not_equals','in','not_in','contains','starts_with','ends_with','is_empty','is_not_empty'],
            'awb.shipping_company' => ['equals','not_equals','in','not_in'],
            'awb.issue_fees' => ['equals','not_equals'],
            'awb.payment_type' => ['equals','not_equals','in','not_in'],
            'awb.user_id' => ['equals','not_equals','greater_than','less_than','greater_than_or_equal','less_than_or_equal','in','not_in'],
        ];

        $valueCallbacks = [
            'awb.shipping_company' => 'Vendor\\RuleEngine\\Demo\\AwbValueCallbacks@shippingCompanies',
            'awb.payment_type' => 'Vendor\\RuleEngine\\Demo\\AwbValueCallbacks@paymentTypes',
        ];

        $created = AutomationEvent::query()->updateOrCreate(
            ['event' => 'awb.created', 'deletedAt' => null],
            [
                'name' => ['en' => 'AWB Created', 'ar' => 'إنشاء بوليصة'],
                'description' => ['en' => 'Fires when ShippingAwb is created', 'ar' => 'يعمل عند إنشاء بوليصة'],
                'parameters' => [
                    'sources' => [['type' => 'eloquent', 'model' => $model, 'event' => 'created']],
                    'facts' => $facts,
                    'operators_by_fact' => $operatorsByFact,
                    'value_callbacks' => $valueCallbacks,
                ],
                'availableActions' => ['send_notification','send_email'],
                'enabled' => true,
            ]
        );

        $updated = AutomationEvent::query()->updateOrCreate(
            ['event' => 'awb.updated', 'deletedAt' => null],
            [
                'name' => ['en' => 'AWB Updated', 'ar' => 'تحديث بوليصة'],
                'description' => ['en' => 'Fires when ShippingAwb is updated', 'ar' => 'يعمل عند تحديث بوليصة'],
                'parameters' => [
                    'sources' => [['type' => 'eloquent', 'model' => $model, 'event' => 'updated']],
                    'facts' => $facts,
                    'operators_by_fact' => $operatorsByFact,
                    'value_callbacks' => $valueCallbacks,
                ],
                'availableActions' => ['send_notification','send_email'],
                'enabled' => true,
            ]
        );

        $rule = null;
        if ($createRule) {
            $rule = AutomationRule::query()->updateOrCreate(
                ['name' => 'AWB City + Company notify', 'owner_id' => $ownerId, 'event' => 'awb.created', 'deletedAt' => null],
                [
                    'description' => 'Notify when shipping city is Riyadh/Dammam and company is SMSA',
                    'conditions' => [
                        'operator' => 'and',
                        'conditions' => [
                            ['field' => 'awb.shipping_city', 'conditionOperator' => 'in', 'value' => ['الرياض','الدمام']],
                            ['field' => 'awb.shipping_company', 'conditionOperator' => 'equals', 'value' => 'smsa'],
                        ],
                    ],
                    'actions' => [
                        ['type' => 'send_notification', 'title' => 'AWB Alert', 'message' => 'AWB matched city/company rule'],
                    ],
                    'priority' => 100,
                    'enabled' => true,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'data' => [
                'events' => [
                    ['event' => $created->event, 'id' => $created->id],
                    ['event' => $updated->event, 'id' => $updated->id],
                ],
                'sample_rule' => $rule ? ['id' => $rule->id, 'name' => $rule->name] : null,
            ],
            'message' => 'AWB events registered successfully',
        ], 201);
    }
}
