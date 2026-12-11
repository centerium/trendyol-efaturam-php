<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Exception;

use InvalidArgumentException;

/**
 * Para alani gecersiz (negatif tutar vb.).
 *
 * API'ye istek ATILMAZ; istemci tarafinda erken patlatilir.
 */
class InvalidAmountException extends InvalidArgumentException implements TrendyolEfaturamException
{
}
