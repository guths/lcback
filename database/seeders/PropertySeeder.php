<?php

namespace Database\Seeders;

use App\Enums\AuctionType;
use App\Enums\OccupationStatus;
use App\Enums\PaymentMethod;
use App\Enums\PropertyType;
use App\Enums\SellerType;
use App\Models\Address;
use App\Models\Bid;
use App\Models\Property;
use App\Models\Seller;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Http;

class PropertySeeder extends Seeder
{
    /**
     * Brazilian banks for realistic sellers.
     *
     * @var array<string, array{name: string, registration_number: string}>
     */
    private array $banks = [
        'caixa' => ['name' => 'Caixa Econômica Federal', 'registration_number' => '00.360.305/0001-04'],
        'bb' => ['name' => 'Banco do Brasil S.A.', 'registration_number' => '00.000.000/0001-91'],
        'brb' => ['name' => 'Banco de Brasília S.A.', 'registration_number' => '00.000.208/0001-00'],
        'inter' => ['name' => 'Banco Inter S.A.', 'registration_number' => '00.416.968/0001-01'],
        'safra' => ['name' => 'Banco Safra S.A.', 'registration_number' => '58.160.789/0001-28'],
        'santander' => ['name' => 'Banco Santander Brasil S.A.', 'registration_number' => '90.400.888/0001-42'],
        'bradesco' => ['name' => 'Banco Bradesco S.A.', 'registration_number' => '60.746.948/0001-12'],
        'itau' => ['name' => 'Itaú Unibanco S.A.', 'registration_number' => '60.701.190/0001-04'],
        'emgea' => ['name' => 'Emgea - Empresa Gestora de Ativos', 'registration_number' => '04.527.335/0001-13'],
    ];

    /**
     * Real Brazilian CEPs for fetching addresses.
     *
     * @var array<string>
     */
    private array $ceps = [
        '01310-100', // São Paulo - Av. Paulista
        '22041-080', // Rio de Janeiro - Copacabana
        '30130-000', // Belo Horizonte - Centro
        '80010-000', // Curitiba - Centro
        '90010-000', // Porto Alegre - Centro
        '40010-000', // Salvador - Centro
        '88010-000', // Florianópolis - Centro
        '74003-010', // Goiânia - Centro
        '50010-000', // Recife - Centro
        '60025-000', // Fortaleza - Centro
        '04547-000', // São Paulo - Itaim Bibi
        '22250-040', // Rio de Janeiro - Botafogo
        '30140-071', // Belo Horizonte - Savassi
        '80250-104', // Curitiba - Batel
        '91330-000', // Porto Alegre - Moinhos de Vento
        '41810-000', // Salvador - Pituba
        '88015-200', // Florianópolis - Centro
        '74115-030', // Goiânia - Setor Bueno
        '51020-010', // Recife - Boa Viagem
        '60175-055', // Fortaleza - Meireles
    ];

    public function run(): void
    {
        $sellers = $this->createSellers();
        $addresses = $this->fetchAddresses();

        foreach ($addresses as $index => $addressData) {
            $seller = $sellers->random();
            $this->createPropertyWithBids($addressData, $seller);
        }
    }

