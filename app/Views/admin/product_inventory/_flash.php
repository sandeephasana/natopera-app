<?php foreach (['success'=>'ds-alert-success','error'=>'ds-alert-danger','info'=>'ds-alert-info'] as $k=>$c): ?>
  <?php if (session()->getFlashdata($k)): ?>
    <div class="ds-alert <?= $c ?>"><?= esc(session()->getFlashdata($k)) ?></div>
  <?php endif; ?>
<?php endforeach; ?>
