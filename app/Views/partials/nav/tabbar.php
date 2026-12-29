<?php
/**
 * V5.8.000 — phone bottom tab bar (≤600px; hidden elsewhere by mobile-app.css).
 *
 * Only for roles with a handful of modules (student, teacher, assistant teacher).
 * Admin roles keep the drawer: they have too many modules for a tab bar.
 * Tabs are picked FROM the role's own saas_nav_sections(), so a tab exists only
 * when the menu already offers that page — permissions are unchanged. The last
 * tab ("Menu") opens the existing drawer with everything else.
 */
$role = (string) session()->get('user_role');
$want = match (true) {
    $role === 'student'                                => ['dashboard' => 'Home', 'classes' => 'Classes', 'fees' => 'Fees', 'messages' => 'Messages'],
    in_array($role, ['teacher', 'asst_teacher'], true) => ['dashboard' => 'Home', 'classes' => 'Classes', 'attendance' => 'Attendance', 'messages' => 'Messages'],
    default                                            => [],
};
if (! $want || ! function_exists('saas_nav_sections')) {
    return;
}
$byKey = [];
foreach (saas_nav_sections() as $sec) {
    if (! empty($sec['route'])) {
        $byKey[$sec['key']] = $sec;
    }
}
$tabs = [];
foreach ($want as $key => $short) {
    if (isset($byKey[$key])) {
        $sec    = $byKey[$key];
        $tabs[] = ['label' => $short, 'icon' => $sec['icon'], 'url' => base_url($sec['route']), 'active' => saas_nav_section_active($sec)];
    }
}
if (! $tabs) {
    return;
}
?>
<nav class="m-tabbar" style="--n:<?= count($tabs) + 1 ?>" aria-label="Main">
  <?php foreach ($tabs as $t): ?>
    <a href="<?= $t['url'] ?>" class="<?= $t['active'] ? 'is-active' : '' ?>"<?= $t['active'] ? ' aria-current="page"' : '' ?>>
      <i class="<?= esc(str_replace('-line', $t['active'] ? '-fill' : '-line', $t['icon']), 'attr') ?>"></i><span><?= esc($t['label']) ?></span>
    </a>
  <?php endforeach; ?>
  <button type="button" onclick="var t=document.getElementById('saasDrawerToggle'); if (t) t.click();" aria-label="Open menu">
    <i class="ri-menu-line"></i><span>Menu</span>
  </button>
</nav>
<script>document.body.classList.add('has-m-tabbar');</script>
