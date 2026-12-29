<?php
/**
 * V5.9.626 — Messages, email-style (view only; same routes, fields and endpoints). V5.9.629 — chat layout with 3D figures.
 * One view for four portals: admin | teacher | student | parent.
 *   folders | conversations | chat | profile; nothing open → a welcome panel instead of the chat.
 * Messages are rendered by ONE JS template (msgHtml) from a JSON payload, for the
 * first load, polling, sending and "earlier messages" alike.
 */
$portal     = $portal ?? 'admin';
$portalBase = ['teacher' => 'teacher/messages', 'student' => 'student/messages', 'parent' => 'parent/messages'][$portal] ?? 'admin/messages';
$layout     = $portal === 'parent' ? 'layouts/parent' : 'layouts/admin';

$tabs     = [
    'inbox'    => ['Inbox',    'ri-inbox-line',         'No messages yet',        'New conversations will show up here.'],
    'sent'     => ['Sent',     'ri-send-plane-line',    'Nothing sent yet',       'Conversations you have written in will show up here.'],
    'starred'  => ['Starred',  'ri-star-line',          'No starred messages',    'Star one of your messages to find it quickly here.'],
    'archived' => ['Archived', 'ri-inbox-archive-line', 'No archived conversations', 'Archive a conversation to tidy it away here.'],
];
$tab      = isset($tabs[$tab ?? '']) ? $tab : 'inbox';
$conv     = $conv ?? null;
$convId   = (int) ($activeConvId ?? 0);
$messages = $messages ?? [];
$isAdmin  = $portal === 'admin';
$canWipe  = $isAdmin && in_array($role ?? '', ['school_admin', 'affiliate_admin'], true);   // V5.9.632 — delete whole conversations
$disabled = ! empty($disabled);
$myId     = (int) ($myParticipantId ?? 0);
$myType   = (string) ($myParticipantType ?? 'user');
$listUrl  = base_url($portalBase . '?tab=' . $tab);

$maxUpload = \App\Libraries\CommunicationService::uploadLimits()['file'];   // bytes, 0 = no server limit

// A face = the person's uploaded photo, or a 3D figure for their role.
$figBase = base_url('assets/images/messages/');
$figOf   = static fn (string $role): string => ['student' => 'student', 'teacher' => 'teacher', 'asst_teacher' => 'teacher', 'parent' => 'person', 'group' => 'group', '' => 'person'][$role] ?? 'office_worker';
$photo   = static function (?string $raw): string {
    $raw = trim((string) $raw);
    if (preg_match('#^https?://#i', $raw)) { return $raw; }
    return $raw !== '' && strlen($raw) < 300 && is_file(FCPATH . ltrim($raw, '/')) ? base_url(ltrim($raw, '/')) : '';   // old rows hold cut-off image data
};
// Same hash as aviTone() in the script below, so a person keeps one colour everywhere.
$tone = static function (string $name): int {
    $h = 0;
    foreach (mb_str_split($name ?: '?') as $ch) { $h = ($h * 31 + mb_ord($ch)) & 0x7fffffff; }
    return $h % 5;
};
$face = static function (string $name, string $role, string $pic, string $size = '') use ($tone, $figBase, $figOf): string {
    $fig = $figBase . $figOf($role) . '.png';
    return '<span class="ml-avi ' . $size . ' ml-t' . $tone($name) . '" aria-hidden="true">' . ($pic !== ''
        ? '<img src="' . esc($pic, 'attr') . '" data-fig="' . $fig . '" onerror="this.onerror=null;this.className=\'fig\';this.src=this.dataset.fig" alt="">'
        : '<img class="fig" src="' . $fig . '" alt="">') . '</span>';
};
$roleName = static fn (string $r): string => ['school_admin' => 'School Admin', 'asst_teacher' => 'Asst. Teacher', 'affiliate_admin' => 'Affiliate Admin'][$r] ?? ucwords(str_replace(['_', '-'], ' ', $r));

// ── Mail list: day groups ────────────────────────────────────────────────────
$today  = date('Y-m-d');
$groups = [];
$unreadConvs = 0;
foreach ($conversations ?? [] as $c) {
    $raw = $c['last_message_time'] ?? $c['created_at'] ?? null;
    $day = $raw ? substr((string) $raw, 0, 10) : '';
    if ($day >= $today)                                          { $g = 'Today';     $when = date('g:i A', strtotime($raw)); }
    elseif ($day === date('Y-m-d', strtotime('-1 day')))         { $g = 'Yesterday'; $when = date('g:i A', strtotime($raw)); }
    elseif ($day !== '' && $day > date('Y-m-d', strtotime('-7 days'))) { $g = 'Last 7 days'; $when = date('D, M j', strtotime($raw)); }
    else { $g = 'Earlier'; $when = $raw ? date(substr($day, 0, 4) === date('Y') ? 'M j' : 'M j, Y', strtotime($raw)) : ''; }
    $unread = (int) ($c['unread_count'] ?? 0);
    if ((int) $c['id'] === $convId) { $unread = 0; }             // open right now = read
    if ($unread) { $unreadConvs++; }
    $groups[$g][] = [
        'id'      => (int) $c['id'],
        'name'    => trim((string) ($c['display_name'] ?? $c['name'] ?? ''), ' ?') ?: 'Unknown contact',
        'preview' => trim(preg_replace('/\s+/u', ' ', (string) ($c['last_message'] ?? ''))) ?: (! empty($c['last_message_time']) ? 'File attached' : ''),
        'role'    => ($c['type'] ?? '') === 'group' ? 'group' : (string) ($c['face_role'] ?? ''),
        'pic'     => $photo($c['face_pic'] ?? ''),
        'unread'  => $unread,
        'when'    => $when,
    ];
}

// ── Open conversation: title = everyone but me ───────────────────────────────
$people = [];
$title  = '';
if ($conv) {
    foreach ($conv['participants'] ?? [] as $p) {
        $people[] = [
            'name' => trim(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? '')) ?: 'Unknown',
            'role' => $roleName((string) ($p['role'] ?? '')),
            'key'  => $p['participant_type'] . '-' . $p['participant_id'],
            'rk'   => (string) ($p['role'] ?? ''),
            'pic'  => $photo($p['pic'] ?? ''),
            'mail' => $isAdmin ? (string) ($p['email'] ?? '') : '',
            'id'   => (int) $p['participant_id'],
            'read' => $p['last_read_at'] ?? null,
            'me'   => (int) $p['participant_id'] === $myId && $p['participant_type'] === $myType,
        ];
    }
    $others = array_values(array_filter($people, static fn ($p) => ! $p['me']));
    $title  = trim((string) ($conv['name'] ?? ''))
        ?: (implode(', ', array_slice(array_column($others, 'name'), 0, 3)) ?: 'Conversation');
    $isGroup   = ($conv['type'] ?? '') === 'group';
    $sub       = $isGroup ? 'Group · ' . count($people) . ' people' : ($others[0]['role'] ?? '');
    $isArch    = ! empty($conv['is_archived']);
    $other     = $others[0] ?? ['rk' => '', 'pic' => '', 'mail' => '', 'id' => 0];
    $bigFace   = $isGroup ? ['group', ''] : [$other['rk'], $other['pic']];
    $reads     = array_column($others, 'read');
    $readAt    = $reads && count(array_filter($reads)) === count($others) ? min($reads) : null;   // everyone has read up to here
    // a profile page to open: admin → student / teacher, teacher → student
    $profile   = $isGroup || ! $other['id'] ? '' : match (true) {
        $isAdmin && $other['rk'] === 'student'                                     => base_url('admin/students/view/' . $other['id']),
        $isAdmin && in_array($other['rk'], ['teacher', 'asst_teacher'], true)      => base_url('admin/teachers/view/' . $other['id']),
        $portal === 'teacher' && $other['rk'] === 'student'                        => base_url('teacher/students/' . $other['id']),
        default                                                                    => '',
    };
}

$msgJson = array_map(static fn ($m) => [
    'id' => (int) $m['id'], 'sender_id' => (int) $m['sender_id'], 'sender_type' => $m['sender_type'],
    'sender_first_name' => $m['sender_first_name'] ?? '', 'sender_last_name' => $m['sender_last_name'] ?? '',
    'sender_role' => $m['sender_role'] ?? '', 'message' => $m['message'], 'parent_message_id' => $m['parent_message_id'],
    'is_edited' => (int) $m['is_edited'], 'is_starred' => (int) $m['is_starred'], 'is_pinned' => (int) $m['is_pinned'],
    'is_deleted_all' => (int) $m['is_deleted_all'], 'created_at' => $m['created_at'],
    'attachments' => array_map(static fn ($a) => ['file_name' => $a['file_name'], 'file_path' => $a['file_path'], 'file_size' => (int) $a['file_size']], $m['attachments'] ?? []),
], $messages);
$js = static fn ($v) => json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
?>
<?= $this->extend($layout) ?>
<?= $this->section('content') ?>
<style>
/* V5.9.629 — Messages, soft "clay" chat layout: folders | conversations | chat | profile. Widths follow the
   page itself (container queries), so it adapts when the side menu opens. Figures: Microsoft Fluent Emoji (MIT). */
