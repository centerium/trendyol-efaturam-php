<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Exception;

/**
 * signIn basarisiz (401/403) — kimlik bilgileri yanlis ya da hesap erisimi yok.
 *
 * Token yenileme DENENMEZ; kullanici yapilacak sey kimlik bilgilerini
 * kontrol etmektir.
 */
class AuthenticationFailed extends ApiRequestFailed implements TrendyolEfaturamException
{
}
