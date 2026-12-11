<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Enums;

/**
 * Fatura/irsaliye satir tipi kodu (invoiceInfo.invoiceTypeCode).
 */
enum InvoiceTypeCode: string
{
    case Satis = 'SATIS';
    case Iade = 'IADE';
    case Tevkifat = 'TEVKIFAT';
    case Istisna = 'ISTISNA';
    case OzelMatrah = 'OZELMATRAH';
    case IhracKayitli = 'IHRACKAYITLI';
    case TevkifatIade = 'TEVKIFATIADE';
    case Sevk = 'SEVK';
    case Matbudan = 'MATBUDAN';
    case KonaklamaVergisi = 'KONAKLAMAVERGISI';
    case Sarj = 'SARJ';
    case SarjAnlik = 'SARJANLIK';
    case TeknolojiDestek = 'TEKNOLOJIDESTEK';
    case Komisyoncu = 'KOMISYONCU';
    case HksSatis = 'HKSSATIS';
    case HksKomisyoncu = 'HKSKOMISYONCU';
}
