<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Tests;

use Centerium\TrendyolEfaturam\Config;
use Centerium\TrendyolEfaturam\Exception\ApiRequestFailed;
use Centerium\TrendyolEfaturam\Exception\AuthorizationExpired;
use Centerium\TrendyolEfaturam\TrendyolEfaturamClient;
use PHPUnit\Framework\TestCase;

/**
 * 401 protokolü: token BIR KEZ yenilenir + istek BIR KEZ tekrarlanir;
 * ikinci 401 → AuthorizationExpired.
 */
final class RetryTest extends TestCase
{
    private FakeTransport $transport;

    private TrendyolEfaturamClient $client;

    protected function setUp(): void
    {
        $this->transport = new FakeTransport();
        $this->client = new TrendyolEfaturamClient(
            new Config(
                baseUrl: 'https://stage.example.test',
                email: 'user@example.com',
                password: 'secret',
                companyId: 1,
                userId: 1,
            ),
            $this->transport,
        );
    }

    public function test_401_triggers_single_sign_in_and_single_retry(): void
    {
        $this->client->setAccessToken('stale-token');
        // 1) ilk istek → 401
        $this->transport->queueText(401, 'token expired');
        // 2) signIn → yeni token
        $this->transport->queueText(200, '3600', ['X-Access-Token' => 'fresh-token']);
        // 3) tekrarlanan istek → 200
        $this->transport->queueJson(200, ['status' => '20', 'invoiceUuid' => 'uuid-1']);

        $status = $this->client->getEArchiveStatus('uuid-1');

        self::assertSame(3, $this->transport->requestCount());
        self::assertStringContainsString('/api/invoice/documents/earchive/status/uuid-1', $this->transport->requestAt(0)['url']);
        self::assertStringContainsString('/api/auth/signin', $this->transport->requestAt(1)['url']);
        self::assertStringContainsString('/api/invoice/documents/earchive/status/uuid-1', $this->transport->requestAt(2)['url']);
        // Retry yeni token'i kullanir:
        self::assertSame('Bearer fresh-token', $this->transport->requestAt(2)['headers']['Authorization']);
        self::assertSame(20, $status->status?->value);
    }

    public function test_second_401_throws_authorization_expired(): void
    {
        $this->client->setAccessToken('stale-token');
        // 1) ilk istek → 401, 2) signIn OK, 3) retry → yine 401
        $this->transport->queueText(401, 'expired');
        $this->transport->queueText(200, '3600', ['X-Access-Token' => 'fresh']);
        $this->transport->queueText(401, 'still expired');

        try {
            $this->client->getEArchiveStatus('uuid-x');
            self::fail('AuthorizationExpired beklenirdi');
        } catch (AuthorizationExpired $e) {
            self::assertSame(401, $e->statusCode);
            self::assertSame('still expired', $e->rawBody);
            self::assertStringContainsString('earchive/status/uuid-x', $e->path);
            self::assertSame('GET', $e->method);
        }

        // Toplam 3 istek: 1 kez orijinal + 1 signIn + 1 retry — SONRAKİ 401'de daha fazla denenmez.
        self::assertSame(3, $this->transport->requestCount());
    }

    public function test_retry_deletes_stored_token_before_sign_in(): void
    {
        $store = new InMemoryTokenStore();
        $config = new Config(
            baseUrl: 'https://stage.example.test',
            email: 'a@b.c',
            password: 'x',
            companyId: 1,
            userId: 1,
            configId: 5,
        );
        $client = new TrendyolEfaturamClient($config, $this->transport, tokenStore: $store);
        $client->setAccessToken('stale-token');

        $this->transport->queueText(401, 'expired');
        $this->transport->queueText(200, '60', ['X-Access-Token' => 'new-token']);
        $this->transport->queueJson(200, ['status' => 30, 'invoiceUuid' => 'u']);

        $client->getEArchiveStatus('u');

        self::assertSame(1, $store->deleteCount, 'bayat token depodan silinmeli');
        self::assertSame(1, $store->saveCount, 'yeni token depoya yazilmali');
        self::assertSame('new-token', $store->find(5)?->accessToken);
    }

