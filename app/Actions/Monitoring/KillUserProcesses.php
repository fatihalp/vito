<?php

namespace App\Actions\Monitoring;

use App\Models\Server;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class KillUserProcesses
{
    private const PROTECTED_USERS = [
        'root', 'daemon', 'sys', 'sync', 'games', 'man', 'lp', 'mail',
        'news', 'uucp', 'proxy', 'www-data', 'backup', 'list', 'irc',
        'nobody', 'systemd-network', 'systemd-resolve', 'messagebus',
        'sshd', 'vito',
    ];

    public function handle(Server $server, array $input): string
    {
        $validated = Validator::make($input, [
            'user' => ['required', 'string', 'max:64', 'regex:/\A[a-zA-Z0-9_.-]+\z/', Rule::notIn([...self::PROTECTED_USERS, $server->getSshUser()])],
        ], [
            'user.regex' => 'Invalid username provided.',
            'user.not_in' => 'Cannot kill processes for a system user.',
        ])->validate();

        $escapedUser = escapeshellarg($validated['user']);
        $server->ssh()->exec("sudo pkill -9 -u {$escapedUser} 2>/dev/null || sudo killall -9 -u {$escapedUser} 2>/dev/null || true");

        return $validated['user'];
    }
}
