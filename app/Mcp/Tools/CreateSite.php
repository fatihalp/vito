<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpSites;
use App\Models\Server;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive(false)]
class CreateSite extends ServerTool
{
    protected string $description = 'Create a site from a Git repository and queue its installation. Get valid values from list-site-options, then follow the progress with site-status. DNS records are not configured. A Let’s Encrypt certificate is requested automatically once the domain points to the server; use enable-ssl to check a pending domain again.';

    public function schema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()->enum(McpSites::creatableTypes())->required(),
            'domain' => $schema->string()->description('Primary domain, without a scheme or path.')->required(),
            'source_control' => $schema->integer()->min(1)->description('Source control ID from list-site-options.')->required(),
            'repository' => $schema->string()->description('Repository in owner/name format.')->required(),
            'branch' => $schema->string()->required(),
            'web_directory' => $schema->string()->description('Public directory for laravel and html sites. Defaults to public for laravel and the repository root for html.'),
            'php_version' => $schema->string()->description('Installed PHP version. Required for laravel.'),
            'port' => $schema->integer()->min(1024)->max(65535)->description('Port the application listens on. Required for node, rust and go.'),
            'start_command' => $schema->string()->description('Start command for node, rust and go sites. Defaults to the package manager’s start command, or to the built binary with HOST and PORT set.'),
            'node_version' => $schema->string()->description('Node.js version. Defaults to the latest supported version.'),
            'rust_version' => $schema->string()->description('Rust version. Defaults to the latest supported version.'),
            'go_version' => $schema->string()->description('Go version. Defaults to the latest supported version.'),
            'build_target' => $schema->string()->description('Binary name in Cargo.toml for rust, required. Folder of the main package for go, such as ./cmd/server; defaults to the repository root.'),
            'package_manager' => $schema->string()->enum(McpSites::packageManagers())->description('Package manager for laravel and node sites. The value node selects npm, which is the default.'),
        ];
    }

    protected function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::in(McpSites::creatableTypes())],
            'domain' => ['required', 'string', 'max:253'],
            'source_control' => ['required', 'integer', 'min:1'],
            'repository' => ['required', 'string', 'max:255', 'regex:/\A[\w.-]+(?:\/[\w.-]+)+\z/'],
            'branch' => ['required', 'string', 'max:255'],
            'web_directory' => ['sometimes', 'string'],
            'php_version' => ['sometimes', 'string'],
            'port' => ['sometimes', 'integer'],
            'start_command' => ['sometimes', 'string'],
            'node_version' => ['sometimes', 'string'],
            'rust_version' => ['sometimes', 'string'],
            'go_version' => ['sometimes', 'string'],
            'build_target' => ['sometimes', 'string'],
            'package_manager' => ['sometimes', 'string', Rule::in(McpSites::packageManagers())],
        ];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $sites = app(McpSites::class);

        return $sites->summary($sites->create($server, $user, $input));
    }
}