    public function test_missing_token_uses_store_without_sign_in(): void
    {
        $store = new InMemoryTokenStore();
        $store->rows[9] = new \Centerium\TrendyolEfaturam\ValueObjects\AccessToken(
            accessToken: 'stored-token',
            expiresAt: time() + 600,
        );
        $config = new Config(baseUrl: 'https://stage.example.test', companyId: 1, userId: 1, configId: 9);
        $client = new TrendyolEfaturamClient($config, $this->transport, tokenStore: $store);

        $this->transport->queueJson(200, ['status' => 30, 'invoiceUuid' => 'u']);
        $client->getEArchiveStatus('u');

        // signIn YOK: tek istek, depodaki token ile.
        self::assertSame(1, $this->transport->requestCount());
        self::assertSame('Bearer stored-token', $this->transport->requestAt(0)['headers']['Authorization']);
    }

    public function test_expired_store_token_triggers_sign_in_automatically(): void
    {
        $store = new InMemoryTokenStore();
        $store->rows[9] = new \Centerium\TrendyolEfaturam\ValueObjects\AccessToken(
            accessToken: 'old',
            expiresAt: time() - 10, // süresi dolmuş
        );
        $config = new Config(
            baseUrl: 'https://stage.example.test',
            email: 'a@b.c',
            password: 'x',
            companyId: 1,
            userId: 1,
            configId: 9,
        );
        $client = new TrendyolEfaturamClient($config, $this->transport, tokenStore: $store);

        $this->transport->queueText(200, '60', ['X-Access-Token' => 're-signed']);
        $this->transport->queueJson(200, ['status' => 30, 'invoiceUuid' => 'u']);

        $client->getEArchiveStatus('u');

        self::assertStringContainsString('/api/auth/signin', $this->transport->requestAt(0)['url']);
        self::assertSame('Bearer re-signed', $this->transport->requestAt(1)['headers']['Authorization']);
    }

    public function test_no_token_and_no_credentials_throws_before_network(): void
    {
        $client = new TrendyolEfaturamClient(new Config(), $this->transport);

        $this->expectException(\Centerium\TrendyolEfaturam\Exception\AuthenticationFailed::class);
        try {
            $client->getEArchiveStatus('u');
        } finally {
            self::assertSame(0, $this->transport->requestCount(), 'ağ isteği atılmamalı');
        }
    }

    public function test_500_raises_api_request_failed_with_details(): void
    {
        $client = $this->client;
        $client->setAccessToken('tok');

        $this->transport->queueText(500, 'internal error body');

        try {
            $client->getEArchiveStatus('uuid-500');
            self::fail('ApiRequestFailed beklenirdi');
        } catch (ApiRequestFailed $e) {
            self::assertSame(500, $e->statusCode);
            self::assertSame('internal error body', $e->rawBody);
            self::assertStringContainsString('earchive/status/uuid-500', $e->path);
            self::assertSame('GET', $e->method);
            self::assertStringContainsString('internal error body', $e->getMessage());
        }
    }

    public function test_2xx_with_unparseable_body_raises_api_request_failed_with_raw(): void
    {
        $client = $this->client;
        $client->setAccessToken('tok');

        // 2xx ama JSON değil: yan etki oluşmuş OLABİLİR → ham gövde taşınmalı.
        $this->transport->queueText(200, '<html>gateway hiccup</html>');

        try {
            $client->createEArchive(new \Centerium\TrendyolEfaturam\Requests\CreateInvoiceRequest(companyId: 1, userId: 1));
            self::fail('ApiRequestFailed beklenirdi');
        } catch (ApiRequestFailed $e) {
            self::assertSame(200, $e->statusCode);
            self::assertSame('<html>gateway hiccup</html>', $e->rawBody);
            self::assertSame('/api/invoice/documents/earchive', $e->path);
            self::assertSame('POST', $e->method);
        }
    }

    public function test_2xx_empty_body_is_ok_for_void_endpoints(): void
    {
        $client = $this->client;
        $client->setAccessToken('tok');

        $this->transport->queueText(200, '');
        // cancelEArchive void — boş gövde hata DEĞİL.
        $client->cancelEArchive(new \Centerium\TrendyolEfaturam\Requests\CancelEArchiveRequest('u', 1));
        self::assertSame(1, $this->transport->requestCount());
    }
}
