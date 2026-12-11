<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Tests;

use Centerium\TrendyolEfaturam\Config;
use Centerium\TrendyolEfaturam\Enums\DocumentType;
use Centerium\TrendyolEfaturam\Enums\FileExtension;
use Centerium\TrendyolEfaturam\Enums\Status;
use Centerium\TrendyolEfaturam\Requests\DocumentDownloadRequest;
use Centerium\TrendyolEfaturam\Requests\ReSendRequest;
use Centerium\TrendyolEfaturam\Requests\SearchRequest;
use Centerium\TrendyolEfaturam\Requests\Pagination;
use Centerium\TrendyolEfaturam\TrendyolEfaturamClient;
use PHPUnit\Framework\TestCase;

final class EndpointsTest extends TestCase
{
    private FakeTransport $transport;

    private TrendyolEfaturamClient $client;

    protected function setUp(): void
    {
        $this->transport = new FakeTransport();
        $this->client = new TrendyolEfaturamClient(
            new Config(baseUrl: 'https://stage.example.test', companyId: 91736000001, userId: 88114),
            $this->transport,
        );
        $this->client->setAccessToken('tok');
    }

    public function test_create_e_archive_posts_to_earchive_and_parses_invoice(): void
    {
        // Canli hesapla dogrulanan: status STRING donebilir.
        $this->transport->queueJson(200, [
            'id' => 123,
            'invoiceUuid' => 'uuid-abc',
            'invoiceId' => 'ABC2024000000001',
            'status' => '20',
            'taxExcludedPrice' => 10000,
            'taxAmount' => 2000,
            'scenario' => 'EARSIVFATURA',
            'createdAt' => '2026-05-06T11:31:19.119Z',
        ]);

        $invoice = $this->client->createEArchive(
            new \Centerium\TrendyolEfaturam\Requests\CreateInvoiceRequest(companyId: 91736000001, userId: 88114),
        );

        $req = $this->transport->requestAt(0);
        self::assertSame('POST', $req['method']);
        self::assertStringEndsWith('/api/invoice/documents/earchive', $req['url']);
        self::assertSame('Bearer tok', $req['headers']['Authorization']);

        self::assertSame(123, $invoice->id);
        self::assertSame('uuid-abc', $invoice->invoiceUuid);
        self::assertSame(Status::PreparingDocument, $invoice->status);
        self::assertSame(10000, $invoice->taxExcludedPrice);
        self::assertSame('2026-05-06T11:31:19.119Z', $invoice->createdAt);
        // Ham govde kaybolmaz:
        self::assertSame('ABC2024000000001', $invoice->raw['invoiceId']);
    }

    public function test_get_status_endpoints_use_uuid_path(): void
    {
        $this->transport->queueJson(200, ['status' => 205, 'invoiceUuid' => 'u1']);
        $st = $this->client->getOutgoingEInvoiceStatus('u1');
        self::assertStringEndsWith('/api/invoice/documents/outgoing-einvoice/status/u1', $this->transport->requestAt(0)['url']);
        self::assertSame(Status::Approved, $st->status);

        $this->transport->queueJson(200, ['status' => 305, 'invoiceUuid' => 'u2']);
        $st2 = $this->client->getEArchiveStatus('u2');
        self::assertStringEndsWith('/api/invoice/documents/earchive/status/u2', $this->transport->requestAt(1)['url']);
        self::assertSame(Status::Cancelled, $st2->status);
    }

    public function test_uuid_is_url_encoded(): void
    {
        $this->transport->queueJson(200, ['status' => 30, 'invoiceUuid' => 'a b/c']);
        $this->client->getEArchiveStatus('a b/c');
        self::assertStringEndsWith('/status/a%20b%2Fc', $this->transport->requestAt(0)['url']);
    }

