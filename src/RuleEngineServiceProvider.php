<?php

namespace Storageitsolutions\LaravelRuleEngine;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Storageitsolutions\LaravelRuleEngine\Core\ActionRunner;
use Storageitsolutions\LaravelRuleEngine\Core\ConditionEvaluator;
use Storageitsolutions\LaravelRuleEngine\Core\Operands\ApiOperandResolver;
use Storageitsolutions\LaravelRuleEngine\Core\Operands\CallbackOperandResolver;
use Storageitsolutions\LaravelRuleEngine\Core\Operands\FactOperandResolver;
use Storageitsolutions\LaravelRuleEngine\Core\Operands\FieldOperandResolver;
use Storageitsolutions\LaravelRuleEngine\Core\Operands\LiteralOperandResolver;
use Storageitsolutions\LaravelRuleEngine\Core\Operands\ModelFieldTypeProvider;
use Storageitsolutions\LaravelRuleEngine\Core\Operands\OperandResolverRegistry;
use Storageitsolutions\LaravelRuleEngine\Core\Operands\PairCoercer;
use Storageitsolutions\LaravelRuleEngine\Core\Operands\ValueCaster;
use Storageitsolutions\LaravelRuleEngine\Core\Operators\EqualsOperator;
use Storageitsolutions\LaravelRuleEngine\Core\Operators\GreaterOrEqualOperator;
use Storageitsolutions\LaravelRuleEngine\Core\Operators\GreaterThanOperator;
use Storageitsolutions\LaravelRuleEngine\Core\Operators\InOperator;
use Storageitsolutions\LaravelRuleEngine\Core\Operators\LessOrEqualOperator;
use Storageitsolutions\LaravelRuleEngine\Core\Operators\LessThanOperator;
use Storageitsolutions\LaravelRuleEngine\Core\Operators\NotEqualsOperator;
use Storageitsolutions\LaravelRuleEngine\Core\Operators\NotInOperator;
use Storageitsolutions\LaravelRuleEngine\Core\Operators\OperatorRegistry;
use Storageitsolutions\LaravelRuleEngine\Core\RuleValidator;
use Storageitsolutions\LaravelRuleEngine\Core\RulesRepository;
use Storageitsolutions\LaravelRuleEngine\Core\TriggerDispatcher;
use Storageitsolutions\LaravelRuleEngine\Core\Triggers\TriggerHandlerInvoker;
use Storageitsolutions\LaravelRuleEngine\Core\Triggers\TriggerRegistry;
use Storageitsolutions\LaravelRuleEngine\Models\Rule;
use Storageitsolutions\LaravelRuleEngine\Models\RuleTrigger;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationEvent;
use Storageitsolutions\LaravelRuleEngine\Models\AutomationRule;
use Storageitsolutions\LaravelRuleEngine\Registries\ActionRegistry;
use Storageitsolutions\LaravelRuleEngine\Registries\CallbackRegistry;
use Storageitsolutions\LaravelRuleEngine\Registries\FactRegistry;

class RuleEngineServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/rule-engine.php', 'rule-engine');

        $this->app->singleton(ActionRegistry::class, fn() => new ActionRegistry());
        $this->app->singleton(CallbackRegistry::class, fn() => new CallbackRegistry());

        // Casting & typing
        $this->app->singleton(ValueCaster::class, fn() => new ValueCaster());
        $this->app->singleton(ModelFieldTypeProvider::class, fn() => new ModelFieldTypeProvider());
        $this->app->singleton(PairCoercer::class, fn($app) => new PairCoercer($app->make(ValueCaster::class)));

        // Triggers & facts
        $this->app->singleton(TriggerRegistry::class, fn() => new TriggerRegistry());
        $this->app->singleton(TriggerHandlerInvoker::class, fn() => new TriggerHandlerInvoker());
        $this->app->singleton(FactRegistry::class, fn($app) => new FactRegistry($app->make(ValueCaster::class)));

        // Operand resolvers
        $this->app->singleton(OperandResolverRegistry::class, function ($app) {
            return new OperandResolverRegistry(
                new FieldOperandResolver($app->make(ModelFieldTypeProvider::class), $app->make(ValueCaster::class)),
                new LiteralOperandResolver($app->make(ValueCaster::class)),
                new FactOperandResolver($app->make(FactRegistry::class), $app->make(ValueCaster::class)),
                new CallbackOperandResolver($app->make(CallbackRegistry::class), $app->make(ValueCaster::class)),
                new ApiOperandResolver($app->make(ValueCaster::class)),
            );
        });

        // Operators (classes)
        $this->app->singleton(OperatorRegistry::class, function () {
            $eq = new EqualsOperator();
            return new OperatorRegistry(
                $eq,
                new NotEqualsOperator($eq),
                new GreaterThanOperator(),
                new LessThanOperator(),
                new GreaterOrEqualOperator(),
                new LessOrEqualOperator(),
                new InOperator(),
                new NotInOperator(new InOperator()),
            );
        });

        $this->app->singleton(ConditionEvaluator::class, function ($app) {
            return new ConditionEvaluator(
                $app->make(OperandResolverRegistry::class),
                $app->make(OperatorRegistry::class),
                $app->make(PairCoercer::class),
            );
        });

        $this->app->singleton(RulesRepository::class, fn() => new RulesRepository());

        $this->app->singleton(RuleValidator::class, function ($app) {
            return new RuleValidator(
                $app->make(OperatorRegistry::class),
                $app->make(TriggerRegistry::class),
                $app->make(FactRegistry::class),
            );
        });

        $this->app->singleton(ActionRunner::class, function ($app) {
            return new ActionRunner(
                $app->make(ActionRegistry::class),
                $app->make(CallbackRegistry::class),
            );
        });

        $this->app->singleton(TriggerDispatcher::class, function ($app) {
            return new TriggerDispatcher(
                $app->make(RulesRepository::class),
                $app->make(ConditionEvaluator::class),
                $app->make(ActionRunner::class),
                $app->make(RuleValidator::class),
                $app->make(TriggerRegistry::class),
                $app->make(TriggerHandlerInvoker::class),
            );
        });

        $this->app->singleton('rule-engine', function ($app) {
            return new RuleEngineManager(
                $app->make(ActionRegistry::class),
                $app->make(CallbackRegistry::class),
            );
        });
    }

    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'rule-engine');

        $this->publishes([
            __DIR__ . '/../config/rule-engine.php' => config_path('rule-engine.php'),
        ], 'rule-engine-config');

        if (!class_exists('CreateRulesTable')) {
            $this->publishes([
                __DIR__ . '/../database/migrations/' => database_path('migrations'),
            ], 'rule-engine-migrations');
        }

        $this->loadRoutesFrom(__DIR__ . '/../routes/api.php');
        $this->loadRoutesFrom(__DIR__ . '/../routes/v1.php');

        // Auto-register actions/callbacks classes (for UI + runtime)
        $actionsClass = config('rule-engine.ui.actions_class');
        if (is_string($actionsClass) && $actionsClass && class_exists($actionsClass)) {
            $instance = app($actionsClass);
            app(\Storageitsolutions\LaravelRuleEngine\Registries\ActionRegistry::class)->registerFromObject($instance);
        }

        $callbacksClass = config('rule-engine.ui.callbacks_class');
        if (is_string($callbacksClass) && $callbacksClass && class_exists($callbacksClass)) {
            $instance = app($callbacksClass);
            app(\Storageitsolutions\LaravelRuleEngine\Registries\CallbackRegistry::class)->use($instance);
        }



        // Auto hook Eloquent events (created/updated/deleted)
        // Use Event facade with proper event name format for Laravel
        Event::listen('eloquent.created: *', function ($eventName, $data) {
            $model = is_array($data) && isset($data[0]) ? $data[0] : $data;
            if ($model instanceof Model) {
                $ignore = config('rule-engine.ignore_models', []);
                if (!in_array(get_class($model), $ignore, true)) {
                    try {
                        app(TriggerDispatcher::class)->handleEloquentEvent('created', $model);
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::error('Rule engine error on model created', [
                            'model' => get_class($model),
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString(),
                        ]);
                    }
                }
            }
        });

        Event::listen('eloquent.updated: *', function ($eventName, $data) {
            $model = is_array($data) && isset($data[0]) ? $data[0] : $data;
            if ($model instanceof Model) {
                $ignore = config('rule-engine.ignore_models', []);
                if (!in_array(get_class($model), $ignore, true)) {
                    try {
                        app(TriggerDispatcher::class)->handleEloquentEvent('updated', $model);
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::error('Rule engine error on model updated', [
                            'model' => get_class($model),
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }
        });

        Event::listen('eloquent.deleted: *', function ($eventName, $data) {
            $model = is_array($data) && isset($data[0]) ? $data[0] : $data;
            if ($model instanceof Model) {
                $ignore = config('rule-engine.ignore_models', []);
                if (!in_array(get_class($model), $ignore, true)) {
                    try {
                        app(TriggerDispatcher::class)->handleEloquentEvent('deleted', $model);
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::error('Rule engine error on model deleted', [
                            'model' => get_class($model),
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            }
        });

        // Flush rules cache on changes
        Rule::saved(function (Rule $rule) {
            app(RulesRepository::class)->flushCacheFor($rule->model, $rule->event);
            if ($rule->trigger_key) app(RulesRepository::class)->flushCacheForTrigger($rule->trigger_key);
        });
        Rule::deleted(function (Rule $rule) {
            app(RulesRepository::class)->flushCacheFor($rule->model, $rule->event);
            if ($rule->trigger_key) app(RulesRepository::class)->flushCacheForTrigger($rule->trigger_key);
        });
        // Flush triggers cache when triggers change
        RuleTrigger::saved(function (RuleTrigger $t) {
            app(TriggerRegistry::class)->clearCache();
        });
        RuleTrigger::deleted(function (RuleTrigger $t) {
            app(TriggerRegistry::class)->clearCache();
        });

        // Flush triggers cache when automation events change
        AutomationEvent::saved(function (AutomationEvent $t) {
            app(TriggerRegistry::class)->clearCache();
        });
        AutomationEvent::deleted(function (AutomationEvent $t) {
            app(TriggerRegistry::class)->clearCache();
        });

        // Flush rules cache when automation rules change
        AutomationRule::saved(function (AutomationRule $r) {
            app(RulesRepository::class)->flushCacheForTrigger($r->event);
        });
        AutomationRule::deleted(function (AutomationRule $r) {
            app(RulesRepository::class)->flushCacheForTrigger($r->event);
        });
    }
}
