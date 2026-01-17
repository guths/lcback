<?php

use App\Enums\AuctionType;
use App\Enums\OccupationStatus;
use App\Enums\PaymentMethod;
use App\Enums\PropertyType;
use App\Enums\SellerType;
use App\Models\Address;
use App\Models\Bid;
use App\Models\Property;
use App\Models\Seller;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

beforeEach(function () {
    $this->seller = Seller::factory()->create([
        'name' => 'Caixa Econômica Federal',
        'type' => SellerType::Bank,
    ]);
});

describe('Property Listing', function () {
    it('returns paginated properties', function () {
        Property::factory(20)->for($this->seller)->create();

        $response = $this->getJson('/api/properties');

        $response->assertSuccessful()
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'property_type',
                        'auction_type',
                        'minimum_bid',
                        'appraisal_value',
                        'address',
                        'seller',
                    ],
                ],
                'links',
                'meta' => ['current_page', 'last_page', 'per_page', 'total'],
            ])
            ->assertJsonCount(15, 'data');
    });

    it('respects per_page parameter', function () {
        Property::factory(10)->for($this->seller)->create();

        $response = $this->getJson('/api/properties?per_page=5');

        $response->assertSuccessful()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('meta.per_page', 5);
    });

    it('includes address and seller data', function () {
        $address = Address::factory()->create([
            'city' => 'São Paulo',
            'state' => 'SP',
        ]);

        Property::factory()->create([
            'address_id' => $address->id,
            'seller_id' => $this->seller->id,
        ]);

        $response = $this->getJson('/api/properties');

        $response->assertSuccessful()
            ->assertJsonPath('data.0.address.city', 'São Paulo')
            ->assertJsonPath('data.0.address.state', 'SP')
            ->assertJsonPath('data.0.seller.name', 'Caixa Econômica Federal');
    });
});

describe('Property Filters', function () {
    it('filters by property type', function () {
        Property::factory()->for($this->seller)->create(['property_type' => PropertyType::House]);
        Property::factory()->for($this->seller)->create(['property_type' => PropertyType::Apartment]);
        Property::factory()->for($this->seller)->create(['property_type' => PropertyType::Land]);

        $response = $this->getJson('/api/properties?property_types[]=house');

        $response->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.property_type', 'house');
    });

    it('filters by multiple property types', function () {
        Property::factory()->for($this->seller)->create(['property_type' => PropertyType::House]);
        Property::factory()->for($this->seller)->create(['property_type' => PropertyType::Apartment]);
        Property::factory()->for($this->seller)->create(['property_type' => PropertyType::Land]);

        $response = $this->getJson('/api/properties?property_types[]=house&property_types[]=apartment');

        $response->assertSuccessful()
            ->assertJsonCount(2, 'data');
    });

    it('filters by auction type', function () {
        Property::factory()->for($this->seller)->create(['auction_type' => AuctionType::Judicial]);
        Property::factory()->for($this->seller)->create(['auction_type' => AuctionType::ExtraJudicial]);

        $response = $this->getJson('/api/properties?auction_types[]=judicial');

        $response->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.auction_type', 'judicial');
    });

    it('filters by payment method', function () {
        Property::factory()->for($this->seller)->create(['payment_method' => PaymentMethod::Fgts]);
        Property::factory()->for($this->seller)->create(['payment_method' => PaymentMethod::Financing]);
        Property::factory()->for($this->seller)->create(['payment_method' => null]);

        $response = $this->getJson('/api/properties?payment_methods[]=fgts');

        $response->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.payment_method', 'fgts');
    });

    it('filters by occupation status', function () {
        Property::factory()->for($this->seller)->create(['occupation_status' => OccupationStatus::Occupied]);
        Property::factory()->for($this->seller)->create(['occupation_status' => OccupationStatus::Vacant]);

        $response = $this->getJson('/api/properties?status[]=vacant');

        $response->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.occupation_status', 'vacant');
    });

    it('filters by state', function () {
        $spAddress = Address::factory()->create(['state' => 'SP']);
        $rjAddress = Address::factory()->create(['state' => 'RJ']);

        Property::factory()->for($this->seller)->create(['address_id' => $spAddress->id]);
        Property::factory()->for($this->seller)->create(['address_id' => $rjAddress->id]);

        $response = $this->getJson('/api/properties?states[]=SP');

        $response->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.address.state', 'SP');
    });

    it('filters by price range', function () {
        Property::factory()->for($this->seller)->create(['minimum_bid' => 100000]);
        Property::factory()->for($this->seller)->create(['minimum_bid' => 200000]);
        Property::factory()->for($this->seller)->create(['minimum_bid' => 300000]);

        $response = $this->getJson('/api/properties?price_min=150000&price_max=250000');

        $response->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.minimum_bid', '200000.00');
    });

    it('filters by minimum bedrooms', function () {
        Property::factory()->for($this->seller)->create(['bedrooms' => 1]);
        Property::factory()->for($this->seller)->create(['bedrooms' => 2]);
        Property::factory()->for($this->seller)->create(['bedrooms' => 3]);

        $response = $this->getJson('/api/properties?bedrooms=2');

        $response->assertSuccessful()
            ->assertJsonCount(2, 'data');
    });

    it('filters by search term in title', function () {
        Property::factory()->for($this->seller)->create(['title' => 'Casa em Copacabana']);
        Property::factory()->for($this->seller)->create(['title' => 'Apartamento em Ipanema']);

        $response = $this->getJson('/api/properties?search=Copacabana');

        $response->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Casa em Copacabana');
    });

    it('filters by bank (seller)', function () {
        $anotherSeller = Seller::factory()->create(['type' => SellerType::Bank]);

        Property::factory()->for($this->seller)->create();
        Property::factory()->for($anotherSeller)->create();

        $response = $this->getJson("/api/properties?banks[]={$this->seller->id}");

        $response->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.seller.id', $this->seller->id);
    });
});

