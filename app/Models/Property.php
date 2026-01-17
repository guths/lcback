<?php

namespace App\Models;

use App\Enums\AuctionType;
use App\Enums\OccupationStatus;
use App\Enums\PaymentMethod;
use App\Enums\PropertyType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Property extends Model
{
    /** @use HasFactory<\Database\Factories\PropertyFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'process',
        'property_type',
        'auction_type',
        'payment_method',
        'occupation_status',
        'property_registration_number',
        'description',
        'observations',
        'total_footage',
        'utility_footage',
        'land_area',
        'construction_area',
        'bedrooms',
        'bathrooms',
        'parking_spaces',
        'year_built',
        'appraisal_value',
        'minimum_bid',
        'start_auction_date',
        'end_auction_date',
        'visitation',
        'address_id',
        'seller_id',
        'source_url',
        'source_website',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'property_type' => PropertyType::class,
            'auction_type' => AuctionType::class,
            'payment_method' => PaymentMethod::class,
            'occupation_status' => OccupationStatus::class,
            'appraisal_value' => 'decimal:2',
            'minimum_bid' => 'decimal:2',
            'start_auction_date' => 'datetime',
            'end_auction_date' => 'datetime',
            'visitation' => 'boolean',
        ];
    }

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function bids(): HasMany
    {
        return $this->hasMany(Bid::class);
    }
}
