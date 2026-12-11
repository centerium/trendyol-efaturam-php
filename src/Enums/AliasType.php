<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Enums;

/**
 * Mükellefin kayitli alias (PK) tipi.
 */
enum AliasType: string
{
    case Invoice = 'INVOICE';
    case DespatchAdvice = 'DESPATCH_ADVICE';
}
