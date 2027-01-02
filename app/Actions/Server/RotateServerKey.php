<?php

namespace App\Actions\Server;

use App\Jobs\Server\RotateServerKeyJob;
use App\Models\Server;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class RotateServerKey
{
    public function start(Server $server): void
    {
        if ($server->is_self || ! $server->isReady()) {
            throw ValidationException::withMessages([
                'server' => 'The SSH key can only be rotated on a ready server other than the panel itself.',
            ]);
        }

        $this->remember($server, ['rotating' => true, 'error' => null]);
        app(BroadcastServerUpdate::class)->broadcast($server);
        dispatch(new RotateServerKeyJob($server))->onQueue('ssh');
    }

    public function run(Server $server): void
    {
        $this->ensureAddressIsUnique($server);

        $key = $server->sshKey();
        $nextPrivate = $key['private_key_path'].'.next';
        $nextPublic = $nextPrivate.'.pub';
        $previousPublic = $key['private_key_path'].'.previous.pub';

        if (! File::exists($nextPrivate)) {
            $this->removePreviousKey($server, $previousPublic);
            generate_key_pair($nextPrivate);
        }

        generate_public_key($nextPrivate, $nextPublic);
        $nextKey = trim(File::get($nextPublic));

        foreach ($this->usersWithKey($server, $key['public_key']) as $user) {
            $server->os()->deploySSHKey($nextKey, $user);
        }
        $server->ssh()->usingKey($nextPrivate)->connect();

        if (! File::exists($previousPublic)) {
            File::copy($key['public_key_path'], $previousPublic);
        }
        File::move($nextPublic, $key['public_key_path']);
        File::move($nextPrivate, $key['private_key_path']);
        $this->remember($server, ['rotated_at' => now()->toISOString()]);

        $this->removePreviousKey($server, $previousPublic);
        $this->finish($server);
    }

    public function finish(Server $server, ?string $error = null): void
    {
        $this->remember($server, ['rotating' => false, 'error' => $error]);
        app(BroadcastServerUpdate::class)->broadcast($server);
    }

    private function removePreviousKey(Server $server, string $previousPublic): void
    {
        if (! File::exists($previousPublic)) {
            return;
        }

        $previousKey = trim(File::get($previousPublic));

        if ($this->keyBody($previousKey) === $this->keyBody($server->sshKey()['public_key'])) {
            throw new RuntimeException('The previous SSH key is still in use, so it was not removed.');
        }

        foreach ($this->usersWithKey($server, $previousKey) as $user) {
            $server->os()->deleteSSHKey($previousKey, $user);
        }
        $server->ssh()->connect();

        File::delete($previousPublic);
    }

    private function keyBody(string $publicKey): string
    {
        return explode(' ', $publicKey)[1];
    }

    private function usersWithKey(Server $server, string $publicKey): array
    {
        $output = $server->ssh('root')->exec(view('ssh.os.users-with-key', ['keyBody' => $this->keyBody($publicKey)]));

        return preg_split('/\s+/', $output, flags: PREG_SPLIT_NO_EMPTY);
    }

    private function ensureAddressIsUnique(Server $server): void
    {
        $other = Server::query()
            ->whereKeyNot($server->id)
            ->where('ip', $server->ip)
            ->where('port', $server->port)
            ->first();

        if ($other) {
            throw new RuntimeException("Server #{$other->id} has the same address and would lose its access.");
        }
    }

    private function remember(Server $server, array $changes): void
    {
        $server->refresh();
        $server->jsonUpdate('feature_data', 'panel_key', [...$server->feature_data['panel_key'] ?? [], ...$changes]);
    }
}
