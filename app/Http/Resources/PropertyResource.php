<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Property
 */
class PropertyResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'process' => $this->process,
            'property_type' => $this->property_type?->value,
            'auction_type' => $this->auction_type?->value,
            'payment_method' => $this->payment_method?->value,
            'occupation_status' => $this->occupation_status?->value,
            'description' => $this->description,
            'observations' => $this->observations,
            'total_footage' => $this->total_footage,
            'utility_footage' => $this->utility_footage,
            'land_area' => $this->land_area,
            'construction_area' => $this->construction_area,
            'bedrooms' => $this->bedrooms,
            'bathrooms' => $this->bathrooms,
            'parking_spaces' => $this->parking_spaces,
            'year_built' => $this->year_built,
            'appraisal_value' => $this->appraisal_value,
            'minimum_bid' => $this->minimum_bid,
            'discount_percentage' => $this->appraisal_value > 0
                ? round((1 - ($this->minimum_bid / $this->appraisal_value)) * 100, 1)
                : null,
            'start_auction_date' => $this->start_auction_date?->toIso8601String(),
            'end_auction_date' => $this->end_auction_date?->toIso8601String(),
            'visitation' => $this->visitation,
            'address' => [
                'street' => $this->address->street,
                'number' => $this->address->number,
                'complement' => $this->address->complement,
                'neighborhood' => $this->address->neighborhood,
                'city' => $this->address->city,
                'state' => $this->address->state,
                'zip_code' => $this->address->zip_code,
                'full_address' => $this->address->full_address,
            ],
            'seller' => [
                'id' => $this->seller->id,
                'name' => $this->seller->name,
                'type' => $this->seller->type?->value,
            ],
            'bids' => $this->whenLoaded('bids', fn () => $this->bids->map(fn ($bid) => [
                'date' => $bid->date->toIso8601String(),
                'value' => $bid->value,
            ])),
            'created_at' => $this->created_at->toIso8601String(),
        ];
    }
}