    public function test_cancel_e_archive_body_shape(): void
    {
        $this->transport->queueText(200, '');
        $this->client->cancelEArchive(new \Centerium\TrendyolEfaturam\Requests\CancelEArchiveRequest('uuid-9', 555));

        $req = $this->transport->requestAt(0);
        self::assertStringEndsWith('/api/invoice/documents/earchive/cancel', $req['url']);
        self::assertSame(['invoiceUuid' => 'uuid-9', 'companyId' => 555], json_decode((string) $req['body'], true));
    }

    public function test_resend_body_shape(): void
    {
        $this->transport->queueText(200, '');
        $this->client->reSendOutgoingEInvoice(new ReSendRequest('uuid-8', newTargetAlias: 'ALT-alias', companyId: 7));

        self::assertSame(
            ['invoiceUuid' => 'uuid-8', 'newTargetAlias' => 'ALT-alias', 'companyId' => 7],
            json_decode((string) $this->transport->requestAt(0)['body'], true),
        );
        self::assertStringEndsWith('/api/invoice/documents/outgoing-einvoice/resend', $this->transport->requestAt(0)['url']);
    }

    public function test_taxpayers_by_tax_id_query_and_parsing(): void
    {
        $this->transport->queueJson(200, [
            ['taxId' => '1234567890', 'alias' => 'PK123', 'title' => 'ACME A.S.', 'aliasType' => 'INVOICE', 'deletedAt' => null],
        ]);
        $rows = $this->client->getTaxPayersByTaxId('1234567890', showDeleted: true);

        self::assertStringEndsWith('/api/invoice/taxpayers/1234567890?showDeleted=true', $this->transport->requestAt(0)['url']);
        self::assertCount(1, $rows);
        self::assertSame('PK123', $rows[0]->alias);
        self::assertSame(\Centerium\TrendyolEfaturam\Enums\AliasType::Invoice, $rows[0]->aliasType);
        // deletedAt null → aktif
        self::assertTrue($rows[0]->isActive());
    }

    public function test_taxpayers_without_show_deleted_has_no_query(): void
    {
        $this->transport->queueJson(200, []);
        $this->client->getTaxPayersByTaxId('11111111111');
        self::assertStringEndsWith('/api/invoice/taxpayers/11111111111', $this->transport->requestAt(0)['url']);
    }

    public function test_download_urls_send_accept_text_plain_and_trim_body(): void
    {
        $this->transport->queueText(200, "  https://cdn.example/permanent.pdf\n");
        $url = $this->client->getPermanentDocumentDownloadUrl(new DocumentDownloadRequest(
            documentType: DocumentType::EArchive,
            fileExtension: FileExtension::PDF,
            documentUuid: 'uuid-d',
            companyId: 42,
        ));

        $req = $this->transport->requestAt(0);
        self::assertStringEndsWith('/api/invoice/documents/download/permanent-url', $req['url']);
        self::assertSame('text/plain', $req['headers']['Accept']);
        self::assertSame('https://cdn.example/permanent.pdf', $url);
        $body = json_decode((string) $req['body'], true);
        self::assertSame('EARCHIVE', $body['documentType']);
        self::assertSame('pdf', $body['fileExtension']);
        self::assertSame('uuid-d', $body['documentUuid']);
        self::assertSame(42, $body['companyId']);
        self::assertArrayNotHasKey('inline', $body);
    }

    public function test_temporary_download_url_includes_inline_and_envelope(): void
    {
        $this->transport->queueText(200, 'https://cdn.example/tmp.pdf');
        $this->client->getTemporaryDocumentDownloadUrl(new DocumentDownloadRequest(
            documentType: DocumentType::EInvoice,
            fileExtension: FileExtension::PDF,
            documentUuid: 'u',
            companyId: 1,
            inline: true,
            envelope: true,
        ));

        $req = $this->transport->requestAt(0);
        self::assertStringEndsWith('/api/invoice/documents/download', $req['url']);
        $body = json_decode((string) $req['body'], true);
        self::assertTrue($body['inline']);
        self::assertTrue($body['envelope']);
    }

