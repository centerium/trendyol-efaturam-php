<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Enums;

/**
 * Belgenin olusturuldugu kaynak (CreateInvoiceRequest.source).
 */
enum Source: string
{
    case Portal = 'PORTAL';
    case Web = 'WEB';
    case Mobile = 'MOBILE';
    /** Pazaryeri entegratörleri için doğru değer. */
    case Partner = 'PARTNER';
}
