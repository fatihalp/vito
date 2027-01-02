<?php

namespace App\SiteTypes;

use App\DTOs\DynamicField;
use Illuminate\Validation\Rule;

abstract class AbstractCompiledSiteType extends AbstractProxiedSiteType
{
    abstract protected static function tooling(): string;

    abstract protected static function buildTargetField(): DynamicField;

    abstract protected function buildTargetPattern(): string;

    abstract protected function binaryPath(string $buildTarget): string;

    public function language(): string
    {
        return static::tooling()::id();
    }

    public static function createTimeTools(): array
    {
        return [static::tooling()::id()];
    }

    public static function requiredTooling(): array
    {
        return static::createTimeTools();
    }

    public static function formFields(): array
    {
        return [
            DynamicField::make(static::tooling()::typeDataKey())
                ->toolingPicker(static::tooling()),
            static::buildTargetField(),
            ...parent::sharedFormFields(),
        ];
    }

    public function createRules(array $input): array
    {
        return [
            ...parent::createRules($input),
            static::tooling()::typeDataKey() => ['required', Rule::in(static::tooling()::supportedVersions())],
            'build_target' => ['required', 'string', 'max:100', 'regex:'.$this->buildTargetPattern()],
        ];
    }

    public function data(array $input): array
    {
        $versionKey = static::tooling()::typeDataKey();

        return [
            $versionKey => $input[$versionKey],
            'build_target' => $input['build_target'],
            'start_command' => ! empty($input['start_command']) ? $input['start_command'] : $this->defaultStartCommand($input['build_target']),
        ];
    }

    public function usesDefaultStartCommand(): bool
    {
        return $this->startCommand() === $this->defaultStartCommand();
    }

    public function defaultStartCommand(?string $buildTarget = null): string
    {
        return "env HOST=127.0.0.1 PORT={$this->site->port} {$this->binaryPath($buildTarget ?? $this->buildTarget())}";
    }

    protected function buildTarget(): string
    {
        return $this->site->type_data['build_target'];
    }
}
