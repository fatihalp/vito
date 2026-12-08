<?php

namespace App\SiteTypes;

use App\Models\Site;
use App\Models\SourceControl;
use App\Traits\NormalizesWebDirectory;
use App\ValidationRules\BranchExistsRule;

class HtmlSite extends AbstractSiteType
{
    use NormalizesWebDirectory;

    public static function id(): string
    {
        return 'html';
    }

    public function language(): string
    {
        return 'html';
    }

    public function requiredServices(): array
    {
        return [
            'webserver',
        ];
    }

    public static function make(): self
    {
        return new self(new Site(['type' => self::id()]));
    }

    public function createRules(array $input): array
    {
        return [
            'source_control' => SourceControl::siteValidationRules($this->site->server),
            'web_directory' => [
                'nullable',
                'string',
                'max:255',
                'regex:/^[a-zA-Z0-9._\-\/]+$/',
                'not_regex:/\.\./',
            ],
            'repository' => [
                'required',
            ],
            'branch' => [
                'required',
                new BranchExistsRule($input['source_control'] ?? null, $input['repository'] ?? null),
            ],
        ];
    }

    public function createFields(array $input): array
    {
        return [
            'web_directory' => $this->normalizeWebDirectory($input['web_directory'] ?? ''),
            'source_control_id' => $input['source_control'] ?? '',
            'repository' => $input['repository'] ?? '',
            'branch' => $input['branch'] ?? '',
        ];
    }

    public function install(): void
    {
        $this->step('isolating-user', 0, fn () => $this->isolate());
        $this->step('creating-vhost', 20, fn () => $this->site->webserver()->createVHost($this->site));
        $this->step('deploying-ssh-key', 25, fn () => $this->deployKey());
        $this->step('cloning-repository', 40, fn () => $this->cloneRepository());
        $this->progress(90, 'finishing');
    }

    public function installationSteps(): array
    {
        return [
            ['key' => 'isolating-user', 'label' => 'Isolating User & Environment', 'percentage' => 0],
            ['key' => 'creating-vhost', 'label' => 'Configuring Web Server VHost', 'percentage' => 20],
            ['key' => 'deploying-ssh-key', 'label' => 'Deploying Repository SSH Key', 'percentage' => 25],
            ['key' => 'cloning-repository', 'label' => 'Cloning Source Code', 'percentage' => 40],
            ['key' => 'finishing', 'label' => 'Finalizing & Verifying', 'percentage' => 90],
        ];
    }

    public function vhostData(): array
    {
        return [
            'is_static' => true,
        ];
    }
}
