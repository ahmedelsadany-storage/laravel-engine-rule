<?php

use Storageitsolutions\LaravelRuleEngine\Demo\DemoFacts;
use Storageitsolutions\LaravelRuleEngine\Demo\DemoActions;
use Storageitsolutions\LaravelRuleEngine\Demo\AwbValueCallbacks;
use Storageitsolutions\LaravelRuleEngine\Demo\BasicActions;
use Storageitsolutions\LaravelRuleEngine\Database\Seeders\DemoAutomationSeeder;
use App\Models\ShippingAwb;
return [
    // Ignore models to reduce noise (e.g., your own internal logs models)
    'ignore_models' => [
        // Storageitsolutions\LaravelRuleEngine\Models\RuleRun::class,
    ],

    // Middleware for package APIs (default: Sanctum)
    'api_middleware' => ['api', 'auth:sanctum'],

    // Events supported by rules. Package auto-hooks created/updated/deleted only.
    // Add custom events (e.g. 'export') and fire them manually via RuleEngine::dispatch($model,'export').
    'events' => ['created','updated','deleted'],

    
// Predefined triggers: readable event functions for your UI + runtime.
// Each trigger can be bound to one or more sources (model + event), and may have a handler that enriches context.
//
// Example:
// 'awb.created' => [
//   'label' => 'AWB Created',
//   'sources' => [
//     ['type' => 'eloquent', 'model' => App\Models\ShippingAwb::class, 'event' => 'created'],
//   ],
//   // optional: enrich ctx->entities (user, order, etc.)
//   // 'handler' => App\Rules\Triggers\ShippingAwbTriggers::class.'@created',
//   'facts' => ['awb.type','awb.price','awb.user_id'],
//   'actions' => ['cashback','apply_fees'],
//   // optional limits for this trigger (UI + validation)
//   // 'operators' => ['==','>','in'],
//   // 'operand_types' => ['fact','literal','callback','api'],
// ],
'triggers' => [
    // ...
],

// Fact classes: public methods annotated with #[RuleFact(...)]
// These replace "model columns" for building conditions in UI.
'fact_classes' => [
    // App\Rules\Facts\ShippingAwbFacts::class,
],

// Dynamic facts from config (alternative to fact_classes)
// These can be defined directly in config without creating PHP classes
'facts' => [
    // Example 1: Simple data path resolution
    // 'awb.type' => [
    //     'label' => ['en' => 'Shipping Type', 'ar' => 'نوع الشحن'],
    //     'type' => 'text',
    //     'path' => ['awb.type', 'type'], // Try these paths in order
    // ],
    
    // Example 2: Custom callable
    // 'awb.total_price' => [
    //     'label' => ['en' => 'Total Price', 'ar' => 'السعر الإجمالي'],
    //     'type' => 'number',
    //     'callable' => function(RuleContext $ctx) {
    //         $price = data_get($ctx->after, 'price', 0);
    //         $fees = data_get($ctx->after, 'fees', 0);
    //         return $price + $fees;
    //     },
    // ],
    
    // Example 3: Class method reference
    // 'awb.status' => [
    //     'label' => ['en' => 'Status', 'ar' => 'الحالة'],
    //     'type' => 'text',
    //     'class' => App\Rules\Facts\OrderFacts::class,
    //     'method' => 'getStatus',
    // ],
],

// Enable action execution via queue (Job). If true, actions run async using the default queue connection.
    'queue_actions' => false,
    'queue_connection' => null, // e.g. 'redis'
    'queue_name' => null,       // e.g. 'rules'

    // Log each rule evaluation (matched or not) to rule_runs table
    'log_runs' => true,

// Action results formatting:
// - indexed: [{name,result}, ...] (default)
// - merge: associative array, useful for exports (computed columns)
    // - both: returns ['merged'=>..., 'by_action'=>...]
'action_results' => [
    'mode' => 'indexed',
    'merge_policy' => 'overwrite', // overwrite|keep_first
],

    // UI metadata (used by Rule Builder screens / integrations)
    'ui' => [
        // Only these models are exposed through /meta/models (key => FQCN)
        'models' => [
            // 'shipping_awbs' => App\Models\ShippingAwb::class,
        ],

        // Actions class: public methods become available actions in /meta/actions
        // Tip: keep signatures like action(RuleContext $ctx, array $params): array
        'actions_class' => null,   // e.g. App\Rules\RuleActions::class

        // Callbacks class: public methods become available callbacks in /meta/callbacks
        // Tip: extend Storageitsolutions\LaravelRuleEngine\Callbacks\AbstractRuleCallbacks
        'callbacks_class' => null, // e.g. App\Rules\RuleCallbacks::class

        // Optional: hide sensitive columns from UI (FQCN => [cols...])
        'hidden_columns' => [
            // App\Models\Order::class => ['password', 'secret'],
        ],
    ],

    // Dynamic actions from config (alternative to actions_class)
    // These can be defined directly in config without creating PHP classes
    'actions' => [
        // Example 1: Direct callable
        // 'send_email' => function(RuleContext $ctx, array $params = []) {
        //     $to = $params['to'] ?? 'admin@example.com';
        //     $subject = $params['subject'] ?? 'Notification';
        //     // Send email logic here
        //     \Illuminate\Support\Facades\Log::info('Email sent', compact('to', 'subject'));
        //     return ['sent' => true, 'to' => $to];
        // },
        
        // Example 2: Array definition with callable and multi-language label
        // 'update_status' => [
        //     'callable' => function(RuleContext $ctx, array $params = []) {
        //         $status = $params['status'] ?? 'pending';
        //         // Update status logic here
        //         return ['status' => $status];
        //     },
        //     'label' => ['en' => 'Update Status', 'ar' => 'تحديث الحالة'],
        // ],
        
        // Example 3: Class method reference with multi-language label
        // 'process_order' => [
        //     'class' => App\Rules\Actions\OrderActions::class,
        //     'method' => 'process',
        //     'label' => ['en' => 'Process Order', 'ar' => 'معالجة الطلب'],
        // ],
    ],

    // Operator definitions for UI + validation (operator => meta)
    // accepts: text|number|boolean|date|datetime|array|json
    'operators' => [
        '==' => ['label' => 'Equals', 'accepts' => ['text','number','boolean','date','datetime','json']],
        '!=' => ['label' => 'Not equals', 'accepts' => ['text','number','boolean','date','datetime','json']],
        '>'  => ['label' => 'Greater than', 'accepts' => ['number','date','datetime']],
        '<'  => ['label' => 'Less than', 'accepts' => ['number','date','datetime']],
        '>=' => ['label' => 'Greater or equal', 'accepts' => ['number','date','datetime']],
        '<=' => ['label' => 'Less or equal', 'accepts' => ['number','date','datetime']],
        'in' => ['label' => 'In', 'accepts' => ['array']],
        'not in' => ['label' => 'Not in', 'accepts' => ['array']],
    ],

    // Optional trigger limits (model@event) — enforce allowed operand types / operators / action names
    'trigger_limits' => [
        // 'App\\Models\\ShippingAwb@created' => [
        //     'operand_types' => ['field','literal'], // forbid api/callback
        //     'operators'     => ['==','!=','in','not in','>','<','>=','<='],
        //     'action_names'  => ['cashback'], // action name OR callbacks method name OR actions_class method
        // ],
    ],

    // API sources (SSRF-safe): rules reference "source" + "path" instead of raw URLs
    'api_sources' => [
        // 'promo_service' => [
        //     'base_url' => env('PROMO_BASE_URL', 'https://example.com'),
        //     'timeout' => 2.0,
        //     'allowed_paths' => ['/cities', '/rules'],
        // ],
    ],


    // Demo (optional): reference classes you can copy
    'demo' => [
        'facts_class' => DemoFacts::class,
        'actions_class' => DemoActions::class,
        'seeder' => DemoAutomationSeeder::class,
        'awb_value_callbacks' => AwbValueCallbacks::class,
        'awb_actions_class' => BasicActions::class,
    ],


    // AWB (optional): used by demo bootstrap and ShippingAwb API controller
    'awb' => [
        'model' => ShippingAwb::class,
    ],
];
