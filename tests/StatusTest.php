<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Tests;

use Centerium\TrendyolEfaturam\Enums\Status;
use PHPUnit\Framework\TestCase;

final class StatusTest extends TestCase
{
    public function test_from_mixed_accepts_int(): void
    {
        self::assertSame(Status::PreparingDocument, Status::fromMixed(20));
        self::assertSame(Status::Approved, Status::fromMixed(205));
        self::assertSame(Status::Cancelled, Status::fromMixed(305));
    }

    /**
     * Canli hesapla dogrulanan: createEArchive `status`'i bazen STRING doneruyor.
     */
    public function test_from_mixed_accepts_string(): void
    {
        self::assertSame(Status::PreparingDocument, Status::fromMixed('20'));
        self::assertSame(Status::Approved, Status::fromMixed('205'));
        self::assertSame(Status::Created, Status::fromMixed('30'));
    }

    public function test_from_mixed_unknown_code_returns_null(): void
    {
        self::assertNull(Status::fromMixed(999));
        self::assertNull(Status::fromMixed('999'));
        self::assertNull(Status::fromMixed('abc'));
        self::assertNull(Status::fromMixed(null));
        self::assertNull(Status::fromMixed(''));
    }

    public function test_is_pending(): void
    {
        self::assertTrue(Status::Processing->isPending());
        self::assertTrue(Status::PreparingDocument->isPending());
        self::assertTrue(Status::Created->isPending());
        self::assertTrue(Status::SentToGib->isPending());
        self::assertTrue(Status::AwaitingReply->isPending());
        self::assertFalse(Status::Approved->isPending());
        self::assertFalse(Status::Cancelled->isPending());
        self::assertFalse(Status::Failed->isPending());
        self::assertFalse(Status::DocumentError->isPending());
        self::assertFalse(Status::Rejected->isPending());
    }

    public function test_known_codes_match_api_contract(): void
    {
        self::assertSame(10, Status::Processing->value);
        self::assertSame(20, Status::PreparingDocument->value);
        self::assertSame(29, Status::DocumentError->value);
        self::assertSame(30, Status::Created->value);
        self::assertSame(40, Status::SentToGib->value);
        self::assertSame(50, Status::AwaitingReply->value);
        self::assertSame(205, Status::Approved->value);
        self::assertSame(305, Status::Cancelled->value);
        self::assertSame(405, Status::Failed->value);
    }
}
