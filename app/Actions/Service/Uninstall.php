<?php

namespace App\Actions\Service;

use App\Enums\ServiceStatus;
use App\DTOs\SocketEventDTO;
use App\Events\SocketEvent;
use App\Jobs\Service\UninstallJob;
use App\Models\Server;
use App\Models\Service;
use App\Services\NodeJS\NodeJS;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Uninstall
{
    public function removeFailedNodeRecord(Server $server, int $serviceId): void
    {
        DB::transaction(function () use ($server, $serviceId): void {
            $service = $server->services()->lockForUpdate()->findOrFail($serviceId);

            if ($service->name !== NodeJS::id() || $service->status !== ServiceStatus::INSTALLATION_FAILED) {
                throw ValidationException::withMessages(['service' => 'Only a failed Node.js installation record can be removed.']);
            }

            $service->delete();
        });

        SocketEvent::dispatch(new SocketEventDTO(
            projectId: $server->project_id,
            type: 'service.deleted',
            data: ['id' => $serviceId],
        ));
    }

    
    public function uninstall(Service $service): void
    {
        DB::transaction(function () use ($service): void {
            $service = Service::query()->lockForUpdate()->findOrFail($service->id);

            if ($service->name === NodeJS::id() && $service->status === ServiceStatus::INSTALLATION_FAILED) {
                throw ValidationException::withMessages(['service' => 'Retry the Node.js installation or remove the failed installation record.']);
            }

            if (! $service->server->isReady() || ! in_array($service->status, [
                ServiceStatus::READY,
                ServiceStatus::STOPPED,
                ServiceStatus::DISABLED,
                ServiceStatus::FAILED,
                ServiceStatus::INSTALLATION_FAILED,
            ], true)) {
                throw ValidationException::withMessages([
                    'service' => 'The server is unavailable or another service operation is in progress. Wait for it to finish.',
                ]);
            }

            if (! $service->hasHandler()) {
                throw ValidationException::withMessages(['service' => 'This service is no longer supported.']);
            }

            Validator::make([
                'service' => $service->id,
            ], $service->handler()->deletionRules())->validate();

            $previousStatus = $service->status;
            $service->status = ServiceStatus::UNINSTALLING;
            $service->save();

            UninstallJob::dispatch($service, $previousStatus)->onQueue('ssh')->afterCommit();
        });
    }
}
