<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Enums;

/**
 * Doküman islem durum kodu.
 *
 * @see https://developers.trendyolefaturam.com/OpenApi/Enum%20ve%20Kod%20A%C3%A7%C4%B1klamalar%C4%B1/variables-info
 *
 * DIKKAT: API `status` alanini bazen JSON string ("20"), bazen JSON sayi (20)
 * doner (canli hesapla dogrulanmistir) — bundan dolayi bu enum backed int'tir
 * ve parse isini self::fromMixed() yapar.
 */
enum Status: int
{
    case Processing = 10;            // Isleniyor
    case PreparingDocument = 20;     // Doküman Hazırlanıyor
    case DocumentError = 29;         // Döküman Hatası
    case Created = 30;               // Oluşturuldu
    case SentToGib = 40;             // GİB'e Gönderildi (e-Fatura ve e-İrsaliye)
    case AwaitingReply = 50;         // Yanıt Bekleniyor (ticari fatura / e-İrsaliye)
    case Rejecting = 100;            // Reddediliyor (yanıt verilenler için)
    case Rejected = 105;             // Reddedildi (yanıt verilenler için)
    case Approving = 200;            // Onaylanıyor (yanıt verilenler için)
    case Approved = 205;             // Onaylandı (nihai statü)
    case Cancelled = 305;            // İptal Edildi (e-Arşiv iptali)
    case Failed = 405;               // Hatalı

    /**
     * String ("20") ve int (20) ikilisini kabul eder; taninmayan degerde null.
     */
    public static function fromMixed(mixed $value): ?self
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_int($value)) {
            return self::tryFrom($value);
        }
        if (is_string($value) && ctype_digit(ltrim($value, '-'))) {
            return self::tryFrom((int) $value);
        }
        return null;
    }

    /** Beklemeye devam edilecek (nihai olmayan) durum mu? */
    public function isPending(): bool
    {
        return match ($this) {
            self::Processing,
            self::PreparingDocument,
            self::Created,
            self::SentToGib,
            self::AwaitingReply,
            self::Rejecting,
            self::Approving => true,
            default => false,
        };
    }
}
