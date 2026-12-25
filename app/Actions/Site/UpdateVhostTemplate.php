<?php

namespace App\Actions\Site;

use App\Models\Site;
use Illuminate\Support\Facades\Validator;
use Throwable;

class UpdateVhostTemplate
{
    public function update(Site $site, array $input): void
    {
        $validated = Validator::make($input, [
            'template' => ['required', 'string', 'max:65535'],
        ])->validate();

        $this->apply($site, rtrim($validated['template']) === rtrim($site->webserver()->defaultVhostTemplate()) ? null : $validated['template']);
    }

    public function reset(Site $site): void
    {
        $this->apply($site, null);
    }

    private function apply(Site $site, ?string $template): void
    {
        $previousTemplate = $site->vhost_template;
        $site->update(['vhost_template' => $template]);

        try {
            $site->webserver()->updateVHost($site);
        } catch (Throwable $e) {
            $site->update(['vhost_template' => $previousTemplate]);

            throw $e;
        }
    }
}
