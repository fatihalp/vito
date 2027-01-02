<?php

namespace App\Actions\Site;

use App\Actions\Worker\ManageWorker;
use App\Models\Site;
use App\SiteTypes\AbstractProxiedSiteType;
use Illuminate\Support\Facades\Validator;

class UpdateStartCommand
{
    
    public function update(Site $site, array $input): WorkerStartCommandUpdateResult
    {
        $validated = Validator::make($input, [
            'start_command' => ['required', 'string', 'max:255', 'not_regex:/[\r\n]/'],
            'restart' => ['sometimes', 'boolean'],
        ])->validate();

        $type = $site->type();
        $worker = $type instanceof AbstractProxiedSiteType ? $type->bootstrapWorker() : null;

        if ($worker === null) {
            $site->jsonUpdate('type_data', 'start_command', $validated['start_command']);

            return WorkerStartCommandUpdateResult::PreFirstDeploy;
        }

        $worker->command = $validated['start_command'];

        $processManager = $site->server->processManager()->handler();
        $processManager->writeConfig($worker);

        $worker->save();
        $site->jsonUpdate('type_data', 'start_command', $validated['start_command']);

        if ($validated['restart'] ?? false) {
            app(ManageWorker::class)->restart($worker);

            return WorkerStartCommandUpdateResult::Restarting;
        }

        return WorkerStartCommandUpdateResult::PendingRestart;
    }
}
