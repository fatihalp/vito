<?php

namespace App\Actions\Service;

use App\Enums\ServiceStatus;
use App\Jobs\Service\InstallJob;
use App\Models\Server;
use App\Models\Service;
use App\Services\NodeJS\NodeJS;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class Install
{
    
    public function install(Server $server, array $input): Service
    {
        $this->validate($input);

        return DB::transaction(function () use ($server, $input): Service {
            $server = Server::query()->lockForUpdate()->findOrFail($server->id);

            if (! $server->isReady()) {
                throw ValidationException::withMessages(['service' => 'The server is unavailable.']);
            }

            return $this->queueInstallation($server, $input);
        });
    }

    private function queueInstallation(Server $server, array $input): Service
    {
        $name = $input['name'];
        $input['type'] = config("service.services.$name.type");

        if (! $input['type']) {
            throw new \InvalidArgumentException("Service type is not defined for $name");
        }

        $service = $name === NodeJS::id()
            ? $server->services()->where('name', $name)->where('type', $input['type'])
                ->where('version', $input['version'])->where('status', ServiceStatus::INSTALLATION_FAILED)
                ->lockForUpdate()->first()
            : null;

        if (isset($input['retry_service_id']) && $service?->id !== (int) $input['retry_service_id']) {
            throw ValidationException::withMessages(['service' => 'This installation is no longer available to retry.']);
        }

        $service ??= new Service([
            'server_id' => $server->id,
            'name' => $input['name'],
            'type' => $input['type'],
            'version' => $input['version'],
        ]);
        $service->setRelation('server', $server);
        $service->is_default = ! $server->defaultService($input['type']);

        Validator::make($input, $service->handler()->creationRules($input))->validate();

        $service->type_data = $service->handler()->creationData($input);
        $service->status = ServiceStatus::INSTALLING;
        $service->save();

        InstallJob::dispatch($service, (bool) ($input['replace_system_node'] ?? false))->onQueue('ssh')->afterCommit();

        return $service;
    }

    private function validate(array $input): void
    {
        $installable = collect(config('service.services'))
            ->reject(fn (array $service): bool => ($service['type'] ?? null) === 'vpn')
            ->keys()
            ->all();

        $rules = [
            'name' => [
                'required',
                'string',
                Rule::in($installable),
            ],
            'version' => [
                'required',
            ],
            'retry_service_id' => ['sometimes', 'required', 'integer', 'min:1'],
            'replace_system_node' => ['sometimes', 'boolean'],
        ];
        if (is_string($input['name'] ?? null)) {
            $rules['version'][] = Rule::in(config("service.services.{$input['name']}.versions", []));
        }

        Validator::make($input, $rules)->validate();

        if (! empty($input['replace_system_node']) && ($input['name'] !== NodeJS::id() || ! isset($input['retry_service_id']))) {
            throw ValidationException::withMessages(['service' => 'Replacing system Node.js requires an explicit retry of a failed Node.js installation.']);
        }
    }
}
