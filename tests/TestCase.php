<?php

namespace Storageitsolutions\LaravelRuleEngine\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Storageitsolutions\LaravelRuleEngine\RuleEngineServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app)
    {
        return [RuleEngineServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('cache.default', 'array');
        $app['config']->set('queue.default', 'sync');
        $app['config']->set('rule-engine.log_runs', true);
        $app['config']->set('rule-engine.queue_actions', false);
    }

    protected function defineDatabaseMigrations(): void
    {
        // package migrations: rules + rule_runs
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        // a test model table
        Schema::create('shipping_awbs', function (Blueprint $table) {
            $table->id();
            $table->string('shipper_city')->nullable();
            $table->string('consignee_city')->nullable();
            $table->string('type')->nullable();
            $table->decimal('price', 12, 2)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('shipping_company')->nullable();
            $table->timestamps();
        });
    }
}
