<?php

namespace App\Actions\Site;

use App\Models\Site;
use Illuminate\Support\Facades\Validator;

class UpdateForceSsl
{
    public function update(Site $site, array $input): bool
    {
        $validated = Validator::make($input, ['enabled' => ['required', 'boolean']])->validate();

        $site->force_ssl = (bool) $validated['enabled'];
        $site->save();
        $site->webserver()->updateVHost($site);

        return $site->force_ssl;
    }
}
