<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShortLinkResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'original_url' => $this->original_url,
            'code' => $this->code,
            'short_url' => $this->short_url,
            'clicks_count' => $this->whenCounted('clicks'),
            'clicks' => ShortLinkClickResource::collection($this->whenLoaded('clicks')),
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
