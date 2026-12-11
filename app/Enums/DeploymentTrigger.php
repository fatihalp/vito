<?php

namespace App\Enums;

use App\Contracts\VitoEnum;

enum DeploymentTrigger: string implements VitoEnum
{
    case MANUAL = 'manual';
    case MCP = 'mcp';
    case WEBHOOK = 'webhook';

    public function getColor(): string
    {
        return match ($this) {
            self::MANUAL, self::MCP => 'info',
            self::WEBHOOK => 'gray',
        };
    }

    public function getText(): string
    {
        return match ($this) {
            self::MANUAL => 'manual',
            self::MCP => 'MCP',
            self::WEBHOOK => 'git push',
        };
    }
}
