<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Tests;

use Centerium\TrendyolEfaturam\Config;
use Centerium\TrendyolEfaturam\Exception\IdentityNotResolved;
use Centerium\TrendyolEfaturam\Support\Jwt;
use Centerium\TrendyolEfaturam\TrendyolEfaturamClient;
use Centerium\TrendyolEfaturam\ValueObjects\IdentityClaims;
use PHPUnit\Framework\TestCase;

/**
 * Token claim'lerinden kimlik tespiti — canli hesapla dogrulanan JWT yapisi:
 * `sub` = userId, `privs` ANAHTARI = companyId (panelde gosterilmez).
 */
final class IdentityClaimsTest extends TestCase
{
    /** Canli token payload'inin birebir sekli (degerler test icin uydurma). */
    private const PAYLOAD = [
        'sub' => '98684',
        'eml' => 'api@ornek.com',
        'privs' => [
            '102615000001' => ['EARCHIVE_WRITE', 'EARCHIVE_READ', 'OUTGOING_EINVOICE_WRITE'],
        ],
        'rls' => [],
        'iat' => 1796992435,
        'exp' => 1797078835,
    ];

    /** @param array<string, mixed> $payload */
    private static function fakeJwt(array $payload): string
    {
        $b64 = static fn (string $s): string => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');

        return $b64('{"alg":"HS256"}') . '.' . $b64((string) json_encode($payload)) . '.' . $b64('imza-yok');
    }

    public function test_jwt_claims_decodes_payload_without_signature_check(): void
    {
        $claims = Jwt::claims(self::fakeJwt(self::PAYLOAD));

        self::assertSame('98684', $claims['sub']);
        self::assertArrayHasKey('102615000001', $claims['privs']);
    }

    public function test_jwt_claims_strips_bearer_prefix_and_survives_garbage(): void
    {
        self::assertSame('98684', Jwt::claims('Bearer ' . self::fakeJwt(self::PAYLOAD))['sub']);
        self::assertSame([], Jwt::claims('düz-metin-token'));
        self::assertSame([], Jwt::claims('a.b.c'));
        self::assertSame([], Jwt::claims(''));
    }

    public function test_identity_claims_maps_user_and_single_company(): void
    {
        $claims = IdentityClaims::fromToken(self::fakeJwt(self::PAYLOAD));

        self::assertSame('98684', $claims->userId);
        self::assertSame(98684, $claims->userIdAsInt());
        self::assertSame(['102615000001'], $claims->companyIds);
        self::assertSame('102615000001', $claims->onlyCompanyId());
        self::assertTrue($claims->has('102615000001', 'EARCHIVE_WRITE'));
        self::assertFalse($claims->has('102615000001', 'COMPANY_DELETE'));
        self::assertSame('api@ornek.com', $claims->email);
        self::assertSame(1797078835, $claims->expiresAt);
        self::assertFalse($claims->isEmpty());
    }

    public function test_multi_company_token_has_no_single_company_resolution(): void
    {
        $payload = self::PAYLOAD;
        $payload['privs']['102615000002'] = ['EARCHIVE_READ'];

        $claims = IdentityClaims::fromClaims($payload);

        self::assertSame(['102615000001', '102615000002'], $claims->companyIds);
        self::assertNull($claims->onlyCompanyId());
    }

    public function test_empty_token_yields_empty_claims(): void
    {
        self::assertTrue(IdentityClaims::fromToken('')->isEmpty());
        self::assertTrue(IdentityClaims::fromClaims([])->isEmpty());
    }

    public function test_client_resolves_identity_from_sign_in_token(): void
    {
        $transport = new FakeTransport();
        // Config'de companyId/userId YOK (null) → token claim'leri cozmel.
        $client = new TrendyolEfaturamClient(
            new Config(baseUrl: 'https://stage.example.test'),
            $transport,
        );

        $transport->queueText(200, '3600', ['X-Access-Token' => self::fakeJwt(self::PAYLOAD)]);
        $result = $client->signIn('api@ornek.com', 'secret');

        self::assertSame('98684', $result->claims['sub'] ?? null);
        self::assertSame(102615000001, $client->effectiveCompanyId());
        self::assertSame(98684, $client->effectiveUserId());
        self::assertSame('102615000001', $client->identity()->onlyCompanyId());
    }

    public function test_config_identity_wins_over_token_claims(): void
    {
        $transport = new FakeTransport();
        $client = new TrendyolEfaturamClient(
            new Config(baseUrl: 'https://stage.example.test', companyId: 555, userId: 777),
            $transport,
        );

        $transport->queueText(200, '3600', ['X-Access-Token' => self::fakeJwt(self::PAYLOAD)]);
        $client->signIn('api@ornek.com', 'secret');

        self::assertSame(555, $client->effectiveCompanyId());
        self::assertSame(777, $client->effectiveUserId());
    }

    public function test_unresolvable_identity_throws(): void
    {
        $transport = new FakeTransport();
        $client = new TrendyolEfaturamClient(
            new Config(baseUrl: 'https://stage.example.test'),
            $transport,
        );

        // Token JWT degil → claim yok, Config de bos.
        $transport->queueText(200, '3600', ['X-Access-Token' => 'duz-metin-token']);
        $client->signIn('api@ornek.com', 'secret');

        $this->expectException(IdentityNotResolved::class);
        $client->effectiveCompanyId();
    }

    public function test_multi_company_config_required_throws_with_hint(): void
    {
        $transport = new FakeTransport();
        $client = new TrendyolEfaturamClient(
            new Config(baseUrl: 'https://stage.example.test'),
            $transport,
        );

        $payload = self::PAYLOAD;
        $payload['privs']['102615000002'] = ['EARCHIVE_WRITE'];
        $transport->queueText(200, '3600', ['X-Access-Token' => self::fakeJwt($payload)]);
        $client->signIn('api@ornek.com', 'secret');

        $this->expectException(IdentityNotResolved::class);
        $this->expectExceptionMessage('2 firma');
        $client->effectiveCompanyId();
    }
}
