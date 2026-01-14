<?php

use Illuminate\Support\Facades\Route;
use Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1\AutomationEventsV1Controller;
use Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1\AutomationRulesV1Controller;
use Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1\AutomationTestV1Controller;

Route::prefix('v1/automation-rules')
    ->middleware([\Storageitsolutions\LaravelRuleEngine\Http\Middleware\SetLocaleFromHeader::class])
    ->group(function () {
        Route::get('events', [AutomationEventsV1Controller::class, 'index']);
        Route::post('events', [AutomationEventsV1Controller::class, 'store']);

        Route::get('schema', \Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1\AutomationSchemaV1Controller::class);
        Route::get('schema/values', \Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1\AutomationValuesV1Controller::class);
        Route::post('actions/preview', \Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1\AutomationPreviewActionsV1Controller::class);
        Route::post('rules/validate', \Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1\AutomationValidateV1Controller::class);

        Route::get('rules', [AutomationRulesV1Controller::class, 'index']);
        Route::post('rules', [AutomationRulesV1Controller::class, 'store']);
        Route::put('rules/{rule}', [AutomationRulesV1Controller::class, 'update']);

        Route::post('test/emit-event', [AutomationTestV1Controller::class, 'emit']);

        Route::post('bootstrap/awb', \Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1\AwbBootstrapV1Controller::class);
        Route::get('shipping-awbs', [\Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1\ShippingAwbV1Controller::class, 'index']);
        Route::post('shipping-awbs', [\Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1\ShippingAwbV1Controller::class, 'store']);

        // AWB Callback APIs
        Route::get('callbacks/shipping-companies', [\Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1\AwbCallbacksV1Controller::class, 'shippingCompanies']);
        Route::get('callbacks/payment-types', [\Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1\AwbCallbacksV1Controller::class, 'paymentTypes']);
    });
