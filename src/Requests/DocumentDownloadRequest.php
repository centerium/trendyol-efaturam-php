<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Requests;

use Centerium\TrendyolEfaturam\Enums\DocumentType;
use Centerium\TrendyolEfaturam\Enums\FileExtension;

/**
 * Belge indirme URL'i istegi (gecici ve kalici uçlar ayni govdeyi paylasir).
 */
final class DocumentDownloadRequest implements RequestPayload
{
    public function __construct(
        public readonly DocumentType $documentType,
        public readonly FileExtension $fileExtension,
        /** Belgenin ettn (uuid) degeri. */
        public readonly ?string $documentUuid = null,
        public readonly int $companyId = 0,
        /** Yalnizca gecici URL ucunda: tarayicida acilabilir önizleme. */
        public readonly bool $inline = false,
        /** Yalnizca gecici URL ucunda: belge zarfsa true. */
        public readonly bool $envelope = false,
    ) {
    }

    public function toArray(): array
    {
        $out = [
            'documentType' => $this->documentType->value,
            'fileExtension' => $this->fileExtension->value,
            'companyId' => $this->companyId,
        ];
        if ($this->documentUuid !== null && $this->documentUuid !== '') {
            $out['documentUuid'] = $this->documentUuid;
        }
        if ($this->inline) {
            $out['inline'] = true;
        }
        if ($this->envelope) {
            $out['envelope'] = true;
        }
        return $out;
    }
}
