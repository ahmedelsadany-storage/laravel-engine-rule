<?php

use Illuminate\Support\Facades\Route;
use Storageitsolutions\LaravelRuleEngine\Http\Controllers\MetaController;
use Storageitsolutions\LaravelRuleEngine\Http\Controllers\RuleController;
use Storageitsolutions\LaravelRuleEngine\Http\Controllers\TriggerMetaController;
use Storageitsolutions\LaravelRuleEngine\Http\Controllers\TriggerController;
use Storageitsolutions\LaravelRuleEngine\Http\Controllers\AutomationEventController;
use Storageitsolutions\LaravelRuleEngine\Http\Controllers\AutomationRuleController;

Route::prefix('rule-engine')
    ->middleware([\Storageitsolutions\LaravelRuleEngine\Http\Middleware\SetLocaleFromHeader::class])
    ->middleware(config('rule-engine.api_middleware', ['api']))
    ->group(function () {
        // Rules CRUD
        // Triggers CRUD (DB)
        // Route::get('triggers', [TriggerController::class, 'index']);
        // Route::get('triggers/{trigger}', [TriggerController::class, 'show']);
        // Route::post('triggers', [TriggerController::class, 'store']);
        // Route::match(['put', 'patch'], 'triggers/{trigger}', [TriggerController::class, 'update']);
        // Route::delete('triggers/{trigger}', [TriggerController::class, 'destroy']);
        // Automation Events CRUD (DB)
        Route::get('automation-events', [AutomationEventController::class, 'index']);
        Route::get('automation-events/{automationEvent}', [AutomationEventController::class, 'show']);
        Route::post('automation-events', [AutomationEventController::class, 'store']);
        Route::match(['put', 'patch'], 'automation-events/{automationEvent}', [AutomationEventController::class, 'update']);
        Route::delete('automation-events/{automationEvent}', [AutomationEventController::class, 'destroy']);

        // Automation Rules CRUD (DB)
        Route::get('automation-rules', [AutomationRuleController::class, 'index']);
        Route::get('automation-rules/{automationRule}', [AutomationRuleController::class, 'show']);
        Route::post('automation-rules', [AutomationRuleController::class, 'store']);
        Route::match(['put', 'patch'], 'automation-rules/{automationRule}', [AutomationRuleController::class, 'update']);
        Route::delete('automation-rules/{automationRule}', [AutomationRuleController::class, 'destroy']);


        Route::get('rules', [RuleController::class, 'index']);
        Route::get('rules/{rule}', [RuleController::class, 'show']);
        Route::post('rules', [RuleController::class, 'store']);
        Route::match(['put', 'patch'], 'rules/{rule}', [RuleController::class, 'update']);
        Route::delete('rules/{rule}', [RuleController::class, 'destroy']);

        // Meta for UI (legacy model-based)
        Route::get('meta/models', [MetaController::class, 'models']);
        Route::get('meta/models/{key}/fields', [MetaController::class, 'fields']);

        // Meta for UI (trigger/facts based)
        Route::get('meta/triggers', [MetaController::class, 'triggers']);
        Route::get('meta/facts', [MetaController::class, 'facts']);
        Route::get('meta/operators', [MetaController::class, 'operators']);
        Route::get('meta/actions', [MetaController::class, 'actions']);
        Route::get('meta/callbacks', [MetaController::class, 'callbacks']);
        Route::get('meta/trigger-schema', [MetaController::class, 'triggerSchema']);

        // Legacy endpoint (Model@event limits)
        Route::get('triggers/limits', [TriggerMetaController::class, 'limits']);
    });
@include('rule-engine::routes.v1.php');
Route::get('shipping-awbs', [\Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1\ShippingAwbV1Controller::class, 'index']);
Route::post('shipping-awbs', [\Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1\ShippingAwbV1Controller::class, 'store']);
