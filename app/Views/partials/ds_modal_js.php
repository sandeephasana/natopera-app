<!-- Design-system modal driver: opens/closes .ds-modal-bg overlays via
     data-modal-open="<id>" triggers and data-modal-close buttons. -->
<script>
(function () {
  if (window.__dsModalWired) return;
  window.__dsModalWired = true;
  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-modal-open]');
    if (opener) {
      var m = document.getElementById(opener.getAttribute('data-modal-open'));
      if (m) m.classList.add('open');
      return;
    }
    if (e.target.closest('[data-modal-close]')) {
      var bg = e.target.closest('.ds-modal-bg');
      if (bg) bg.classList.remove('open');
      return;
    }
    if (e.target.classList && e.target.classList.contains('ds-modal-bg')) {
      e.target.classList.remove('open');
    }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.ds-modal-bg.open').forEach(function (m) { m.classList.remove('open'); });
    }
  });
})();
</script>
