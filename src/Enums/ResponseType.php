<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Enums;

/**
 * Gelen e-Faturaya verilen yanit tipi (paymentInfo benzeri akislarda).
 */
enum ResponseType: string
{
    case Approved = 'APPROVED';
    case AutoApproved = 'AUTO_APPROVED';
    case Denied = 'DENIED';
    case Returned = 'RETURNED';
}
