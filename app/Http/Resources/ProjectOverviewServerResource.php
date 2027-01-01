<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProjectOverviewServerResource extends JsonResource
{
    
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'project_id' => $this->project_id,
            'name' => $this->name,
            'ip' => $this->ip,
            'status' => $this->status->getText(),
            'status_color' => $this->status->getColor(),
            'is_monitored' => $this->is_monitored,
            'warnings' => $this->getWarnings(),
        ];
    }
}
