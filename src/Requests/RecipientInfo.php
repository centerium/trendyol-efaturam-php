<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Requests;

/**
 * Fatura alicisi (alici VKN/TCKN, adres, iletisim).
 *
 * Bilinmeyen alicilar icin e-Arşiv placeholder TCKN: "11111111111".
 * Sehir/ilce BÜYÜK HARF ve Türkçe karakterli format beklenir
 * (ör. "İSTANBUL", "KADIKÖY") — production'da calisan istek formati.
 */
final class RecipientInfo implements RequestPayload
{
    /**
     * @param array<string, mixed>|null $passengerInfo YOLCUBERABERFATURA senaryosu
     */
    public function __construct(
        public readonly ?string $taxId = null,
        public readonly ?string $countryCode = null,
        public readonly ?string $city = null,
        public readonly ?string $district = null,
        public readonly ?string $address = null,
        public readonly ?string $postalCode = null,
        public readonly ?string $phone = null,
        public readonly ?string $email = null,
        public readonly ?string $name = null,
        public readonly ?string $surname = null,
        public readonly ?string $taxOffice = null,
        public readonly ?array $passengerInfo = null,
    ) {
    }

    public function toArray(): array
    {
        $out = [];
        foreach ([
            'taxId' => $this->taxId,
            'countryCode' => $this->countryCode,
            'city' => $this->city,
            'district' => $this->district,
            'address' => $this->address,
            'postalCode' => $this->postalCode,
            'phone' => $this->phone,
            'email' => $this->email,
            'name' => $this->name,
            'surname' => $this->surname,
            'taxOffice' => $this->taxOffice,
        ] as $key => $value) {
            if ($value !== null && $value !== '') {
                $out[$key] = $value;
            }
        }
        if ($this->passengerInfo !== null && $this->passengerInfo !== []) {
            $out['passengerInfo'] = $this->passengerInfo;
        }
        return $out;
    }
}
