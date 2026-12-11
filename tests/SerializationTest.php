<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Tests;

use Centerium\TrendyolEfaturam\Enums\InvoiceType;
use Centerium\TrendyolEfaturam\Enums\InvoiceTypeCode;
use Centerium\TrendyolEfaturam\Enums\Source;
use Centerium\TrendyolEfaturam\Requests\CreateInvoiceRequest;
use Centerium\TrendyolEfaturam\Requests\CurrencyInfo;
use Centerium\TrendyolEfaturam\Requests\InvoiceInfo;
use Centerium\TrendyolEfaturam\Requests\InvoiceLine;
use Centerium\TrendyolEfaturam\Requests\InvoiceTotal;
use Centerium\TrendyolEfaturam\Requests\RecipientInfo;
use Centerium\TrendyolEfaturam\Requests\SubTotalTax;
use Centerium\TrendyolEfaturam\Requests\TaxSummary;
use Centerium\TrendyolEfaturam\Support\TaxSummaryBuilder;
use PHPUnit\Framework\TestCase;

/**
 * Production'da dogrulanan zorunlu alan serilestirme sozlesmesi:
 * su anahtarlar sifir degerinde bile govdede MUTLAKA bulunmali — eksikleri
 * API tarafinda 500 Internal Server Error uretiyor.
 */
final class SerializationTest extends TestCase
{
    public function test_currency_info_always_serializes_has_exchange_and_calculation_rate(): void
    {
        $out = (new CurrencyInfo(currency: 'TRY'))->toArray();

        self::assertArrayHasKey('hasExchange', $out);
        self::assertArrayHasKey('calculationRate', $out);
        self::assertFalse($out['hasExchange']);
        self::assertSame(0.0, $out['calculationRate']);
        self::assertSame('TRY', $out['currency']);
    }

    public function test_sub_total_tax_always_serializes_percent_and_tax_unit_price(): void
    {
        $out = (new SubTotalTax(taxableAmount: 10000, taxAmount: 2000, taxType: 'KDV', percent: 20))->toArray();

        self::assertArrayHasKey('percent', $out);
        self::assertArrayHasKey('taxUnitPrice', $out);
        self::assertSame(20.0, $out['percent']);
        self::assertSame(0, $out['taxUnitPrice']); // sifir degeri acikca gonderilir
        self::assertSame(10000, $out['taxableAmount']);
        self::assertSame(2000, $out['taxAmount']);
    }

    public function test_sub_total_tax_zero_percent_still_present(): void
    {
        $out = (new SubTotalTax())->toArray();
        self::assertArrayHasKey('percent', $out);
        self::assertArrayHasKey('taxUnitPrice', $out);
        self::assertSame(0.0, $out['percent']);
        self::assertSame(0, $out['taxUnitPrice']);
    }

    public function test_invoice_line_always_serializes_total_discount_amount(): void
    {
        $line = new InvoiceLine(
            unitCode: 'C62',
            quantity: 1.0,
            totalAmount: 100,
            taxAmount: 20,
            taxableAmount: 100,
            taxPercent: 20.0,
            itemName: 'Test',
            unitPriceAmount: 100,
        );
        $out = $line->toArray();

        self::assertArrayHasKey('totalDiscountAmount', $out);
        self::assertSame(0, $out['totalDiscountAmount']);
        // Diger zorunlu alanlar:
        foreach (['unitCode', 'quantity', 'totalAmount', 'taxAmount', 'taxableAmount', 'taxPercent', 'itemName', 'unitPriceAmount'] as $key) {
            self::assertArrayHasKey($key, $out, 'eksik zorunlu alan: ' . $key);
        }
    }

    public function test_invoice_line_omits_total_tax_when_null_but_keeps_when_set(): void
    {
        $line = new InvoiceLine(itemName: 'X');
        self::assertArrayNotHasKey('totalTax', $line->toArray());

        $line2 = new InvoiceLine(itemName: 'X', totalTax: new TaxSummary(2000));
        self::assertSame(['totalTaxAmount' => 2000], $line2->toArray()['totalTax']);
    }

    public function test_invoice_total_always_serializes_allowance_total_amount(): void
    {
        $out = (new InvoiceTotal(
            lineExtensionAmount: 10000,
            taxExclusiveAmount: 10000,
            taxInclusiveAmount: 12000,
            payableAmount: 12000,
        ))->toArray();

        self::assertArrayHasKey('allowanceTotalAmount', $out);
        self::assertSame(0, $out['allowanceTotalAmount']);
    }

