<?php

declare(strict_types=1);

namespace Oulaa\Settings;

/**
 * Common MIME types for use with File and Image setting `accept` arrays.
 *
 * Usage:
 *   accept: [MimeType::PNG, MimeType::SVG]
 *   accept: MimeType::images()
 *   accept: MimeType::documents()
 */
enum MimeType: string
{
    // Images
    case JPEG = 'image/jpeg';
    case PNG = 'image/png';
    case GIF = 'image/gif';
    case WEBP = 'image/webp';
    case SVG = 'image/svg+xml';
    case AVIF = 'image/avif';
    case ICO = 'image/x-icon';
    case TIFF = 'image/tiff';
    case BMP = 'image/bmp';

    // Documents
    case PDF = 'application/pdf';
    case DOC = 'application/msword';
    case DOCX = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
    case XLS = 'application/vnd.ms-excel';
    case XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';
    case PPT = 'application/vnd.ms-powerpoint';
    case PPTX = 'application/vnd.openxmlformats-officedocument.presentationml.presentation';
    case CSV = 'text/csv';
    case TXT = 'text/plain';

    // Archives
    case ZIP = 'application/zip';
    case GZIP = 'application/gzip';
    case TAR = 'application/x-tar';

    // Audio
    case MP3 = 'audio/mpeg';
    case WAV = 'audio/wav';
    case OGG_AUDIO = 'audio/ogg';

    // Video
    case MP4 = 'video/mp4';
    case WEBM = 'video/webm';
    case OGG_VIDEO = 'video/ogg';

    // JSON / XML
    case JSON = 'application/json';
    case XML = 'application/xml';

    /** Common web image formats (matches Image::DEFAULT_ACCEPT). */
    public static function images(): array
    {
        return array_map(fn(self $m) => $m->value, [
            self::JPEG, self::PNG, self::GIF,
            self::WEBP, self::SVG, self::AVIF,
        ]);
    }

    /** Common document formats. */
    public static function documents(): array
    {
        return array_map(fn(self $m) => $m->value, [
            self::PDF, self::DOC, self::DOCX,
            self::XLS, self::XLSX, self::PPT, self::PPTX,
            self::CSV, self::TXT,
        ]);
    }

    /** Spreadsheet formats. */
    public static function spreadsheets(): array
    {
        return array_map(fn(self $m) => $m->value, [
            self::CSV, self::XLS, self::XLSX,
        ]);
    }
}
