<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\TenantModel;

/**
 * School Settings — branding (name, logo, contact) + payment information
 * (URL, QR code, instructions, contact, signature).
 * These fields feed emails, the portal header, and the student manual-payment screen.
 */
class SchoolSettings extends BaseController
{
    private TenantModel $tenants;
    private int $tenantId;

    public function __construct()
    {
        if (!in_array(session()->get('user_role'), ['school_admin', 'affiliate_admin', 'staff'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $this->tenants  = new TenantModel();
        $this->tenantId = (int) session()->get('tenant_id');
    }

    public function index(): string
    {
        $db = \Config\Database::connect();
        return view('admin/school_settings', [
            'title'     => 'School Settings',
            'school'    => $this->tenants->find($this->tenantId),
            'countries' => $db->table('nato_countries')->orderBy('name', 'ASC')->get()->getResultArray(),
            'states'    => $db->table('nato_states')->orderBy('name', 'ASC')->get()->getResultArray(),
        ]);
    }

    /** Normalise a posted country code to "+NN" (defaults to +1). */
    private function cc($value): string
    {
        $cc = trim((string) $value);
        if ($cc === '') {
            return '+1';
        }
        return $cc[0] === '+' ? $cc : '+' . ltrim($cc, '+');
    }

    /** Posted integer or null (for country_id / state_id selects). */
    private function intOrNull($value): ?int
    {
        $v = (int) $value;
        return $v > 0 ? $v : null;
    }

    public function save(): \CodeIgniter\HTTP\RedirectResponse
    {
        if ($oversize = $this->oversizeError()) {
            return redirect()->back()->with('error', $oversize);
        }

        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'School name is required.');
        }

        $post = fn(string $k): ?string => trim((string) $this->request->getPost($k)) ?: null;

        $this->tenants->update($this->tenantId, [
            'name'    => $name,
            // School details
            'school_type'        => $post('school_type'),
            'contact_first_name' => $post('contact_first_name'),
            'contact_last_name'  => $post('contact_last_name'),
            'language'           => $post('language') ?: 'English',
            'email'   => $post('email'),
            'phone'   => $post('phone'),
            'phone_country_code' => $this->cc($this->request->getPost('phone_country_code')),
            'website' => $post('website'),
            'google_maps_link'   => $post('google_maps_link'),
            'address' => $post('address'),
            'country_id' => $this->intOrNull($this->request->getPost('country_id')),
            'state_id'   => $this->intOrNull($this->request->getPost('state_id')),
            'city'    => $post('city'),
            'zip'     => $post('zip'),
            'description' => $post('description'),
            // Alternative contact
            'alt_contact_first_name'   => $post('alt_contact_first_name'),
            'alt_contact_last_name'    => $post('alt_contact_last_name'),
            'alt_contact_phone'        => $post('alt_contact_phone'),
            'alt_contact_country_code' => $this->cc($this->request->getPost('alt_contact_country_code')),
            'alt_contact_email'        => $post('alt_contact_email'),
            // Additional info / templates
            'affiliate_payment_url'         => $post('affiliate_payment_url'),
            'affiliate_terms_template'      => $post('affiliate_terms_template'),
            'parent_student_rules_template' => $post('parent_student_rules_template'),
            'waiver_form' => $post('waiver_form'),

            'teacher_rules_template'        => $post('teacher_rules_template'),
            'rental_agreement_template'     => $post('rental_agreement_template'),
            'social_media'                  => $post('social_media'),
            // Payment information
            'payment_url'                  => trim((string) $this->request->getPost('payment_url')) ?: null,
            'payment_instructions'         => trim((string) $this->request->getPost('payment_instructions')) ?: null,
            'payment_contact_name'         => trim((string) $this->request->getPost('payment_contact_name')) ?: null,
            'payment_contact_country_code' => trim((string) $this->request->getPost('payment_contact_country_code')) ?: '+1',
            'payment_contact_phone'        => trim((string) $this->request->getPost('payment_contact_phone')) ?: null,
            'bank_details'  => trim((string) $this->request->getPost('bank_details')) ?: null,
            'zelle_details' => trim((string) $this->request->getPost('zelle_details')) ?: null,
            'upi_details'   => trim((string) $this->request->getPost('upi_details')) ?: null,
            // Affiliate billing payment info
            'aff_bank_details'           => trim((string) $this->request->getPost('aff_bank_details')) ?: null,
            'aff_payment_instructions'   => trim((string) $this->request->getPost('aff_payment_instructions')) ?: null,
            // Rental affiliate payment info
            'rental_payment_url'          => trim((string) $this->request->getPost('rental_payment_url')) ?: null,
            'rental_bank_details'         => trim((string) $this->request->getPost('rental_bank_details')) ?: null,
            'rental_payment_instructions' => trim((string) $this->request->getPost('rental_payment_instructions')) ?: null,
        ]);

        // Logo upload → nato_tenants.logo
        $logo = $this->request->getFile('logo');
        if ($logo && $logo->isValid() && !$logo->hasMoved()) {
            try {
                $path = $this->tenants->uploadLogo($this->tenantId, $logo);
                session()->set('tenant_logo', $path);
            } catch (\RuntimeException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            } catch (\Throwable $e) {
                log_message('error', 'School logo upload failed: ' . $e->getMessage());
                return redirect()->back()->with('error', 'Could not save the logo — please try again.');
            }
        }

        // Payment QR code upload
        $qr = $this->request->getFile('payment_qr');
        if ($qr && $qr->isValid() && !$qr->hasMoved()) {
            try {
                $this->tenants->uploadPaymentQr($this->tenantId, $qr);
            } catch (\RuntimeException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            } catch (\Throwable $e) {
                log_message('error', 'Payment QR upload failed: ' . $e->getMessage());
                return redirect()->back()->with('error', 'Could not save the payment QR — please try again.');
            }
        }

        // Affiliate payment QR upload
        $affQr = $this->request->getFile('aff_payment_qr');
        if ($affQr && $affQr->isValid() && !$affQr->hasMoved()) {
            try {
                $this->tenants->uploadAffPaymentQr($this->tenantId, $affQr);
            } catch (\RuntimeException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            } catch (\Throwable $e) {
                log_message('error', 'Affiliate QR upload failed: ' . $e->getMessage());
                return redirect()->back()->with('error', 'Could not save the affiliate payment QR — please try again.');
            }
        }

        // Rental payment QR upload
        $rentalQr = $this->request->getFile('rental_payment_qr');
        if ($rentalQr && $rentalQr->isValid() && !$rentalQr->hasMoved()) {
            try {
                $this->tenants->uploadRentalPaymentQr($this->tenantId, $rentalQr);
            } catch (\RuntimeException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            } catch (\Throwable $e) {
                log_message('error', 'Rental QR upload failed: ' . $e->getMessage());
                return redirect()->back()->with('error', 'Could not save the rental payment QR — please try again.');
            }
        }

        // Signature image upload
        $sig = $this->request->getFile('signature_image');
        if ($sig && $sig->isValid() && !$sig->hasMoved()) {
            try {
                $this->tenants->uploadSignature($this->tenantId, $sig);
            } catch (\RuntimeException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            } catch (\Throwable $e) {
                log_message('error', 'Signature upload failed: ' . $e->getMessage());
                return redirect()->back()->with('error', 'Could not save the signature — please try again.');
            }
        }

        session()->set('tenant_name', $name);

        return redirect()->to(base_url('admin/school-settings'))->with('success', 'School settings saved.');
    }

    private function oversizeError(): ?string
    {
        $len = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if (strtoupper($this->request->getMethod()) === 'POST' && $len > 0 && empty($_POST) && empty($_FILES)) {
            return 'The upload was too large (post_max_size = ' . (ini_get('post_max_size') ?: '?') . '). Use a smaller image.';
        }
        return null;
    }
}
