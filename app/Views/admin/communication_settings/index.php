<?= $this->extend('layouts/admin') ?>
<?= $this->section('content') ?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
<style>
:root {
  --cs-bg: var(--bg-primary, #f5f6f8);
  --cs-card: var(--bg-card, #fff);
  --cs-card-2: var(--bg-card-2, #f8fafc);
  --cs-text: var(--text-primary, #111111);
  --cs-text-sec: var(--text-secondary, #000);
  --cs-border: var(--border-color, #e5e7eb);
  --cs-accent: var(--accent, #0ea5e9);
}
.cs-wrap { font-family: 'EB Garamond', Garamond, 'Times New Roman', Georgia, serif; background: var(--cs-bg); min-height: 100vh; padding: 24px 26px 80px; color: var(--cs-text); }
.cs-wrap * { box-sizing: border-box; }

/* Header */
.cs-header { margin-bottom: 24px; }
.cs-header h1 { font-size: 28px; font-weight: 900; color: var(--cs-text); margin: 0 0 4px; letter-spacing: -0.4px; display: flex; align-items: center; gap: 10px; }
.cs-header h1 i { color: var(--cs-accent); }
.cs-header p { font-size: 15.5px; color: var(--cs-text-sec); margin: 0; font-weight: 500; }

/* Alerts */
.cs-alert-ok { background: #d1fae5; border: 1px solid #86efac; color: #065f46; border-radius: 14px; padding: 14px 18px; font-size: 15.5px; font-weight: 700; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; }
.cs-alert-err { background: #fee2e2; border: 1px solid #fca5a5; color: #b91c1c; border-radius: 14px; padding: 14px 18px; font-size: 15.5px; font-weight: 700; margin-bottom: 20px; }

/* Card */
.cs-card { max-width: 760px; background: var(--cs-card); border-radius: 22px; border: 1px solid var(--cs-border); box-shadow: 0 4px 24px rgba(0,0,0,0.03); overflow: hidden; }
.cs-card-hd { padding: 20px 26px; border-bottom: 1px solid var(--cs-border); font-size: 18px; font-weight: 900; color: var(--cs-text); display: flex; align-items: center; gap: 10px; margin: 0; }
.cs-card-hd i { font-size: 22px; color: var(--cs-accent); }
.cs-card-bd { padding: 26px; }

/* Sections */
.cs-sec-title { font-size: 13.5px; font-weight: 800; color: var(--cs-accent); text-transform: uppercase; letter-spacing: 0.8px; margin: 24px 0 14px; padding-top: 20px; border-top: 1px solid var(--cs-border); display: flex; align-items: center; gap: 8px; }
.cs-sec-title:first-child { margin-top: 0; padding-top: 0; border-top: none; }

.cs-form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
@media(max-width: 640px) { .cs-form-row { grid-template-columns: 1fr; } }

.cs-form-group { margin-bottom: 16px; }
.cs-form-group label { display: block; font-size: 13px; font-weight: 800; color: var(--cs-text-sec); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 6px; }
.cs-form-group input { width: 100%; max-width: 240px; padding: 10px 14px; border: 1.5px solid var(--cs-border); border-radius: 12px; font-size: 15.5px; font-family: inherit; outline: none; background: var(--cs-card-2); color: var(--cs-text); transition: 0.2s; box-sizing: border-box; }
.cs-form-group input:focus { border-color: var(--cs-accent); background: var(--cs-card); box-shadow: 0 0 0 3px rgba(14, 165, 233,0.1); }
.cs-form-group .hint { font-size: 14px; color: var(--cs-text-sec); margin-top: 6px; line-height: 1.5; font-weight: 500; }

/* Toggles */
.cs-toggle-list { display: flex; flex-direction: column; gap: 4px; }
.cs-toggle-row { display: flex; align-items: center; justify-content: space-between; gap: 20px; padding: 14px 16px; border-radius: 14px; transition: background 0.15s; border: 1px solid transparent; }
.cs-toggle-row:hover { background: var(--cs-card-2); border-color: var(--cs-border); }
.cs-toggle-text { min-width: 0; }
.cs-toggle-label { font-size: 15.5px; font-weight: 800; color: var(--cs-text); }
.cs-toggle-sub { font-size: 14px; color: var(--cs-text-sec); margin-top: 3px; line-height: 1.4; font-weight: 500; }

.cs-toggle-switch { position: relative; width: 44px; height: 24px; flex-shrink: 0; }
.cs-toggle-switch input { opacity: 0; width: 0; height: 0; }
.cs-slider { position: absolute; inset: 0; background: var(--cs-border); border-radius: 24px; cursor: pointer; transition: 0.3s; }
.cs-slider::before { content: ''; position: absolute; height: 18px; width: 18px; left: 3px; bottom: 3px; background: #fff; border-radius: 50%; transition: 0.3s; box-shadow: 0 2px 4px rgba(0,0,0,0.15); }
input:checked + .cs-slider { background: var(--cs-accent); }
input:checked + .cs-slider::before { transform: translateX(20px); }

/* Submit Button */
.cs-btn-pri { padding: 12px 28px; border: none; border-radius: 12px; background: var(--accent-grad); color: #fff; font-size: 15.5px; font-weight: 800; cursor: pointer; transition: 0.2s; font-family: inherit; box-shadow: 0 4px 14px rgba(17,17,17,0.25); display: inline-flex; align-items: center; gap: 8px; }
.cs-btn-pri:hover { transform: translateY(-1px); box-shadow: 0 6px 18px rgba(17,17,17,0.35); }

@media(max-width: 640px) { .cs-wrap { padding: 16px 14px 60px; } .cs-card-bd { padding: 18px; } .cs-toggle-row { padding: 12px 10px; } }
</style>

<div class="cs-wrap">
    <div class="cs-header">
        <h1><i class="ri-settings-3-line"></i> Communication Settings<?= help_button('admin.communication_settings') ?></h1>
        <p>Control messaging permissions, time windows, and attachment limits for your school.</p>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
    <div class="cs-alert-ok"><i class="ri-checkbox-circle-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
    <div class="cs-alert-err">
        <?php foreach ($errors as $e): ?><div>• <?= esc($e) ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="cs-card">
        <h2 class="cs-card-hd"><i class="ri-message-3-line"></i> Messaging Configuration</h2>
        <form method="post" action="<?= base_url('admin/communication-settings/update') ?>">
          <div class="cs-card-bd">
            <?= csrf_field() ?>

            <!-- Time Windows -->
            <div class="cs-sec-title"><i class="ri-time-line"></i> Time Windows</div>
            <div class="cs-form-row">
                <div class="cs-form-group">
                    <label>Edit Window (minutes)</label>
                    <input type="number" name="edit_window_minutes" min="1" max="1440"
                           value="<?= (int)($settings['edit_window_minutes'] ?? 60) ?>" required>
                    <div class="hint">How long users can edit their messages after sending.</div>
                </div>
                <div class="cs-form-group">
                    <label>Delete for All (minutes)</label>
                    <input type="number" name="delete_window_minutes" min="1" max="10080"
                           value="<?= (int)($settings['delete_window_minutes'] ?? 1440) ?>" required>
                    <div class="hint">How long users can delete messages for everyone.</div>
                </div>
            </div>

            <!-- Attachment Limit -->
            <div class="cs-sec-title"><i class="ri-attachment-line"></i> Attachments</div>
            <div class="cs-form-group">
                <label>Max Attachment Size (MB)</label>
                <input type="number" name="max_attachment_mb" min="1" max="200"
                       value="<?= (int)($settings['max_attachment_mb'] ?? 20) ?>" required style="max-width:180px;">
                <div class="hint">Max size per file attachment. Supported types: images, PDF, Word, Excel, audio, video.</div>
            </div>

            <!-- Permissions -->
            <div class="cs-sec-title"><i class="ri-shield-keyhole-line"></i> Messaging Permissions</div>
            <div class="cs-toggle-list">
                <?php
                $toggles = [
                    'allow_student_to_teacher' => ['Students can message Teachers',      'Allow students to start conversations with their teachers.'],
                    'allow_student_to_admin'   => ['Students can message School Admin',  'Allow students to message school admin and staff.'],
                    'allow_student_to_student' => ['Student-to-Student Messaging',       'Allow students to message each other directly.'],
                    'allow_parent_messaging'   => ['Parent Messaging',                   'Allow parents to message teachers and school admin.'],
                    'allow_teacher_broadcast'  => ['Teachers can send Broadcasts',       'Allow teachers to send broadcast messages to their class students.'],
                ];
                foreach ($toggles as $key => [$label, $sub]):
                    $checked = !empty($settings[$key]);
                ?>
                <div class="cs-toggle-row">
                    <div class="cs-toggle-text">
                        <div class="cs-toggle-label"><?= esc($label) ?></div>
                        <div class="cs-toggle-sub"><?= esc($sub) ?></div>
                    </div>
                    <label class="cs-toggle-switch">
                        <input type="checkbox" name="<?= $key ?>" value="1" <?= $checked ? 'checked' : '' ?>>
                        <span class="cs-slider"></span>
                    </label>
                </div>
                <?php endforeach; ?>
            </div>

            <div style="margin-top:28px;padding-top:20px;border-top:1px solid var(--cs-border);display:flex;justify-content:flex-end;">
                <button type="submit" class="cs-btn-pri"><i class="ri-save-line"></i> Save Settings</button>
            </div>
          </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
