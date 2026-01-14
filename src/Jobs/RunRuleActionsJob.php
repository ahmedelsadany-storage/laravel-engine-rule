<?php

namespace Storageitsolutions\LaravelRuleEngine\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Storageitsolutions\LaravelRuleEngine\Core\ActionRunner;
use Storageitsolutions\LaravelRuleEngine\RuleContext;

/**
 * Runs actions asynchronously.
 * NOTE: $ctx->model is serialized; for large models consider passing IDs and re-hydrate.
 */
class RunRuleActionsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public RuleContext $ctx,
        public array $actionsJson
    ) {}

    public function handle(ActionRunner $runner): void
    {
        $runner->runNow($this->ctx, $this->actionsJson);
    }
}
