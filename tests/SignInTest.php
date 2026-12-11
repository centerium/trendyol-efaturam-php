<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Tests;

use Centerium\TrendyolEfaturam\Config;
use Centerium\TrendyolEfaturam\Exception\AuthenticationFailed;
use Centerium\TrendyolEfaturam\TrendyolEfaturamClient;
use Centerium\TrendyolEfaturam\ValueObjects\HttpResponse;
use PHPUnit\Framework\TestCase;

/**
 * signIn token tespiti — canli hesapla dogrulanan davranislar:
 * token YANIT HEADER'larinda (`X-Access-Token` / `X-Refresh-Token`),
 * govde ise çıplak tamsayi (saniye cinsinden gecerlilik suresi).
 */
final class SignInTest extends TestCase
{
    private FakeTransport $transport;

    private TrendyolEfaturamClient $client;

    protected function setUp(): void
    {
        $this->transport = new FakeTransport();
        $this->client = new TrendyolEfaturamClient(
            new Config(baseUrl: 'https://stage.example.test', companyId: 1, userId: 1),
            $this->transport,
        );
    }

    public function test_sign_in_detects_x_access_token_and_stores_it(): void
    {
        $this->transport->queueText(
            200,
            '3600',
            ['X-Access-Token' => 'abc123', 'X-Refresh-Token' => 'ref456'],
        );

        $result = $this->client->signIn('user@example.com', 'secret');

        self::assertSame(3600, $result->expiresIn);
        self::assertSame('abc123', $result->accessToken);
        self::assertSame('ref456', $result->refreshToken);
        // Istemci token'i sonraki istekler icin saklar:
        self::assertSame('abc123', $this->client->accessToken());
        // Ham header seti teshis icin korunur:
        self::assertSame('abc123', $result->headers['X-Access-Token']);
        self::assertSame('abc123', $this->client->lastSignInHeaders()['X-Access-Token']);

        // Govde ve header dogrulama:
        $req = $this->transport->requestAt(0);
        self::assertSame('POST', $req['method']);
        self::assertStringEndsWith('/api/auth/signin', $req['url']);
        self::assertSame(['email' => 'user@example.com', 'password' => 'secret'], json_decode((string) $req['body'], true));
        self::assertSame('application/json', $req['headers']['Accept']);
        self::assertSame('application/json', $req['headers']['Content-Type']);
    }

    public function test_candidate_header_order_prefers_x_access_token(): void
    {
        // X-Access-Token ilk aday; Authorization fallback'undan once denenir.
        $this->transport->queueText(200, '60', [
            'Authorization' => 'Bearer second-choice',
            'X-Access-Token' => 'first-choice',
        ]);

        $result = $this->client->signIn('a@b.c', 'x');
        self::assertSame('first-choice', $result->accessToken);
    }

    public function test_fallback_headers_are_checked_in_order(): void
    {
        $this->transport->queueText(200, '60', ['Access-Token' => 'fallback-1']);
        $client = new TrendyolEfaturamClient(new Config(), $this->transport);
        self::assertSame('fallback-1', $client->signIn('a@b.c', 'x')->accessToken);

        $this->transport->queueText(200, '60', ['Accesstoken' => 'fallback-2']);
        $client = new TrendyolEfaturamClient(new Config(), $this->transport);
        self::assertSame('fallback-2', $client->signIn('a@b.c', 'x')->accessToken);

        $this->transport->queueText(200, '60', ['Token' => 'fallback-3']);
        $client = new TrendyolEfaturamClient(new Config(), $this->transport);
        self::assertSame('fallback-3', $client->signIn('a@b.c', 'x')->accessToken);
    }

    public function test_bearer_prefix_is_stripped_from_stored_token(): void
    {
        $this->transport->queueText(200, '60', ['X-Access-Token' => 'Bearer spaced-token']);

        $result = $this->client->signIn('a@b.c', 'x');

        self::assertSame('spaced-token', $result->accessToken);
        self::assertSame('spaced-token', $this->client->accessToken());
    }

    public function test_refresh_token_fallback_headers(): void
    {
        $this->transport->queueText(200, '60', [
            'X-Access-Token' => 'at',
            'Refresh-Token' => 'rt-1',
        ]);
        self::assertSame('rt-1', $this->client->signIn('a@b.c', 'x')->refreshToken);

        $this->transport->queueText(200, '60', [
            'X-Access-Token' => 'at',
            'Refreshtoken' => 'rt-2',
        ]);
        $client = new TrendyolEfaturamClient(new Config(), $this->transport);
        self::assertSame('rt-2', $client->signIn('a@b.c', 'x')->refreshToken);
    }

    public function test_missing_token_headers_keeps_raw_headers_for_diagnosis(): void
    {
        $this->transport->queueText(200, '60', ['X-Weird-Auth' => 'unknown-scheme']);

        $result = $this->client->signIn('a@b.c', 'x');

        self::assertSame('', $result->accessToken);
        // Ham header'lar kaybolmaz → farkli hesap tipleri icin uyarlama yapilabilir.
        self::assertSame('unknown-scheme', $result->headers['X-Weird-Auth']);
        self::assertSame('', $this->client->accessToken());
    }

