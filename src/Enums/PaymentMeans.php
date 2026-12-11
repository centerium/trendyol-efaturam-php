<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Enums;

/**
 * Ödeme yöntemi (paymentInfo.paymentMeans).
 */
enum PaymentMeans: string
{
    case CreditCard = 'CREDIT_CARD';
    case EFT = 'EFT';
    case OnDelivery = 'ON_DELIVERY';
    case Mediator = 'MEDIATOR';
    case Other = 'OTHER';
}
