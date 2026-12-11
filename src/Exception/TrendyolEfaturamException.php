<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Exception;

/**
 * Paketin tum istisnalarinin ortak atasi (interface).
 *
 * Cagiran taraf (Hyperf servis) `catch (TrendyolEfaturamException $e)` ile
 * paket kaynakli her hatayi tek noktadan yakalayabilir.
 */
interface TrendyolEfaturamException extends \Throwable
{
}
