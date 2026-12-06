<?php

namespace App\Actions\Server;

use App\Enums\ServerStatus;
use App\Jobs\Server\UpdateJob;
use App\Models\Server;
use App\Models\ServerLog;
use Illuminate\Support\Facades\Validator;

class Update
{
    public function trigger(Server $server, array $input): array
    {
        $validated = Validator::make($input, [
            'type' => ['sometimes', 'required', 'in:os,kernel,composer'],
        ])->validate();

        $type = $validated['type'] ?? 'os';
        if ($type === 'composer') {
            return ['log' => app(UpdateComposer::class)->update($server)];
        }

        if ($server->status === ServerStatus::UPDATING) {
            return ['log' => $this->latestLog($server), 'already_running' => true];
        }

        $log = $type === 'kernel'
            ? app(UpdateKernel::class)->updateKernel($server)
            : $this->update($server);

        return ['log' => $log];
    }

    public function latestLog(Server $server): ?ServerLog
    {
        return $server->logs()
            ->whereIn('type', ['upgrade', 'upgrade-kernel', UpdateComposer::LOG_TYPE])
            ->latest('id')
            ->first();
    }

    public function update(Server $server, bool $notify = false): ServerLog
    {
        $server->status = ServerStatus::UPDATING;
        $server->save();
        app(BroadcastServerUpdate::class)->broadcast($server);

        $log = ServerLog::newLog($server, 'upgrade');
        $log->save();

        dispatch(new UpdateJob($server, $notify, $log))->onQueue('ssh');

        return $log;
    }
}
