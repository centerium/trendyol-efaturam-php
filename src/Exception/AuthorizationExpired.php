<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Exception;

/**
 * Token süresi dolmus ve yeniden signIn de ise yaramadi.
 *
 * Trendyol API'de dokümante refresh ucu YOKTUR; tek güvenli yol yeniden
 * signIn'dir. Paket bunu OTOMATIK dener (401 → tek signIn + tek retry);
 * bu istisna o retry da 401 donduginde firlatilir → hesap/parola kontrolü gerekir.
 */
class AuthorizationExpired extends ApiRequestFailed implements TrendyolEfaturamException
{
}
