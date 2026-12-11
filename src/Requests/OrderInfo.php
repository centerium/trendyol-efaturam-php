<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Requests;

/**
 * Pazaryeri siparis referansi (orderInfo).
 */
final class OrderInfo implements RequestPayload
{
    public function __construct(
        public readonly ?string $orderId = null,
        /** Düz string tarih. */
        public readonly ?string $orderDate = null,
    ) {
    }

    public function toArray(): array
    {
        $out = [];
        if ($this->orderId !== null && $this->orderId !== '') {
            $out['orderId'] = $this->orderId;
        }
        if ($this->orderDate !== null && $this->orderDate !== '') {
            $out['orderDate'] = $this->orderDate;
        }
        return $out;
    }
}
