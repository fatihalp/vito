<?php

namespace App\SiteTypes;

use App\DTOs\DynamicField;
use App\Models\Site;
use App\Tooling\RustTooling;

class RustSite extends AbstractCompiledSiteType
{
    public static function id(): string
    {
        return 'rust';
    }

    public static function make(): self
    {
        return new self(new Site(['type' => self::id()]));
    }

    protected static function tooling(): string
    {
        return RustTooling::class;
    }

    protected static function buildTargetField(): DynamicField
    {
        return DynamicField::make('build_target')
            ->text()
            ->label('Binary Name')
            ->placeholder('my-app')
            ->description('The binary Cargo builds, usually the package name in Cargo.toml. Cargo.lock must be committed. Your app must listen on the HOST and PORT environment variables.');
    }

    protected function buildTargetPattern(): string
    {
        return '/\A[A-Za-z0-9_][A-Za-z0-9_-]*\z/';
    }

    protected function binaryPath(string $buildTarget): string
    {
        return './target/release/'.$buildTarget;
    }

    protected function deployCommands(): array
    {
        return ['cargo build --release --locked --bin '.$this->buildTarget()];
    }
}
