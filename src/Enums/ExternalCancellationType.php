<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Enums;

/**
 * Belgenin API disinda nasil iptal edildigi.
 */
enum ExternalCancellationType: string
{
    case KEP = 'KEP';
    case Notary = 'NOTARY';
    case GibPortal = 'GIB_PORTAL';
}
