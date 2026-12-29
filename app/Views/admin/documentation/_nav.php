<?php
/** Documentation sub-navigation. $active = categories|articles|faq|screenshots|import */
$tabs = [
    'index'       => ['Overview',     'ri-dashboard-line',        'admin/documentation'],
    'categories'  => ['Categories',   'ri-folder-3-line',         'admin/documentation/categories'],
    'articles'    => ['Articles',     'ri-article-line',          'admin/documentation/articles'],
    'faq'         => ['FAQ',          'ri-question-answer-line',  'admin/documentation/faq'],
    'screenshots' => ['Screenshots',  'ri-image-line',            'admin/documentation/screenshots'],
    'import'      => ['Import/Export','ri-download-cloud-line',   'admin/documentation/import'],
];
$active = $active ?? 'index';
?>
<div class="doc-tabs">
  <?php foreach ($tabs as $k => [$label, $icon, $route]): ?>
    <a class="doc-tab<?= $active === $k ? ' on' : '' ?>" href="<?= base_url($route) ?>">
      <i class="<?= $icon ?>"></i> <?= esc($label) ?>
    </a>
  <?php endforeach; ?>
</div>
<?php if (session()->getFlashdata('success')): ?>
  <div class="ds-alert ds-alert-success"><i class="ri-check-line"></i> <?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
  <div class="ds-alert ds-alert-danger"><i class="ri-error-warning-line"></i> <?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>
<?php if (session()->getFlashdata('info')): ?>
  <div class="ds-alert ds-alert-info"><i class="ri-information-line"></i> <?= esc(session()->getFlashdata('info')) ?></div>
<?php endif; ?>
