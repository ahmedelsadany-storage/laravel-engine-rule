<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class ShippingAwbV1Controller extends Controller
{
    public function index(Request $request)
    {
        $model = config('rule-engine.awb.model', 'App\\Models\\ShippingAwb');
        if (!class_exists($model)) {
            return response()->json(['success'=>false,'message'=>"Model {$model} not found. Create it in your app."], 422);
        }

        $q = $model::query();

        foreach (['payment_type','shipping_city','consignee_city','shipping_company','issue_fees','user_id'] as $f) {
            if ($request->filled($f)) $q->where($f, $request->input($f));
        }

        $perPage = (int)($request->input('per_page', 15));
        $data = $q->orderByDesc('id')->paginate($perPage);

        return response()->json(['success'=>true,'data'=>$data]);
    }

    public function store(Request $request)
    {
        $model = config('rule-engine.awb.model', 'App\\Models\\ShippingAwb');
        if (!class_exists($model)) {
            return response()->json(['success'=>false,'message'=>"Model {$model} not found. Create it in your app."], 422);
        }

        $payload = $request->validate([
            'payment_type' => ['required','in:cc,cod'],
            'issue_fees' => ['required','boolean'],
            'shipping_city' => ['nullable','string'],
            'consignee_city' => ['nullable','string'],
            'shipping_company' => ['required','in:smsa,aramex,j&t,third_mile'],
            'user_id' => ['required','integer'],
        ]);

        $awb = $model::query()->create($payload);

        return response()->json(['success'=>true,'data'=>$awb], 201);
    }
}
