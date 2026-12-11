<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Enums;

/**
 * Kalan kontör (kredi) durumu.
 */
enum RemainingCreditStatus: string
{
    case Sufficient = 'SUFFICIENT';
    case Low = 'LOW';
    case RanOut = 'RAN_OUT';
}
