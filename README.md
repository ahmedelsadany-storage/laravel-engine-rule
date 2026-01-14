# Laravel Rule Engine (Package)

A small rule engine for Laravel that lets you store rules in DB and evaluate them on:
- Eloquent events (created/updated/deleted)
- Custom/manual events (ex: `export`)

This version supports:
- **Operator classes** (==, !=, >, in, …)
- **Operand resolver classes** (field, literal, callback, api, **fact**)
- **Predefined triggers** (readable event functions instead of raw model columns)
- **Fact functions** (predefined “columns” for UI; can depend on one model or multiple models)
- Actions from a configured class + optional callbacks

---

## Install

1) Put the package under `packages/laravel-rule-engine` (or install via composer if you published it).

2) Add provider (if not auto-discovered):

```php
Storageitsolutions\LaravelRuleEngine\RuleEngineServiceProvider::class,
```

3) Publish config + migrations:

```bash
php artisan vendor:publish --tag=rule-engine-config
php artisan vendor:publish --tag=rule-engine-migrations
```

4) Run migrations:

```bash
php artisan migrate
```

---

## Configure

Edit `config/rule-engine.php`:

### 1) UI actions + callbacks

```php
'ui' => [
  'actions_class' => App\Rules\Actions\RuleActions::class,
  'callbacks_class' => App\Rules\Callbacks\RuleCallbacks::class, // can extend SampleRuleCallbacks
  'models' => [
    'shipping_awbs' => ['label' => 'Shipping AWBs', 'class' => App\Models\ShippingAwb::class],
  ],
],
```

### 2) Predefined triggers (recommended)

Triggers are your **predefined event functions**.  
Each trigger can match **one or more sources** (model + event), and can optionally use a handler to enrich context.

```php
'triggers' => [
  'awb.export' => [
    'label' => 'Export AWBs',
    'sources' => [
      ['type' => 'manual', 'model' => App\Models\ShippingAwb::class, 'event' => 'export'],
    ],

    // optional: enrich ctx->entities (user, order, etc.)
    // 'handler' => App\Rules\Triggers\AwbTriggers::class.'@export',

    // optional limits (UI + validation)
    'facts' => ['awb.type', 'awb.price', 'awb.user_id'],
    'actions' => ['apply_fees_export'],
    'operators' => ['==','>','>=','<','<=','in','not in'],
    'operand_types' => ['fact','literal','callback','api'],
  ],
],
```

### 3) Fact classes (replace “model columns”)

Facts are **predefined readable functions** (can be tied to one model or multiple models).

```php
'fact_classes' => [
  App\Rules\Facts\ShippingAwbFacts::class,
],
```

Example fact class:

```php
namespace App\Rules\Facts;

use Storageitsolutions\LaravelRuleEngine\Attributes\RuleFact;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class ShippingAwbFacts
{
  #[RuleFact(key: 'awb.price', label: 'AWB Price', type: 'number', models: [\App\Models\ShippingAwb::class])]
  public function price(RuleContext $ctx, array $params = []): mixed
  {
    return data_get($ctx->after ?? [], 'price');
  }

  // Multi-model example: if trigger handler added entity('user')
  #[RuleFact(key: 'user.id', label: 'User Id', type: 'number', models: [\App\Models\User::class])]
  public function userId(RuleContext $ctx, array $params = []): mixed
  {
    $user = $ctx->entity('user');
    return $user?->id;
  }
}
```

---

## Trigger handlers (optional): build a richer context

A trigger handler can add more entities to the context (so facts/actions can use multiple models).

```php
namespace App\Rules\Triggers;

use Storageitsolutions\LaravelRuleEngine\Core\Triggers\AbstractTriggerHandler;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

final class AwbTriggers extends AbstractTriggerHandler
{
  public function export(RuleContext $ctx, array $triggerDef): RuleContext
  {
    // Example: load user and add as entity
    $user = \App\Models\User::query()->find($ctx->model->user_id);

    $this->withEntity($ctx, 'user', $user);

    return $ctx;
  }
}
```

---

## CRUD APIs

The package ships APIs under:

- `GET /rule-engine/rules`
- `POST /rule-engine/rules`
- `PATCH /rule-engine/rules/{id}`
- `DELETE /rule-engine/rules/{id}`
### AutomationEvents / AutomationRules (DB-first)

If you want your rules to be owned by accounts/tenants and tied to a **registered event identifier**
(like `"order.created"`), you can use the DB models:

- `automation_events` (registered event metadata)
- `automation_rules` (user-created rules referencing `automation_events.event`)

These tables are created by the package migrations:

- `2025_01_01_000005_create_automation_events_table.php`
- `2025_01_01_000006_create_automation_rules_table.php`

API endpoints:

- `GET /rule-engine/automation-events`
- `POST /rule-engine/automation-events`
- `PATCH /rule-engine/automation-events/{id}`
- `DELETE /rule-engine/automation-events/{id}`

- `GET /rule-engine/automation-rules?owner_id=...&event=...`
- `POST /rule-engine/automation-rules`
- `PATCH /rule-engine/automation-rules/{id}`
- `DELETE /rule-engine/automation-rules/{id}`

#### Register an event (AutomationEvent)

`parameters` is JSON and can be either:
- **Array** of parameter objects (the package will derive `facts` from `key`)
- **Object** that can include extra trigger metadata like `sources`, `facts`, `operators`, `operand_types`, `handler`