    public function test_non_numeric_body_does_not_break_expires_in(): void
    {
        $this->transport->queueText(200, '', ['X-Access-Token' => 'tok']);
        $result = $this->client->signIn('a@b.c', 'x');
        self::assertSame(0, $result->expiresIn);
        self::assertSame('tok', $result->accessToken);
    }

    public function test_401_sign_in_throws_authentication_failed(): void
    {
        $this->transport->queueText(401, 'Bad credentials');

        // ApiRequestFailed sozlesmesi: statusCode + ham govde + path + method
        $this->expectException(AuthenticationFailed::class);
        $this->client->signIn('a@b.c', 'wrong');
    }

    public function test_401_sign_in_carries_status_body_path_method(): void
    {
        $this->transport->queueText(403, 'forbidden-body');

        try {
            $this->client->signIn('a@b.c', 'x');
            self::fail('AuthenticationFailed beklenirdi');
        } catch (AuthenticationFailed $e) {
            self::assertSame(403, $e->statusCode);
            self::assertSame('forbidden-body', $e->rawBody);
            self::assertSame('/api/auth/signin', $e->path);
            self::assertSame('POST', $e->method);
        }
    }

    public function test_missing_credentials_throw_without_network(): void
    {
        $this->expectException(AuthenticationFailed::class);
        $this->client->signIn();
        self::assertSame(0, $this->transport->requestCount());
    }

    public function test_subsequent_requests_send_bearer_authorization(): void
    {
        $this->transport->queueText(200, '60', ['X-Access-Token' => 'tok-bearer']);
        $this->transport->queueJson(200, ['status' => 20, 'invoiceUuid' => 'u1']);

        $this->client->signIn('a@b.c', 'x');
        $this->client->getEArchiveStatus('u1');

        $req = $this->transport->requestAt(1);
        self::assertSame('Bearer tok-bearer', $req['headers']['Authorization']);
    }

    public function test_custom_auth_header_via_set_auth_header(): void
    {
        $this->transport->queueText(200, '60', ['X-Access-Token' => 'tok-x']);
        $this->transport->queueJson(200, ['status' => 20, 'invoiceUuid' => 'u1']);

        $this->client->signIn('a@b.c', 'x');
        $this->client->setAuthHeader('X-Access-Token', '');
        $this->client->getEArchiveStatus('u1');

        $req = $this->transport->requestAt(1);
        self::assertSame('tok-x', $req['headers']['X-Access-Token']);
        self::assertArrayNotHasKey('Authorization', $req['headers']);
    }

    public function test_sign_in_persists_to_token_store(): void
    {
        $store = new InMemoryTokenStore();
        $config = new Config(baseUrl: 'https://stage.example.test', companyId: 1, userId: 1, configId: 42);
        $client = new TrendyolEfaturamClient($config, $this->transport, tokenStore: $store);

        $this->transport->queueText(200, '3600', ['X-Access-Token' => 'persisted', 'X-Refresh-Token' => 'rt']);
        $client->signIn('a@b.c', 'x');

        self::assertSame(1, $store->saveCount);
        $token = $store->find(42);
        self::assertNotNull($token);
        self::assertSame('persisted', $token->accessToken);
        self::assertSame('rt', $token->refreshToken);
        self::assertGreaterThan(time(), $token->expiresAt);
    }

    public function test_token_lock_prevents_parallel_sign_in(): void
    {
        $lock = new InMemoryTokenLock();
        $lock->acquire = false; // kilidi ALAMAYAN senaryo, depo bos → AuthorizationExpired
        $config = new Config(
            baseUrl: 'https://stage.example.test',
            email: 'a@b.c',
            password: 'x',
            companyId: 1,
            userId: 1,
            configId: 7,
        );
        $client = new TrendyolEfaturamClient($config, $this->transport, tokenLock: $lock);

        $this->expectException(\Centerium\TrendyolEfaturam\Exception\AuthorizationExpired::class);
        $client->signIn();
    }

    public function test_token_lock_runs_sign_in_when_acquired(): void
    {
        $lock = new InMemoryTokenLock();
        $config = new Config(
            baseUrl: 'https://stage.example.test',
            email: 'a@b.c',
            password: 'x',
            companyId: 1,
            userId: 1,
            configId: 7,
        );
        $client = new TrendyolEfaturamClient($config, $this->transport, tokenLock: $lock);

        $this->transport->queueText(200, '60', ['X-Access-Token' => 'locked-tok']);
        $result = $client->signIn();

        self::assertSame('locked-tok', $result->accessToken);
        self::assertSame(1, $lock->acquireAttempts);
    }

    public function test_response_header_lookup_is_case_insensitive(): void
    {
        // Bazi HTTP istemcileri header adlarini kucuk harfle normalize eder.
        $this->transport->queue(
            new HttpResponse(200, '60', ['x-access-token' => 'lowercase-header']),
        );
        $result = $this->client->signIn('a@b.c', 'x');
        self::assertSame('lowercase-header', $result->accessToken);
    }
}
