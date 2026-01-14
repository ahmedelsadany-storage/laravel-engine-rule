<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class AwbCallbacksV1Controller extends Controller
{
    /**
     * GET /v1/automation-rules/callbacks/shipping-companies
     * Returns available shipping companies
     */
    public function shippingCompanies(): JsonResponse
    {
        return response()->json([
            ['value' => 'smsa', 'label' => ['en' => 'SMSA', 'ar' => 'SMSA']],
            ['value' => 'aramex', 'label' => ['en' => 'Aramex', 'ar' => 'Aramex']],
            ['value' => 'j&t', 'label' => ['en' => 'J&T', 'ar' => 'J&T']],
            ['value' => 'third_mile', 'label' => ['en' => 'Third Mile', 'ar' => 'Third Mile']],
        ]);
    }

    /**
     * GET /v1/automation-rules/callbacks/payment-types
     * Returns available payment types
     */
    public function paymentTypes(): JsonResponse
    {
        return response()->json([
            ['value' => 'cc', 'label' => 'CC'],
            ['value' => 'cod', 'label' => 'COD'],
        ]);
    }
}

