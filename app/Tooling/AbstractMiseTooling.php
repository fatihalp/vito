<?php

namespace App\Tooling;

use App\Models\Site;
use App\SSH\Mise\Mise;

abstract class AbstractMiseTooling extends AbstractTooling
{
    
    public function install(Site $site, string $version): void
    {
        $mise = new Mise($site->server);
        $mise->ensureInstalled($this->minimumMiseVersion($version));
        $mise->installRuntime($site, static::id(), $version);
    }

    
    public function uninstall(Site $site): void
    {
        new Mise($site->server)->uninstallRuntime($site, static::id());
    }

    public function pathContributions(Site $site): array
    {
        return ['/home/'.$site->user.'/.local/share/mise/shims'];
    }

    protected function minimumMiseVersion(string $version): ?string
    {
        return null;
    }
}