    public function test_multipart_create_e_archive_by_file(): void
    {
        $this->transport->queueJson(200, ['invoiceUuid' => 'mf-1', 'status' => '20']);

        $result = $this->client->createEArchiveByFile('invoice.xml', '<Invoice/>', ['companyId' => 5]);

        $req = $this->transport->requestAt(0);
        self::assertStringEndsWith('/api/invoice/documents/earchive-by-file', $req['url']);
        self::assertStringStartsWith('multipart/form-data; boundary=', $req['headers']['Content-Type']);
        self::assertSame('Bearer tok', $req['headers']['Authorization']);

        $body = (string) $req['body'];
        self::assertStringContainsString('name="invoiceFile"; filename="invoice.xml"', $body);
        self::assertStringContainsString('<Invoice/>', $body);
        self::assertStringContainsString('name="additionalInformation"', $body);
        self::assertStringContainsString('"companyId":5', $body);
        // Boundary ile bitis:
        self::assertStringEndsWith("--\r\n", $body);

        self::assertSame('mf-1', $result->invoiceUuid);
        self::assertSame(Status::PreparingDocument, $result->status);
    }

    public function test_multipart_without_additional_information(): void
    {
        $this->transport->queueJson(200, ['invoiceUuid' => 'mf-2']);
        $this->client->createOutgoingEInvoiceByFile('f.xml', '<X/>');

        $body = (string) $this->transport->requestAt(0)['body'];
        self::assertStringNotContainsString('additionalInformation', $body);
        self::assertStringEndsWith('/api/invoice/documents/outgoing-einvoice-by-file', $this->transport->requestAt(0)['url']);
    }

    public function test_multipart_401_single_retry(): void
    {
        $config = new Config(
            baseUrl: 'https://stage.example.test',
            email: 'a@b.c',
            password: 'x',
            companyId: 1,
            userId: 1,
        );
        $client = new TrendyolEfaturamClient($config, $this->transport);
        $client->setAccessToken('stale');

        $this->transport->queueText(401, 'expired');
        $this->transport->queueText(200, '60', ['X-Access-Token' => 'fresh']);
        $this->transport->queueJson(200, ['invoiceUuid' => 'mf-3']);

        $result = $client->createEArchiveByFile('f.xml', '<X/>');

        self::assertSame(3, $this->transport->requestCount());
        self::assertSame('mf-3', $result->invoiceUuid);
        $retryHeaders = $this->transport->requestAt(2)['headers'];
        self::assertSame('Bearer fresh', $retryHeaders['Authorization']);
        self::assertStringStartsWith('multipart/form-data; boundary=', $retryHeaders['Content-Type']);
    }

    public function test_search_incoming_e_invoice(): void
    {
        $this->transport->queueJson(200, [
            'pageSize' => 20,
            'currentPage' => 0,
            'totalPageCount' => 1,
            'totalCount' => 1,
            'content' => [
                ['id' => 1, 'invoiceUuid' => 'in-1', 'status' => 30],
            ],
        ]);

        $resp = $this->client->searchIncomingEInvoice(new SearchRequest(
            receiverTaxId: '1234567890',
            status: Status::Created,
            pagination: new Pagination(page: 0, size: 20),
        ));

        $body = json_decode((string) $this->transport->requestAt(0)['body'], true);
        self::assertSame('1234567890', $body['receiverTaxId']);
        self::assertSame(30, $body['status']);
        self::assertSame(['page' => 0, 'size' => 20], $body['pagination']);

        self::assertSame(1, $resp->totalCount);
        self::assertCount(1, $resp->content);
        self::assertSame('in-1', $resp->content[0]->invoiceUuid);
    }

