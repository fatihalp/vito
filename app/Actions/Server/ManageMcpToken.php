<?php

namespace App\Actions\Server;

use App\Models\Server;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ManageMcpToken
{
    public function reveal(Server $server, User $user, int $tokenId): string
    {
        $token = $server->mcpTokens()
            ->where('project_id', $server->project_id)
            ->where('user_id', $user->id)
            ->findOrFail($tokenId);

        return $token->encrypted_token ?? throw ValidationException::withMessages([
            'token' => 'Rotate this legacy token to reveal its replacement.',
        ]);
    }

    public function update(Server $server, User $user, array $input, bool $revoke = false): array
    {
        $data = Validator::make($input, ['token_id' => ['present', 'nullable', 'integer', 'min:1']])->validate();

        return DB::transaction(function () use ($server, $user, $data, $revoke): array {
            $currentServer = Server::query()->whereKey($server->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($user)->authorize('manageMcp', $currentServer);

            $currentToken = $currentServer->mcpTokens()->where('user_id', $user->id)->first();
            $expectedId = isset($data['token_id']) ? (int) $data['token_id'] : null;
            if ($currentServer->project_id !== $server->project_id || $currentToken?->id !== $expectedId) {
                throw ValidationException::withMessages([
                    'token_id' => 'MCP access changed. Reload the settings before trying again.',
                ]);
            }

            $currentToken?->delete();

            if ($revoke) {
                return ['token_id' => null];
            }

            $secret = 'vito_mcp_'.bin2hex(random_bytes(32));
            $token = $currentServer->mcpTokens()->create([
                'project_id' => $currentServer->project_id,
                'user_id' => $user->id,
                'token_hash' => hash('sha256', $secret),
                'encrypted_token' => $secret,
            ]);

            return ['token_id' => $token->id, 'token' => $secret];
        });
    }
}
