<?php

namespace Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Storageitsolutions\LaravelRuleEngine\Http\Controllers\V1\AwbCallbacksV1Controller;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationEvent;

class AutomationValuesV1Controller extends Controller
{
    /**
     * GET /v1/automation-rules/schema/values?event=awb.created&fact=awb.shipping_company&q=sm
     *
     * Returns dropdown values for a fact if it has a registered callback in event.parameters.value_callbacks.
     */
    public function __invoke(Request $request)
    {
        $eventKey = (string) $request->query('event', '');
        $factKey  = (string) $request->query('fact', '');
        $q        = (string) $request->query('q', '');

        if ($eventKey === '' || $factKey === '') {
            return response()->json(['success'=>false,'message'=>'Missing query params: event, fact'], 422);
        }

        $ev = AutomationEvent::query()->where('event', $eventKey)->whereNull('deletedAt')->first();
        if (!$ev) {
            return response()->json(['success'=>false,'message'=>'Unknown event'], 404);
        }

        $params = (array)($ev->parameters ?? []);
        $callbacks = (array)($params['value_callbacks'] ?? []);

        $callableStr = $callbacks[$factKey] ?? null;
        if (!$callableStr) {
            return response()->json([
                'success' => true,
                'data' => [
                    'event' => $eventKey,
                    'fact' => $factKey,
                    'values' => [],
                    'note' => 'No callback registered for this fact',
                ],
            ]);
        }

    
        // Supports API format: "api:source:path"
        if (str_starts_with($callableStr, 'api:')) {
            $parts = explode(':', $callableStr, 3);
            if (count($parts) !== 3) {
                return response()->json(['success'=>false,'message'=>'Invalid API callback format. Expected: api:source:path'], 422);
            }
            [, $source, $path] = $parts;
            
            $sources = (array) config('rule-engine.api_sources', []);
            $cfg = $sources[$source] ?? null;
            
            if (!$cfg) {
                return response()->json(['success'=>false,'message'=>"Unknown API source: {$source}"], 422);
            }
            
            $base = rtrim((string)($cfg['base_url'] ?? ''), '/');
            $timeout = (float)($cfg['timeout'] ?? 2.0);
            $allowed = (array)($cfg['allowed_paths'] ?? []);
            // SSRF safety: path must be in allowlist
            if ($allowed && !in_array($path, $allowed, true)) {
                return response()->json(['success'=>false,'message'=>"API path not allowed for source {$source}: {$path}"], 422);
            }
            
            $url = $base . $path;
            
            // Optimize: If calling same application, call controller directly instead of HTTP
            $appUrl = rtrim(config('app.url', ''), '/');
            if ($base === $appUrl || $base === 'http://localhost:8000' || $base === env('APP_URL')) {
                // Call controller directly to avoid HTTP overhead and timeout issues
                $values = $this->callLocalController($path);
            } else {
                // External API call
                Log::info('API request: ' . $url);
                try {
                    $res = Http::timeout($timeout)->acceptJson()->get($url);
                    if (!$res->successful()) {
                        return response()->json(['success'=>false,'message'=>"API request failed: {$url} ({$res->status()})"], 422);
                    }
                    $values = $res->json();
                } catch (\Exception $e) {
                    return response()->json(['success'=>false,'message'=>"API request error: {$e->getMessage()}"], 422);
                }
            }
        }
        // Supports "Class@method"
        elseif (str_contains($callableStr, '@')) {
            [$class, $method] = explode('@', $callableStr, 2);
            if (!class_exists($class)) {
                return response()->json(['success'=>false,'message'=>"Callback class not found: {$class}"], 422);
            }
            $obj = app($class);
            if (!method_exists($obj, $method)) {
                return response()->json(['success'=>false,'message'=>"Callback method not found: {$class}@{$method}"], 422);
            }
            $values = $obj->{$method}();
        } else {
            if (!is_callable($callableStr)) {
                return response()->json(['success'=>false,'message'=>'Callback is not callable'], 422);
            }
            $values = call_user_func($callableStr);
        }

        $values = is_array($values) ? $values : [];
        // normalize to [{value,label}]
        $norm = [];
        foreach ($values as $v) {
            if (is_array($v) && array_key_exists('value', $v)) {
                $norm[] = ['value' => $v['value'], 'label' => $v['label'] ?? (string)$v['value']];
            } else {
                $norm[] = ['value' => $v, 'label' => (string)$v];
            }
        }

        if ($q !== '') {
            $qq = mb_strtolower($q);
            $norm = array_values(array_filter($norm, function ($it) use ($qq) {
                $v = mb_strtolower((string)($it['value'] ?? ''));
                $l = mb_strtolower((string)($it['label'] ?? ''));
                return str_contains($v, $qq) || str_contains($l, $qq);
            }));
        }

        return response()->json([
            'success' => true,
            'data' => [
                'event' => $eventKey,
                'fact' => $factKey,
                'callback' => $callableStr,
                'values' => $norm,
            ],
        ]);
    }

    /**
     * Call local controller method directly instead of HTTP request
     */
    private function callLocalController(string $path): array
    {
        // Map paths to controller methods
        $pathMap = [
            '/api/v1/automation-rules/callbacks/shipping-companies' => [
                'controller' => AwbCallbacksV1Controller::class,
                'method' => 'shippingCompanies',
            ],
            '/v1/automation-rules/callbacks/shipping-companies' => [
                'controller' => AwbCallbacksV1Controller::class,
                'method' => 'shippingCompanies',
            ],
            '/api/v1/automation-rules/callbacks/payment-types' => [
                'controller' => AwbCallbacksV1Controller::class,
                'method' => 'paymentTypes',
            ],
            '/v1/automation-rules/callbacks/payment-types' => [
                'controller' => AwbCallbacksV1Controller::class,
                'method' => 'paymentTypes',
            ],
        ];

        $mapping = $pathMap[$path] ?? null;
        if (!$mapping) {
            throw new \InvalidArgumentException("Unknown local path: {$path}");
        }

        $controller = app($mapping['controller']);
        $method = $mapping['method'];
        
        if (!method_exists($controller, $method)) {
            throw new \InvalidArgumentException("Method {$method} not found in {$mapping['controller']}");
        }

        $result = $controller->{$method}();
        
        // If result is JsonResponse, get the data
        if ($result instanceof \Illuminate\Http\JsonResponse) {
            return $result->getData(true);
        }
        
        return is_array($result) ? $result : [];
    }
}