Example payload:

```json
{
  "event": "awb.created",
  "name": "AWB Created",
  "description": "Fires when ShippingAwb is created",
  "parameters": {
    "sources": [
      { "type": "eloquent", "model": "App\\Models\\ShippingAwb", "event": "created" }
    ],
    "facts": ["awb.type","awb.price","awb.user_id"]
  },
  "availableActions": ["cashback","apply_fees_export"],
  "enabled": true
}
```

#### Create an automation rule (AutomationRule)

If you send `conditions` as an **array**, you can set `conditionOperator` to `"and"` or `"or"`.
The engine will wrap it into a boolean node at runtime.

```json
{
  "name": "Fees for COD high value",
  "event": "awb.created",
  "owner_id": "tenant_123",
  "priority": 100,
  "enabled": true,
  "conditionOperator": "and",
  "conditions": [
    { "left": {"type":"fact","name":"awb.type"}, "op": "==", "right": {"type":"literal","value":"cod"} },
    { "left": {"type":"fact","name":"awb.price"}, "op": ">", "right": {"type":"literal","value":3000} },
    { "left": {"type":"fact","name":"awb.user_id"}, "op": "==", "right": {"type":"literal","value":50} }
  ],
  "actions": [
    { "type": "action", "name": "make_fees", "params": {"amount": 30, "currency": "SAR"} },
    { "type": "action", "name": "calculate_price_after_fees" }
  ]
}
```

#### Dispatch an automation event (manual)

For non-eloquent events (or when you want to trigger by key explicitly):

```php
use Storageitsolutions\LaravelRuleEngine\Facades\RuleEngine;

// payload becomes available in facts via ctx.after and ctx.entities['payload']
$outcomes = RuleEngine::dispatchEvent('awb.created', [
    'awb_id' => 123,
    'price' => 3500,
], ['run_actions' => true]);
```



To create a rule using a predefined trigger:

```json
{
  "name": "Fees on export",
  "trigger_key": "awb.export",
  "priority": 10,
  "stop_on_match": true,
  "conditions": {
    "operator": "AND",
    "rules": [
      { "left": {"type":"fact","name":"awb.price"}, "op": ">", "right": {"type":"literal","value":3000} },
      { "left": {"type":"fact","name":"awb.user_id"}, "op": "==", "right": {"type":"literal","value":50} }
    ]
  },
  "actions": [
    { "type":"callback", "name":"apply_fees_export", "params": {"fees":30, "source_price_path":"price"} }
  ]
}
```

---

## Apply rules during Laravel-Excel export (show only in exported file)

Inside your export mapping, call the engine with a manual event (ex: `export`).  
Then merge the action result into the export row.

```php
use Storageitsolutions\LaravelRuleEngine\RuleContext;

$ctx = new RuleContext(
  event: 'export',
  modelType: \App\Models\ShippingAwb::class,
  model: $awb,
  before: null,
  after: $awb->toArray(),
  meta: [
    'log_runs' => false,     // optional (don’t fill rule_runs)
    'run_actions' => true,   // default
  ],
);

$outcomes = app(\Storageitsolutions\LaravelRuleEngine\Core\TriggerDispatcher::class)->dispatch($ctx);

// If action_results.mode=merge, the engine returns merged array you can use directly (or inspect outcomes)
```

---

## Notes

- `==` compares **value**, not strict type.
- `date/datetime` values are cast to Carbon via `ValueCaster` (facts + fields + callbacks + api).
- Actions can target a specific entity by passing `"entity": "user"` and reading it in your action/callback params (`_entity`).



## Demo seed data

Run migrations then seed demo automation events/rules:

```bash
php artisan migrate
php artisan db:seed --class="Vendor\\RuleEngine\\Database\\Seeders\\DemoAutomationSeeder"
```

Optional demo reference classes:
- `Vendor\\RuleEngine\\Demo\\DemoFacts`
- `Vendor\\RuleEngine\\Demo\\DemoActions`


## AWB Demo (shipping_awbs)

Included:
- Migration: `shipping_awbs`
- Demo seed for `awb.created` and `awb.updated`
- Conditions/facts + allowed operators + value callbacks
- Actions: `send_notification`, `send_email`

Run:
```bash
php artisan migrate
php artisan db:seed --class="Vendor\\RuleEngine\\Database\\Seeders\\DemoAutomationSeeder"
```

Observer stub: `stubs/ShippingAwbObserver.stub`


## API-only AWB setup

Register AWB events via API (no seeders required):

```http
POST /v1/automation-rules/bootstrap/awb
Content-Type: application/json

{
  "model": "App\\Models\\ShippingAwb",
  "create_sample_rule": true,
  "sample_owner_id": "tenant_123"
}
```

Optional CRUD:
- GET /v1/automation-rules/shipping-awbs
- POST /v1/automation-rules/shipping-awbs


## UI Schema & Dry-run validation

- Get event schema:
  - `GET /v1/automation-rules/schema?event=awb.created`
- Validate rule without saving:
  - `POST /v1/automation-rules/rules/validate`


### Values & Action Preview

- Values for a fact (dropdown):
  - `GET /v1/automation-rules/schema/values?event=awb.created&fact=awb.shipping_company&q=s`
- Preview actions (dry-run):
  - `POST /v1/automation-rules/actions/preview`


## Inline run (evaluate + execute without saving)

- `POST /v1/automation-rules/rules/run`
