<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Requests;

/**
 * TRY disi para birimi ve doviz kuru.
 *
 * hasExchange ve calculationRate BILEREK her zaman gonderilir (omitempty yok):
 * canli production hesapta bu alanlar gonderilmediginde (sifir degeri yerine
 * eksak) createEArchive/createOutgoingEInvoice 500 donuyordu — sunucu,
 * currencyInfo mevcutsa bu alanlari kontrolsuz null-unboxing yapiyor.
 */
final class CurrencyInfo implements RequestPayload
{
    public function __construct(
        public readonly ?string $currency = null,
        public readonly bool $hasExchange = false,
        public readonly float $calculationRate = 0.0,
        public readonly ?string $sourceCurrency = null,
        public readonly ?string $targetCurrency = null,
        public readonly ?string $exchangeDate = null,
    ) {
    }

    public function toArray(): array
    {
        $out = [
            // ZORUNLU anahtarlar (sifir bile olsa gonderilir):
            'hasExchange' => $this->hasExchange,
            'calculationRate' => $this->calculationRate,
        ];
        if ($this->currency !== null && $this->currency !== '') {
            $out['currency'] = $this->currency;
        }
        if ($this->sourceCurrency !== null && $this->sourceCurrency !== '') {
            $out['sourceCurrency'] = $this->sourceCurrency;
        }
        if ($this->targetCurrency !== null && $this->targetCurrency !== '') {
            $out['targetCurrency'] = $this->targetCurrency;
        }
        if ($this->exchangeDate !== null && $this->exchangeDate !== '') {
            $out['exchangeDate'] = $this->exchangeDate;
        }
        return $out;
    }
}
