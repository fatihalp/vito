<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServerMcpLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_name' => $this->user_name,
            'tool' => $this->tool,
            'site_id' => $this->site_id,
            'arguments' => $this->arguments,
            'status' => $this->status->getText(),
            'status_color' => $this->status->getColor(),
            'ip_address' => $this->ip_address,
            'created_at' => $this->created_at,
        ];
    }
}
