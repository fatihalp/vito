<?php

namespace App\Actions\Server;

use App\Enums\ServerStatus;
use App\Jobs\Server\UpdateComposerJob;
use App\Models\Server;
use App\Models\ServerLog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class UpdateComposer
{
    public const string LOG_TYPE = 'upgrade-composer';

    public function update(Server $server): ServerLog
    {
        if ($server->status !== ServerStatus::READY) {
            throw ValidationException::withMessages(['type' => 'The server must be ready to update Composer.']);
        }

        $lock = Cache::lock(self::lockKey($server->id), 7200);
        if (! $lock->get()) {
            throw ValidationException::withMessages(['type' => 'A Composer update is already queued or running.']);
        }

        try {
            $log = ServerLog::newLog($server, self::LOG_TYPE);
            $log->name = "{$server->id}-".Str::ulid().'-'.self::LOG_TYPE.'.log';
            $log->save();

            dispatch(new UpdateComposerJob($log, $server->project_id, $lock->owner()))->onQueue('ssh');

            return $log;
        } catch (Throwable $e) {
            $lock->release();

            if (isset($log) && $log->exists) {
                $log->write('Unable to queue the Composer update.');
            }

            throw $e;
        }
    }

    public static function lockKey(int $serverId): string
    {
        return "update-composer:{$serverId}";
    }
}
