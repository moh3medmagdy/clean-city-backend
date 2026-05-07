<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'report_code' => $this->report_code,
            'description' => $this->description,
            'category' => $this->category,
            'severity' => $this->severity,
            'status' => $this->status,
            'location' => [
                'lat' => $this->lat,
                'lng' => $this->lng,
                'address' => $this->address,
            ],
            'images' => $this->images->map(fn($img) => [
                'url' => asset('storage/' . $img->image_path),
                'is_primary' => $img->is_primary,
            ]),
            'reporter' => new UserResource($this->whenLoaded('user')),
            'created_at' => $this->created_at->toDateTimeString(),
        ];
    }
}