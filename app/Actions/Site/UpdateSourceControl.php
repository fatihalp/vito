<?php

namespace App\Actions\Site;

use App\DTOs\SocketEventDTO;
use App\Events\SocketEvent;
use App\Exceptions\FailedToDeployGitKey;
use App\Exceptions\RepositoryNotFound;
use App\Exceptions\RepositoryPermissionDenied;
use App\Exceptions\SourceControlIsNotConnected;
use App\Http\Resources\SiteResource;
use App\Models\Site;
use App\Models\SourceControl;
use App\SSH\OS\Git;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class UpdateSourceControl
{
    public function update(Site $site, array $input): void
    {
        try {
            Cache::lock('site-source-control:'.$site->id, 300)->block(1, function () use ($site, $input): void {
                $this->switchConnection($site->refresh(), $input);
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages([
                'source_control' => 'A Git connection change is already in progress for this site.',
            ]);
        }
    }

    private function switchConnection(Site $site, array $input): void
    {
        Validator::make($input, [
            'source_control' => ['integer', ...SourceControl::siteValidationRules($site->server)],
            'repository' => ['nullable', 'string'],
            'branch' => ['nullable', 'string'],
        ])->validate();

        $newSourceControlId = (int) $input['source_control'];
        $newRepository = array_key_exists('repository', $input) && trim((string) $input['repository']) !== ''
            ? trim((string) $input['repository'])
            : $site->repository;
        $newBranch = array_key_exists('branch', $input) && trim((string) $input['branch']) !== ''
            ? trim((string) $input['branch'])
            : $site->branch;

        if (! $newRepository || ! preg_match('~\A[A-Za-z0-9_.-]+(?:/[A-Za-z0-9_.-]+)+\z~', $newRepository)
            || array_intersect(explode('/', $newRepository), ['.', '..'])) {
            throw ValidationException::withMessages([
                'repository' => 'Select a valid repository.',
            ]);
        }

        if (
            $site->source_control_id === $newSourceControlId
            && $site->repository === $newRepository
            && $site->branch === $newBranch
        ) {
            return;
        }

        $newSourceControl = SourceControl::usableForServer($site->server)->find($newSourceControlId);
        if (! $newSourceControl instanceof SourceControl) {
            throw ValidationException::withMessages([
                'source_control' => 'Source control not found',
            ]);
        }

        try {
            $newSourceControl->getRepo($newRepository);
        } catch (SourceControlIsNotConnected) {
            throw ValidationException::withMessages([
                'source_control' => 'Source control is not connected',
            ]);
        } catch (RepositoryPermissionDenied) {
            throw ValidationException::withMessages([
                'repository' => 'You do not have permission to access this repository',
            ]);
        } catch (RepositoryNotFound) {
            throw ValidationException::withMessages([
                'repository' => 'Repository not found',
            ]);
        }

        $previousSite = clone $site;
        $oldSourceControl = $site->sourceControl;
        $oldRepository = $site->repository;
        $oldDeployKeyId = $site->type_data['deploy_key_id'] ?? null;
        $oldKeyName = $site->type_data['deploy_key_name'] ?? null;
        $oldGitHook = $site->gitHook;

        $sameRepository = $oldSourceControl && $oldRepository && $this->sameRepository($oldSourceControl, $oldRepository, $newSourceControl, $newRepository);
        $keepDeployKey = $sameRepository && $oldDeployKeyId && ! $newSourceControl->isGithubApp();
        $newDeployKeyId = null;
        $newKeyName = null;
        $keyGenerated = false;
        $remoteUpdateStarted = false;

        $site->source_control_id = $newSourceControl->id;
        $site->repository = $newRepository;
        $site->branch = $newBranch;
        $site->setRelation('sourceControl', $newSourceControl);

        try {
            if (! $keepDeployKey && ! $newSourceControl->isGithubApp()) {
                $newKeyName = 'site_'.$site->id.'_'.Str::lower(Str::random(16));
                $os = $site->server->os();
                $os->generateSSHKey($newKeyName, $site);
                $keyGenerated = true;
                $newDeployKeyId = $newSourceControl->provider()->deployKey(
                    $site->getDeployKeyName(),
                    $newRepository,
                    $os->readSSHKey($newKeyName, $site),
                );

                if ($newDeployKeyId === '') {
                    throw new FailedToDeployGitKey;
                }
            }

            if (! $keepDeployKey) {
                $site->jsonUpdate('type_data', 'deploy_key_id', $newDeployKeyId, save: false);
                $site->jsonUpdate('type_data', 'deploy_key_name', $newKeyName, save: false);
            }

            $remoteUpdateStarted = true;
            app(Git::class)->setRemote($site);
            if (! $site->save()) {
                throw new RuntimeException('Could not save the Git connection');
            }
        } catch (Throwable $e) {
            $remoteRestored = ! $remoteUpdateStarted || $this->restoreRemote($previousSite);
            if ($newDeployKeyId && $remoteRestored) {
                $this->deleteDeployKey($site, $newSourceControl, (string) $newDeployKeyId, $newRepository);
            }
            if ($keyGenerated && $remoteRestored) {
                $this->deleteKeyPair($site, $newKeyName);
            }

            Log::error('Failed to switch site source control', [
                'site_id' => $site->id,
                'exception_type' => $e::class,
                'remote_restored' => $remoteRestored,
            ]);

            throw ValidationException::withMessages([
                'source_control' => $e instanceof FailedToDeployGitKey
                    ? 'The source control provider could not register the deploy key. Check that the connection can manage deploy keys for this repository.'
                    : 'Vito could not update the Git connection. Check the site logs for details.',
            ]);
        }

        if (! $keepDeployKey && $oldDeployKeyId && $oldSourceControl && $oldRepository) {
            $this->deleteDeployKey($site, $oldSourceControl, (string) $oldDeployKeyId, $oldRepository);
        }
        if (! $keepDeployKey && is_string($oldKeyName) && str_starts_with($oldKeyName, 'site_'.$site->id.'_')) {
            $this->deleteKeyPair($site, $oldKeyName);
        }

        if ($oldGitHook && ($oldSourceControl?->id !== $newSourceControl->id || $oldRepository !== $newRepository)) {
            try {
                $oldGitHook->setRelation('site', $previousSite);
                $oldGitHook->destroyHook();
            } catch (Throwable) {
                Log::warning('Failed to destroy old git hook on source-control swap', [
                    'site_id' => $site->id,
                ]);
            }
        }

        SocketEvent::dispatch(new SocketEventDTO(
            projectId: $site->server->project_id,
            type: 'site.updated',
            data: new SiteResource($site->refresh()),
        ));
    }

    private function deleteDeployKey(Site $site, SourceControl $sourceControl, string $keyId, string $repository): void
    {
        try {
            $sourceControl->provider()->deleteDeployKey($keyId, $repository);
        } catch (Throwable) {
            Log::warning('Failed to delete deploy key on source-control swap', [
                'site_id' => $site->id,
                'deploy_key_id' => $keyId,
            ]);
        }
    }

    private function sameRepository(SourceControl $oldSourceControl, string $oldRepository, SourceControl $newSourceControl, string $newRepository): bool
    {
        if ($oldSourceControl->provider !== $newSourceControl->provider) {
            return false;
        }

        $oldUrl = $oldSourceControl->provider()->repositoryWebUrl($oldRepository);
        $newUrl = $newSourceControl->provider()->repositoryWebUrl($newRepository);

        return $newSourceControl->provider === 'github'
            ? strcasecmp($oldUrl, $newUrl) === 0
            : $oldUrl === $newUrl;
    }

    private function deleteKeyPair(Site $site, string $keyName): void
    {
        try {
            $site->server->os()->deleteSSHKeyPair($keyName, $site);
        } catch (Throwable) {
            Log::warning('Failed to remove site deploy key files', ['site_id' => $site->id]);
        }
    }

    private function restoreRemote(Site $site): bool
    {
        if (! $site->sourceControl || ! $site->repository) {
            return false;
        }

        try {
            app(Git::class)->setRemote($site);

            return true;
        } catch (Throwable) {
            return false;
        }
    }
}
