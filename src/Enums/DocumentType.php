<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Enums;

/**
 * Indirilecek belgenin turu (DocumentDownloadRequest.documentType).
 */
enum DocumentType: string
{
    case EArchive = 'EARCHIVE';
    case EInvoice = 'EINVOICE';
    case IncomingEInvoice = 'INCOMING_EINVOICE';
    case SentReply = 'SENT_REPLY';
    case ReceivedReply = 'RECEIVED_REPLY';
    case DespatchAdvice = 'DESPATCHADVICE';
    case IncomingDespatch = 'INCOMING_DESPATCH';
    case IncomingReceiptAdv = 'INCOMING_RECEIPTADVICE';
    case ReceiptAdvice = 'RECEIPTADVICE';
}
