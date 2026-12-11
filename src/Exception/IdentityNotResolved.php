<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Exception;

use RuntimeException;

/**
 * companyId/userId ne Config'de verildi ne de token claim'lerinden tek
 * degerle cozulebildi (claim yok veya kullanici birden fazla firmaya yetkili).
 *
 * Cagiran taraf ya Config'e degeri yazmali ya (oklu firma icin) kullanicinin
 * secimini saglamalidir.
 */
class IdentityNotResolved extends RuntimeException implements TrendyolEfaturamException
{
}
