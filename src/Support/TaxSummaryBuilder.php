<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Support;

use Centerium\TrendyolEfaturam\Exception\InvalidAmountException;
use Centerium\TrendyolEfaturam\Requests\SubTotalTax;
use Centerium\TrendyolEfaturam\Requests\TaxSummary;

/**
 * Satir + fatura duzeyi KDV ozetini TEK yerden kurar (DRY).
 *
 * Production'da dogrulanan iki tuzak:
 *  1. `invoiceLines[].totalTax` doldurulmali (eksak → 500).
 *  2. Satir ve fatura duzeyi BIRBIRIYLE TUTARLI olmali.
 *
 * Bu builder yuzde + matrahtan tutari KURUS bazli hesaplar (round half-up),
 * boylece cagiran tarafin float muhasebe yapmasi gerekmez.
 */
final class TaxSummaryBuilder
{
    /**
     * Tek KDV'li (ör. KDV %20) vergi ozeti kurar.
     *
     * @param int $taxableAmount Matrah (kurus)
     * @param float $percent KDV orani (ör. 20)
     */
    public static function singleKdv(int $taxableAmount, float $percent, string $taxType = 'KDV'): TaxSummary
    {
        if ($taxableAmount < 0) {
            throw new InvalidAmountException(sprintf('Matrah negatif olamaz: %d', $taxableAmount));
        }
        if ($percent < 0 || $percent > 100) {
            throw new InvalidAmountException(sprintf('Geçersiz KDV oranı: %s', $percent));
        }

        $taxAmount = self::taxOf($taxableAmount, $percent);

        return new TaxSummary(
            totalTaxAmount: $taxAmount,
            subTotalTaxes: [
                new SubTotalTax(
                    taxableAmount: $taxableAmount,
                    taxAmount: $taxAmount,
                    taxType: $taxType,
                    percent: $percent,
                    taxUnitPrice: $taxAmount,
                    name: sprintf('%s %%%s', $taxType, self::formatPercent($percent)),
                ),
            ],
        );
    }

    /**
     * Matrah (kurus) + yuzde → vergi tutari (kurus), yariyukari yuvarlama.
     */
    public static function taxOf(int $taxableAmount, float $percent): int
    {
        return (int) round($taxableAmount * $percent / 100, 0, PHP_ROUND_HALF_UP);
    }

    /**
     * @param TaxSummary[] $lineTaxes Her satirin kendi totalTax'i
     */
    public static function merge(array $lineTaxes): TaxSummary
    {
        /** @var array<string, SubTotalTax> $byPercent */
        $byPercent = [];
        $total = 0;

        foreach ($lineTaxes as $lineTax) {
            $total += $lineTax->totalTaxAmount;
            foreach ($lineTax->subTotalTaxes as $sub) {
                $key = $sub->taxType . '|' . $sub->percent;
                if (isset($byPercent[$key])) {
                    $prev = $byPercent[$key];
                    $byPercent[$key] = new SubTotalTax(
                        taxableAmount: $prev->taxableAmount + $sub->taxableAmount,
                        taxAmount: $prev->taxAmount + $sub->taxAmount,
                        taxType: $sub->taxType,
                        percent: $sub->percent,
                        taxUnitPrice: $prev->taxAmount + $sub->taxAmount,
                        name: $sub->name,
                    );
                } else {
                    $byPercent[$key] = $sub;
                }
            }
        }

        return new TaxSummary($total, array_values($byPercent));
    }

    private static function formatPercent(float $percent): string
    {
        return rtrim(rtrim(number_format($percent, 2, '.', ''), '0'), '.');
    }
}