    public function test_sent_and_received_reply_paths(): void
    {
        $this->transport->queueJson(200, ['uuid' => 'r1', 'invoiceUuid' => 'i1', 'responseType' => 'APPROVED']);
        $reply = $this->client->getSentReply(77, 'i1');
        self::assertStringEndsWith('/api/invoice/documents/sent-reply/77/i1', $this->transport->requestAt(0)['url']);
        self::assertSame(\Centerium\TrendyolEfaturam\Enums\ResponseType::Approved, $reply->responseType);

        $this->transport->queueJson(200, ['uuid' => 'r2', 'invoiceUuid' => 'i2']);
        $this->client->getReceivedReply(77, 'i2');
        self::assertStringEndsWith('/api/invoice/documents/received-reply/77/i2', $this->transport->requestAt(1)['url']);
    }

    public function test_reply_incoming_e_invoice_posts_sent_reply(): void
    {
        $this->transport->queueText(200, '');
        $this->client->replyIncomingEInvoice([
            'invoiceUuid' => 'i3',
            'responseType' => 'DENIED',
            'note' => 'Bilgiler hatali',
            'companyId' => 5,
        ]);
        $req = $this->transport->requestAt(0);
        self::assertStringEndsWith('/api/invoice/documents/sent-reply', $req['url']);
        self::assertSame('POST', $req['method']);
    }

    public function test_partner_endpoints(): void
    {
        $this->transport->queueJson(200, ['taxId' => '123', 'remainingCredit' => 50, 'remainingCreditStatus' => 'LOW']);
        $credit = $this->client->getRemainingCreditByCustomerId(10, 20);
        self::assertStringEndsWith('/api/invoice/partners/10/credits/remaining/customers/20', $this->transport->requestAt(0)['url']);
        self::assertSame(\Centerium\TrendyolEfaturam\Enums\RemainingCreditStatus::Low, $credit->remainingCreditStatus);
        self::assertSame(50, $credit->remainingCredit);

        $this->transport->queueJson(200, ['partnerCustomerId' => 33, 'applicationDetail' => [['x' => 1]]]);
        $app = $this->client->getApplicationStatusByTaxId(10, '1234567890');
        self::assertStringEndsWith('/api/invoice/partners/10/application-status/by-tax-id/1234567890', $this->transport->requestAt(1)['url']);
        self::assertSame(33, $app->partnerCustomerId);
        self::assertCount(1, $app->applicationDetail);
    }

    public function test_all_taxpayers_download_url_sends_json_accept(): void
    {
        // Uç text/plain DEĞİL application/json üretir (text/plain → 406).
        $this->transport->queueText(200, 'https://cdn.example/taxpayers.zip');
        $url = $this->client->getAllTaxpayersDownloadUrl();
        self::assertStringEndsWith('/api/invoice/taxpayers/download', $this->transport->requestAt(0)['url']);
        self::assertSame('application/json', $this->transport->requestAt(0)['headers']['Accept']);
        self::assertSame('https://cdn.example/taxpayers.zip', $url);
    }

    public function test_all_taxpayers_download_url_parses_json_object(): void
    {
        $this->transport->queueJson(200, ['url' => 'https://cdn.example/taxpayers.zip']);
        self::assertSame('https://cdn.example/taxpayers.zip', $this->client->getAllTaxpayersDownloadUrl());

        $this->transport->queueJson(200, ['downloadUrl' => 'https://cdn.example/t.zip']);
        self::assertSame('https://cdn.example/t.zip', $this->client->getAllTaxpayersDownloadUrl());
    }

    public function test_all_taxpayers_download_url_parses_json_string(): void
    {
        $this->transport->queue(
            new \Centerium\TrendyolEfaturam\ValueObjects\HttpResponse(
                200,
                '"https://cdn.example/t.zip"',
                ['Content-Type' => 'application/json'],
            ),
        );
        self::assertSame('https://cdn.example/t.zip', $this->client->getAllTaxpayersDownloadUrl());
    }
}
