<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Requests;

use Centerium\TrendyolEfaturam\Enums\InvoiceType;
use Centerium\TrendyolEfaturam\Enums\InvoiceTypeCode;
use Centerium\TrendyolEfaturam\Enums\Status;

/**
 * Gelen e-Fatura arama istegi (POST /api/invoice/documents/incoming-einvoice/search).
 *
 * Alanlarin tamami opsiyoneldir; yalnizca doldurulanlar gonderilir.
 * Para filtresi KURUS (int).
 */
final class SearchRequest implements RequestPayload
{
    /**
     * @param Pagination|null $pagination
     */
    public function __construct(
        public readonly ?string $startDate = null,
        public readonly ?string $endDate = null,
        public readonly ?string $startIssueDate = null,
        public readonly ?string $endIssueDate = null,
        public readonly ?string $invoiceUuid = null,
        public readonly ?string $invoiceId = null,
        public readonly ?int $companyId = null,
        public readonly ?InvoiceType $scenario = null,
        public readonly ?InvoiceTypeCode $invoiceTypeCode = null,
        public readonly ?string $envelopeId = null,
        public readonly ?string $senderTaxId = null,
        public readonly ?string $receiverTaxId = null,
        public readonly ?Status $status = null,
        public readonly ?int $minTaxExcludedPrice = null,
        public readonly ?int $maxTaxExcludedPrice = null,
        public readonly ?int $minTaxIncludedAmount = null,
        public readonly ?int $maxTaxIncludedAmount = null,
        public readonly ?int $minPayableAmount = null,
        public readonly ?int $maxPayableAmount = null,
        public readonly ?string $currency = null,
        public readonly ?Pagination $pagination = null,
        public readonly ?string $senderName = null,
        public readonly ?string $senderSurname = null,
        public readonly ?string $senderTitle = null,
        public readonly ?bool $isRead = null,
        public readonly ?int $gibStatusCode = null,
    ) {
    }

    public function toArray(): array
    {
        $out = [];
        foreach ([
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'startIssueDate' => $this->startIssueDate,
            'endIssueDate' => $this->endIssueDate,
            'invoiceUuid' => $this->invoiceUuid,
            'invoiceId' => $this->invoiceId,
            'envelopeId' => $this->envelopeId,
            'senderTaxId' => $this->senderTaxId,
            'receiverTaxId' => $this->receiverTaxId,
            'currency' => $this->currency,
            'senderName' => $this->senderName,
            'senderSurname' => $this->senderSurname,
            'senderTitle' => $this->senderTitle,
        ] as $key => $value) {
            if ($value !== null && $value !== '') {
                $out[$key] = $value;
            }
        }
        foreach ([
            'companyId' => $this->companyId,
            'minTaxExcludedPrice' => $this->minTaxExcludedPrice,
            'maxTaxExcludedPrice' => $this->maxTaxExcludedPrice,
            'minTaxIncludedAmount' => $this->minTaxIncludedAmount,
            'maxTaxIncludedAmount' => $this->maxTaxIncludedAmount,
            'minPayableAmount' => $this->minPayableAmount,
            'maxPayableAmount' => $this->maxPayableAmount,
            'gibStatusCode' => $this->gibStatusCode,
        ] as $key => $value) {
            if ($value !== null) {
                $out[$key] = $value;
            }
        }
        if ($this->scenario !== null) {
            $out['scenario'] = $this->scenario->value;
        }
        if ($this->invoiceTypeCode !== null) {
            $out['invoiceTypeCode'] = $this->invoiceTypeCode->value;
        }
        if ($this->status !== null) {
            $out['status'] = $this->status->value;
        }
        if ($this->isRead !== null) {
            $out['isRead'] = $this->isRead;
        }
        if ($this->pagination !== null) {
            $out['pagination'] = $this->pagination->toArray();
        }
        return $out;
    }
}