    public function test_create_invoice_request_required_keys_present(): void
    {
        $req = new CreateInvoiceRequest(
            companyId: 91736000001,
            userId: 88114,
            source: Source::Portal,
            recipientInfo: new RecipientInfo(taxId: '11111111111'),
            invoiceInfo: new InvoiceInfo(
                invoiceType: InvoiceType::EArsivFatura,
                invoiceTypeCode: InvoiceTypeCode::Satis,
            ),
            invoiceLines: [new InvoiceLine(itemName: 'Davetiye')],
        );
        $out = $req->toArray();

        foreach (['autoInvoiceId', 'companyId', 'userId', 'source', 'recipientInfo', 'invoiceInfo', 'invoiceLines', 'totalTax', 'invoiceTotal'] as $key) {
            self::assertArrayHasKey($key, $out, 'eksik zorunlu alan: ' . $key);
        }
        self::assertTrue($out['autoInvoiceId']);
        self::assertSame('PORTAL', $out['source']);
        self::assertSame('EARSIVFATURA', $out['invoiceInfo']['invoiceType']);
        self::assertSame('SATIS', $out['invoiceInfo']['invoiceTypeCode']);
        // Bos opsiyonel alanlar gonderilmez:
        self::assertArrayNotHasKey('currencyInfo', $out);
        self::assertArrayNotHasKey('paymentInfo', $out);
        self::assertArrayNotHasKey('prefix', $out);
        self::assertArrayNotHasKey('localReferenceId', $out);
    }

    public function test_json_encoding_keeps_zero_valued_required_keys(): void
    {
        $req = new CreateInvoiceRequest(
            companyId: 1,
            userId: 1,
            recipientInfo: new RecipientInfo(taxId: '11111111111'),
            invoiceLines: [new InvoiceLine(itemName: 'X', totalTax: TaxSummaryBuilder::singleKdv(10000, 20))],
            totalTax: TaxSummaryBuilder::singleKdv(10000, 20),
            currencyInfo: new CurrencyInfo(currency: 'TRY'),
        );

        $json = json_encode($req->toArray(), JSON_THROW_ON_ERROR);
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        // JSON round-trip'ten sonra bile zorunlu sifir anahtarlari yasamali:
        self::assertArrayHasKey('hasExchange', $decoded['currencyInfo']);
        self::assertArrayHasKey('calculationRate', $decoded['currencyInfo']);
        self::assertArrayHasKey('totalDiscountAmount', $decoded['invoiceLines'][0]);
        self::assertArrayHasKey('allowanceTotalAmount', $decoded['invoiceTotal']);
        self::assertArrayHasKey('percent', $decoded['totalTax']['subTotalTaxes'][0]);
        self::assertArrayHasKey('taxUnitPrice', $decoded['totalTax']['subTotalTaxes'][0]);
        self::assertArrayHasKey('percent', $decoded['invoiceLines'][0]['totalTax']['subTotalTaxes'][0]);
    }

    public function test_tax_summary_builder_line_and_invoice_level_consistent(): void
    {
        $tax = TaxSummaryBuilder::singleKdv(10000, 20);

        self::assertSame(2000, $tax->totalTaxAmount);
        self::assertCount(1, $tax->subTotalTaxes);
        self::assertSame(10000, $tax->subTotalTaxes[0]->taxableAmount);
        self::assertSame(2000, $tax->subTotalTaxes[0]->taxAmount);
        self::assertSame(20.0, $tax->subTotalTaxes[0]->percent);
        // taxUnitPrice production'da zorunlu anahtar — builder doldurur:
        self::assertSame(2000, $tax->subTotalTaxes[0]->taxUnitPrice);
        self::assertSame('KDV %20', $tax->subTotalTaxes[0]->name);
    }

    public function test_tax_summary_builder_merge(): void
    {
        $a = TaxSummaryBuilder::singleKdv(10000, 20);
        $b = TaxSummaryBuilder::singleKdv(5000, 20);
        $merged = TaxSummaryBuilder::merge([$a, $b]);

        self::assertSame(3000, $merged->totalTaxAmount);
        self::assertCount(1, $merged->subTotalTaxes);
        self::assertSame(15000, $merged->subTotalTaxes[0]->taxableAmount);
        self::assertSame(3000, $merged->subTotalTaxes[0]->taxAmount);
    }

    public function test_recipient_info_skips_empty_strings(): void
    {
        $out = (new RecipientInfo(taxId: '11111111111', city: ''))->toArray();
        self::assertSame(['taxId' => '11111111111'], $out);
    }
}
