<?php

namespace App\Actions\Server;

use App\Actions\Worker\EditWorker;
use App\Actions\Worker\GetWorkerLogs;
use App\Enums\WorkerStatus;
use App\Http\Resources\WorkerResource;
use App\Models\Server;
use App\Models\User;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class McpWorkers
{
    private const array EDITABLE_FIELDS = ['name', 'command', 'directory', 'auto_start', 'auto_restart', 'numprocs'];

    public function __construct(private EditWorker $editor, private GetWorkerLogs $logReader) {}

    public function list(Server $server, User $user, int $page, ?int $workerId): array
    {
        Gate::forUser($user)->authorize('viewAny', [Worker::class, $server]);

        $workers = $this->query($server)
            ->with(['site', 'creator'])
            ->when($workerId !== null, fn ($query) => $query->whereKey($workerId))
            ->orderBy('id')
            ->simplePaginate(25, page: $page);

        return [
            'workers' => $workers->getCollection()->map(
                fn (Worker $worker): array => Arr::except((new WorkerResource($worker))->resolve(), ['creator']),
            )->all(),
            'next_page' => $workers->hasMorePages() ? $workers->currentPage() + 1 : null,
        ];
    }

    public function logs(Server $server, User $user, int $workerId, int $lines): array
    {
        $worker = $this->query($server)->whereKey($workerId)->firstOrFail();
        Gate::forUser($user)->authorize('view', [$worker, $server]);

        return [
            'worker_id' => $worker->id,
            'logs' => mb_scrub($this->logReader->getLogs($worker, $lines), 'UTF-8'),
        ];
    }

    public function update(Server $server, User $user, int $workerId, array $changes): Worker
    {
        $changes = Validator::make(['changes' => $changes], [
            'changes' => ['required', 'array:'.implode(',', self::EDITABLE_FIELDS)],
            'changes.numprocs' => ['sometimes', 'integer', 'min:1'],
        ])->validate()['changes'];

        return DB::transaction(function () use ($server, $user, $workerId, $changes): Worker {
            $worker = $this->query($server)->whereKey($workerId)->lockForUpdate()->firstOrFail();
            Gate::forUser($user)->authorize('update', [$worker, $server]);

            if (! in_array($worker->status, [WorkerStatus::RUNNING, WorkerStatus::STOPPED, WorkerStatus::FAILED], true)) {
                throw ValidationException::withMessages(['worker_id' => 'The worker has an operation in progress.']);
            }

            return $this->editor->edit($worker, array_replace($worker->only([...self::EDITABLE_FIELDS, 'user']), $changes));
        });
    }

    private function query(Server $server): HasMany
    {
        return $server->workers()->where(fn ($workers) => $workers->whereNull('site_id')
            ->orWhereHas('site.server', fn ($servers) => $servers->where('project_id', $server->project_id)));
    }
}
