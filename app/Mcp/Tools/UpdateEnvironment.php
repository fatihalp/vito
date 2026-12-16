<?php

namespace App\Mcp\Tools;

use App\Actions\Server\McpEnvironment;
use App\Helpers\EnvParser;
use App\Models\Server;
use App\Models\User;
use App\SSH\OS\OS;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Arr;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[IsDestructive]
class UpdateEnvironment extends ServerTool
{
    protected string $description = 'Update selected variables in a site’s .env or replace the full file. Send either changes or env with a revision from read-environment.';

    public function schema(JsonSchema $schema): array
    {
        return [
            ...$this->confirmedSiteSchema($schema),
            'changes' => $schema->array()->items($schema->object([
                'key' => $schema->string()->required(),
                'value' => $schema->string()->required(),
            ]))->description('Set only the given variables and preserve other entries.'),
            'env' => $schema->string()->max(OS::READ_LIMIT)->description('Complete raw .env content, including unchanged values from read-environment with reveal_secrets enabled.'),
            'revision' => $schema->string()->pattern('^[a-f0-9]{64}$')->description('Revision returned by read-environment.')->required(),
        ];
    }

    protected function rules(): array
    {
        return [
            ...$this->confirmedSiteRules(),
            'env' => ['required_without:changes', 'prohibits:changes', 'string', 'max:'.OS::READ_LIMIT],
            'changes' => ['required_without:env', 'prohibits:env', 'array', 'list', 'min:1', 'max:1000'],
            'changes.*' => ['required', 'array:key,value'],
            'changes.*.key' => ['required', 'string', 'max:255', 'distinct:strict', EnvParser::KEY_RULE],
            'changes.*.value' => ['present', 'string', 'max:'.OS::READ_LIMIT],
            'revision' => ['required', 'string', 'regex:/\A[a-f0-9]{64}\z/'],
        ];
    }

    protected function auditArguments(array $arguments): array
    {
        return [
            ...Arr::except($arguments, ['env', 'changes']),
            ...(array_key_exists('env', $arguments) ? ['env' => '[redacted]'] : []),
            ...(array_key_exists('changes', $arguments) ? ['changed_keys' => Arr::pluck(Arr::wrap($arguments['changes']), 'key')] : []),
        ];
    }

    protected function execute(Server $server, User $user, array $input): array
    {
        $site = $this->confirmedSite($server, $user, $input);

        return app(McpEnvironment::class)->update($site, $user, $input);
    }
}
