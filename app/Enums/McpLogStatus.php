<?php

namespace App\Enums;

use App\Contracts\VitoEnum;
use App\Enums\Concerns\TextIsValue;

enum McpLogStatus: string implements VitoEnum
{
    use TextIsValue;

    case SUCCEEDED = 'succeeded';
    case REJECTED = 'rejected';
    case FAILED = 'failed';

    public function getColor(): string
    {
        return match ($this) {
            self::SUCCEEDED => 'success',
            self::REJECTED => 'warning',
            self::FAILED => 'danger',
        };
    }
}
