<?php

declare(strict_types=1);

namespace Centerium\TrendyolEfaturam\Enums;

/**
 * Belge indirme formatı.
 */
enum FileExtension: string
{
    case XML = 'xml';
    case PDF = 'pdf';
    case HTML = 'html';
}
