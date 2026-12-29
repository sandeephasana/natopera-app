<?php

namespace App\Libraries;

/**
 * School-resource TYPE — what a resource is (costume, material, audio, video).
 *
 * This is separate from a resource's KIND (purchase / rental / both), which says
 * how it is issued. It lives in the existing nato_products.type column: no new
 * table, no parallel catalogue. Rows written before types existed carry the
 * legacy default 'class' (or 'merchandise' / 'other'); for those the type is
 * DERIVED from the category and the attached file, so nothing has to be
 * rewritten for existing resources to show the right type.
 *
 * Audio and video are digital: they are never stock, never rented, never
 * returned. Issuing one gives the student access to the file (once); an invoice
 * is raised only when the resource carries a price.
 */
final class ResourceType
{
    public const COSTUME  = 'costume';
    public const MATERIAL = 'material';
    public const AUDIO    = 'audio';
    public const VIDEO    = 'video';

    /** Selectable types, in display order. */
    public const TYPES = [self::COSTUME, self::MATERIAL, self::AUDIO, self::VIDEO];

    public const LABELS = [
        self::COSTUME  => 'Costume',
        self::MATERIAL => 'Material',
        self::AUDIO    => 'Audio',
        self::VIDEO    => 'Video',
    ];

    public const ICONS = [
        self::COSTUME  => 'ri-t-shirt-line',
        self::MATERIAL => 'ri-archive-2-line',
        self::AUDIO    => 'ri-music-2-line',
        self::VIDEO    => 'ri-film-line',
    ];

    /** Accepted file extensions per media type (checked together with the sniffed MIME type). */
    public const MEDIA_EXT = [
        self::AUDIO => ['mp3', 'wav', 'm4a', 'aac', 'ogg'],
        self::VIDEO => ['mp4', 'webm', 'mov', 'm4v'],
    ];

    /** MIME type served for each extension (preview / stream). */
    public const MIME = [
        'mp3' => 'audio/mpeg', 'wav' => 'audio/wav', 'm4a' => 'audio/mp4', 'aac' => 'audio/aac', 'ogg' => 'audio/ogg',
        'mp4' => 'video/mp4', 'webm' => 'video/webm', 'mov' => 'video/quicktime', 'm4v' => 'video/mp4', 'pdf' => 'application/pdf',
    ];

    /** Stored-path prefix for files kept OUTSIDE the web root (WRITEPATH/uploads/...). */
    public const PRIVATE_PREFIX = 'private/';

    /** The effective type of a product row. */
    public static function of(array $p): string
    {
        $t = (string) ($p['type'] ?? '');
        if (in_array($t, self::TYPES, true)) {
            return $t;
        }
        $cat = strtolower(trim((string) ($p['category'] ?? '')));
        if ($cat === 'audio files') {
            return self::AUDIO;
        }
        if ($cat === 'video courses') {
            return self::VIDEO;
        }
        $ext = strtolower(pathinfo((string) ($p['digital_file'] ?? ''), PATHINFO_EXTENSION));
        if (in_array($ext, self::MEDIA_EXT[self::AUDIO], true)) {
            return self::AUDIO;
        }
        if (in_array($ext, self::MEDIA_EXT[self::VIDEO], true)) {
            return self::VIDEO;
        }
        if ($t === 'costume' || $cat === 'costumes') {
            return self::COSTUME;
        }

        return self::MATERIAL;
    }

    public static function isMedia(string $type): bool
    {
        return $type === self::AUDIO || $type === self::VIDEO;
    }

    public static function label(string $type): string
    {
        return self::LABELS[$type] ?? 'Material';
    }

    /**
     * Absolute filesystem path of a stored digital file, or null when it is
     * missing or the stored value tries to escape its upload folder.
     *
     *   private/products/files/x.mp3  → WRITEPATH/uploads/products/files/x.mp3  (new uploads)
     *   uploads/products/files/x.mp3  → FCPATH/uploads/products/files/x.mp3     (legacy, pre-media)
     */
    public static function filePath(?string $stored): ?string
    {
        $stored = ltrim(trim((string) $stored), '/');
        if ($stored === '' || str_contains($stored, '..') || str_contains($stored, "\0")) {
            return null;
        }
        if (str_starts_with($stored, self::PRIVATE_PREFIX)) {
            $path = WRITEPATH . 'uploads/' . substr($stored, strlen(self::PRIVATE_PREFIX));
        } elseif (str_starts_with($stored, 'uploads/')) {
            $path = FCPATH . $stored;
        } else {
            return null;
        }

        return is_file($path) ? $path : null;
    }

    public static function mimeFor(string $path): string
    {
        return self::MIME[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
    }
}
