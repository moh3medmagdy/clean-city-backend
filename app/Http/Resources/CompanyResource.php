<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CompanyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'license_number' => $this->license_number,
            'description' => $this->description,
            'coverage_areas' => $this->coverage_areas,
            'contact_person' => $this->contact_person,
            'contact_phone' => $this->contact_phone,
            'address' => $this->address,
            'rating' => $this->rating,
            'total_reports_assigned' => $this->total_reports_assigned,
            'total_reports_resolved' => $this->total_reports_resolved,
            'is_active' => $this->is_active,
            'logo' => $this->logo ? asset('storage/' . $this->logo) : null,
        ];
    }
}