describe('Property Sorting', function () {
    it('sorts by price ascending', function () {
        Property::factory()->for($this->seller)->create(['minimum_bid' => 300000]);
        Property::factory()->for($this->seller)->create(['minimum_bid' => 100000]);
        Property::factory()->for($this->seller)->create(['minimum_bid' => 200000]);

        $response = $this->getJson('/api/properties?sort=price_asc');

        $response->assertSuccessful()
            ->assertJsonPath('data.0.minimum_bid', '100000.00')
            ->assertJsonPath('data.1.minimum_bid', '200000.00')
            ->assertJsonPath('data.2.minimum_bid', '300000.00');
    });

    it('sorts by price descending', function () {
        Property::factory()->for($this->seller)->create(['minimum_bid' => 100000]);
        Property::factory()->for($this->seller)->create(['minimum_bid' => 300000]);
        Property::factory()->for($this->seller)->create(['minimum_bid' => 200000]);

        $response = $this->getJson('/api/properties?sort=price_desc');

        $response->assertSuccessful()
            ->assertJsonPath('data.0.minimum_bid', '300000.00')
            ->assertJsonPath('data.1.minimum_bid', '200000.00')
            ->assertJsonPath('data.2.minimum_bid', '100000.00');
    });

    it('sorts by newest first by default', function () {
        $oldest = Property::factory()->for($this->seller)->create();
        sleep(1);
        $newest = Property::factory()->for($this->seller)->create();

        $response = $this->getJson('/api/properties');

        $response->assertSuccessful()
            ->assertJsonPath('data.0.id', $newest->id);
    });
});

describe('Property Show', function () {
    it('returns a single property with all details', function () {
        $property = Property::factory()
            ->for($this->seller)
            ->has(Bid::factory(2))
            ->create();

        $response = $this->getJson("/api/properties/{$property->id}");

        $response->assertSuccessful()
            ->assertJsonStructure([
                'data' => [
                    'id',
                    'title',
                    'property_type',
                    'auction_type',
                    'description',
                    'address',
                    'seller',
                    'bids',
                ],
            ])
            ->assertJsonPath('data.id', $property->id)
            ->assertJsonCount(2, 'data.bids');
    });

    it('returns 404 for non-existent property', function () {
        $response = $this->getJson('/api/properties/99999');

        $response->assertNotFound();
    });
});

describe('Filters Endpoint', function () {
    it('returns available filter options', function () {
        Property::factory()->for($this->seller)->create();

        $response = $this->getJson('/api/properties/filters');

        $response->assertSuccessful()
            ->assertJsonStructure([
                'property_types' => [['value', 'label']],
                'auction_types' => [['value', 'label']],
                'payment_methods' => [['value', 'label']],
                'occupation_statuses' => [['value', 'label']],
                'banks',
                'states',
            ]);
    });

    it('returns banks with property counts', function () {
        Property::factory(3)->for($this->seller)->create();

        $response = $this->getJson('/api/properties/filters');

        $response->assertSuccessful();
        $banks = collect($response->json('banks'));
        $caixaBank = $banks->firstWhere('label', 'Caixa Econômica Federal');

        expect($caixaBank)->not->toBeNull()
            ->and($caixaBank['count'])->toBe(3);
    });

    it('returns states with property counts', function () {
        $spAddress = Address::factory()->create(['state' => 'SP']);
        $rjAddress = Address::factory()->create(['state' => 'RJ']);

        Property::factory(2)->for($this->seller)->create(['address_id' => $spAddress->id]);
        Property::factory()->for($this->seller)->create(['address_id' => $rjAddress->id]);

        $response = $this->getJson('/api/properties/filters');

        $response->assertSuccessful();
        $states = collect($response->json('states'));

        $spState = $states->firstWhere('value', 'SP');
        expect($spState['count'])->toBe(2);
    });
});

describe('Validation', function () {
    it('rejects invalid property type', function () {
        $response = $this->getJson('/api/properties?property_types[]=invalid_type');

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['property_types.0']);
    });

    it('rejects invalid auction type', function () {
        $response = $this->getJson('/api/properties?auction_types[]=invalid_auction');

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['auction_types.0']);
    });

    it('rejects negative price', function () {
        $response = $this->getJson('/api/properties?price_min=-100');

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['price_min']);
    });

    it('rejects invalid sort option', function () {
        $response = $this->getJson('/api/properties?sort=invalid_sort');

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['sort']);
    });

    it('rejects per_page over 100', function () {
        $response = $this->getJson('/api/properties?per_page=150');

        $response->assertUnprocessable()
            ->assertJsonValidationErrors(['per_page']);
    });
});
