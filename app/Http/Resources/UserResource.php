<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * @param mixed $resource
     */
    public function __construct($resource)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'role' => $this->role,
            'avatar' => $this->avatar ? asset('storage/' . $this->avatar) : null,
            'city' => $this->city,
            'district' => $this->district,
            'points' => $this->points,
            'level' => $this->level,
            'status' => $this->status,
            'is_verified' => $this->isVerified(),
            'company' => new CompanyResource($this->whenLoaded('company')),
            'created_at' => $this->created_at->toDateTimeString(),
        ];
    }
}