<?php

namespace App\Actions\Server;

use App\Actions\Site\RunQuickCommand;
use App\Models\Command;
use App\Models\CommandExecution;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class McpCommands
{
    public function __construct(private RunQuickCommand $runner) {}

    public function run(Site $site, User $user, string $command): array
    {
        Gate::forUser($user)->authorize('create', [Command::class, $site, $site->server]);

        return $this->summary($this->runner->run($site, $user, ['command' => $command]));
    }

    public function output(Site $site, User $user, int $executionId, int $lines): array
    {
        $execution = CommandExecution::query()
            ->where('server_id', $site->server_id)
            ->whereHas('command', fn ($commands) => $commands->where('site_id', $site->id))
            ->whereKey($executionId)
            ->firstOrFail();
        Gate::forUser($user)->authorize('view', [$execution->command, $site, $site->server]);
        $content = $execution->serverLog?->getContent($lines);

        return [
            'execution' => $this->summary($execution),
            'output' => $content === null ? null : mb_scrub($content, 'UTF-8'),
        ];
    }

    private function summary(CommandExecution $execution): array
    {
        return [
            'id' => $execution->id,
            'command' => $execution->command->command,
            'status' => $execution->status->getText(),
            'status_color' => $execution->status->getColor(),
            'created_at' => $execution->created_at,
        ];
    }
}
