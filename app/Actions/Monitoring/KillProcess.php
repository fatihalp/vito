<?php

namespace App\Actions\Monitoring;

use App\Models\Server;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class KillProcess
{
    public const string PROCESS_CHANGED = 'VITO_PROCESS_CHANGED';

    public function handle(Server $server, array $input): int
    {
        $validated = Validator::make($input, [
            'pid' => ['required', 'integer', 'min:2'],
            'user' => ['required', 'string', 'max:64'],
        ])->validate();

        $pid = (int) $validated['pid'];
        $output = $server->ssh()->exec(view('ssh.os.kill-process', ['pid' => $pid, 'user' => $validated['user']]));

        if (str_contains($output, self::PROCESS_CHANGED)) {
            throw ValidationException::withMessages([
                'pid' => "Process #{$pid} has ended or now belongs to another user. Refresh the list and try again.",
            ]);
        }

        return $pid;
    }
}