.cm-wrap, .cm-modal-bg {
  --ml-line: #e6edf5; --ml-card: #fff; --ml-soft: #f3f7fb; --ml-text: #0f172a; --ml-body: #475569; --ml-hover: #f1f7fd;
  --ml-sel: #dff0fe; --ml-blue: #0369a1; --ml-mine: #d3eafd; --ml-focus: 0 0 0 4px rgba(14,165,233,.17);
  --ml-grad: linear-gradient(160deg, #0a86cf 0%, #0369a1 100%);
  --ml-clay: 0 1px 0 #fff inset, 0 -2px 5px rgba(15,60,100,.05) inset, 0 10px 24px -12px rgba(15,60,100,.24), 0 1px 3px rgba(15,60,100,.07);
  --ml-pop: 0 1px 0 rgba(255,255,255,.4) inset, 0 -3px 6px rgba(3,50,90,.25) inset, 0 12px 22px -10px rgba(3,105,161,.75);
  font-family: var(--font, 'EB Garamond', Georgia, serif); color: var(--ml-text);
}
html[data-bs-theme="dark"] :is(.cm-wrap, .cm-modal-bg) {
  --ml-line: rgba(125,211,252,.15); --ml-card: #122034; --ml-soft: #0c1828; --ml-text: #f1f5f9; --ml-body: #b6c4d6; --ml-hover: rgba(56,189,248,.09);
  --ml-sel: rgba(56,189,248,.18); --ml-blue: #7dd3fc; --ml-mine: #0c4a73; --ml-clay: 0 1px 0 rgba(255,255,255,.06) inset, 0 14px 28px -14px #000;
}
.cm-wrap *, .cm-modal-bg * { box-sizing: border-box; }
.cm-wrap button, .cm-modal-bg button { font-family: inherit; }
.cm-wrap [hidden], .cm-modal-bg [hidden] { display: none !important; }
.cm-wrap :is(a, button):focus-visible, .cm-modal-bg :is(a, button):focus-visible, .ml-rnd:focus-within { outline: 2px solid #0ea5e9; outline-offset: 2px; }

/* ── frame ── */
.cm-wrap { container: ml / inline-size; height: calc(100vh - 64px); height: calc(100dvh - 64px); min-height: 396px; overflow: hidden;
  background: radial-gradient(560px 380px at 0 100%, rgba(61,177,255,.3), transparent 72%), radial-gradient(640px 420px at 100% 100%, rgba(125,211,252,.28), transparent 72%), linear-gradient(180deg, #f7fafd, #eef5fb); }
html[data-bs-theme="dark"] .cm-wrap { background: radial-gradient(560px 380px at 0 100%, rgba(2,132,199,.28), transparent 72%), #07111f; }
.ml-grid { position: relative; height: 100%; display: grid; grid-template: minmax(0, 1fr) / 179px 279px minmax(0, 1fr); gap: 12px; padding: 13px; }
.ml-grid.has-conv:has(.ml-info:not(.shut)) { grid-template-columns: 179px 279px minmax(0, 1fr) 212px; }
.ml-list, .ml-read, .ml-hello { min-width: 0; min-height: 0; display: flex; flex-direction: column; overflow: hidden; background: var(--ml-card); border-radius: 22px; box-shadow: var(--ml-clay); }

/* ── buttons ── */
.ml-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; min-height: 39px; padding: 0 17px; border-radius: 13px; border: 0; background: var(--ml-card); color: var(--ml-text);
  box-shadow: var(--ml-clay); font-size: 14.5px; font-weight: 700; cursor: pointer; white-space: nowrap; text-decoration: none; transition: transform .15s, filter .15s; }
.ml-btn:hover { background: var(--ml-hover); color: var(--ml-text); }
.ml-btn.pri { background: var(--ml-grad); color: #fff; box-shadow: var(--ml-pop); } .ml-btn.pri:hover { filter: brightness(1.08); transform: translateY(-1px); }
.ml-btn.red { color: #dc2626; } html[data-bs-theme="dark"] .ml-btn.red { color: #f87171; }
.ml-btn:disabled, .ml-rnd:disabled { opacity: .55; cursor: default; transform: none; }
.ml-ic { flex: none; width: 34px; height: 34px; display: inline-grid; place-items: center; border: 0; border-radius: 11px; background: transparent; color: var(--ml-body); font-size: 17px; cursor: pointer; text-decoration: none; }
.ml-ic:hover, .ml-ic.on { background: var(--ml-sel); color: var(--ml-blue); } .ml-ic.starred { color: #d97706; }
.ml-ic.clay { width: 37px; height: 37px; border-radius: 13px; background: var(--ml-card); color: var(--ml-blue); box-shadow: var(--ml-clay); } .ml-ic.clay:hover, .ml-ic.clay.on { background: var(--ml-sel); } .ml-ic.clay.red { color: #dc2626; } .ml-ic.clay.red:hover { background: #fee2e2; } html[data-bs-theme="dark"] .ml-ic.clay.red { color: #f87171; }
.ml-rnd { flex: none; width: 35px; height: 35px; margin: 0; display: inline-grid; place-items: center; border: 0; border-radius: 50%; background: var(--ml-grad); color: #fff; font-size: 16px; box-shadow: var(--ml-pop); cursor: pointer; transition: transform .15s, filter .15s; }
.ml-rnd:not(:disabled):hover { filter: brightness(1.1); transform: translateY(-1px); }

/* ── face: a photo, or a 3D figure on a coloured tile ── */
.cm-wrap .ml-avi, .cm-modal-bg .ml-avi { flex: none; display: block; width: 45px; height: 45px; border-radius: 14px; overflow: hidden; box-shadow: 0 -3px 6px rgba(15,60,100,.08) inset, 0 5px 12px -6px rgba(15,60,100,.35); }
.cm-wrap .ml-avi.s, .cm-modal-bg .ml-avi.s { width: 35px; height: 35px; border-radius: 12px; }
.ml-avi img { display: block; width: 100%; height: 100%; object-fit: cover; } .ml-avi img.fig { object-fit: contain; padding: 9% 7% 0; }
.ml-t0 { background: #cfe8fd; } .ml-t1 { background: #d5dcfb; } .ml-t2 { background: #c9f0f3; } .ml-t3 { background: #dfe6ee; } .ml-t4 { background: #fdeccc; }
html[data-bs-theme="dark"] :is(.ml-t0, .ml-t1, .ml-t2, .ml-t3, .ml-t4) { filter: brightness(.88); }

/* ── folders ── */
.ml-side { min-height: 0; display: flex; flex-direction: column; gap: 4px; }
.ml-side .new { min-height: 47px; margin-bottom: 12px; border-radius: 16px; font-size: 16px; } .ml-side .new i { font-size: 18px; }
.ml-side a { display: flex; align-items: center; gap: 11px; min-height: 40px; padding: 0 13px; border-radius: 13px; color: var(--ml-body); font-size: 15px; font-weight: 600; text-decoration: none; transition: background .15s; }
.ml-side a i { font-size: 18px; } .ml-side a:hover { background: rgba(255,255,255,.65); color: var(--ml-text); } html[data-bs-theme="dark"] .ml-side a:hover { background: var(--ml-hover); }
.ml-side a.on { background: var(--ml-sel); color: var(--ml-blue); font-weight: 700; box-shadow: 0 -2px 5px rgba(15,60,100,.05) inset; }
.ml-side a b, .ml-row .n { min-width: 21px; height: 21px; padding: 0 6px; display: inline-grid; place-items: center; border-radius: 99px; background: var(--ml-grad); color: #fff; font-size: 13px; font-weight: 700; box-shadow: 0 5px 10px -5px rgba(3,105,161,.8); } .ml-side a b { margin-left: auto; }
.ml-art { position: relative; flex: 1; min-height: 0; pointer-events: none; } .ml-art img { position: absolute; bottom: 0; }
.ml-art::before { content: ''; position: absolute; left: 3px; right: 3px; bottom: 0; height: 25px; border-radius: 50%; background: rgba(3,105,161,.18); filter: blur(9px); }
.ml-art .a { left: 22px; bottom: 7px; width: 136px; } .ml-art .b { left: -5px; bottom: 5px; width: 62px; } .ml-art .c { right: -2px; bottom: 3px; width: 42px; }
@media (max-height: 700px) { .ml-art { display: none; } }

/* ── conversation list ── */
.ml-top { flex: none; display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 17px 17px 10px; }
.ml-top h1 { margin: 0; font-size: 21.5px; font-weight: 700; letter-spacing: -.3px; line-height: 1.1; color: var(--ml-text); }
.ml-top button { margin-left: auto; min-height: 29px; padding: 0 12px; border: 0; border-radius: 99px; background: var(--ml-soft); color: var(--ml-body); font-size: 13.5px; font-weight: 600; cursor: pointer; } .ml-top button.on { background: var(--ml-sel); color: var(--ml-blue); }
.ml-search { flex: 1 0 100%; margin: 0; display: flex; align-items: center; gap: 8px; height: 39px; padding: 0 13px; border-radius: 13px; background: var(--ml-soft); box-shadow: 0 2px 5px rgba(15,60,100,.07) inset; }
.ml-search:focus-within { box-shadow: var(--ml-focus); background: var(--ml-card); } .ml-search i { font-size: 16.5px; color: var(--ml-body); }
.ml-search input { flex: 1; min-width: 0; height: 100%; border: 0 !important; outline: 0 !important; background: transparent !important; box-shadow: none !important; padding: 0; color: var(--ml-text); font-family: inherit; font-size: 14.5px; font-weight: 500; }
.ml-rows { flex: 1; overflow-y: auto; overscroll-behavior: contain; padding: 0 8px 12px; }
.ml-day { padding: 8px 9px 5px; font-size: 13px; font-weight: 700; color: var(--ml-body); }
.ml-row { display: grid; grid-template: "a n w" auto "a p c" auto / 45px minmax(0, 1fr) auto; align-items: center; gap: 1px 10px; padding: 8px 9px; margin-bottom: 3px; border-radius: 16px; color: var(--ml-body); text-decoration: none; transition: background .15s; }
.ml-row:hover { background: var(--ml-hover); color: var(--ml-body); }
.ml-row .ml-avi { grid-area: a; } .ml-row .nm { grid-area: n; align-self: end; } .ml-row .pv { grid-area: p; align-self: start; font-size: 14px; } .ml-row .wh { grid-area: w; font-size: 13px; white-space: nowrap; text-align: right; } .ml-row .n { grid-area: c; justify-self: end; }
.ml-row .nm, .ml-row .pv { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; } .ml-row .nm { font-size: 15px; font-weight: 700; color: var(--ml-text); }
.ml-row:not(.un) .pv { grid-column: 2 / 4; } .ml-row.un .pv { color: var(--ml-text); font-weight: 600; } .ml-row.un .wh { color: var(--ml-blue); font-weight: 700; }
.ml-row.sel, .ml-row.sel:hover { background: var(--ml-sel); box-shadow: 0 -2px 5px rgba(15,60,100,.05) inset; }

/* ── empty + welcome ── */
.ml-empty, .ml-hello { align-items: center; justify-content: center; text-align: center; } .ml-empty { flex: 1; display: flex; flex-direction: column; padding: 29px 18px; }
.ml-empty img { width: 87px; margin-bottom: 12px; } .ml-empty h2, .ml-hello h2 { margin: 0 0 4px; font-size: 19px; font-weight: 700; color: var(--ml-text); } .ml-empty p, .ml-hello p { margin: 0; font-size: 14.5px; color: var(--ml-body); }
.ml-hello { padding: 25px; background: radial-gradient(420px 300px at 50% 36%, rgba(61,177,255,.17), transparent 72%), var(--ml-card); } .ml-hello h2 { font-size: 25px; letter-spacing: -.4px; } .ml-hello p { margin-bottom: 18px; font-size: 15.5px; }
.ml-hello .sc { position: relative; width: 241px; height: 189px; margin-bottom: 17px; } .ml-hello .sc img { position: absolute; } .ml-hello .sc .a { width: 163px; left: 38px; bottom: 0; } .ml-hello .sc .b { width: 72px; right: -5px; top: 0; } .ml-hello .sc .c { width: 62px; left: -8px; bottom: 3px; }
.ml-note { margin: 0 13px 10px; padding: 10px 13px; border-radius: 13px; font-size: 14px; font-weight: 600; background: #fef3c7; color: #78350f; } .ml-note.err { background: #fee2e2; color: #991b1b; } .ml-read .ml-note { margin: 11px 15px 0; }

/* ── chat ── */
.ml-hd { flex: none; display: flex; align-items: center; gap: 7px; padding: 11px 13px; border-bottom: 1px solid var(--ml-line); }
.ml-hd .tt { flex: 1; min-width: 0; margin-left: 3px; } .ml-hd h2 { margin: 0; font-size: 18px; font-weight: 700; letter-spacing: -.3px; line-height: 1.2; color: var(--ml-text); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.ml-hd small { display: block; font-size: 13px; color: var(--ml-body); } .ml-hd .back { display: none; margin: 0 -3px 0 -6px; }
.ml-msgs { flex: 1; overflow-y: auto; overscroll-behavior: contain; padding: 13px 15px 7px; display: flex; flex-direction: column; background: var(--ml-soft); }
.ml-msgs::before { content: ''; margin-top: auto; }
.ml-more { flex: none; align-self: center; margin: 0 0 11px; }
.ml-dayc { flex: none; align-self: center; margin: 4px 0 11px; padding: 4px 13px; border-radius: 11px; background: var(--ml-card); box-shadow: var(--ml-clay); font-size: 13px; font-weight: 600; color: var(--ml-body); }
.ml-msg { flex: none; display: grid; grid-template-columns: 31px minmax(0, auto) auto; justify-content: start; align-items: start; column-gap: 9px; max-width: min(92%, 590px); margin-bottom: 11px; }
.ml-msg .mb { position: relative; min-width: 71px; padding: 9px 12px 7px; border-radius: 14px; background: var(--ml-card); box-shadow: var(--ml-clay); font-size: 14.5px; line-height: 1.5; color: var(--ml-text); overflow-wrap: anywhere; }
.ml-msg .mb::before { content: ''; position: absolute; top: 11px; left: -4px; width: 11px; height: 11px; border-radius: 3px; background: inherit; transform: rotate(45deg); }
.ml-msg .who { display: block; margin-bottom: 2px; font-size: 13px; font-weight: 700; color: var(--ml-blue); }
.ml-msg .tx { position: relative; white-space: pre-wrap; } .ml-msg .tx:empty { display: none; } .ml-msg .gone { font-style: italic; }
.ml-msg time { display: flex; align-items: center; justify-content: flex-end; gap: 4px; margin-top: 3px; font-size: 13px; line-height: 1.3; color: var(--ml-body); white-space: nowrap; } .ml-msg time i { font-size: 14px; } .ml-msg time .sx { font-size: 13px; color: #b45309; } .ml-msg time .seen { color: #0284c7; } html[data-bs-theme="dark"] .ml-msg time :is(.seen, .sx) { color: #7dd3fc; }
.ml-msg .act { display: flex; align-self: center; margin-left: -3px; opacity: 0; transition: opacity .15s; } .ml-msg .act .ml-ic { width: 26px; height: 26px; font-size: 14px; border-radius: 8px; }
.ml-msg:hover .act, .ml-msg:focus-within .act { opacity: 1; }
.ml-msg.mine { align-self: flex-end; grid-template-columns: auto minmax(0, auto) 31px; justify-content: end; } .ml-msg.mine .ml-avi { order: 3; } .ml-msg.mine .mb { order: 2; background: var(--ml-mine); } .ml-msg.mine .act { order: 1; margin: 0 -3px 0 0; } .ml-msg.mine .mb::before { left: auto; right: -4px; }
.ml-msg.flash .mb { box-shadow: 0 0 0 4px rgba(14,165,233,.4); }
@media (hover: none) { .ml-msg .act { opacity: 1; } .ml-msg .act :is([data-do=reply], [data-do=star]) { display: none; } }
@media (hover: hover) { .ml-menu .touch { display: none !important; } }
.ml-quote { position: relative; display: block; width: 100%; margin: 2px 0 6px; padding: 6px 10px; border: 0; border-left: 3px solid #38bdf8; border-radius: 8px; background: var(--ml-soft); color: var(--ml-body); font-size: 13px; line-height: 1.4; text-align: left; cursor: pointer; } .mine .ml-quote { background: rgba(255,255,255,.55); } html[data-bs-theme="dark"] .mine .ml-quote { background: rgba(0,0,0,.2); }
.ml-quote b { display: block; color: var(--ml-text); }
.ml-files { position: relative; display: flex; flex-wrap: wrap; gap: 7px; margin: 4px 0 3px; }
.ml-file { display: inline-flex; align-items: center; gap: 8px; max-width: 219px; padding: 6px 11px 6px 7px; border-radius: 11px; background: var(--ml-soft); color: var(--ml-text); font-size: 13px; font-weight: 600; line-height: 1.25; text-decoration: none; } .mine .ml-file { background: rgba(255,255,255,.6); } html[data-bs-theme="dark"] .mine .ml-file { background: rgba(0,0,0,.2); }
.ml-file:hover { background: var(--ml-hover); color: var(--ml-text); } .ml-file > i { width: 28px; height: 28px; flex: none; display: grid; place-items: center; border-radius: 9px; background: var(--ml-grad); color: #fff; font-size: 15.5px; }
.ml-file span { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; } .ml-file small { display: block; font-size: 13px; font-weight: 500; color: var(--ml-body); }
.ml-img { color: inherit; } .ml-img img { display: block; max-width: 227px; width: 100%; max-height: 174px; border-radius: 11px; object-fit: cover; }

/* ── menus ── */
.ml-menu { position: fixed; z-index: 1200; min-width: 158px; padding: 6px; border-radius: 15px; background: var(--bg-card, #fff); box-shadow: 0 20px 48px -12px rgba(15,23,42,.36), 0 0 0 1px rgba(15,60,100,.07); font-family: var(--font, serif); }
.ml-menu button { display: flex; align-items: center; gap: 9px; width: 100%; min-height: 36px; padding: 0 11px; border: 0; border-radius: 10px; background: transparent; color: var(--text-primary, #111); font-family: inherit; font-size: 14.5px; font-weight: 600; text-align: left; cursor: pointer; }
.ml-menu button:hover { background: var(--bg-hover, #f0f7fd); } .ml-menu i { font-size: 16.5px; } .ml-menu .red { color: #dc2626; } html[data-bs-theme="dark"] .ml-menu .red { color: #f87171; }

/* ── reply bar ── */
.ml-reply { flex: none; position: relative; padding: 9px 11px 11px; border-top: 1px solid var(--ml-line); }
.ml-reply .to { display: flex; align-items: center; gap: 7px; margin-bottom: 7px; padding: 5px 5px 5px 11px; border-radius: 11px; background: var(--ml-sel); font-size: 13px; color: var(--ml-body); min-width: 0; } .ml-reply .to:has(#replyX[hidden]) { display: none; }
.ml-reply .to span { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; } .ml-reply .to b { color: var(--ml-text); } .ml-reply .to button { width: 21px; height: 21px; font-size: 14px; }
.ml-bar { display: flex; align-items: flex-end; gap: 8px; }
.ml-type { flex: 1; min-width: 0; display: flex; align-items: flex-end; padding: 3px 4px 3px 0; border-radius: 18px; background: var(--ml-soft); box-shadow: 0 2px 6px rgba(15,60,100,.09) inset; } .ml-type:focus-within { box-shadow: var(--ml-focus); background: var(--ml-card); }
.ml-type textarea { flex: 1; min-width: 0; display: block; height: 30px; min-height: 30px !important; max-height: 128px; margin: 0; border: 0 !important; outline: 0 !important; box-shadow: none !important; resize: none; background: transparent !important; color: var(--ml-text); font-family: inherit; font-size: 13.5px; line-height: 1.45; padding: 5px 6px 5px 15px !important; }
.ml-attached { display: flex; align-items: center; gap: 7px; margin: 0 0 7px; padding: 5px 5px 5px 11px; width: fit-content; max-width: 100%; border-radius: 11px; background: var(--ml-sel); color: var(--ml-text); font-size: 13px; font-weight: 600; } .ml-attached span { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; } .ml-attached button { width: 21px; height: 21px; font-size: 14px; }
.ml-emoji { position: absolute; right: 62px; bottom: 64px; z-index: 40; display: grid; grid-template-columns: repeat(8, 1fr); gap: 2px; width: 284px; max-width: calc(100% - 32px); max-height: 194px; overflow-y: auto; padding: 8px; border-radius: 17px; background: var(--ml-card); box-shadow: 0 20px 48px -12px rgba(15,23,42,.36), 0 0 0 1px var(--ml-line); }
.ml-emoji button { border: 0; background: none; padding: 4px 0; border-radius: 8px; font-size: 19px; line-height: 1.1; cursor: pointer; } .ml-emoji button:hover { background: var(--ml-hover); }

/* ── profile column ── */
.ml-info { min-height: 0; overflow-y: auto; scrollbar-width: none; display: flex; flex-direction: column; gap: 10px; } .ml-info.shut { display: none; } .ml-info::-webkit-scrollbar { display: none; }
.ml-c { flex: none; position: relative; padding: 11px 13px; border-radius: 18px; background: var(--ml-card); box-shadow: var(--ml-clay); } .ml-c h4 { margin: 0 0 7px; font-size: 13.5px; font-weight: 700; color: var(--ml-text); }
.ml-c.prof { padding: 16px 13px 13px; text-align: center; background: radial-gradient(230px 170px at 50% 20%, rgba(61,177,255,.24), transparent 74%), var(--ml-card); }
.ml-info .prof .ml-avi { width: 109px; height: 109px; margin: 0 auto 10px; border-radius: 31px; } .prof .ml-avi:has(.fig) { background: none; box-shadow: none; } .prof h3 { margin: 0; font-size: 17px; font-weight: 700; line-height: 1.2; color: var(--ml-text); } .prof p { margin: 2px 0 0; font-size: 13px; color: var(--ml-body); }
.prof .bt { display: flex; justify-content: center; gap: 15px; margin-top: 11px; } .prof .bt > * { border: 0; background: none; padding: 0; display: grid; justify-items: center; gap: 4px; color: var(--ml-body); font-size: 13px; font-weight: 600; text-decoration: none; cursor: pointer; }
.prof .bt i { width: 35px; height: 35px; display: grid; place-items: center; border-radius: 50%; background: var(--ml-card); color: var(--ml-blue); font-size: 16px; box-shadow: var(--ml-clay); } .prof .bt > *:hover i { background: var(--ml-sel); } .prof .bt .red i { color: #dc2626; } .prof .bt .red:hover i { background: #fee2e2; } html[data-bs-theme="dark"] .prof .bt .red i { color: #f87171; }
.prof .x { display: none; position: absolute; right: 7px; top: 7px; }
.ml-kv { font-size: 13px; line-height: 1.45; color: var(--ml-body); overflow-wrap: anywhere; } .ml-kv + .ml-kv { margin-top: 4px; }
.ml-p { display: flex; align-items: center; gap: 8px; padding: 4px 0; font-size: 13px; font-weight: 600; line-height: 1.2; } .ml-p small { display: block; font-size: 13px; font-weight: 500; color: var(--ml-body); }
.ml-med { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 7px; } .ml-med a, .ml-med button { position: relative; aspect-ratio: 1; display: grid; place-items: center; border: 0; border-radius: 11px; overflow: hidden; background: var(--ml-sel); color: var(--ml-blue); font-size: 13px; font-weight: 700; text-decoration: none; cursor: pointer; } .ml-med img { width: 100%; height: 100%; object-fit: cover; } .ml-med a.doc { background: var(--ml-grad); color: #fff; }
.ml-c .hd { display: flex; align-items: baseline; justify-content: space-between; } .ml-c .hd button { border: 0; background: none; padding: 0; color: var(--ml-blue); font-size: 13px; font-weight: 600; cursor: pointer; }
.ml-c .ml-file { display: flex; max-width: none; margin-bottom: 6px; } .ml-c .none { font-size: 13px; color: var(--ml-body); }

/* ── dialogs ── */
.cm-modal-bg { display: none; position: fixed; inset: 0; z-index: 1300; align-items: center; justify-content: center; padding: 20px; background: rgba(8,28,48,.46); -webkit-backdrop-filter: blur(6px); backdrop-filter: blur(6px); } .cm-modal-bg.open { display: flex; }
.cm-modal { border-radius: 24px; background: var(--ml-card); box-shadow: 0 40px 90px -24px rgba(4,24,44,.6); }
.dlg .cm-modal { width: 413px; max-width: 100%; padding: 22px; } .dlg h3 { margin: 0 0 7px; font-size: 20px; font-weight: 700; color: var(--ml-text); } .dlg p { margin: 0 0 17px; font-size: 14.5px; color: var(--ml-body); }
.dlg textarea { width: 100%; min-height: 118px; margin: 7px 0 13px; padding: 11px 13px; border: 0; border-radius: 15px; background: var(--ml-soft); box-shadow: 0 2px 6px rgba(15,60,100,.09) inset; color: var(--ml-text); font-family: inherit; font-size: 15px; line-height: 1.5; outline: 0; } .dlg textarea:focus { box-shadow: var(--ml-focus); }
.dlg .bt { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; }
#composeModal .cm-modal { width: 550px; max-width: 100%; max-height: calc(100dvh - 48px); display: flex; flex-direction: column; overflow: hidden; animation: mlPop .22s cubic-bezier(.2,.9,.3,1.1); } @keyframes mlPop { from { opacity: 0; transform: translateY(14px) scale(.98); } }
.ml-ch { flex: none; display: flex; align-items: center; gap: 11px; padding: 17px 17px 13px 20px; background: radial-gradient(380px 84px at 100% 0, rgba(61,177,255,.3), transparent 72%), linear-gradient(180deg, var(--ml-sel), transparent); } .ml-ch img { width: 45px; height: 45px; } .ml-ch h3 { flex: 1; margin: 0; font-size: 22.5px; font-weight: 700; letter-spacing: -.4px; color: var(--ml-text); }
#composeForm { flex: 1; min-height: 0; display: flex; flex-direction: column; margin: 0; } .ml-cb { flex: 1; min-height: 0; overflow-y: auto; padding: 3px 20px 5px; display: flex; flex-direction: column; gap: 13px; }
.ml-seg { display: grid; grid-template-columns: 1fr 1fr; gap: 4px; padding: 4px; border-radius: 16px; background: var(--ml-soft); box-shadow: 0 2px 6px rgba(15,60,100,.08) inset; } .ml-seg button { display: flex; align-items: center; justify-content: center; gap: 8px; min-height: 37px; border: 0; border-radius: 13px; background: transparent; color: var(--ml-body); font-size: 14.5px; font-weight: 600; cursor: pointer; } .ml-seg i { font-size: 17px; } .ml-seg .on { background: var(--ml-card); color: var(--ml-blue); font-weight: 700; box-shadow: var(--ml-clay); } html[data-bs-theme="dark"] .ml-seg .on { background: var(--ml-sel); }
.cmp-g { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; } .cmp-g .cmp-scope { grid-column: 1 / -1; }
.ml-f { position: relative; min-width: 0; } .ml-f > label { display: block; margin: 0 0 5px 3px; font-size: 14px; font-weight: 700; color: var(--ml-text); }
.ml-in, .ml-f select, .ml-write { width: 100%; border: 0; border-radius: 15px; background: var(--ml-soft); box-shadow: 0 2px 6px rgba(15,60,100,.09) inset; color: var(--ml-text); font-family: inherit; font-size: 15px; outline: 0; } .ml-in:focus-within, .ml-f select:focus, .ml-write:focus { box-shadow: var(--ml-focus), 0 0 0 1px #38bdf8; background: var(--ml-card); }
.ml-in, .ml-f select { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; min-height: 44px; padding: 6px 14px; } .ml-in > i { font-size: 17px; color: var(--ml-blue); }
.ml-in input { flex: 1; min-width: 109px; height: 30px; border: 0 !important; outline: 0 !important; box-shadow: none !important; background: transparent !important; color: var(--ml-text); font-family: inherit; font-size: 15px; font-weight: 500; padding: 0; } .ml-f select option { background: var(--ml-card); color: var(--ml-text); }
.ml-write { display: block; min-height: 155px; resize: vertical; padding: 12px 15px; line-height: 1.5; }
.ml-chip { display: inline-flex; align-items: center; gap: 7px; max-width: 100%; padding: 3px 4px 3px 12px; border-radius: 99px; background: var(--ml-sel); color: var(--ml-text); font-size: 14px; font-weight: 700; } .ml-chip small { font-weight: 500; color: var(--ml-body); font-size: 13px; } .ml-chip button { width: 24px; height: 24px; font-size: 14.5px; border-radius: 50%; }
.ml-people { position: absolute; z-index: 5; left: 0; right: 0; top: calc(100% + 6px); max-height: 191px; overflow-y: auto; padding: 6px; border-radius: 17px; background: var(--ml-card); box-shadow: 0 26px 54px -18px rgba(4,24,44,.5), 0 0 0 1px var(--ml-line); }
.ml-people button { display: flex; align-items: center; gap: 11px; width: 100%; padding: 5px 10px 5px 7px; border: 0; border-radius: 13px; background: transparent; color: var(--ml-text); font-size: 15px; font-weight: 600; text-align: left; cursor: pointer; } .ml-people button:hover, .ml-people button:focus { background: var(--ml-hover); } .ml-people .pn { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; } .ml-people small { flex: none; padding: 3px 10px; border-radius: 99px; background: var(--ml-soft); font-size: 13px; font-weight: 600; color: var(--ml-body); } .ml-people p { margin: 0; padding: 11px 12px; font-size: 14.5px; color: var(--ml-body); }
.ml-cb .ml-attached { margin: -3px 0 0; } .ml-ferr { padding: 9px 13px; border-radius: 13px; background: #fee2e2; font-size: 14px; font-weight: 600; color: #991b1b; }
.ml-cf { flex: none; display: flex; align-items: center; gap: 9px; padding: 12px 20px 18px; } .ml-cf .at { margin: 0 auto 0 0; } .ml-cf .at i { font-size: 17px; color: var(--ml-blue); }

/* ── narrower pages ── */
@container ml (max-width: 1060px) {
  .ml-grid, .ml-grid.has-conv:has(.ml-info:not(.shut)) { grid-template-columns: 163px 258px minmax(0, 1fr); }
  .ml-info { display: none; position: absolute; z-index: 30; top: 13px; right: 13px; bottom: 87px; width: 249px; padding: 10px; border-radius: 22px; background: var(--ml-soft); box-shadow: 0 24px 60px -16px rgba(4,24,44,.5); } .ml-info.open { display: flex; } .prof .x { display: inline-grid; }
}
@container ml (max-width: 830px) {
  .ml-grid, .ml-grid.has-conv:has(.ml-info:not(.shut)) { grid-template-columns: 49px 241px minmax(0, 1fr); }
  .ml-side .new, .ml-side a { padding: 0; justify-content: center; position: relative; } .ml-side span, .ml-art { display: none; } .ml-side a b { position: absolute; right: 2px; top: 0; min-width: 17px; height: 17px; padding: 0 4px; font-size: 13px; }
}
@container ml (max-width: 740px) {
  .ml-grid, .ml-grid.has-conv:has(.ml-info:not(.shut)) { grid-template: auto minmax(0, 1fr) / minmax(0, 1fr); gap: 8px; padding: 10px; } .ml-grid.has-conv { grid-template-rows: minmax(0, 1fr) !important; padding: 0 !important; }
  .has-conv :is(.ml-side, .ml-list), .ml-side + .ml-list, .ml-hello { min-width: 0; } .has-conv .ml-side, .has-conv .ml-list, .ml-hello { display: none; } .has-conv .ml-read { border-radius: 0; box-shadow: none; }
  .ml-side { flex-direction: row; flex-wrap: wrap; gap: 5px; } .ml-side .new { flex: 1 0 100%; min-height: 44px; margin: 0; } .ml-side .new span, .ml-side a.on span { display: inline; } .ml-side a { flex: 1 1 0; min-height: 37px; } .ml-side a.on { flex: 1 0 auto; padding: 0 12px; gap: 8px; } .ml-side a:not(.on) { background: var(--ml-card); box-shadow: var(--ml-clay); } .ml-side a b { position: static; margin: 0; }
  .ml-hd { padding: 8px 10px; gap: 7px; } .ml-hd .back { display: inline-grid; } .ml-hd .close { display: none; } .ml-hd h2 { font-size: 17px; } .ml-hd .ml-avi { width: 37px; height: 37px; }
  .ml-msgs { padding: 12px 10px 5px; } .ml-msg { max-width: 100%; column-gap: 8px; grid-template-columns: 30px minmax(0, auto) auto; } .ml-msg.mine { grid-template-columns: auto minmax(0, auto); } .ml-msg.mine .ml-avi { display: none; } .cm-wrap .ml-msg .ml-avi { width: 30px; height: 30px; border-radius: 10px; }
  .ml-reply { padding: 8px 8px 10px; } .ml-bar { gap: 7px; } .ml-info { inset: 0; width: auto; bottom: 0; border-radius: 0; } .ml-emoji { right: 8px; }
}
@media (max-width: 600px) {
  body .page-container.page-container.page-container > .cm-wrap.cm-wrap, .cm-wrap.cm-wrap { padding: 0 !important; min-height: 0; } .cm-wrap.cm-wrap { height: calc(100dvh - 64px); } body.has-m-tabbar .cm-wrap.cm-wrap { height: calc(100dvh - 64px - 78px); }
  .ml-ch { padding: 13px 10px 10px 15px; } .ml-ch h3 { font-size: 20px; } .ml-cb { padding: 3px 15px 5px; } .ml-cf { padding: 10px 15px 15px; } .ml-cf [data-do] { display: none; } .ml-cf .pri { flex: 1; } .ml-cf .at { margin: 0; }
  .cmp-g { grid-template-columns: 1fr; } .ml-write { width: 100% !important; max-width: none !important; min-height: 25dvh; } .dlg .cm-modal { padding: 18px 15px; } .dlg .bt .ml-btn { flex: 1 0 100%; }
}
@media (max-width: 600px) {
  .ml-ic, .ml-ic.clay { width: 40px; height: 40px; } .ml-rnd { width: 44px; height: 44px; } .ml-side .new, .ml-side a, .ml-btn { min-height: 44px; }
  .ml-search input, .ml-type textarea, .ml-in input, .ml-f select, .ml-write, .dlg textarea { font-size: 16px; } .ml-type textarea { height: 38px; min-height: 38px !important; }
}
@media (prefers-reduced-motion: reduce) { #composeModal .cm-modal { animation: none; } .ml-btn, .ml-rnd { transition: none; } }
</style>

<div class="cm-wrap"><div class="ml-grid <?= $conv ? 'has-conv' : '' ?>">
  <!-- ═════ FOLDERS ═════ -->
  <nav class="ml-side" aria-label="Folders">
    <?php if (! $disabled): ?><button type="button" class="ml-btn pri new" data-do="compose" title="New message"><i class="ri-add-circle-fill" aria-hidden="true"></i><span>New message</span></button><?php endif; ?>
    <?php foreach ($tabs as $t => [$label, $icon]): ?>
      <a href="<?= base_url($portalBase . '?tab=' . $t) ?>" class="<?= $t === $tab ? 'on' : '' ?>" title="<?= $label ?>" aria-label="<?= $label ?>" <?= $t === $tab ? 'aria-current="page"' : '' ?>><i class="<?= $t === $tab ? str_replace('-line', '-fill', $icon) : $icon ?>" aria-hidden="true"></i><span><?= $label ?></span><?php if ($t === $tab && $unreadConvs): ?><b title="Unread conversations"><?= $unreadConvs ?></b><?php endif; ?></a>
    <?php endforeach; ?>
    <?php if ($isAdmin): ?><a href="<?= base_url('admin/communication-settings') ?>" title="Settings" aria-label="Settings"><i class="ri-settings-3-line" aria-hidden="true"></i><span>Settings</span></a><?php endif; ?>
    <div class="ml-art" aria-hidden="true"><img class="b" src="<?= $figBase ?>potted_plant.png" alt=""><img class="a" src="<?= $figBase ?>technologist.png" alt=""><img class="c" src="<?= $figBase ?>hot_beverage.png" alt=""></div>
  </nav>

  <!-- ═════ CONVERSATIONS ═════ -->
  <section class="ml-list" aria-label="Conversations">
    <div class="ml-top">
      <h1><?= esc($tabs[$tab][0]) ?></h1>
      <?php if ($unreadConvs): ?><button type="button" id="mlUnread" aria-pressed="false">Unread</button><?php endif; ?>
      <label class="ml-search"><i class="ri-search-line" aria-hidden="true"></i><input type="search" id="mlSearch" placeholder="Search by name or message" autocomplete="off" aria-label="Search conversations"></label>
    </div>
    <?php if ($disabled): ?><div class="ml-note">Your school has turned off messaging for parents.</div><?php endif; ?>
    <?php if (($e = session()->getFlashdata('error')) && ! $conv): ?><div class="ml-note err" role="alert"><?= esc($e) ?></div><?php endif; ?>

    <?php if (! $groups): ?>
      <div class="ml-empty"><img src="<?= $figBase ?>open_mailbox_with_raised_flag.png" alt=""><h2><?= $tabs[$tab][2] ?></h2>
        <?php if (! $disabled): ?><p><?= $tabs[$tab][3] ?></p><?php endif; ?></div>
    <?php else: ?>
      <div class="ml-rows" id="mlRows">
        <?php foreach (['Today', 'Yesterday', 'Last 7 days', 'Earlier'] as $g): if (empty($groups[$g])) { continue; } ?>
          <div class="ml-grp">
            <div class="ml-day"><?= $g ?></div>
            <?php foreach ($groups[$g] as $r): ?>
              <a class="ml-row <?= $r['unread'] ? 'un' : '' ?> <?= $r['id'] === $convId ? 'sel' : '' ?>" data-id="<?= $r['id'] ?>" href="<?= base_url($portalBase . '/view/' . $r['id'] . '?tab=' . $tab) ?>"
                 data-find="<?= esc(mb_strtolower($r['name'] . ' ' . mb_substr($r['preview'], 0, 300)), 'attr') ?>" <?= $r['id'] === $convId ? 'aria-current="true"' : '' ?>>
                <?= $face($r['name'], $r['role'], $r['pic']) ?>
                <span class="nm"><?= esc($r['name']) ?></span>
                <span class="wh"><?= esc($r['when']) ?></span>
                <span class="pv"><?= $r['preview'] !== '' ? esc(mb_substr($r['preview'], 0, 180)) : 'No messages yet' ?></span>
                <?php if ($r['unread']): ?><span class="n"><?= min(99, $r['unread']) ?><span class="visually-hidden"> unread</span></span><?php endif; ?>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
        <div class="ml-empty" id="mlNone" hidden><h2>No matches</h2><p>Try another name or word.</p></div>
      </div>
    <?php endif; ?>
  </section>

  <?php if (! $conv): ?>
  <section class="ml-hello">
    <div class="sc" aria-hidden="true"><img class="c" src="<?= $figBase ?>potted_plant.png" alt=""><img class="a" src="<?= $figBase ?>technologist.png" alt=""><img class="b" src="<?= $figBase ?>speech_balloon.png" alt=""></div>
    <h2><?= $groups ? 'Choose a conversation' : 'Your messages' ?></h2><p><?= $groups ? 'Pick one from the list, or start a new one.' : 'They will open here.' ?></p>
    <?php if (! $disabled): ?><button type="button" class="ml-btn pri" data-do="compose"><i class="ri-add-circle-fill" aria-hidden="true"></i> New message</button><?php endif; ?>
  </section>
  <?php else: ?>
  <!-- ═════ CHAT ═════ -->
  <section class="ml-read" aria-label="Conversation with <?= esc($title, 'attr') ?>">
    <header class="ml-hd">
      <a class="ml-ic back" href="<?= $listUrl ?>" aria-label="Back to <?= esc($tabs[$tab][0], 'attr') ?>"><i class="ri-arrow-left-line"></i></a>
      <?= $face($title, ...$bigFace) ?>
      <div class="tt"><h2 title="<?= esc($title, 'attr') ?>"><?= esc($title) ?></h2><small><?= esc($sub) ?></small></div>
      <?php if ($canWipe): ?><button type="button" class="ml-ic clay red" data-do="conv-del" title="Delete conversation" aria-label="Delete conversation"><i class="ri-delete-bin-6-line"></i></button><?php endif; ?>
      <button type="button" class="ml-ic clay" data-do="info" id="mlInfoBtn" title="Profile and files" aria-label="Profile and files"><i class="ri-information-line"></i></button>
      <a class="ml-ic clay close" href="<?= $listUrl ?>" title="Close" aria-label="Close conversation"><i class="ri-close-line"></i></a>
    </header>
    <?php if ($e): ?><div class="ml-note err" role="alert"><?= esc($e) ?></div><?php endif; ?>
    <div class="ml-msgs" id="cmMsgs" aria-live="polite">
      <?php if (count($messages) >= 50): ?><button type="button" class="ml-btn ml-more" id="loadMoreBtn" data-do="earlier">Show earlier messages</button><?php endif; ?>
    </div>
    <form class="ml-reply" id="sendForm">
      <div class="to"><i class="ri-reply-line" aria-hidden="true"></i><span id="replyTo"></span><button type="button" class="ml-ic" id="replyX" data-do="unquote" hidden aria-label="Stop replying to that message"><i class="ri-close-line"></i></button></div>
      <div class="ml-attached" id="attachPreview" hidden><i class="ri-attachment-2"></i><span></span><button type="button" class="ml-ic" data-do="unattach" aria-label="Remove file"><i class="ri-close-line"></i></button></div>
      <div class="ml-emoji" id="emojiPicker" hidden></div>
      <div class="ml-bar">
        <label class="ml-rnd" title="Attach a file"><i class="ri-attachment-2"></i><span class="visually-hidden">Attach a file</span><input type="file" id="attachInput" class="visually-hidden"></label>
        <div class="ml-type"><textarea id="msgInput" rows="1" placeholder="Type a message" aria-label="Type a message"></textarea><button type="button" class="ml-ic" data-do="emoji" title="Emoji" aria-label="Emoji"><i class="ri-emotion-line"></i></button></div>
        <button type="submit" class="ml-rnd" id="sendBtn" title="Send" aria-label="Send"><i class="ri-send-plane-fill"></i></button>
      </div>
    </form>
  </section>

  <!-- ═════ PROFILE ═════ -->
  <aside class="ml-info" id="mlInfo" aria-label="Profile and files">
    <div class="ml-c prof"><button type="button" class="ml-ic x" data-do="info" aria-label="Close"><i class="ri-close-line"></i></button>
      <?= $face($title, ...$bigFace) ?><h3><?= esc($title) ?></h3><p><?= esc($sub) ?></p>
      <div class="bt">
        <?php if ($profile !== ''): ?><a href="<?= $profile ?>"><i class="ri-user-3-fill" aria-hidden="true"></i>Profile</a><?php endif; ?>
        <button type="button" data-do="archive"><i class="<?= $isArch ? 'ri-inbox-unarchive-fill' : 'ri-inbox-archive-fill' ?>" aria-hidden="true"></i><?= $isArch ? 'Unarchive' : 'Archive' ?></button>
        <?php if ($canWipe): ?><button type="button" class="red" data-do="conv-del"><i class="ri-delete-bin-6-fill" aria-hidden="true"></i>Delete</button><?php endif; ?>
      </div></div>
    <div class="ml-c"><h4>About</h4>
      <?php if (! $isGroup && $other['mail'] !== ''): ?><div class="ml-kv"><?= esc($other['mail']) ?></div><?php endif; ?>
      <div class="ml-kv">Conversation started <?= esc(date('M j, Y', strtotime((string) ($conv['created_at'] ?? 'now')))) ?></div></div>
    <?php if ($isGroup): ?><div class="ml-c"><h4>People</h4>
      <?php foreach ($people as $p): ?>
        <div class="ml-p"><?= $face($p['name'], $p['rk'], $p['pic'], 's') ?><span><?= esc($p['name']) ?><?= $p['me'] ? ' (you)' : '' ?><small><?= esc($p['role']) ?></small></span></div>
      <?php endforeach; ?></div><?php endif; ?>
    <div class="ml-c"><div class="hd"><h4>Shared files</h4><button type="button" data-do="allfiles" id="mlAll" hidden>See all</button></div><div id="detailsFiles"></div></div>
  </aside>
  <?php endif; ?>
</div></div>

<?php if (! $disabled): ?>
<!-- ═════ COMPOSE ═════ -->
<div class="cm-modal-bg" id="composeModal" role="dialog" aria-modal="true" aria-labelledby="cmpTitle">
  <div class="cm-modal">
    <div class="ml-ch"><img src="<?= $figBase ?>speech_balloon.png" alt=""><h3 id="cmpTitle">New message</h3>
      <button type="button" class="ml-ic" data-do="compose-close" title="Close" aria-label="Close"><i class="ri-close-line"></i></button></div>
    <form id="composeForm" method="post" action="<?= base_url($portalBase . '/start') ?>" enctype="multipart/form-data" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="type" id="cmpType" value="individual">
      <input type="hidden" name="recipient_id" id="recipientId">
      <input type="hidden" name="recipient_type" id="recipientType" value="user">
      <div class="ml-cb">
        <?php if ($isAdmin): ?>
        <div class="ml-seg" role="group" aria-label="Send to"><button type="button" class="on" data-type="individual"><i class="ri-user-line" aria-hidden="true"></i> One person</button><button type="button" data-type="group"><i class="ri-group-line" aria-hidden="true"></i> Group</button></div>
        <div class="cmp-g" hidden>
          <div class="ml-f"><label for="cmpGroupName">Group name</label><div class="ml-in"><input type="text" name="group_name" id="cmpGroupName" autocomplete="off"></div></div>
          <div class="ml-f"><label for="cmpScopeType">Who is in it</label><select name="scope_type" id="cmpScopeType">
            <option value="custom">People I choose</option><option value="class">Everyone in a class</option><option value="semester">Everyone in a semester</option><option value="affiliate">An affiliate</option></select></div>
          <?php foreach (['class' => ['Class', $classes ?? []], 'semester' => ['Semester', $semesters ?? []], 'affiliate' => ['Affiliate', $affiliates ?? []]] as $k => [$lbl, $rows]): ?>
          <div class="ml-f cmp-scope" data-scope="<?= $k ?>" hidden><label><?= $lbl ?></label><select name="scope_id" disabled aria-label="<?= $lbl ?>"><option value="">Choose…</option>
            <?php foreach ($rows as $o): ?><option value="<?= (int) $o['id'] ?>"><?= esc($o['name'] . (! empty($o['location_name']) ? ' (' . $o['location_name'] . ')' : '')) ?></option><?php endforeach; ?></select></div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="ml-f"><label for="recipientSearch" id="cmpToLbl">To</label>
          <div class="ml-in"><i class="ri-search-line" aria-hidden="true"></i><span id="cmpChips" style="display:contents"></span><input type="text" id="recipientSearch" placeholder="Type a name" autocomplete="off"></div>
          <div class="ml-people" id="recipientList" hidden></div></div>
        <div class="ml-f"><label for="cmpMsg">Message</label><textarea class="ml-write" name="message" id="cmpMsg" placeholder="Write your message"></textarea></div>
        <div class="ml-attached" id="cmpAttached" hidden><i class="ri-attachment-2"></i><span></span><button type="button" class="ml-ic" data-do="cmp-unattach" aria-label="Remove file"><i class="ri-close-line"></i></button></div>
        <div class="ml-ferr" id="cmpErr" role="alert" hidden></div>
      </div>
      <div class="ml-cf"><label class="ml-btn at"><i class="ri-attachment-2" aria-hidden="true"></i> Attach<input type="file" name="attachment" id="cmpFile" class="visually-hidden"></label>
        <button type="button" class="ml-btn" data-do="compose-close">Cancel</button>
        <button type="submit" class="ml-btn pri" id="cmpSend"><i class="ri-send-plane-fill" aria-hidden="true"></i> Send</button></div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if ($conv): ?>
<div class="cm-modal-bg dlg" id="editModal" role="dialog" aria-modal="true" aria-label="Edit message"><div class="cm-modal"><h3>Edit message</h3><textarea id="editInput" aria-label="Message"></textarea>
  <div class="bt"><button type="button" class="ml-btn" data-do="dlg-close">Cancel</button><button type="button" class="ml-btn pri" data-do="edit-save">Save</button></div></div></div>
<?php if ($canWipe): ?>
<div class="cm-modal-bg dlg" id="convDelModal" role="dialog" aria-modal="true" aria-labelledby="convDelT"><div class="cm-modal"><h3 id="convDelT">Delete this conversation?</h3>
  <p>All messages and files in it are removed for everyone in the conversation<?= ! empty($isGroup) ? ' (' . count($people) . ' people)' : '' ?>. This cannot be undone.</p>
  <div class="bt"><button type="button" class="ml-btn" data-do="dlg-close">Cancel</button><button type="button" class="ml-btn red" data-do="conv-del-go"><i class="ri-delete-bin-6-line" aria-hidden="true"></i> Delete conversation</button></div></div></div>
<?php endif; ?>
<div class="cm-modal-bg dlg" id="delModal" role="dialog" aria-modal="true" aria-label="Delete message"><div class="cm-modal"><h3>Delete this message?</h3><p>Delete it for everyone in the conversation, or only from your own view.</p>
  <div class="bt"><button type="button" class="ml-btn" data-do="dlg-close">Cancel</button><button type="button" class="ml-btn" data-do="del-me">Delete for me</button><button type="button" class="ml-btn red" data-do="del-all">Delete for everyone</button></div></div></div>
<?php endif; ?>

<script>
(function () {
  'use strict';
  const URLB = <?= $js(base_url($portalBase)) ?>, ROOT = <?= $js(base_url()) ?>, LIST = <?= $js($listUrl) ?>;
  const CSRF = [<?= $js(csrf_token()) ?>, <?= $js(csrf_hash()) ?>];
  const CONV = <?= $convId ?: 'null' ?>, ME = <?= $myId ?>, MY_TYPE = <?= $js($myType) ?>, ARCHIVED = <?= ! empty($isArch) ? 'true' : 'false' ?>;
  const TODAY = <?= $js($today) ?>, YESTERDAY = <?= $js(date('Y-m-d', strtotime('-1 day'))) ?>, MY_NAME = <?= $js(array_column(array_filter($people, static fn ($p) => $p['me']), 'name')[0] ?? 'You') ?>;
  const FIRST = <?= $js($msgJson) ?>;
  const ROLES = {student:'Student', teacher:'Teacher', asst_teacher:'Asst. Teacher', school_admin:'School Admin', staff:'Staff', affiliate_admin:'Affiliate Admin', parent:'Parent'};
  const $ = id => document.getElementById(id);
  const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const toast = (m, t) => window.UI && UI.toast ? UI.toast(m, {type: t || 'err'}) : alert(m);
  const FIGS = <?= $js($figBase) ?>, PICS = <?= $js(array_filter(array_column($people, 'pic', 'key'))) ?> || {};
  let READ = <?= $js($readAt ?? null) ?>;                  // everyone else has read up to this time
  const GROUP = <?= ! empty($isGroup) ? 'true' : 'false' ?>;
  const figOf = r => FIGS + ({student:'student', teacher:'teacher', asst_teacher:'teacher', parent:'person'}[r] || (r ? 'office_worker' : 'person')) + '.png';
  const aviTone = n => { let h = 0; for (const ch of (n || '?')) h = (h * 31 + ch.codePointAt(0)) & 0x7fffffff; return h % 5; };
  const avi = (n, role, pic) => `<span class="ml-avi s ml-t${aviTone(n)}" aria-hidden="true">${pic ? `<img src="${esc(pic)}" data-fig="${figOf(role)}" onerror="this.onerror=null;this.className='fig';this.src=this.dataset.fig" alt="">` : `<img class="fig" src="${figOf(role)}" alt="">`}</span>`;
  async function post(path, data) {
    const fd = new FormData(); fd.append(CSRF[0], CSRF[1]);
    Object.entries(data || {}).forEach(([k, v]) => { if (v !== null && v !== undefined && v !== '') fd.append(k, v); });
    const r = await fetch(`${URLB}/${path}`, {method: 'POST', body: fd, headers: {'X-Requested-With': 'XMLHttpRequest'}});
    if (!r.ok) throw new Error('HTTP ' + r.status);
    return r.json();
  }

  try { const t = sessionStorage.getItem('mlToast'); if (t) { sessionStorage.removeItem('mlToast'); setTimeout(() => toast(t, 'ok'), 300); } } catch (x) {}
  /* ── list: search + unread filter ── */
  const rows = [...document.querySelectorAll('.ml-row')];
  let onlyUnread = false;
  function filterRows() {
    const q = ($('mlSearch').value || '').trim().toLowerCase(); let shown = 0;
    rows.forEach(r => { const ok = (!q || r.dataset.find.includes(q)) && (!onlyUnread || r.classList.contains('un')); r.style.display = ok ? '' : 'none'; if (ok) shown++; });
    document.querySelectorAll('.ml-grp').forEach(g => { g.style.display = [...g.querySelectorAll('.ml-row')].some(r => r.style.display !== 'none') ? '' : 'none'; });
    if ($('mlNone')) $('mlNone').hidden = !!shown;
  }
  $('mlSearch').addEventListener('input', filterRows);
  if ($('mlUnread')) $('mlUnread').addEventListener('click', function () { onlyUnread = !onlyUnread; this.classList.toggle('on', onlyUnread); this.setAttribute('aria-pressed', onlyUnread); filterRows(); });

  /* ── attachments: over the server's limit the whole request, typed text included, is lost, so
        photos are made smaller here and anything else is refused before sending ── */
  const MAX_FILE = <?= (int) $maxUpload ?>, MAX_MB = <?= $js(\App\Libraries\CommunicationService::mb((int) $maxUpload)) ?>;
  async function shrink(f) {
    const bmp = await createImageBitmap(f), cv = document.createElement('canvas'), cx = cv.getContext('2d');
    for (const [side, ql] of [[2400, .88], [1800, .84], [1300, .8], [900, .74]]) {
      const k = Math.min(1, side / Math.max(bmp.width, bmp.height)); cv.width = Math.max(1, Math.round(bmp.width * k)); cv.height = Math.max(1, Math.round(bmp.height * k));
      cx.fillStyle = '#fff'; cx.fillRect(0, 0, cv.width, cv.height); cx.drawImage(bmp, 0, 0, cv.width, cv.height);
      const b = await new Promise(r => cv.toBlob(r, 'image/jpeg', ql));
      if (b && b.size <= MAX_FILE) return new File([b], f.name.replace(/\.\w+$/, '') + '.jpg', {type: 'image/jpeg'});
    }
    throw 0;
  }
  async function chosen(inp, chip, btn, say) {          // after a file is picked: chip on, or a reason why not
    const f = inp.files[0], tag = chip.querySelector('span'); chip.hidden = !f; if (!f) return;
    tag.textContent = f.name; if (!MAX_FILE || f.size <= MAX_FILE) return;
    if (/^image\/(jpeg|png|webp)$/.test(f.type)) {
      btn.disabled = true; tag.textContent = 'Making the photo smaller…';
      try { const small = await shrink(f); if (inp.files[0] === f) { const dt = new DataTransfer(); dt.items.add(small); inp.files = dt.files; tag.textContent = small.name; } btn.disabled = false; return; }
      catch (e) { btn.disabled = false; }
    }
    inp.value = ''; chip.hidden = true; say('That file is too large. The limit is ' + MAX_MB + ' MB.');
  }

  /* ── one message template ── */
  const store = new Map();
  const ICONS = {pdf:'ri-file-pdf-line', doc:'ri-file-word-line', docx:'ri-file-word-line', xls:'ri-file-excel-line', xlsx:'ri-file-excel-line', zip:'ri-file-zip-line', txt:'ri-file-text-line', mp3:'ri-music-line', mp4:'ri-video-line'};
  const ext = n => String(n || '').split('.').pop().toLowerCase(), isImg = n => ['jpg','jpeg','png','gif','webp'].includes(ext(n));
  const size = b => b >= 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.max(1, Math.round((b || 0) / 1024)) + ' KB';
  const fileHtml = a => `<a class="ml-file" href="${esc(ROOT + a.file_path)}" target="_blank" rel="noopener"><i class="${isImg(a.file_name) ? 'ri-image-line' : (ICONS[ext(a.file_name)] || 'ri-attachment-2')}"></i><span>${esc(a.file_name)}<small>${size(+a.file_size)}</small></span></a>`;
  const imgHtml = a => `<a class="ml-img" href="${esc(ROOT + a.file_path)}" target="_blank" rel="noopener"><img src="${esc(ROOT + a.file_path)}" alt="${esc(a.file_name)}" loading="lazy"></a>`;
  const isMine = m => +m.sender_id === ME && m.sender_type === MY_TYPE;
  const nameOf = m => isMine(m) ? 'You' : (((m.sender_first_name || '') + ' ' + (m.sender_last_name || '')).trim() || 'Unknown');
  const fullName = m => isMine(m) ? MY_NAME : nameOf(m);
  const short = (t, n) => { t = String(t || '').replace(/\s+/g, ' ').trim(); return t.length > n ? t.slice(0, n) + '…' : t; };
  function when(s) {
    const [d, t] = String(s).split(/[ T]/), dt = new Date(d + 'T' + (t || '00:00:00')), time = dt.toLocaleTimeString('en-US', {hour: 'numeric', minute: '2-digit'});
    if (d >= TODAY) return 'Today, ' + time;
    if (d === YESTERDAY) return 'Yesterday, ' + time;
    return dt.toLocaleDateString('en-US', {weekday: 'short', month: 'short', day: 'numeric', ...(d.slice(0, 4) !== TODAY.slice(0, 4) ? {year: 'numeric'} : {})}) + ', ' + time;
  }
  const dayOf = s => String(s).slice(0, 10), clock = s => when(s).split(', ').pop();
  const tick = m => READ && m.created_at <= READ ? '<i class="ri-check-double-line seen" title="Seen"></i><span class="visually-hidden">Seen</span>' : '<i class="ri-check-line" title="Sent"></i>';
  function msgHtml(m) {
    const gone = !!+m.is_deleted_all, mine = isMine(m), par = m.parent_message_id && !gone ? store.get(+m.parent_message_id) : null, files = gone ? [] : (m.attachments || []);
    const quote = m.parent_message_id && !gone ? `<button type="button" class="ml-quote" data-do="goto" data-to="${+m.parent_message_id}"><b>${par ? esc(nameOf(par)) : 'Earlier message'}</b>${par ? esc(short(par.message, 110)) : ''}</button>` : '';
    return `<article class="ml-msg ${mine ? 'mine' : ''}" id="msg-${+m.id}" data-id="${+m.id}" aria-label="${esc(nameOf(m))}">${avi(fullName(m), m.sender_role || (mine ? (MY_TYPE === 'user' ? '<?= $portal === 'teacher' ? 'teacher' : 'school_admin' ?>' : MY_TYPE) : m.sender_type), PICS[m.sender_type + '-' + m.sender_id])}
      <div class="mb">${GROUP && !mine ? `<span class="who">${esc(nameOf(m))}</span>` : ''}${quote}${gone ? '<span class="gone">This message was deleted</span>' : `<div class="tx">${esc(m.message)}</div>`}${files.length ? `<div class="ml-files">${files.map(a => isImg(a.file_name) ? imgHtml(a) : fileHtml(a)).join('')}</div>` : ''}<time title="${esc(when(m.created_at))}">${+m.is_starred && !gone ? '<i class="ri-star-fill sx" title="Starred"></i>' : ''}${+m.is_edited && !gone ? 'edited ' : ''}${esc(clock(m.created_at))}${mine && !gone ? `<span class="tk">${tick(m)}</span>` : ''}</time></div>
      ${gone ? '' : `<div class="act"><button type="button" class="ml-ic" data-do="reply" title="Reply" aria-label="Reply"><i class="ri-reply-line"></i></button><button type="button" class="ml-ic" data-do="star" title="${+m.is_starred ? 'Remove star' : 'Star'}" aria-label="${+m.is_starred ? 'Remove star' : 'Star'}"><i class="ri-star-${+m.is_starred ? 'fill' : 'line'}"></i></button><button type="button" class="ml-ic" data-do="menu" title="More" aria-label="More actions" aria-haspopup="menu"><i class="ri-more-2-fill"></i></button></div>`}
    </article>`;
  }
  function days() {                                        // one date chip where the day changes
    box.querySelectorAll('.ml-dayc').forEach(x => x.remove()); let d = '';
    box.querySelectorAll('.ml-msg').forEach(el => { const c = store.get(+el.dataset.id).created_at; if (dayOf(c) !== d) { d = dayOf(c); el.insertAdjacentHTML('beforebegin', `<div class="ml-dayc">${esc(when(c).split(', ').slice(0, -1).join(', '))}</div>`); } });
  }
  function seen(at) { if (!at || at === READ) return; READ = at; box.querySelectorAll('.ml-msg.mine').forEach(el => { const t = el.querySelector('.tk'); if (t) t.innerHTML = tick(store.get(+el.dataset.id)); }); }
  const box = $('cmMsgs');
  const toEnd = () => { if (box) box.scrollTop = box.scrollHeight; };
  const nearEnd = () => box.scrollHeight - box.scrollTop - box.clientHeight < 120;
  function add(m) { if (store.has(+m.id)) return false; store.set(+m.id, m); box.insertAdjacentHTML('beforeend', msgHtml(m)); return true; }
  function redraw(m) { const el = $('msg-' + m.id); if (el) el.outerHTML = msgHtml(m); files(); lastRow(); }
  let allFiles = false;
  function files() {
    const all = [...store.values()].filter(m => !+m.is_deleted_all).flatMap(m => m.attachments || []).reverse(), b = $('mlAll');
    b.hidden = !all.length; b.textContent = allFiles ? 'Show less' : 'See all';
    const tile = a => `<a class="${isImg(a.file_name) ? '' : 'doc'}" href="${esc(ROOT + a.file_path)}" target="_blank" rel="noopener" title="${esc(a.file_name)}">${isImg(a.file_name) ? `<img src="${esc(ROOT + a.file_path)}" alt="" loading="lazy">` : esc(ext(a.file_name).toUpperCase().slice(0, 4))}<span class="visually-hidden">${esc(a.file_name)}</span></a>`;
    $('detailsFiles').innerHTML = !all.length ? '<div class="none">No files yet</div>' : allFiles ? all.map(fileHtml).join('')
      : `<div class="ml-med">${all.slice(0, all.length > 4 ? 3 : 4).map(tile).join('')}${all.length > 4 ? `<button type="button" data-do="allfiles">+${all.length - 3}</button>` : ''}</div>`;
  }
  function lastRow() { const m = [...store.values()].filter(x => !+x.is_deleted_all).sort((a, b) => a.id - b.id).pop(); if (m) touchRow(m); }
  function touchRow(m) {
    const r = document.querySelector(`.ml-row[data-id="${CONV}"]`); if (!r) return;
    r.querySelector('.pv').textContent = short(m.message, 180) || 'File attached';
    const w = when(m.created_at); r.querySelector('.wh').textContent = w.replace(/^Today, /, '');
    if (!w.startsWith('Today')) return;
    let g = document.querySelector('.ml-grp'); const from = r.closest('.ml-grp');
    if (g.querySelector('.ml-day').textContent !== 'Today') { g.insertAdjacentHTML('beforebegin', '<div class="ml-grp"><div class="ml-day">Today</div></div>'); g = g.previousElementSibling; }
    g.querySelector('.ml-day').after(r); if (!from.querySelector('.ml-row')) from.remove();
  }

  if (CONV) {
    FIRST.forEach(add);
    days(); files(); toEnd();
    const sel = document.querySelector('.ml-row.sel'); if (sel) sel.scrollIntoView({block: 'nearest'});
    $('sendBtn').title = 'Send (' + (/Mac|iP(hone|ad)/.test(navigator.platform) ? '⌘ + Return' : 'Ctrl + Enter') + ')';

    /* polling — a full first page continues from its last message, so newer ones are always fetched */
    const last = FIRST[FIRST.length - 1];
    let since = FIRST.length >= 50 ? last.created_at : <?= $js(date('Y-m-d H:i:s')) ?>, busy = false;
    async function poll() {
      if (busy || document.hidden) return; busy = true;
      try {
        const r = await fetch(`${URLB}/poll/${CONV}?since=${encodeURIComponent(since)}`, {headers: {'X-Requested-With': 'XMLHttpRequest'}}), d = await r.json();
        if (d.ok) {
          const stick = nearEnd(); let added = null;
          d.messages.forEach(m => { if (add(m)) added = m; });
          if (added) { days(); files(); touchRow(added); if (stick) toEnd(); }
          since = d.ts; seen(d.read);
        }
      } catch (e) { /* next tick retries */ }
      busy = false;
    }
    if (FIRST.length >= 50) poll();
    setInterval(poll, 4000);

    /* reply box */
    const input = $('msgInput'), file = $('attachInput'), prev = $('attachPreview'); let parent = null;
    const grow = () => { input.style.height = 'auto'; input.style.height = Math.min(input.scrollHeight, 126) + 'px'; };
    const unattach = () => { file.value = ''; prev.hidden = true; };
    function quote(m) { parent = m ? +m.id : null; $('replyX').hidden = !m; $('replyTo').innerHTML = m ? `Replying to <b>${esc(nameOf(m))}</b>: ${esc(short(m.message, 80))}` : ''; if (m) input.focus(); }
    input.addEventListener('input', grow);
    input.addEventListener('keydown', e => { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); $('sendForm').requestSubmit(); } });
    file.addEventListener('change', () => chosen(file, prev, $('sendBtn'), toast));
    $('sendForm').addEventListener('submit', async e => {
      e.preventDefault(); const text = input.value.trim(), f = file.files[0], btn = $('sendBtn');
      if ((!text && !f) || btn.disabled) { input.focus(); return; }
      btn.disabled = true;                                   // the text stays in the box until the server has it
      try {
        const d = await post('send/' + CONV, {message: text, parent_message_id: parent, attachment: f});
        if (d.ok && d.message) { input.value = ''; grow(); unattach(); quote(null); add(d.message); days(); files(); touchRow(d.message); toEnd(); }
        else toast(d.error || 'Message not sent. Please try again.');
      } catch (x) { toast('Message not sent. Your text is still here — please try again.'); }
      btn.disabled = false; input.focus();
    });

    /* menu + dialogs */
    let menu = null, target = null;
    const closeMenu = () => { if (menu) { menu.remove(); menu = null; } };
    const dlg = (id, on) => $(id).classList.toggle('open', on);
    const closeDlgs = () => { dlg('editModal', false); dlg('delModal', false); if ($('convDelModal')) dlg('convDelModal', false); };
    function openMenu(btn, m) {
      closeMenu(); target = m; menu = document.createElement('div'); menu.className = 'ml-menu'; menu.setAttribute('role', 'menu');
      menu.innerHTML = `<button role="menuitem" class="touch" data-do="reply"><i class="ri-reply-line"></i> Reply</button><button role="menuitem" class="touch" data-do="star"><i class="ri-star-line"></i> ${+m.is_starred ? 'Remove star' : 'Star'}</button><button role="menuitem" data-do="copy"><i class="ri-file-copy-line"></i> Copy text</button>` + (isMine(m) ? `<button role="menuitem" data-do="edit"><i class="ri-pencil-line"></i> Edit</button><button role="menuitem" class="red" data-do="delete"><i class="ri-delete-bin-line"></i> Delete</button>` : '');
      document.body.appendChild(menu); const b = btn.getBoundingClientRect(), h = menu.offsetHeight;
      menu.style.left = Math.max(8, b.right - menu.offsetWidth) + 'px'; menu.style.top = (b.bottom + h + 8 > innerHeight ? b.top - h - 4 : b.bottom + 4) + 'px';
      [...menu.querySelectorAll('button')].find(x => x.offsetParent).focus();
    }
    box.addEventListener('scroll', closeMenu, {passive: true});
    async function del(all) {
      const m = target; closeDlgs();
      try { const d = await post('delete/' + m.id, {for_all: all ? '1' : '0'}); if (!d.ok) throw 0;
        if (all) { m.is_deleted_all = 1; redraw(m); } else { $('msg-' + m.id).remove(); m.is_deleted_all = 1; days(); files(); lastRow(); }
      } catch (x) { toast('Could not delete the message.'); }
    }
    const EMO = '😀 😃 😄 😁 😅 😂 😊 😇 🙂 😉 😍 😘 😋 😎 🤩 🥳 😕 😢 😭 😷 👍 👎 👋 🤝 👏 🙌 ✊ 🤞 👌 💪 🙏 👀 ❤️ 🧡 💛 💚 💙 🖤 💖 💯 🎉 🎁 🎈 ✨ ⭐ 🔥 🏆 🎯 💡 🎵 🎶 💃 📎 📋 📅 📍 ⏰ ✅ ❌ 🌸'.split(' ');
    $('emojiPicker').innerHTML = EMO.map(x => `<button type="button" data-do="emo" aria-label="${x}">${x}</button>`).join('');

    const acts = {
      reply: (b, m) => quote(m), unquote: () => quote(null), unattach, menu: openMenu, info: () => { const i = $('mlInfo'), wide = document.querySelector('.cm-wrap').clientWidth > 1060; i.classList.toggle(wide ? 'shut' : 'open'); $('mlInfoBtn').classList.toggle('on', !!i.offsetParent); }, allfiles: () => { allFiles = !allFiles; files(); },
      star: async (b, m) => { try { const d = await post('star/' + m.id); if (!d.ok) throw 0; m.is_starred = d.starred ? 1 : 0; redraw(m); } catch (x) { toast('Could not update the star.'); } },
      copy: () => { const t = target.message; closeMenu(); (navigator.clipboard ? navigator.clipboard.writeText(t) : Promise.reject()).then(() => toast('Copied', 'ok'), () => toast('Could not copy.')); },
      edit: () => { closeMenu(); $('editInput').value = target.message; dlg('editModal', true); $('editInput').focus(); }, delete: () => { closeMenu(); dlg('delModal', true); }, 'dlg-close': closeDlgs, 'del-me': () => del(false), 'del-all': () => del(true),
      'edit-save': async () => { const m = target, t = $('editInput').value.trim(); if (!t) return;
        try { const d = await post('edit/' + m.id, {message: t}); if (d.ok) { m.message = t; m.is_edited = 1; redraw(m); closeDlgs(); } else toast('This message can no longer be edited.'); } catch (x) { toast('Could not save the change.'); } },
      emoji: () => { $('emojiPicker').hidden = !$('emojiPicker').hidden; }, emo: b => { const s = input.selectionStart, x = b.textContent; input.setRangeText(x, s, input.selectionEnd, 'end'); $('emojiPicker').hidden = true; input.focus(); grow(); },
      goto: b => { const el = $('msg-' + b.dataset.to); if (!el) return toast('That message is further back in the conversation.', 'info'); el.scrollIntoView({block: 'center'}); el.classList.add('flash'); setTimeout(() => el.classList.remove('flash'), 1400); },
      'conv-del': () => { if ($('mlInfo').classList.contains('open')) acts.info(); dlg('convDelModal', true); $('convDelModal').querySelector('[data-do=dlg-close]').focus(); },
      'conv-del-go': async b => { b.disabled = true;
        try { const d = await post('delete-conversation/' + CONV); if (!d.ok) throw new Error(d.error || '');
          try { sessionStorage.setItem('mlToast', 'Conversation deleted'); } catch (x) {} location.href = LIST;
        } catch (x) { b.disabled = false; closeDlgs(); toast(x.message || 'Could not delete the conversation.'); } },
      archive: async () => { if (!ARCHIVED && !confirm('Archive this conversation? It moves to Archived for everyone in it.')) return; try { const d = await post('archive/' + CONV); if (!d.ok) throw 0; location.href = LIST; } catch (x) { toast('Could not archive the conversation.'); } },
      earlier: async b => { b.disabled = true; const first = Math.min(...store.keys());
        try { const r = await fetch(`${URLB}/load-more/${CONV}?before=${first}`, {headers: {'X-Requested-With': 'XMLHttpRequest'}}), d = await r.json(), fresh = (d.messages || []).filter(m => !store.has(+m.id));
          const h = box.scrollHeight - box.scrollTop; fresh.forEach(m => store.set(+m.id, m)); b.insertAdjacentHTML('afterend', fresh.map(msgHtml).join('')); days(); box.scrollTop = box.scrollHeight - h; files();
          if (!d.has_more || !fresh.length) b.remove(); else b.disabled = false;
        } catch (x) { b.disabled = false; toast('Could not load earlier messages.'); } }
    };
    document.addEventListener('click', e => {
      const b = e.target.closest('[data-do]'), card = e.target.closest('.ml-msg');
      if (menu && !e.target.closest('.ml-menu')) closeMenu();
      if (!e.target.closest('#emojiPicker, [data-do="emoji"]')) $('emojiPicker').hidden = true;
      if (e.target.classList.contains('dlg')) return closeDlgs();
      if (b && acts[b.dataset.do]) { const inMenu = b.closest('.ml-menu'); if (inMenu) closeMenu(); acts[b.dataset.do](b, card ? store.get(+card.dataset.id) : (inMenu ? target : null)); return; }
    });
    document.addEventListener('keydown', e => { if (e.key === 'Escape') { closeMenu(); closeDlgs(); $('emojiPicker').hidden = true; } });
  }

  /* ── compose ── */
  const cmp = $('composeModal'); if (!cmp) return;
  const form = $('composeForm'), q = $('recipientSearch'), listEl = $('recipientList'), chips = $('cmpChips'), err = $('cmpErr'), cf = $('cmpFile');
  let picked = new Map(), type = 'individual', timer = null, seq = 0;
  const fail = m => { err.textContent = m || ''; err.hidden = !m; };
  function drawChips() {
    chips.innerHTML = [...picked.entries()].map(([k, p]) => `<span class="ml-chip">${esc(p.name)}<small>${esc(ROLES[p.role] || '')}</small><button type="button" class="ml-ic" data-drop="${esc(k)}" aria-label="Remove ${esc(p.name)}"><i class="ri-close-line"></i></button>${type === 'group' ? `<input type="hidden" name="participants[]" value="${esc(JSON.stringify({id: p.id, type: p.ptype}))}">` : ''}</span>`).join('');
    const one = type === 'individual' ? [...picked.values()][0] : null;
    $('recipientId').value = one ? one.id : ''; $('recipientType').value = one ? one.ptype : 'user';
    q.style.display = one ? 'none' : ''; q.placeholder = type === 'group' ? 'Add people by name' : 'Type a name';
  }
  function pick(p) { if (type === 'individual') picked.clear(); picked.set(p.ptype + '-' + p.id, p); q.value = ''; listEl.hidden = true; fail(); drawChips(); (type === 'individual' ? $('cmpMsg') : q).focus(); }
  function setType(t) {
    type = t; $('cmpType').value = t; picked.clear(); drawChips();
    cmp.querySelectorAll('[data-type]').forEach(b => b.classList.toggle('on', b.dataset.type === t));
    const g = cmp.querySelector('.cmp-g'); if (g) { g.hidden = t !== 'group'; $('cmpToLbl').textContent = t === 'group' ? 'People' : 'To'; }
  }
  function open() { cmp.classList.add('open'); setTimeout(() => (picked.size ? $('cmpMsg') : q).focus(), 30); }
  function close() { cmp.classList.remove('open'); form.reset(); if ($('cmpScopeType')) scope(); setType('individual'); listEl.hidden = true; fail(); $('cmpAttached').hidden = true; }
  const askClose = () => { if (!$('cmpMsg').value.trim() || confirm('Discard this message?')) close(); };
  function scope() { const v = $('cmpScopeType').value; cmp.querySelectorAll('.cmp-scope').forEach(x => { const on = x.dataset.scope === v; x.hidden = !on; x.querySelector('select').disabled = !on; }); }
  q.addEventListener('input', () => {
    clearTimeout(timer); const s = q.value.trim(); if (!s) { listEl.hidden = true; return; }
    timer = setTimeout(async () => {
      const mine = ++seq; let html;
      try {
        const r = await fetch(`${URLB}/people?type=all&q=${encodeURIComponent(s)}`, {headers: {'X-Requested-With': 'XMLHttpRequest'}}); if (!r.ok) throw 0;
        const data = (await r.json()).map(x => ({id: +x.id, name: x.name, role: x.ptype, ptype: x.participant_type || (x.ptype === 'student' || x.ptype === 'parent' ? x.ptype : 'user')})).filter(x => !(x.id === ME && x.ptype === MY_TYPE));
        if (mine !== seq) return; listEl._d = data;
        html = data.length ? data.map((x, i) => `<button type="button" data-pick="${i}">${avi(x.name, x.role)}<span class="pn">${esc(x.name)}</span><small>${esc(ROLES[x.role] || x.role)}</small></button>`).join('') : '<p>No one found with that name.</p>';
      } catch (e) { if (mine !== seq) return; html = '<p>People search is not working right now. Please try again.</p>'; }
      listEl.innerHTML = html; listEl.hidden = false;
    }, 220);
  });
  q.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); const f = listEl.querySelector('[data-pick]'); if (f && !listEl.hidden) f.click(); } if (e.key === 'Backspace' && !q.value && picked.size) { picked.delete([...picked.keys()].pop()); drawChips(); } });
  if ($('cmpScopeType')) $('cmpScopeType').addEventListener('change', scope);
  cf.addEventListener('change', () => { fail(); chosen(cf, $('cmpAttached'), $('cmpSend'), fail); });
  cmp.addEventListener('click', e => {
    const p = e.target.closest('[data-pick]'), d = e.target.closest('[data-drop]'), t = e.target.closest('[data-type]');
    if (p) pick(listEl._d[+p.dataset.pick]); if (d) { picked.delete(d.dataset.drop); drawChips(); q.focus(); } if (t && t.dataset.type !== type) setType(t.dataset.type);
    if (e.target === cmp) askClose(); else if (!e.target.closest('.ml-people, #recipientSearch')) listEl.hidden = true;
  });
  document.addEventListener('click', e => { const b = e.target.closest('[data-do]'); if (!b) return;
    if (b.dataset.do === 'compose') open(); if (b.dataset.do === 'cmp-unattach') { cf.value = ''; $('cmpAttached').hidden = true; }
    if (b.dataset.do === 'compose-close') askClose(); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape' && cmp.classList.contains('open')) { if (!listEl.hidden) listEl.hidden = true; else askClose(); } });
  form.addEventListener('submit', e => {
    const g = type === 'group', sc = g ? $('cmpScopeType').value : 'custom', scSel = g && sc !== 'custom' ? cmp.querySelector(`.cmp-scope[data-scope="${sc}"] select`) : null;
    const m = !g && !picked.size ? 'Choose who to send this to.' : g && !$('cmpGroupName').value.trim() ? 'Give the group a name.' : g && scSel && !scSel.value ? 'Choose the ' + sc + '.' : g && !scSel && !picked.size ? 'Add at least one person.' : !$('cmpMsg').value.trim() ? 'Write a message first.' : '';
    if (m) { e.preventDefault(); return fail(m); }
    fail(); $('cmpSend').disabled = true;
  });
  $('cmpMsg').addEventListener('keydown', e => { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); form.requestSubmit(); } });
  window.addEventListener('pageshow', () => { $('cmpSend').disabled = false; });

  /* links from student / teacher pages: ?compose=1&to_id=&to_type=&to_name= */
  const u = new URLSearchParams(location.search);
  if (u.get('compose') === '1') { const id = parseInt(u.get('to_id') || '0', 10), t = u.get('to_type') || 'student', n = u.get('to_name') || ''; if (id > 0 && n) pick({id, name: n, role: t === 'user' ? '' : t, ptype: t}); open(); }
})();
</script>
<?= $this->endSection() ?>
