<?php

namespace App\Actions\Site;

use App\Models\Site;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class DeleteSite
{
    public function delete(Site $site, array $input): void
    {
        if ($site->isSelf()) {
            throw ValidationException::withMessages([
                'domain' => 'The Vito application site cannot be deleted.',
            ]);
        }

        $this->validate($site, $input);

        if ($site->sourceControl && isset($site->type_data['deploy_key_id'])) {
            try {
                $site->sourceControl->provider()->deleteDeployKey(
                    $site->type_data['deploy_key_id'],
                    $site->repository,
                );
            } catch (Throwable $e) {
                Log::warning('Failed to delete deploy key from source control', [
                    'site_id' => $site->id,
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        $this->deleteSshKey($site);

        $iuser = $site->isolatedUser;
        $isLastSibling = ! $site->userSharedWithSiblings();

        $site->delete();

        if ($isLastSibling) {
            $iuser?->delete();
        }
    }

    private function deleteSshKey(Site $site): void
    {
        $keyName = $site->getSshKeyName();

        if (! str_starts_with($keyName, 'site_')) {
            return;
        }

        try {
            $site->server->os()->deleteSSHKeyPair($keyName, $site);
        } catch (Throwable $e) {
            Log::warning('Site SSH key cleanup failed; continuing site deletion.', [
                'site_id' => $site->id,
                'exception' => $e::class,
            ]);
        }
    }

    private function validate(Site $site, array $input): void
    {
        Validator::make($input, [
            'domain' => [
                'required',
                Rule::in($site->domain),
            ],
            'force' => [
                'nullable',
                'boolean',
            ],
        ])->validate();
    }
}
