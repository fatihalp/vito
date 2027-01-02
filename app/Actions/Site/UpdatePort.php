<?php

namespace App\Actions\Site;

use App\Enums\WorkerStatus;
use App\Models\Site;
use App\SiteTypes\AbstractCompiledSiteType;
use Illuminate\Support\Facades\Validator;

class UpdatePort
{
    
    public function update(Site $site, array $input): void
    {
        $validated = Validator::make($input, [
            'port' => ['required', 'integer', 'between:1024,65535'],
        ])->validate();

        $type = $site->type();
        $followsPort = $type instanceof AbstractCompiledSiteType && $type->usesDefaultStartCommand();

        $site->port = (int) $validated['port'];

        if ($followsPort) {
            app(UpdateStartCommand::class)->update($site, [
                'start_command' => $type->defaultStartCommand(),
                'restart' => $type->bootstrapWorker()?->status !== WorkerStatus::STOPPED,
            ]);
        }

        $site->save();

        $site->webserver()->updateVHost($site);

        app(BroadcastSiteUpdate::class)->broadcast($site);
    }
}
