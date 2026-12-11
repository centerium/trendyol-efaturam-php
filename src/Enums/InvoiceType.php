<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Enums;

/**
 * Fatura senaryosu (invoiceInfo.invoiceType).
 */
enum InvoiceType: string
{
    case EArsivFatura = 'EARSIVFATURA';
    case TemelFatura = 'TEMELFATURA';
    case TicariFatura = 'TICARIFATURA';
    case TemelIrsaliye = 'TEMELIRSALIYE';
    case HKS = 'HKS';
    case Ihracat = 'IHRACAT';
    case Kamu = 'KAMU';
    case Enerji = 'ENERJI';
    case IlacTibbiCihaz = 'ILAC_TIBBICIHAZ';
    case YolcuBeraberFatura = 'YOLCUBERABERFATURA';
}
