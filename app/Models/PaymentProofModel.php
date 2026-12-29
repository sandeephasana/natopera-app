<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * PaymentProofModel — Manual payment proof uploads (nato_payment_proofs)
 *
 * A student/parent who submits a manual payment uploads supporting proof
 * (bank screenshot, receipt, check image, confirmation PDF). Finance reviews
 * these in the Verification Center before approving the payment.
 */
class PaymentProofModel extends Model
{
    protected $table         = 'nato_payment_proofs';
    protected $primaryKey    = 'id';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'tenant_id', 'payment_id', 'student_id', 'order_id',
        'file_name', 'file_path', 'file_type', 'file_size', 'uploaded_at',
    ];

    public const ALLOWED_EXT  = ['jpg', 'jpeg', 'png', 'pdf'];
    /** file_path prefix of proofs stored privately (writable/uploads/payment_proofs/). Legacy rows keep 'uploads/payment_proofs/'. */
    public const PRIVATE_PREFIX = 'private/payment_proofs/';
    public const MIME = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'pdf' => 'application/pdf'];
    public const ALLOWED_MIME = ['image/jpeg', 'image/png', 'application/pdf'];

    /**
     * Move an uploaded proof file into storage and record it against a payment.
     * Returns the stored relative path, or null if the file was invalid.
     */
    public function store(array $meta, \CodeIgniter\HTTP\Files\UploadedFile $file): ?string
    {
        if (!$file->isValid() || $file->hasMoved()) {
            return null;
        }
        $ext = strtolower($file->getExtension() ?: $file->guessExtension() ?? '');
        if (!in_array($ext, self::ALLOWED_EXT, true)) {
            return null;
        }
        // Server-detected content type must match the allow-list too (ALLOWED_MIME was declared but never checked):
        // a script renamed .png is refused here, the one place both the student and the parent upload go through.
        if (!in_array((string) $file->getMimeType(), self::ALLOWED_MIME, true)) {
            return null;
        }

        // Stored OUTSIDE the web root under an unguessable name and served only through an ownership-checked
        // endpoint (resolvePath()). Was public/uploads/payment_proofs/proof_<payment id>_<unix time>_<6 hex>.<ext>:
        // reachable by anyone who had the URL, and derivable from a sequential id plus a nearby timestamp.
        $dir = WRITEPATH . 'uploads/payment_proofs/';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $fname    = bin2hex(random_bytes(16)) . '.' . $ext;
        $original = $file->getClientName();
        $size     = $file->getSize();
        $file->move($dir, $fname);

        $path = self::PRIVATE_PREFIX . $fname;
        $this->insert([
            'tenant_id'   => $meta['tenant_id'],
            'payment_id'  => $meta['payment_id'],
            'student_id'  => $meta['student_id'],
            'order_id'    => $meta['order_id'],
            'file_name'   => $original,
            'file_path'   => $path,
            'file_type'   => $ext,
            'file_size'   => $size,
            'uploaded_at' => date('Y-m-d H:i:s'),
        ]);

        return $path;
    }

    /** All proofs uploaded for a given payment. */
    public function forPayment(int $paymentId): array
    {
        return $this->where('payment_id', $paymentId)
            ->orderBy('uploaded_at', 'ASC')
            ->findAll();
    }

    /** All proofs ever uploaded by a student (for the 360° Documents tab). */
    public function forStudent(int $studentId): array
    {
        return $this->where('student_id', $studentId)
            ->orderBy('uploaded_at', 'DESC')
            ->findAll();
    }

    /**
     * Resolve a stored file_path to a real file on disk, or null. Exactly two shapes are accepted — the private
     * 'private/payment_proofs/<name>' (writable/, not web-served) and the legacy 'uploads/payment_proofs/<name>'
     * (public/) — with a plain file name, an allow-listed extension and a realpath that stays inside the expected
     * directory, so a hostile or corrupted row can never make the endpoint read another file.
     *
     * @return array{path:string, mime:string}|null
     */
    public static function resolvePath(string $stored): ?array
    {
        $stored = str_replace('\\', '/', $stored);
        if (substr_count($stored, '/') !== 2) return null;
        if (str_starts_with($stored, self::PRIVATE_PREFIX))         $dir = WRITEPATH . 'uploads/payment_proofs/';
        elseif (str_starts_with($stored, 'uploads/payment_proofs/')) $dir = FCPATH . 'uploads/payment_proofs/';
        else return null;
        $name = substr($stored, strrpos($stored, '/') + 1);
        if ($name === '' || !preg_match('/^[A-Za-z0-9._-]+$/', $name) || str_contains($name, '..')) return null;
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!isset(self::MIME[$ext])) return null;
        $real = realpath($dir . $name);
        $base = realpath($dir);
        if ($real === false || $base === false || !str_starts_with($real, $base . DIRECTORY_SEPARATOR) || !is_file($real)) return null;
        return ['path' => $real, 'mime' => self::MIME[$ext]];
    }

    /** One proof scoped to a student of a tenant (student / parent portals). */
    public function getForStudent(int $id, int $tenantId, int $studentId): ?array
    {
        return $this->where('id', $id)->where('tenant_id', $tenantId)->where('student_id', $studentId)->first();
    }

    /**
     * Build the inline-file response for an already-authorised proof row (shared by the admin, student and parent
     * endpoints so the path validation and headers cannot drift). Throws 404 when the file is not resolvable.
     */
    public static function respond(array $proof, \CodeIgniter\HTTP\ResponseInterface $response): \CodeIgniter\HTTP\ResponseInterface
    {
        $file = self::resolvePath((string) $proof['file_path']);
        if ($file === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $name = preg_replace('/[^A-Za-z0-9._ -]/', '_', (string) ($proof['file_name'] ?: basename($file['path'])));
        return $response
            ->setHeader('Content-Type', $file['mime'])
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Content-Disposition', 'inline; filename="' . $name . '"')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody((string) file_get_contents($file['path']));
    }

    /** Fetch one proof scoped to a tenant (used when serving the file). */
    public function getScoped(int $id, int $tenantId): ?array
    {
        return $this->where('id', $id)->where('tenant_id', $tenantId)->first();
    }
}
