<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SiteDiskUsageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $sizes = [];
        $refreshAfter = 3600;
        foreach ($this->resource as $siteId => $usage) {
            if (is_array($usage)) {
                $sizes[$siteId] = $usage['bytes'];
                $refreshAfter = min($refreshAfter, max(1, $usage['expires_at'] - time()));
            } else {
                $sizes[$siteId] = $usage;
            }
        }

        return ['sizes' => (object) $sizes, 'refresh_after' => $refreshAfter];
    }
}
