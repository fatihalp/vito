<?php

namespace App\SiteTypes;

use App\DTOs\DynamicField;
use App\Models\Site;
use App\Tooling\GoTooling;

class GoSite extends AbstractCompiledSiteType
{
    public static function id(): string
    {
        return 'go';
    }

    public static function make(): self
    {
        return new self(new Site(['type' => self::id()]));
    }

    protected static function tooling(): string
    {
        return GoTooling::class;
    }

    protected static function buildTargetField(): DynamicField
    {
        return DynamicField::make('build_target')
            ->text()
            ->label('Main Package')
            ->default('.')
            ->placeholder('./cmd/server')
            ->description('The folder of the main package, relative to the repository root. Your app must listen on the HOST and PORT environment variables.');
    }

    protected function buildTargetPattern(): string
    {
        return '/\A\.(\/[A-Za-z0-9_][A-Za-z0-9_.-]*)*\z/';
    }

    protected function binaryPath(string $buildTarget): string
    {
        return './bin/app';
    }

    protected function deployCommands(): array
    {
        return ['go build -o bin/app '.$this->buildTarget()];
    }
}
