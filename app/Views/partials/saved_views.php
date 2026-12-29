<?php
/**
 * Saved Views bar — E013.4 §1.
 *
 * Self-contained: brings its own stylesheet and script, so any list screen can
 * drop it in with one include. The productivity toolbar includes it too, which
 * is why the assets must be safe to load on their own.
 *
 * The host controller sets (all optional — omit $ptViewModule and nothing renders):
 *   $ptViewModule ?string SavedViewService::MODULES key
 *   $ptViews      array   SavedViewService::forModule() rows, already ordered
 *   $ptFilters    array   the filters CURRENTLY applied, so "Save current filters"
 *                         stores what the user is actually looking at
 *
 * Applying a view is a plain link to the module's own list URL: the filtering
 * itself stays entirely in the module, and the whitelist of storable keys stays
 * in SavedViewService. A view marked default also decides where a bare visit to
 * the module lands — see App\Filters\DefaultViewGate.
 */
$ptViewModule = $ptViewModule ?? null;
$ptViews      = $ptViews      ?? [];
$ptFilters    = $ptFilters    ?? [];

// An unknown key would fatal on the MODULES lookup below, and a bar for a module
// the service does not know could not save anything anyway.
if (!$ptViewModule || !\App\Services\SavedViewService::isValidModule($ptViewModule)) {
    return;
}
?>
<link rel="stylesheet" href="<?= base_url('assets/css/productivity.css?v=' . @filemtime(FCPATH . 'assets/css/productivity.css')) ?>">

<div class="pt-views" data-pt-views
     data-pt-view-module="<?= esc($ptViewModule, 'attr') ?>"
     data-pt-view-save="<?= esc(base_url('admin/views/save'), 'attr') ?>"
     <?php // json_encode of [] is "[]", which reads as an Array in JS — cast so it is always an object. ?>
     data-pt-view-filters='<?= esc(json_encode((object) $ptFilters), 'attr') ?>'>

  <span class="pt-views-lbl"><i class="ri-bookmark-line"></i> Views</span>

  <?php foreach ($ptViews as $v): ?>
    <span class="pt-view <?= !empty($v['is_default']) ? 'is-default' : '' ?>">
      <a href="<?= esc(base_url('admin/views/apply/' . (int) $v['id'])) ?>" class="pt-view-go">
        <?php if (!empty($v['is_pinned'])): ?><i class="ri-pushpin-fill"></i><?php endif; ?>
        <?= esc($v['name']) ?>
      </a>
      <button type="button" class="pt-view-x" title="View options"
              data-pt-view-menu="<?= (int) $v['id'] ?>"
              data-pt-view-name="<?= esc($v['name'], 'attr') ?>"
              data-pt-view-pinned="<?= (int) ($v['is_pinned'] ?? 0) ?>"
              data-pt-view-default="<?= (int) ($v['is_default'] ?? 0) ?>"><i class="ri-more-2-fill"></i></button>
    </span>
  <?php endforeach; ?>

  <button type="button" class="pt-link" data-pt-view-new><i class="ri-add-line"></i> Save current filters</button>

  <?php
    // A default view means a bare visit to this module lands on it (see
    // App\Filters\DefaultViewGate). Without a way back out that would be a
    // trap, so offer one whenever a default exists. ?views=off is read by no
    // module and stored by no whitelist — it exists only to make the request
    // non-bare, which is what tells the gate to stand down.
    $ptHasDefault = (bool) array_filter($ptViews, static fn ($v) => !empty($v['is_default']));
  ?>
  <?php if ($ptHasDefault): ?>
    <a href="<?= esc(base_url(\App\Services\SavedViewService::MODULES[$ptViewModule]['route'] . '?views=off')) ?>"
       class="pt-link pt-link-muted" title="Ignore your default view for this visit">Show all</a>
  <?php endif; ?>
</div>

<script src="<?= base_url('assets/js/saved-views.js?v=' . @filemtime(FCPATH . 'assets/js/saved-views.js')) ?>"></script>
