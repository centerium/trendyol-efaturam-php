<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Requests;

use Centerium\TrendyolEfaturam\Enums\Source;

/**
 * createEArchive ve createOutgoingEInvoice uçlarinin ORTAK govdesi.
 *
 * Birkac alan (targetAlias, intermediaryInfo, publicInvoicePaymentInfo)
 * yalnizca createOutgoingEInvoice icin gecerlidir; createEArchive bunlari yok sayar.
 *
 * ZORUNLU anahtarlar (her zaman gonderilir): autoInvoiceId, companyId, userId,
 * source, recipientInfo, invoiceInfo, invoiceLines, totalTax, invoiceTotal.
 *
 * Tarihler DÜZ STRING (`issuedAt` vb.): API ISO date ve RFC3339 karistiriyor;
 * DateTimeImmutable serialize ETMEYIN, tam olarak gondermek istediginiz metni verin.
 */
final class CreateInvoiceRequest implements RequestPayload
{
    /**
     * @param InvoiceLine[] $invoiceLines
     * @param string[] $notes
     * @param array<int, array<string, mixed>> $dispatchInfos
     * @param array<string, mixed>|null $billingReference
     * @param array<int, array<string, mixed>> $billingReferences
     * @param array<int, array<string, mixed>> $bankInfo
     * @param array<int, array<string, mixed>> $marketplaceExpenses
     * @param array<string, mixed>|null $totalWithholdingTax
     * @param array<string, mixed>|null $chargeInfo
     * @param array<string, mixed>|null $publicInvoicePaymentInfo yalnizca e-Fatura
     * @param array<string, mixed>|null $intermediaryInfo yalnizca e-Fatura
     */
    public function __construct(
        /** true: sunucu 16 haneli no'yu uretir (varsayilan). false ise
         * `invoiceInfo.invoiceId` doldurulmali. */
        public readonly bool $autoInvoiceId = true,
        public readonly int $companyId = 0,
        public readonly int $userId = 0,
        public readonly Source $source = Source::Portal,
        public readonly RecipientInfo $recipientInfo = new RecipientInfo(),
        public readonly InvoiceInfo $invoiceInfo = new InvoiceInfo(),
        public readonly array $invoiceLines = [],
        public readonly TaxSummary $totalTax = new TaxSummary(),
        public readonly InvoiceTotal $invoiceTotal = new InvoiceTotal(),
        public readonly ?CurrencyInfo $currencyInfo = null,
        public readonly ?array $totalWithholdingTax = null,
        public readonly array $notes = [],
        public readonly array $dispatchInfos = [],
        public readonly ?OrderInfo $orderInfo = null,
        /** Düz string tarih; atlanirsa isteklisin varis zamani kullanilir. */
        public readonly ?string $issuedAt = null,
        public readonly ?InvoiceDeliveryInfo $deliveryInfo = null,
        public readonly ?array $billingReference = null,
        public readonly array $billingReferences = [],
        public readonly array $bankInfo = [],
        /** Yalnizca micro export faturalarinda kullanilir. */
        public readonly ?string $deliveryTypeCode = null,
        public readonly array $marketplaceExpenses = [],
        public readonly ?array $chargeInfo = null,
        /** Alicinin birden fazla kayitli e-Fatura alias'i varsa hedef PK.
         * Yalnizca createOutgoingEInvoice. */
        public readonly ?string $targetAlias = null,
        public readonly ?PaymentInfo $paymentInfo = null,
        public readonly ?array $publicInvoicePaymentInfo = null,
        public readonly ?array $intermediaryInfo = null,
        /** 3 buyuk harf/rakam seri on eki. */
        public readonly ?string $prefix = null,
        public readonly ?string $xsltCode = null,
        /** Idempotans anahtari: retry'da AYNI deger gonderilir. */
        public readonly ?string $localReferenceId = null,
    ) {
    }

    public function toArray(): array
    {
        $out = [
            // ZORUNLU anahtarlar:
            'autoInvoiceId' => $this->autoInvoiceId,
            'companyId' => $this->companyId,
            'userId' => $this->userId,
            'source' => $this->source->value,
            'recipientInfo' => $this->recipientInfo->toArray(),
            'invoiceInfo' => $this->invoiceInfo->toArray(),
            'invoiceLines' => array_map(
                static fn (InvoiceLine $l): array => $l->toArray(),
                $this->invoiceLines,
            ),
            'totalTax' => $this->totalTax->toArray(),
            'invoiceTotal' => $this->invoiceTotal->toArray(),
        ];

        if ($this->currencyInfo !== null) {
            $out['currencyInfo'] = $this->currencyInfo->toArray();
        }
        if ($this->totalWithholdingTax !== null && $this->totalWithholdingTax !== []) {
            $out['totalWithholdingTax'] = $this->totalWithholdingTax;
        }
        if ($this->notes !== []) {
            $out['notes'] = array_values($this->notes);
        }
        if ($this->dispatchInfos !== []) {
            $out['dispatchInfos'] = array_values($this->dispatchInfos);
        }
        if ($this->orderInfo !== null) {
            $order = $this->orderInfo->toArray();
            if ($order !== []) {
                $out['orderInfo'] = $order;
            }
        }
        if ($this->issuedAt !== null && $this->issuedAt !== '') {
            $out['issuedAt'] = $this->issuedAt;
        }
        if ($this->deliveryInfo !== null) {
            $delivery = $this->deliveryInfo->toArray();
            if ($delivery !== []) {
                $out['deliveryInfo'] = $delivery;
            }
        }
        if ($this->billingReference !== null && $this->billingReference !== []) {
            $out['billingReference'] = $this->billingReference;
        }
        if ($this->billingReferences !== []) {
            $out['billingReferences'] = array_values($this->billingReferences);
        }
        if ($this->bankInfo !== []) {
            $out['bankInfo'] = array_values($this->bankInfo);
        }
        if ($this->deliveryTypeCode !== null && $this->deliveryTypeCode !== '') {
            $out['deliveryTypeCode'] = $this->deliveryTypeCode;
        }
        if ($this->marketplaceExpenses !== []) {
            $out['marketplaceExpenses'] = array_values($this->marketplaceExpenses);
        }
        if ($this->chargeInfo !== null && $this->chargeInfo !== []) {
            $out['chargeInfo'] = $this->chargeInfo;
        }
        if ($this->targetAlias !== null && $this->targetAlias !== '') {
            $out['targetAlias'] = $this->targetAlias;
        }
        if ($this->paymentInfo !== null) {
            $payment = $this->paymentInfo->toArray();
            if ($payment !== []) {
                $out['paymentInfo'] = $payment;
            }
        }
        if ($this->publicInvoicePaymentInfo !== null && $this->publicInvoicePaymentInfo !== []) {
            $out['publicInvoicePaymentInfo'] = $this->publicInvoicePaymentInfo;
        }
        if ($this->intermediaryInfo !== null && $this->intermediaryInfo !== []) {
            $out['intermediaryInfo'] = $this->intermediaryInfo;
        }
        if ($this->prefix !== null && $this->prefix !== '') {
            $out['prefix'] = $this->prefix;
        }
        if ($this->xsltCode !== null && $this->xsltCode !== '') {
            $out['xsltCode'] = $this->xsltCode;
        }
        if ($this->localReferenceId !== null && $this->localReferenceId !== '') {
            $out['localReferenceId'] = $this->localReferenceId;
        }

        return $out;
    }
}
