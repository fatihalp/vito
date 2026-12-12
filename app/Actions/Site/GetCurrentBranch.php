<?php

namespace App\Actions\Site;

use App\Models\Site;
use App\SSH\OS\Git;

class GetCurrentBranch
{
    public function get(Site $site): ?string
    {
        return $site->path ? app(Git::class)->currentBranch($site) : null;
    }
}
