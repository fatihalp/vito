<?php

namespace App\SourceControlProviders;

use App\Exceptions\AppError;
use App\Exceptions\RepositoryNotFound;
use App\Exceptions\RepositoryPermissionDenied;
use App\Exceptions\SourceControlIsNotConnected;
use App\Models\SourceControl;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Throwable;

abstract class AbstractSourceControlProvider implements SourceControlProvider
{
    public function __construct(protected SourceControl $sourceControl) {}

    protected function friendlyFetchError(Throwable $e, string $providerLabel, string $action): AppError
    {
        if ($e instanceof RequestException && in_array($e->response->status(), [401, 403], true)) {
            return new AppError("Your {$providerLabel} connection has expired or is no longer valid. Please reconnect it from Source Control settings.");
        }

        return new AppError("Unable to {$action} from {$providerLabel} right now. Please try again in a moment.");
    }

    public function createRules(array $input): array
    {
        return [
            'token' => 'required',
        ];
    }

    public function createData(array $input): array
    {
        return [
            'token' => $input['token'] ?? '',
        ];
    }

    public function data(): array
    {
        
        $token = $this->sourceControl->access_token ?? '';

        return [
            'token' => $this->sourceControl->provider_data['token'] ?? $token,
        ];
    }

    
    protected function handleResponseErrors(Response $res, string $repo): void
    {
        if ($res->status() == 401) {
            throw new SourceControlIsNotConnected('Source control is not connected: the access token was rejected.');
        }

        if ($res->status() == 404) {
            throw new RepositoryNotFound("Repository {$repo} was not found.");
        }

        if ($res->status() == 403) {
            throw new RepositoryPermissionDenied("Access to repository {$repo} was denied.");
        }
    }

    public function getWebhookBranch(array $payload): string
    {
        $isBranchDeletion = ! empty($payload['deleted']) || ($payload['after'] ?? '') === str_repeat('0', 40);
        if ($isBranchDeletion) {
            return '';
        }

        return str($payload['ref'] ?? '')->after('refs/heads/')->toString();
    }

    public function getSshPort(): int
    {
        return 22;
    }

    
    public static function editableFields(): array
    {
        return [];
    }

    
    public function editRules(array $input): array
    {
        return [];
    }

    
    public function editData(array $input): array
    {
        return $this->sourceControl->provider_data ?? [];
    }

    
    protected function sshPortRules(): array
    {
        return ['sometimes', 'nullable', 'integer', 'min:1', 'max:65535'];
    }

    protected function normalizeSshPort(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 22;
        }

        return (int) $value;
    }

    public function canManageDeployKeys(string $repo): bool
    {
        return true;
    }

    public function getRepos(bool $useCache = true): array
    {
        return [];
    }

    public function getBranches(string $repo, bool $useCache = true): array
    {
        return [];
    }

    public function getFile(string $repo, string $path, ?string $branch = null): ?string
    {
        return null;
    }
}
