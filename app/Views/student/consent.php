<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">

<style>
/* V4.7.000 — Required School Agreements. Scoped under .cns- so nothing here
   can reach the rest of the student portal. */
.cns-wrap { font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background:#f5f6f8;
  min-height:100vh; padding:40px 22px 60px; }
.cns-card { max-width:640px; margin:0 auto; background:#fff; border:1px solid #e6e8ec;
  border-radius:18px; padding:32px; box-shadow:0 6px 28px rgba(50, 98, 120,.07); }
.cns-ico { width:52px; height:52px; border-radius:14px; display:grid; place-items:center;
  background:#efeaff; color:#0284c7; font-size:28px; margin-bottom:18px; }
.cns-h { font-size:24px; font-weight:800; color:#1c3b4a; margin:0 0 8px; }
.cns-sub { font-size:16px; color:#6b7280; margin:0 0 26px; line-height:1.6; }
.cns-item { border:1px solid #e6e8ec; border-radius:14px; padding:16px 18px; margin-bottom:14px;
  transition:border-color .15s, background .15s; }
.cns-item:hover { border-color:#bae6fd; background:#fcfbff; }
.cns-row { display:flex; align-items:flex-start; gap:12px; }
.cns-row input[type=checkbox] { width:20px; height:20px; margin-top:1px; accent-color:#0284c7; flex:none; cursor:pointer; }
.cns-row label { font-size:17px; font-weight:600; color:#1c3b4a; cursor:pointer; line-height:1.45; }
.cns-view { display:inline-flex; align-items:center; gap:6px; margin-top:10px; margin-left:32px;
  font-size:15px; font-weight:600; color:#0284c7; text-decoration:none; }
.cns-view:hover { text-decoration:underline; }
.cns-btn { width:100%; margin-top:10px; padding:14px 18px; border:0; border-radius:12px;
  background:#111111; color:#fff; font-size:17px; font-weight:700; cursor:pointer;
  font-family:inherit; transition:background .15s, opacity .15s; }
.cns-btn:hover:not(:disabled) { background:#2b2f36; }
.cns-btn:disabled { opacity:.45; cursor:not-allowed; }
.cns-err { background:#fdecec; border:1px solid #f5c2c2; color:#a12626; border-radius:12px;
  padding:12px 14px; font-size:16px; margin-bottom:18px; }
.cns-err ul { margin:0; padding-left:18px; }
.cns-foot { margin-top:18px; text-align:center; font-size:15px; color:#8b8f9a; }
.cns-foot a { color:#0284c7; font-weight:600; text-decoration:none; }
@media (max-width:520px){ .cns-wrap{padding:20px 14px 40px;} .cns-card{padding:22px 18px;border-radius:14px;} }
</style>

<div class="cns-wrap">
  <div class="cns-card">
    <div class="cns-ico"><i class="ri-file-shield-2-line"></i></div>
    <h1 class="cns-h">Required School Agreements</h1>
    <p class="cns-sub">
      Before you continue to your portal, please review and agree to the
      document<?= count($pending) > 1 ? 's' : '' ?> below. This is a one-time step.
    </p>

    <?php if (!empty(session()->getFlashdata('errors'))): ?>
      <div class="cns-err">
        <ul>
          <?php foreach ((array) session()->getFlashdata('errors') as $e): ?>
            <li><?= esc($e) ?></li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

    <form method="post" action="<?= base_url('student/consent/accept') ?>" id="cnsForm">
      <?= csrf_field() ?>

      <?php if (in_array('terms', $pending, true)): ?>
        <div class="cns-item">
          <div class="cns-row">
            <input type="checkbox" name="accept_terms" id="accept_terms" value="1" class="cns-chk">
            <label for="accept_terms">I agree to the Terms &amp; Conditions</label>
          </div>
          <a class="cns-view" href="<?= base_url('student/terms-conditions/' . $tenantId) ?>" target="_blank" rel="noopener">
            <i class="ri-external-link-line"></i> View Terms &amp; Conditions
          </a>
        </div>
      <?php endif; ?>

      <?php if (in_array('waiver', $pending, true)): ?>
        <div class="cns-item">
          <div class="cns-row">
            <input type="checkbox" name="accept_waiver" id="accept_waiver" value="1" class="cns-chk">
            <label for="accept_waiver">I agree to the Waiver Form</label>
          </div>
          <a class="cns-view" href="<?= base_url('student/waiver-form/' . $tenantId) ?>" target="_blank" rel="noopener">
            <i class="ri-external-link-line"></i> View Waiver Form
          </a>
        </div>
      <?php endif; ?>

      <button type="submit" class="cns-btn" id="cnsBtn" disabled>Accept &amp; Continue</button>
    </form>

    <div class="cns-foot">Not you? <a href="<?= base_url('logout') ?>">Sign out</a></div>
  </div>
</div>

<script>
// Convenience only — the server re-validates every checkbox in Consent::accept().
(function () {
  var boxes = Array.prototype.slice.call(document.querySelectorAll('.cns-chk'));
  var btn   = document.getElementById('cnsBtn');
  function sync() { btn.disabled = !boxes.every(function (b) { return b.checked; }); }
  boxes.forEach(function (b) { b.addEventListener('change', sync); });
  sync();
})();
</script>

<?= $this->endSection() ?>
