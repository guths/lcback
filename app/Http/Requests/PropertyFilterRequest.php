<?php

namespace App\Http\Requests;

use App\Enums\AuctionType;
use App\Enums\OccupationStatus;
use App\Enums\PaymentMethod;
use App\Enums\PropertyType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PropertyFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'property_types' => ['nullable', 'array'],
            'property_types.*' => ['string', Rule::enum(PropertyType::class)],
            'auction_types' => ['nullable', 'array'],
            'auction_types.*' => ['string', Rule::enum(AuctionType::class)],
            'payment_methods' => ['nullable', 'array'],
            'payment_methods.*' => ['string', Rule::enum(PaymentMethod::class)],
            'status' => ['nullable', 'array'],
            'status.*' => ['string', Rule::enum(OccupationStatus::class)],
            'banks' => ['nullable', 'array'],
            'banks.*' => ['string'],
            'states' => ['nullable', 'array'],
            'states.*' => ['string', 'size:2'],
            'cities' => ['nullable', 'array'],
            'cities.*' => ['string'],
            'price_min' => ['nullable', 'numeric', 'min:0'],
            'price_max' => ['nullable', 'numeric', 'min:0'],
            'area_min' => ['nullable', 'integer', 'min:0'],
            'area_max' => ['nullable', 'integer', 'min:0'],
            'bedrooms' => ['nullable', 'integer', 'min:1', 'max:10'],
            'auction_date_end' => ['nullable', 'date'],
            'has_images' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'string', Rule::in(['relevance', 'price_asc', 'price_desc', 'discount', 'date_asc', 'newest'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