    /**
     * @return \Illuminate\Support\Collection<int, Seller>
     */
    private function createSellers(): \Illuminate\Support\Collection
    {
        $sellers = collect();

        foreach ($this->banks as $key => $bank) {
            $sellers->push(Seller::create([
                'name' => $bank['name'],
                'type' => SellerType::Bank,
                'registration_number' => $bank['registration_number'],
                'address_id' => null,
                'photo' => null,
            ]));
        }

        return $sellers;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchAddresses(): array
    {
        $addresses = [];

        foreach ($this->ceps as $cep) {
            $addressData = $this->fetchAddressFromViaCep($cep);
            if ($addressData) {
                $addresses[] = $addressData;
            }
        }

        if (count($addresses) < 10) {
            $addresses = array_merge($addresses, $this->getFallbackAddresses());
        }

        return $addresses;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function fetchAddressFromViaCep(string $cep): ?array
    {
        try {
            $cleanCep = preg_replace('/\D/', '', $cep);
            $response = Http::timeout(5)->get("https://viacep.com.br/ws/{$cleanCep}/json/");

            if ($response->successful()) {
                $data = $response->json();
                if (! isset($data['erro'])) {
                    return [
                        'street' => $data['logradouro'] ?? null,
                        'number' => (string) fake()->numberBetween(1, 2000),
                        'complement' => fake()->optional(0.3)->randomElement(['Apto 101', 'Sala 501', 'Bloco A', 'Casa 2']),
                        'neighborhood' => $data['bairro'] ?? null,
                        'city' => $data['localidade'],
                        'state' => $data['uf'],
                        'zip_code' => $data['cep'],
                        'country' => 'Brasil',
                        'raw_address' => null,
                        'formatted_address' => null,
                        'latitude' => null,
                        'longitude' => null,
                        'google_place_id' => null,
                        'is_validated' => false,
                    ];
                }
            }
        } catch (\Exception $e) {
            // Silently fail and use fallback
        }

        return null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getFallbackAddresses(): array
    {
        return [
            ['street' => 'Avenida Paulista', 'number' => '1000', 'neighborhood' => 'Bela Vista', 'city' => 'São Paulo', 'state' => 'SP', 'zip_code' => '01310-100', 'country' => 'Brasil', 'complement' => null, 'raw_address' => null, 'formatted_address' => null, 'latitude' => null, 'longitude' => null, 'google_place_id' => null, 'is_validated' => false],
            ['street' => 'Avenida Atlântica', 'number' => '500', 'neighborhood' => 'Copacabana', 'city' => 'Rio de Janeiro', 'state' => 'RJ', 'zip_code' => '22041-080', 'country' => 'Brasil', 'complement' => 'Apto 1001', 'raw_address' => null, 'formatted_address' => null, 'latitude' => null, 'longitude' => null, 'google_place_id' => null, 'is_validated' => false],
            ['street' => 'Rua da Bahia', 'number' => '1500', 'neighborhood' => 'Centro', 'city' => 'Belo Horizonte', 'state' => 'MG', 'zip_code' => '30130-000', 'country' => 'Brasil', 'complement' => null, 'raw_address' => null, 'formatted_address' => null, 'latitude' => null, 'longitude' => null, 'google_place_id' => null, 'is_validated' => false],
            ['street' => 'Rua XV de Novembro', 'number' => '700', 'neighborhood' => 'Centro', 'city' => 'Curitiba', 'state' => 'PR', 'zip_code' => '80010-000', 'country' => 'Brasil', 'complement' => 'Sala 302', 'raw_address' => null, 'formatted_address' => null, 'latitude' => null, 'longitude' => null, 'google_place_id' => null, 'is_validated' => false],
            ['street' => 'Rua dos Andradas', 'number' => '1200', 'neighborhood' => 'Centro Histórico', 'city' => 'Porto Alegre', 'state' => 'RS', 'zip_code' => '90010-000', 'country' => 'Brasil', 'complement' => null, 'raw_address' => null, 'formatted_address' => null, 'latitude' => null, 'longitude' => null, 'google_place_id' => null, 'is_validated' => false],
            ['street' => 'Avenida Sete de Setembro', 'number' => '300', 'neighborhood' => 'Centro', 'city' => 'Salvador', 'state' => 'BA', 'zip_code' => '40010-000', 'country' => 'Brasil', 'complement' => null, 'raw_address' => null, 'formatted_address' => null, 'latitude' => null, 'longitude' => null, 'google_place_id' => null, 'is_validated' => false],
            ['street' => 'Rua Felipe Schmidt', 'number' => '450', 'neighborhood' => 'Centro', 'city' => 'Florianópolis', 'state' => 'SC', 'zip_code' => '88010-000', 'country' => 'Brasil', 'complement' => 'Bloco B', 'raw_address' => null, 'formatted_address' => null, 'latitude' => null, 'longitude' => null, 'google_place_id' => null, 'is_validated' => false],
            ['street' => 'Avenida Goiás', 'number' => '800', 'neighborhood' => 'Centro', 'city' => 'Goiânia', 'state' => 'GO', 'zip_code' => '74003-010', 'country' => 'Brasil', 'complement' => null, 'raw_address' => null, 'formatted_address' => null, 'latitude' => null, 'longitude' => null, 'google_place_id' => null, 'is_validated' => false],
            ['street' => 'Avenida Boa Viagem', 'number' => '2000', 'neighborhood' => 'Boa Viagem', 'city' => 'Recife', 'state' => 'PE', 'zip_code' => '51020-010', 'country' => 'Brasil', 'complement' => 'Apto 502', 'raw_address' => null, 'formatted_address' => null, 'latitude' => null, 'longitude' => null, 'google_place_id' => null, 'is_validated' => false],
            ['street' => 'Avenida Beira Mar', 'number' => '1500', 'neighborhood' => 'Meireles', 'city' => 'Fortaleza', 'state' => 'CE', 'zip_code' => '60175-055', 'country' => 'Brasil', 'complement' => null, 'raw_address' => null, 'formatted_address' => null, 'latitude' => null, 'longitude' => null, 'google_place_id' => null, 'is_validated' => false],
        ];
    }

    /**
     * @param  array<string, mixed>  $addressData
     */
    private function createPropertyWithBids(array $addressData, Seller $seller): void
    {
        $address = Address::create($addressData);

        $propertyType = fake()->randomElement(PropertyType::cases());
        $auctionType = fake()->randomElement(AuctionType::cases());

        $startDate = fake()->dateTimeBetween('now', '+30 days');
        $endDate = fake()->dateTimeBetween($startDate, '+60 days');

        $appraisalValue = fake()->numberBetween(150000, 3000000);
        $minimumBid = (int) ($appraisalValue * fake()->randomFloat(2, 0.4, 0.8));

        $property = Property::create([
            'title' => $this->generatePropertyTitle($propertyType, $addressData),
            'process' => fake()->numerify('#######-##.####.#.##.####'),
            'property_type' => $propertyType,
            'auction_type' => $auctionType,
            'payment_method' => fake()->optional(0.7)->randomElement(PaymentMethod::cases()),
            'occupation_status' => fake()->randomElement(OccupationStatus::cases()),
            'property_registration_number' => fake()->numerify('######'),
            'description' => $this->generateDescription($propertyType, $addressData),
            'observations' => fake()->optional(0.4)->paragraph(),
            'total_footage' => fake()->numberBetween(50, 500),
            'utility_footage' => fake()->numberBetween(40, 400),
            'land_area' => fake()->numberBetween(100, 1000),
            'construction_area' => fake()->numberBetween(50, 400),
            'bedrooms' => $propertyType === PropertyType::Land ? null : fake()->numberBetween(1, 5),
            'bathrooms' => $propertyType === PropertyType::Land ? null : fake()->numberBetween(1, 4),
            'parking_spaces' => fake()->numberBetween(0, 4),
            'year_built' => fake()->numberBetween(1980, 2023),
            'appraisal_value' => $appraisalValue,
            'minimum_bid' => $minimumBid,
            'start_auction_date' => $startDate,
            'end_auction_date' => $endDate,
            'visitation' => fake()->boolean(30),
            'address_id' => $address->id,
            'seller_id' => $seller->id,
            'source_url' => null,
            'source_website' => null,
        ]);

        $this->createBidsForProperty($property, $minimumBid);
    }

    /**
     * @param  array<string, mixed>  $addressData
     */
    private function generatePropertyTitle(PropertyType $type, array $addressData): string
    {
        $typeNames = [
            'house' => 'Casa',
            'apartment' => 'Apartamento',
            'land' => 'Terreno',
            'commercial' => 'Imóvel Comercial',
            'rural' => 'Propriedade Rural',
            'warehouse' => 'Galpão',
        ];

        $typeName = $typeNames[$type->value] ?? 'Imóvel';

        return "{$typeName} em {$addressData['neighborhood']}, {$addressData['city']}/{$addressData['state']}";
    }

    /**
     * @param  array<string, mixed>  $addressData
     */
    private function generateDescription(PropertyType $type, array $addressData): string
    {
        $descriptions = [
            'house' => "Excelente casa localizada no bairro {$addressData['neighborhood']}, em {$addressData['city']}. Imóvel bem conservado, com ótima localização e fácil acesso a comércios e transporte público.",
            'apartment' => "Apartamento bem localizado no bairro {$addressData['neighborhood']}, em {$addressData['city']}. Condomínio com infraestrutura completa, próximo a escolas, supermercados e áreas de lazer.",
            'land' => "Terreno com excelente localização no bairro {$addressData['neighborhood']}, em {$addressData['city']}. Ótima oportunidade para construção ou investimento.",
            'commercial' => "Imóvel comercial estrategicamente localizado no bairro {$addressData['neighborhood']}, em {$addressData['city']}. Ideal para estabelecimentos comerciais ou escritórios.",
            'rural' => "Propriedade rural com grande potencial produtivo, localizada próximo a {$addressData['city']}. Área com boa topografia e acesso facilitado.",
            'warehouse' => "Galpão industrial/comercial localizado em {$addressData['city']}. Estrutura adequada para logística, armazenagem ou produção.",
        ];

        return $descriptions[$type->value] ?? "Imóvel localizado em {$addressData['city']}/{$addressData['state']}.";
    }

    private function createBidsForProperty(Property $property, int $minimumBid): void
    {
        $numBids = fake()->numberBetween(1, 3);

        for ($i = 0; $i < $numBids; $i++) {
            $bidDate = fake()->dateTimeBetween($property->start_auction_date, $property->end_auction_date);

            Bid::create([
                'property_id' => $property->id,
                'date' => $bidDate,
                'value' => (int) ($minimumBid * (1 - ($i * 0.1))),
            ]);
        }
    }
}
