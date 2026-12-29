<?php

namespace App\Libraries;

use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Serve a private audio/video file inline with single-range support.
 *
 * Browsers fetch media in byte ranges to seek; Safari will not play video at all
 * without a 206 answer. Files are read in 1 MB chunks so a large video is never
 * loaded into memory. Callers MUST have authorised access to $path already.
 */
final class MediaStream
{
    public static function send(RequestInterface $request, ResponseInterface $response, string $path)
    {
        $size = (int) filesize($path);
        $mime = ResourceType::mimeFor($path);
        $start = 0;
        $end   = $size - 1;
        $status = 200;

        $range = (string) $request->getHeaderLine('Range');
        if ($range !== '' && preg_match('/^bytes=(\d*)-(\d*)$/', trim($range), $m) && ($m[1] !== '' || $m[2] !== '')) {
            if ($m[1] === '') {                     // suffix: last N bytes
                $start = max(0, $size - (int) $m[2]);
            } else {
                $start = (int) $m[1];
                $end   = $m[2] !== '' ? min((int) $m[2], $size - 1) : $size - 1;
            }
            if ($start > $end || $start >= $size) {
                return $response->setStatusCode(416)->setHeader('Content-Range', 'bytes */' . $size);
            }
            $status = 206;
        }
        $length = $end - $start + 1;

        // Headers are emitted directly so the body can be streamed in chunks.
        if (ob_get_level()) {
            while (ob_get_level()) { ob_end_clean(); }
        }
        http_response_code($status);
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . $length);
        header('Accept-Ranges: bytes');
        header('Content-Disposition: inline');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=0, must-revalidate');
        if ($status === 206) {
            header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
        }
        $fh = fopen($path, 'rb');
        fseek($fh, $start);
        $left = $length;
        while ($left > 0 && !feof($fh)) {
            $chunk = fread($fh, (int) min(1048576, $left));
            if ($chunk === false) break;
            echo $chunk;
            $left -= strlen($chunk);
            flush();
        }
        fclose($fh);
        exit;
    }
}
