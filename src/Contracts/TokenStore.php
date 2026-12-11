<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Contracts;

use Centerium\TrendyolEfaturam\ValueObjects\AccessToken;

/**
 * Token deposu — config (tenant) basina tek token kaydi.
 *
 * Sifreleme bu arayuzun UYGULAMASINDA kalir (backend: EloquentTrendyolEfaturamTokenStore
 * + APP_KEY); cekirdek daima duz AccessToken gorur.
 */
interface TokenStore
{
    public function find(int $configId): ?AccessToken;

    /** Upsert — configId yoksa olustur, varsa uzerine yazar. */
    public function save(int $configId, AccessToken $token): void;

    public function delete(int $configId): void;
}
