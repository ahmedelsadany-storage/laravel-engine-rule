<?php

namespace Storageitsolutions\LaravelRuleEngine\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationEvent;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationRule;

class DemoAutomationSeeder extends Seeder
{
    public function run(): void
    {
        if (!Schema::hasTable('automation_events') || !Schema::hasTable('automation_rules')) {
            $this->command?->warn('automation_events / automation_rules tables do not exist. Run migrations first.');
            return;
        }

        $facts = [
            ['key' => 'awb.type', 'label' => 'Shipping Type', 'type' => 'text', 'has_callback' => false],
            ['key' => 'awb.price', 'label' => 'Price', 'type' => 'number', 'has_callback' => false],
            ['key' => 'awb.shipping_city', 'label' => 'Shipping City', 'type' => 'text', 'has_callback' => false],
            ['key' => 'awb.consignee_city', 'label' => 'Consignee City', 'type' => 'text', 'has_callback' => false],
            ['key' => 'awb.shipping_company', 'label' => 'Shipping Company', 'type' => 'enum', 'has_callback' => true],
            ['key' => 'awb.issue_fees', 'label' => 'Issue Fees', 'type' => 'boolean', 'has_callback' => false],
            ['key' => 'awb.payment_type', 'label' => 'Payment Type', 'type' => 'enum', 'has_callback' => true],
            ['key' => 'awb.user_id', 'label' => 'User ID', 'type' => 'number', 'has_callback' => false],
        ];
        $orderFacts = [
            ['key' => 'order.payment_type', 'label' => 'Payment Type', 'type' => 'enum', 'has_callback' => true],
            ['key' => 'order.issue_fees', 'label' => 'Issue Fees', 'type' => 'boolean', 'has_callback' => false],
            ['key' => 'order.shipping_city', 'label' => 'Shipping City', 'type' => 'text', 'has_callback' => false],
            ['key' => 'order.consignee_city', 'label' => 'Consignee City', 'type' => 'text', 'has_callback' => false],
            ['key' => 'order.user_id', 'label' => 'User ID', 'type' => 'number', 'has_callback' => false],
        ];


        $operatorsByFact = [
            'awb.type' => ['equals','not_equals','in','not_in'],
            'awb.price' => ['equals','not_equals','greater_than','less_than','greater_than_or_equal','less_than_or_equal','in','not_in'],
            'awb.shipping_city' => ['equals','not_equals','in','not_in','contains','starts_with','ends_with','is_empty','is_not_empty'],
            'awb.consignee_city' => ['equals','not_equals','in','not_in','contains','starts_with','ends_with','is_empty','is_not_empty'],
            'awb.shipping_company' => ['equals','not_equals','in','not_in'],
            'awb.issue_fees' => ['equals','not_equals'],
            'awb.payment_type' => ['equals','not_equals','in','not_in'],
            'awb.user_id' => ['equals','not_equals','greater_than','less_than','greater_than_or_equal','less_than_or_equal','in','not_in'],
        ];

        $valueCallbacks = [
            'awb.shipping_company' => 'api:awb_callbacks:/v1/automation-rules/callbacks/shipping-companies',
            'awb.payment_type' => 'api:awb_callbacks:/v1/automation-rules/callbacks/payment-types',
        ];

        // Get first user ID for seeding (or use 1 as default)
        $userId = \App\Models\User::query()->first()?->id ?? 1;

        AutomationEvent::query()->updateOrCreate(
            ['event' => 'awb.created', 'user_id' => $userId, 'deletedAt' => null],
            [
                'name' => ['en' => 'AWB Created', 'ar' => 'إنشاء بوليصة'],
                'description' => ['en' => 'Fires when ShippingAwb is created', 'ar' => 'يعمل عند إنشاء بوليصة'],
                'parameters' => [
                    'sources' => [
                        ['type' => 'eloquent', 'model' => 'App\\Models\\ShippingAwb', 'event' => 'created'],
                    ],
                    'facts' => $facts,
                    'operators_by_fact' => $operatorsByFact,
                    'value_callbacks' => $valueCallbacks,
                ],
                'availableActions' => ['send_notification'],
                'enabled' => true,
            ]
        );

        AutomationEvent::query()->updateOrCreate(
            ['event' => 'awb.updated', 'user_id' => $userId, 'deletedAt' => null],
            [
                'name' => ['en' => 'AWB Updated', 'ar' => 'تحديث بوليصة'],
                'description' => ['en' => 'Fires when ShippingAwb is updated', 'ar' => 'يعمل عند تحديث بوليصة'],
                'parameters' => [
                    'sources' => [
                        ['type' => 'eloquent', 'model' => 'App\\Models\\ShippingAwb', 'event' => 'updated'],
                    ],
                    'facts' => $facts,
                    'operators_by_fact' => $operatorsByFact,
                    'value_callbacks' => $valueCallbacks,
                ],
                'availableActions' => ['send_notification'],
                'enabled' => true,
            ]
        );
        AutomationEvent::query()->updateOrCreate(
            ['event' => 'order.created', 'user_id' => $userId, 'deletedAt' => null],
            [
                'name' => ['en' => 'Order Created', 'ar' => 'إنشاء طلب'],
                'description' => ['en' => 'Fires when Order is created', 'ar' => 'يعمل عند إنشاء طلب'],
                'parameters' => [
                    'sources' => [
                        ['type' => 'eloquent', 'model' => 'App\\Models\\Order', 'event' => 'created'],
                    ],
                    'facts' => $orderFacts,
                    'operators_by_fact' => $operatorsByFact,
                    'value_callbacks' => $valueCallbacks,
                ],
                'availableActions' => ['send_notification'],
                'enabled' => true,
            ]
        );

        AutomationEvent::query()->updateOrCreate(
            ['event' => 'order.updated', 'user_id' => $userId, 'deletedAt' => null],
            [
                'name' => ['en' => 'Order Updated', 'ar' => 'تحديث طلب'],
                'description' => ['en' => 'Fires when Order is updated', 'ar' => 'يعمل عند تحديث طلب'],
                'parameters' => [
                    'sources' => [
                        ['type' => 'eloquent', 'model' => 'App\\Models\\Order', 'event' => 'updated'],
                    ],
                    'facts' => $orderFacts,
                    'operators_by_fact' => $operatorsByFact,
                    'value_callbacks' => $valueCallbacks,
                ],
                'availableActions' => ['send_notification'],
                'enabled' => true,
            ]
        );

        AutomationRule::query()->updateOrCreate(
            ['name' => 'AWB City + Company notify', 'owner_id' => 'tenant_123', 'event' => 'awb.created', 'deletedAt' => null],
            [
                'description' => 'Notify when shipping city is Riyadh/Dammam and company is SMSA',
                'conditionOperator' => 'and',
                'conditions' => [
                    [
                        'left' => ['type' => 'fact', 'name' => 'awb.shipping_city'],
                        'op' => 'in',
                        'right' => ['type' => 'literal', 'value' => ['الرياض','الدمام']],
                    ],
                    [
                        'left' => ['type' => 'fact', 'name' => 'awb.shipping_company'],
                        'op' => '==',
                        'right' => ['type' => 'literal', 'value' => 'smsa'],
                    ],
                ],
                'actions' => [
                    [
                        'type' => 'action',
                        'name' => 'send_notification',
                        'params' => [
                            'email' => 'admin@example.com',
                            'title' => 'AWB Alert',
                            'description' => 'AWB matched city/company rule',
                        ],
                    ],
                ],
                'priority' => 100,
                'enabled' => true,
            ]
        );

        $this->command?->info('Demo AWB automation events/rules seeded.');
    }
}
