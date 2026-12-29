<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.css">
<style>
.pf{font-family:'EB Garamond', Garamond, 'Times New Roman', Georgia, serif;padding:22px 24px 60px;}
.card{background:#fff;border-radius:20px;border:1px solid #e5e7eb;box-shadow:0 2px 12px rgba(17, 24, 39,.05);overflow:hidden;margin-bottom:20px;}
.card-hd{padding:15px 22px;border-bottom:1px solid #f1f2f4;display:flex;align-items:center;gap:10px;}
.card-hd-title{font-size:16px;font-weight:800;color:#111111;margin:0;}
.card-body{padding:22px;}
.r2{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
.r3{display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;}
.r4{display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:16px;}
@media(max-width:700px){.r2,.r3,.r4{grid-template-columns:1fr;}}
.mb{margin-bottom:16px;}
label{display:block;font-size:14px;font-weight:700;color:#374151;margin-bottom:7px;}
input,select,textarea{width:100%;padding:11px 14px;border:1.5px solid #e5e7eb;border-radius:12px;font-size:16px;font-family:inherit;color:#111111;background:#fafafa;outline:none;transition:border-color .2s,box-shadow .2s;box-sizing:border-box;}
input:focus,select:focus,textarea:focus{border-color:#0ea5e9;box-shadow:0 0 0 3px rgba(14, 165, 233,.08);background:#fff;}
textarea{resize:vertical;min-height:80px;}
.hint{font-size:13px;color:#000;margin-top:4px;}
.req{color:#ef4444;}
.btn-save{display:inline-flex;align-items:center;gap:8px;background:var(--accent-grad);color:#fff;border:none;border-radius:14px;padding:13px 28px;font-size:16px;font-weight:800;cursor:pointer;box-shadow:0 4px 16px rgba(17,17,17,.3);transition:transform .2s;}
.btn-save:hover{transform:translateY(-2px);}
.btn-cancel{display:inline-flex;align-items:center;gap:6px;color:#000;font-size:16px;font-weight:600;text-decoration:none;padding:13px 20px;border-radius:14px;border:1.5px solid #e5e7eb;background:#fff;}
/* Circular Avatar Upload */
.av-edit-container {
  position: relative;
  width: 100px;
  height: 100px;
  margin-bottom: 8px;
}
.av-preview {
  width: 100%;
  height: 100%;
  border-radius: 50%;
  border: 3px solid #e0f2fe;
  overflow: hidden;
  background: linear-gradient(135deg,#e0f2fe,#7dd3fc);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 38px;
  font-weight: 900;
  color:#0369a1;
  cursor: pointer;
  transition: transform 0.2s, border-color 0.2s;
  box-sizing: border-box;
}
.av-preview:hover {
  transform: scale(1.02);
  border-color: #7dd3fc;
}
.av-camera-btn {
  position: absolute;
  bottom: 0;
  right: 50%;
  transform: translate(50%, 30%);
  width: 32px;
  height: 32px;
  border-radius: 50%;
  background: #111111;
  color: #fff;
  border: 2px solid #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 17px;
  cursor: pointer;
  box-shadow: 0 4px 10px rgba(0,0,0,0.15);
  transition: background 0.2s, transform 0.2s;
  box-sizing: border-box;
}
.av-camera-btn:hover {
  background: #0284c7;
  transform: translate(50%, 30%) scale(1.1);
}

/* Crop Modal */
.crop-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,0.6);
  backdrop-filter: blur(4px);
  z-index: 10000;
  align-items: center;
  justify-content: center;
  padding: 16px;
}
.crop-overlay.open {
  display: flex;
}
.crop-modal {
  background: #fff;
  border-radius: 24px;
  width: 100%;
  max-width: 450px;
  box-shadow: 0 24px 80px rgba(0,0,0,0.3);
  overflow: hidden;
  display: flex;
  flex-direction: column;
}
.crop-modal-hd {
  padding: 18px 20px;
  border-bottom: 1px solid #f1f2f4;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.crop-modal-title {
  font-size: 18px;
  font-weight: 800;
  color: #111111;
  margin: 0;
}
.crop-area {
  padding: 20px;
  background: #fafafa;
  height: 300px;
  display: flex;
  align-items: center;
  justify-content: center;
}
.crop-area img {
  max-width: 100%;
  max-height: 100%;
  display: block;
}
.crop-modal-ft {
  padding: 16px 20px;
  border-top: 1px solid #f1f2f4;
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}
.cls-check-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:8px;max-height:220px;overflow-y:auto;padding:4px 2px;}
.cls-check{display:flex;align-items:center;gap:10px;padding:10px 14px;border-radius:10px;border:1.5px solid #e5e7eb;cursor:pointer;transition:border-color .15s;}
.cls-check:has(input:checked){border-color:#0ea5e9;background:#f7fafd;}
.cls-check input{width:auto;padding:0;margin:0;}

@media (max-width: 768px) {
  html[data-layout-mode=detached]:not([data-layout=topnav]) .wrapper {
    margin-left: 0 !important;
    margin-right: 0 !important;
    width: 100% !important;
  }
}

@media (max-width: 640px) {
  .page-content {
    padding: 0 !important;
  }
  .page-container {
    padding: 0 !important;
  }
  .pf {
    padding: 16px 12px 40px;
  }
  .card-body {
    padding: 16px 14px;
  }
}
</style>

<div class="pf">
  <div style="display:flex;align-items:center;gap:16px;margin-bottom:24px;flex-wrap:wrap;">
    <a data-back href="<?= base_url('admin/students') ?>" style="color:#0369a1;font-size:15px;font-weight:700;text-decoration:none;"><i class="ri-arrow-left-line"></i> Students</a>
    <h2 style="font-size:24px;font-weight:900;color:#111111;margin:0;"><?= esc($title) ?><?= help_button(help_page_key()) /* admin.students.create | .edit */ ?></h2>
  </div>

  <?php if(session()->getFlashdata('errors')): ?>
    <div style="background:#fee2e2;border:1px solid #fca5a5;border-radius:12px;padding:14px 16px;margin-bottom:20px;">
      <?php foreach((array)session()->getFlashdata('errors') as $e): ?>
        <div style="font-size:15px;color:#b91c1c;display:flex;align-items:center;gap:6px;"><i class="ri-error-warning-line"></i><?= esc($e) ?></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php
    $isEdit = !empty($student);
    $action = $isEdit ? base_url('admin/students/update/'.$student['id']) : base_url('admin/students/store');
  ?>
  <form method="POST" action="<?= $action ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <!-- Identity -->
    <div class="ds-card">
      <div class="ds-card-hd" data-tour="student-form-details"><i class="ri-user-heart-line" style="color:#0369a1;"></i><h6 class="card-hd-title">Student Details</h6></div>
      <div class="card-body">
        <div class="mb">
          <label>Profile Photo</label>
          <div class="av-edit-container">
            <div class="av-preview" id="avPreview" onclick="document.getElementById('avatarInput').click();">
              <?php $av = $student['avatar'] ?? $student['profile_pic'] ?? ''; ?>
              <?php if($av && file_exists(FCPATH.$av)): ?>
                <img id="avImg" src="<?= base_url($av) ?>" width="100" height="100" style="object-fit:cover;width:100%;height:100%;" alt="">
              <?php else: ?>
                <span id="avInitial"><?= strtoupper(substr($student['first_name'] ?? 'S', 0, 1)) ?></span>
              <?php endif; ?>
            </div>
            <div class="av-camera-btn" onclick="document.getElementById('avatarInput').click();" title="Upload Photo">
              <i class="ri-camera-fill"></i>
            </div>
            <input type="file" name="avatar" id="avatarInput" accept="image/*" style="display:none;">
          </div>
          <p class="hint" style="margin-top:6px;">JPG, PNG, WebP · Click photo to change & crop</p>
        </div>
        <div class="r3 mb">
          <div>
            <label>First Name <span class="req">*</span></label>
            <input type="text" name="first_name" value="<?= esc(old('first_name',$student['first_name']??'')) ?>" required placeholder="First name">
          </div>
          <div>
            <label>Last Name</label>
            <input type="text" name="last_name" value="<?= esc(old('last_name',$student['last_name']??'')) ?>" placeholder="Last name">
          </div>
          <div>
            <label>Student ID (UID)</label>
            <input type="text" name="uid" value="<?= esc(old('uid', $student['uid'] ?? '')) ?>" disabled placeholder="Auto-generated on save" style="background:#f1f5f9;color:#000;cursor:not-allowed;">
            <p class="hint">Auto-generated system ID</p>
          </div>
        </div>
        <div class="r3 mb">
          <div>
            <label>Student Login ID</label>
            <input type="text" name="student_login_id" value="<?= esc(old('student_login_id',$student['student_login_id']??'')) ?>"
                   pattern="[A-Za-z0-9_-]{4,30}" minlength="4" maxlength="30"
                   placeholder="<?= $isEdit ? 'Student Login ID' : 'Auto-generated from student code if blank' ?>"
                   title="4–30 characters: letters, numbers, _ or -">
            <p class="hint">This is what the student signs in with. 4–30 letters, numbers, _ or -.<?= $isEdit ? '' : ' Leave blank to auto-generate.' ?></p>
          </div>
          <div>
            <label>Phone</label>
            <?= phone_field(['name'=>'phone','value'=>$student['phone']??'','cc'=>$student['phone_country_code']??'']) ?>
          </div>
          <?php if(!$isEdit): ?>
          <div>
            <label>Password <span class="req">*</span></label>
            <input type="password" name="password" required placeholder="Min 6 characters">
          </div>
          <?php else: ?>
          <div>
            <label>New Password</label>
            <input type="password" name="password" placeholder="Leave blank to keep current">
            <p class="hint">Only fill if changing password</p>
          </div>
          <?php endif; ?>
        </div>
        <div class="r4 mb">
          <div>
            <label>Date of Birth <span style="color:#dc2626;">*</span></label>
            <input type="date" name="dob" required max="<?= date('Y-m-d') ?>" value="<?= esc(old('dob',$student['dob']??'')) ?>">
          </div>
          <div>
            <label>Grade / Class <span style="color:#dc2626;">*</span></label>
            <select name="grade_level" required>
              <option value="">— Select —</option>
              <?php $curGrade = (string) old('grade_level', $student['grade_level'] ?? ''); ?>
              <?php for($g = 1; $g <= 16; $g++): ?>
                <option value="<?= $g ?>" <?= $curGrade !== '' && (int)$curGrade === $g ? 'selected' : '' ?>><?= $g ?></option>
              <?php endfor; ?>
              <?php /* V2.8.000 — non-numeric choices (stored as reserved codes; see grade_special_options()). */ ?>
              <?php foreach (grade_special_options() as $gv => $gName): ?>
                <option value="<?= $gv ?>" <?= $curGrade !== '' && (int)$curGrade === $gv ? 'selected' : '' ?>><?= esc($gName) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Gender</label>
            <select name="gender">
              <option value="">— Select —</option>
              <?php foreach(['Male','Female','Other'] as $g): ?>
                <option value="<?= $g ?>" <?= old('gender',$student['gender']??'')===$g?'selected':'' ?>><?= $g ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Blood Group</label>
            <select name="blood_group">
              <option value="">— Select —</option>
              <?php foreach(['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg): ?>
                <option value="<?= $bg ?>" <?= old('blood_group',$student['blood_group']??'')===$bg?'selected':'' ?>><?= $bg ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <?php if($isEdit): ?>
          <div>
            <label>Status</label>
            <select name="status">
              <option value="active"   <?= old('status',$student['status']??'active')==='active'?'selected':'' ?>>Active</option>
              <option value="inactive" <?= old('status',$student['status']??'')==='inactive'?'selected':'' ?>>Inactive</option>
            </select>
          </div>
          <?php endif; ?>
        </div>
        <div class="r2 mb">
          <div>
            <label>Address</label>
            <textarea name="address" placeholder="Full address"><?= esc(old('address',$student['address']??'')) ?></textarea>
          </div>
          <div>
            <label>City</label>
            <input type="text" name="city" value="<?= esc(old('city',$student['city']??'')) ?>" placeholder="City">
          </div>
        </div>
      </div>
    </div>

    <!-- Parent / Guardian -->
    <div class="ds-card">
      <div class="ds-card-hd" data-tour="student-form-parent"><i class="ri-parent-line" style="color:#0369a1;"></i><h6 class="card-hd-title">Parent / Guardian</h6></div>
      <div class="card-body">
        <div class="r3 mb">
          <div>
            <label>Parent Name</label>
            <input type="text" name="parent_name" value="<?= esc(old('parent_name',$student['parent_name']??'')) ?>" placeholder="Full name">
          </div>
          <div>
            <label>Parent Email</label>
            <input type="email" name="parent_email" value="<?= esc(old('parent_email',$student['parent_email']??'')) ?>" placeholder="parent@email.com">
          </div>
          <div>
            <label>Parent Phone</label>
            <?= phone_field(['name'=>'parent_phone','value'=>$student['parent_phone']??'','cc'=>$student['parent_phone_country_code']??'']) ?>
          </div>
        </div>
        <div class="mb">
          <label>Emergency Contact Phone</label>
          <?= phone_field(['name'=>'emergency_contact','value'=>$student['emergency_contact']??'','cc'=>$student['emergency_contact_country_code']??'']) ?>
        </div>
      </div>
    </div>

    <?php if(!$isEdit && !empty($classes)): ?>
    <!-- Class enrollment -->
    <div class="ds-card">
      <div class="ds-card-hd" data-tour="student-form-enroll"><i class="ri-book-open-line" style="color:#0369a1;"></i><h6 class="card-hd-title">Enroll in Classes <span style="font-size:13px;font-weight:500;color:#000;">(optional)</span></h6></div>
      <div class="card-body">
        <div class="cls-check-list">
          <?php foreach($classes as $cls): ?>
          <label class="cls-check">
            <input type="checkbox" name="class_ids[]" value="<?= $cls['id'] ?>">
            <div>
              <div style="font-size:15px;font-weight:700;color:#111111;"><?= esc($cls['name']) ?></div>
              <?php if(!empty($cls['schedule_day'])): ?>
                <div style="font-size:13px;color:#000;"><?= esc($cls['schedule_day']) ?> <?= esc($cls['start_time'] ?? '') ?></div>
              <?php endif; ?>
            </div>
          </label>
          <?php endforeach; ?>
        </div>
        <p class="hint" style="margin-top:8px;">You can also enroll from the student's profile page</p>
      </div>
    </div>
    <?php endif; ?>

    <!-- Actions -->
    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
      <button type="submit" class="btn-save" data-tour="student-form-save"><i class="ri-save-line"></i><?= $isEdit?'Save Changes':'Add Student' ?></button>
      <a href="<?= base_url('admin/students'.($isEdit?'/view/'.$student['id']:'')) ?>" class="btn-cancel"><i class="ri-close-line"></i> Cancel</a>
    </div>
  </form>
</div>

<!-- Crop Modal Overlay -->
<div class="crop-overlay" id="cropOverlay">
  <div class="crop-modal">
    <div class="crop-modal-hd">
      <h3 class="crop-modal-title"><i class="ri-crop-line" style="color:#0369a1;"></i> Crop Profile Photo</h3>
      <button type="button" onclick="closeCropModal()" style="background:none;border:none;font-size:24px;color:#000;cursor:pointer;">&times;</button>
    </div>
    <div class="crop-area">
      <img id="cropImage" src="" alt="Source Image">
    </div>
    <div class="crop-modal-ft">
      <button type="button" class="btn-cancel" onclick="closeCropModal()" style="padding:10px 18px;border-radius:10px;font-size:15px;">Cancel</button>
      <button type="button" class="btn-save" id="btnCropSave" style="padding:10px 20px;border-radius:10px;font-size:15px;width:auto;margin:0;">Crop & Save</button>
    </div>
  </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/cropperjs/1.6.1/cropper.min.js"></script>
<script>
let cropperInstance = null;
const avatarInput = document.getElementById('avatarInput');
const cropOverlay = document.getElementById('cropOverlay');
const cropImage = document.getElementById('cropImage');
const btnCropSave = document.getElementById('btnCropSave');

avatarInput?.addEventListener('change', function(e) {
  const file = e.target.files[0];
  if (!file) return;

  if (!file.type.startsWith('image/')) {
    alert('Please select a valid image file.');
    avatarInput.value = '';
    return;
  }

  const reader = new FileReader();
  reader.onload = function(event) {
    cropImage.src = event.target.result;
    cropOverlay.classList.add('open');

    if (cropperInstance) {
      cropperInstance.destroy();
    }

    cropperInstance = new Cropper(cropImage, {
      aspectRatio: 1,
      viewMode: 1,
      dragMode: 'move',
      autoCropArea: 0.8,
      restore: false,
      guides: true,
      center: true,
      highlight: false,
      cropBoxMovable: true,
      cropBoxResizable: true,
      toggleDragModeOnDblclick: false
    });
  };
  reader.readAsDataURL(file);
});

function closeCropModal() {
  cropOverlay.classList.remove('open');
  avatarInput.value = '';
  if (cropperInstance) {
    cropperInstance.destroy();
    cropperInstance = null;
  }
}

btnCropSave?.addEventListener('click', function() {
  if (!cropperInstance) return;

  const canvas = cropperInstance.getCroppedCanvas({
    width: 300,
    height: 300,
    imageSmoothingEnabled: true,
    imageSmoothingQuality: 'high'
  });

  if (!canvas) {
    alert('Failed to crop image.');
    closeCropModal();
    return;
  }

  canvas.toBlob(function(blob) {
    if (!blob) {
      alert('Failed to generate image file.');
      closeCropModal();
      return;
    }

    const croppedFile = new File([blob], 'avatar.jpg', { type: 'image/jpeg' });
    const dataTransfer = new DataTransfer();
    dataTransfer.items.add(croppedFile);
    avatarInput.files = dataTransfer.files;

    const previewContainer = document.getElementById('avPreview');
    const previewUrl = URL.createObjectURL(croppedFile);
    previewContainer.innerHTML = `<img src="${previewUrl}" width="100" height="100" style="object-fit:cover;width:100%;height:100%;" alt="">`;

    cropOverlay.classList.remove('open');
    cropperInstance.destroy();
    cropperInstance = null;
  }, 'image/jpeg', 0.9);
});
</script>
<?= $this->endSection() ?>
