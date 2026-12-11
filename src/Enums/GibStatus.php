<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Enums;

/**
 * GIB (Gelir İdaresi Başkanlığı) raporlama durumu — e-Arşiv belgeleri.
 */
enum GibStatus: string
{
    case Reported = 'REPORTED';
    case ReadyToBeReported = 'READY_TO_BE_REPORTED';
}
