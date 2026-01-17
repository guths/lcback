<?php

namespace App\Http\Controllers\Api;

use App\Enums\AuctionType;
use App\Enums\OccupationStatus;
use App\Enums\PaymentMethod;
use App\Enums\PropertyType;
use App\Http\Controllers\Controller;
use App\Http\Requests\PropertyFilterRequest;
use App\Http\Resources\PropertyResource;
use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PropertyController extends Controller
{
    public function index(PropertyFilterRequest $request): AnonymousResourceCollection
    {
        $query = Property::query()
            ->with(['address', 'seller']);

        $this->applyFilters($query, $request);
        $this->applySorting($query, $request->input('sort', 'newest'));

        $perPage = $request->input('per_page', 15);
        $properties = $query->paginate($perPage);

        return PropertyResource::collection($properties);
    }

    public function show(Property $property): PropertyResource
    {
        $property->load(['address', 'seller', 'bids']);

        return new PropertyResource($property);
    }

    public function filters(): JsonResponse
    {
        $propertyTypes = collect(PropertyType::cases())->map(fn ($type) => [
            'value' => $type->value,
            'label' => $this->getPropertyTypeLabel($type),
        ]);

        $auctionTypes = collect(AuctionType::cases())->map(fn ($type) => [
            'value' => $type->value,
            'label' => $this->getAuctionTypeLabel($type),
        ]);

        $paymentMethods = collect(PaymentMethod::cases())->map(fn ($method) => [
            'value' => $method->value,
            'label' => $this->getPaymentMethodLabel($method),
        ]);

        $occupationStatuses = collect(OccupationStatus::cases())->map(fn ($status) => [
            'value' => $status->value,
            'label' => $this->getOccupationStatusLabel($status),
        ]);

        $banks = Property::query()
            ->join('sellers', 'properties.seller_id', '=', 'sellers.id')
            ->where('sellers.type', 'bank')
            ->selectRaw('sellers.id, sellers.name, COUNT(properties.id) as count')
            ->groupBy('sellers.id', 'sellers.name')
            ->orderByDesc('count')
            ->get()
            ->map(fn ($seller) => [
                'value' => (string) $seller->id,
                'label' => $seller->name,
                'count' => $seller->count,
            ]);

        $states = Property::query()
            ->join('addresses', 'properties.address_id', '=', 'addresses.id')
            ->selectRaw('addresses.state, COUNT(properties.id) as count')
            ->groupBy('addresses.state')
            ->orderByDesc('count')
            ->get()
            ->map(fn ($address) => [
                'value' => $address->state,
                'label' => $this->getStateName($address->state),
                'count' => $address->count,
            ]);

        return response()->json([
            'property_types' => $propertyTypes,
            'auction_types' => $auctionTypes,
            'payment_methods' => $paymentMethods,
            'occupation_statuses' => $occupationStatuses,
            'banks' => $banks,
            'states' => $states,
        ]);
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Property>  $query
     */
    private function applyFilters($query, PropertyFilterRequest $request): void
    {
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('process', 'like', "%{$search}%")
                    ->orWhereHas('address', function ($q) use ($search) {
                        $q->where('city', 'like', "%{$search}%")
                            ->orWhere('neighborhood', 'like', "%{$search}%")
                            ->orWhere('street', 'like', "%{$search}%");
                    });
            });
        }

        if ($propertyTypes = $request->input('property_types')) {
            $query->whereIn('property_type', $propertyTypes);
        }

        if ($auctionTypes = $request->input('auction_types')) {
            $query->whereIn('auction_type', $auctionTypes);
        }

        if ($paymentMethods = $request->input('payment_methods')) {
            $query->whereIn('payment_method', $paymentMethods);
        }

        if ($statuses = $request->input('status')) {
            $query->whereIn('occupation_status', $statuses);
        }

        if ($banks = $request->input('banks')) {
            $query->whereIn('seller_id', $banks);
        }

        if ($states = $request->input('states')) {
            $query->whereHas('address', function ($q) use ($states) {
                $q->whereIn('state', $states);
            });
        }

        if ($cities = $request->input('cities')) {
            $query->whereHas('address', function ($q) use ($cities) {
                $q->whereIn('city', $cities);
            });
        }

        if ($priceMin = $request->input('price_min')) {
            $query->where('minimum_bid', '>=', $priceMin);
        }

        if ($priceMax = $request->input('price_max')) {
            $query->where('minimum_bid', '<=', $priceMax);
        }

        if ($areaMin = $request->input('area_min')) {
            $query->where('total_footage', '>=', $areaMin);
        }

        if ($areaMax = $request->input('area_max')) {
            $query->where('total_footage', '<=', $areaMax);
        }

        if ($bedrooms = $request->input('bedrooms')) {
            $query->where('bedrooms', '>=', $bedrooms);
        }

        if ($auctionDateEnd = $request->input('auction_date_end')) {
            $query->where('end_auction_date', '<=', $auctionDateEnd);
        }
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<Property>  $query
     */
    private function applySorting($query, string $sort): void
    {
        match ($sort) {
            'price_asc' => $query->orderBy('minimum_bid', 'asc'),
            'price_desc' => $query->orderBy('minimum_bid', 'desc'),
            'discount' => $query->orderByRaw('(appraisal_value - minimum_bid) / appraisal_value DESC'),
            'date_asc' => $query->orderBy('end_auction_date', 'asc'),
            'newest' => $query->orderBy('created_at', 'desc'),
            default => $query->orderBy('created_at', 'desc'),
        };
    }

    private function getPropertyTypeLabel(PropertyType $type): string
    {
        return match ($type) {
            PropertyType::House => 'Casa',
            PropertyType::Apartment => 'Apartamento',
            PropertyType::Land => 'Terreno',
            PropertyType::Commercial => 'Comercial',
            PropertyType::Rural => 'Rural',
            PropertyType::Warehouse => 'Galpão',
        };
    }

    private function getAuctionTypeLabel(AuctionType $type): string
    {
        return match ($type) {
            AuctionType::Judicial => 'Judicial',
            AuctionType::ExtraJudicial => 'Extrajudicial',
            AuctionType::DirectSale => 'Venda Direta',
            AuctionType::Particular => 'Particular',
            AuctionType::Other => 'Outro',
        };
    }

    private function getPaymentMethodLabel(PaymentMethod $method): string
    {
        return match ($method) {
            PaymentMethod::Fgts => 'Aceita FGTS',
            PaymentMethod::Financing => 'Aceita Financiamento',
            PaymentMethod::Installments => 'Aceita Parcelamento',
        };
    }

    private function getOccupationStatusLabel(OccupationStatus $status): string
    {
        return match ($status) {
            OccupationStatus::Occupied => 'Ocupado',
            OccupationStatus::Vacant => 'Desocupado',
        };
    }

    private function getStateName(string $abbr): string
    {
        $states = [
            'AC' => 'Acre', 'AL' => 'Alagoas', 'AP' => 'Amapá', 'AM' => 'Amazonas',
            'BA' => 'Bahia', 'CE' => 'Ceará', 'DF' => 'Distrito Federal', 'ES' => 'Espírito Santo',
            'GO' => 'Goiás', 'MA' => 'Maranhão', 'MT' => 'Mato Grosso', 'MS' => 'Mato Grosso do Sul',
            'MG' => 'Minas Gerais', 'PA' => 'Pará', 'PB' => 'Paraíba', 'PR' => 'Paraná',
            'PE' => 'Pernambuco', 'PI' => 'Piauí', 'RJ' => 'Rio de Janeiro', 'RN' => 'Rio Grande do Norte',
            'RS' => 'Rio Grande do Sul', 'RO' => 'Rondônia', 'RR' => 'Roraima', 'SC' => 'Santa Catarina',
            'SP' => 'São Paulo', 'SE' => 'Sergipe', 'TO' => 'Tocantins',
        ];

        return $states[$abbr] ?? $abbr;
    }
}
