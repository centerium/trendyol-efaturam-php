<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\ValueObjects;

use Centerium\TrendyolEfaturam\Support\Jwt;

/**
 * signIn token'indaki kimlik claim'lari (canli hesapla + resmi dokümanla doğrulanmış biçim).
 *
 *   {
 *     "sub":   "98684",          → userId
 *     "eml":   "api@ornek.com",
 *     "privs": { "102615000001": ["EARCHIVE_WRITE", ...] },  → companyId(ler) + yetkiler
 *     "rls":   [],
 *     "iat":   1796992435,
 *     "exp":   1797078835
 *   }
 *
 * `companyId`/`userId` API'de ZORUNLU ama panelde hiçbir yerde gösterilmez;
 * tek programatik kaynağı token'dır. Birden fazla firma yetkisi varsa `privs`
 * birden fazla anahtar taşır → `companyIds()` hepsini döner, çağıran seçim yapar.
 */
final class IdentityClaims
{
    /**
     * @param list<string> $companyIds `privs` anahtarları (sıra korunur)
     * @param array<string, list<string>> $capabilities companyId → yetkiler
     * @param array<string, mixed> $raw ham claim seti
     */
    public function __construct(
        public readonly ?string $userId = null,
        public readonly array $companyIds = [],
        public readonly string $email = '',
        public readonly array $capabilities = [],
        public readonly int $issuedAt = 0,
        public readonly int $expiresAt = 0,
        public readonly array $raw = [],
    ) {
    }

    public static function fromToken(string $accessToken): self
    {
        return self::fromClaims(Jwt::claims($accessToken));
    }

    /** @param array<string, mixed> $claims */
    public static function fromClaims(array $claims): self
    {
        $userId = isset($claims['sub']) ? trim((string) $claims['sub']) : '';

        $privs = $claims['privs'] ?? [];
        $companyIds = [];
        $capabilities = [];
        if (is_array($privs)) {
            foreach ($privs as $companyId => $perms) {
                $companyId = trim((string) $companyId);
                if ($companyId === '' || !ctype_digit($companyId)) {
                    continue;
                }
                $companyIds[] = $companyId;
                $list = [];
                foreach (is_array($perms) ? $perms : [] as $perm) {
                    $list[] = (string) $perm;
                }
                $capabilities[$companyId] = $list;
            }
        }

        return new self(
            userId: $userId !== '' ? $userId : null,
            companyIds: $companyIds,
            email: (string) ($claims['eml'] ?? ''),
            capabilities: $capabilities,
            issuedAt: (int) ($claims['iat'] ?? 0),
            expiresAt: (int) ($claims['exp'] ?? 0),
            raw: $claims,
        );
    }

    /** Token tek firmaya yetkiliyse o; değilse null (çağıran seçmeli). */
    public function onlyCompanyId(): ?string
    {
        return count($this->companyIds) === 1 ? $this->companyIds[0] : null;
    }

    public function userIdAsInt(): ?int
    {
        if ($this->userId === null || !ctype_digit($this->userId)) {
            return null;
        }

        return (int) $this->userId;
    }

    /** @return list<string> */
    public function capabilitiesFor(string $companyId): array
    {
        return $this->capabilities[$companyId] ?? [];
    }

    public function has(string $companyId, string $capability): bool
    {
        return in_array($capability, $this->capabilitiesFor($companyId), true);
    }

    /** Hiçbir claim okunamadı (JWT değil / imzasız başka token biçimi). */
    public function isEmpty(): bool
    {
        return $this->userId === null && $this->companyIds === [];
    }
}
