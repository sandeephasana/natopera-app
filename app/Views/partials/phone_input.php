<?php
/**
 * Reusable phone input component (V1.4.003).
 *
 * THE single phone control for the whole platform. Rendered via phone_field()
 * (format_helper) so no form writes phone markup by hand. Submits two fields:
 *   <name>                → national number (digits)
 *   <name>_country_code   → dialing code (e.g. +91)
 *
 * Searchable: a native <select> (type-ahead + selection always visible, great on
 * mobile) is progressively upgraded to a filterable combobox by the shared script
 * below — which is emitted only ONCE per page. If JS is unavailable the native
 * select still works, so the control is never broken.
 *
 * @var string      $name
 * @var string      $cc_name
 * @var string      $value
 * @var string      $cc          currently-selected dialing code
 * @var bool|null   $required
 * @var string|null $placeholder
 * @var string|null $id
 */
$countries   = phone_countries();
$name        = $name        ?? 'phone';
$ccName      = $cc_name      ?? ($name . '_country_code');
$value       = $value       ?? '';
$cc          = $cc          ?? '+1';
$required    = ! empty($required);
$placeholder = $placeholder ?? '555 000 1234';
$fid         = $id          ?? ('ph_' . preg_replace('/[^a-z0-9]/i', '_', $name) . '_' . substr(md5($name . uniqid()), 0, 5));

// Emit the shared CSS/JS exactly once per request.
static $assetsDone = false;
?>
<?php if (! $assetsDone): $assetsDone = true; ?>
<style>
.ph-field{display:flex;gap:8px;align-items:stretch;max-width:100%}
.ph-cc-wrap{position:relative;flex:0 0 90px}
.ph-cc-btn{width:100%;height:100%;min-height:40px;display:flex;align-items:center;gap:6px;
  padding:8px 10px;border:1px solid #d6d9de;border-radius:9px;background:#fff;cursor:pointer;
  font:inherit;font-size:15px;color:#111111;white-space:nowrap;overflow:hidden}
.ph-cc-btn .cc-code{font-weight:800}
.ph-cc-btn .cc-car{margin-left:auto;color:#70767e;font-size:17px; font-weight:1000;}
.ph-num{flex:1 1 auto;min-width:0;padding:9px 12px;border:1px solid #d6d9de;border-radius:9px;
  font:inherit;font-size:15px}
.ph-pop{position:absolute;z-index:60;top:calc(100% + 4px);left:0;width:min(300px,86vw);
  background:#fff;border:1px solid #d9dde3;border-radius:11px;box-shadow:0 12px 34px rgba(40, 95, 120,.18);
  padding:8px;display:none}
.ph-pop.open{display:block}
.ph-search{width:100%;padding:8px 10px;border:1px solid #d9dde3;border-radius:8px;font:inherit;font-size:15px;margin-bottom:6px}
.ph-list{max-height:240px;overflow-y:auto}
.ph-opt{display:flex;align-items:center;gap:8px;padding:8px 9px;border-radius:8px;cursor:pointer;font-size:15px;color:#334155}
.ph-opt:hover,.ph-opt.hl{background:#f0f9ff}
.ph-opt .o-code{font-weight:800;color:#111111}
.ph-opt .o-name{color:#000;margin-left:auto;font-size:14px}
@media(max-width:480px){.ph-cc-wrap{flex-basis:112px}.ph-field{gap:6px}}
</style>
<script>
(function(){
  function build(sel){
    if (sel.dataset.phDone) return; sel.dataset.phDone = '1';
    var wrap = document.createElement('div'); wrap.className='ph-cc-wrap';
    sel.parentNode.insertBefore(wrap, sel);
    sel.style.display='none'; wrap.appendChild(sel);
    var btn=document.createElement('button'); btn.type='button'; btn.className='ph-cc-btn';
    var pop=document.createElement('div'); pop.className='ph-pop';
    var search=document.createElement('input'); search.type='text'; search.className='ph-search'; search.placeholder='Search country…';
    var list=document.createElement('div'); list.className='ph-list';
    pop.appendChild(search); pop.appendChild(list); wrap.appendChild(btn); wrap.appendChild(pop);
    var opts=[].slice.call(sel.options).map(function(o){return {v:o.value,label:o.textContent,flag:o.dataset.flag||'',name:o.dataset.name||''};});
    function paint(){ var cur=sel.value; var o=opts.filter(function(x){return x.v===cur;})[0]||opts[0];
      btn.innerHTML='<span>'+(o?o.flag:'')+'</span><span class="cc-code">'+(o?o.v:'')+'</span><span class="cc-car">▾</span>'; }
    sel._phPaint = paint; // let JS-populated modals repaint via window.phSync()
    function render(q){ q=(q||'').toLowerCase().replace(/^\+/,''); list.innerHTML='';
      opts.filter(function(x){return !q || x.v.replace('+','').indexOf(q)===0 || x.name.toLowerCase().indexOf(q)>=0;})
        .forEach(function(x){ var d=document.createElement('div'); d.className='ph-opt'+(x.v===sel.value?' hl':'');
          d.innerHTML='<span>'+x.flag+'</span><span class="o-code">'+x.v+'</span><span class="o-name">'+x.name+'</span>';
          d.onclick=function(){ sel.value=x.v; paint(); close(); }; list.appendChild(d); }); }
    function open(){ pop.classList.add('open'); search.value=''; render(''); search.focus(); }
    function close(){ pop.classList.remove('open'); }
    btn.onclick=function(e){ e.stopPropagation(); pop.classList.contains('open')?close():open(); };
    search.oninput=function(){ render(search.value); };
    search.onkeydown=function(e){ if(e.key==='Escape'){close();btn.focus();} };
    document.addEventListener('click',function(e){ if(!wrap.contains(e.target)) close(); });
    paint();
  }
  function init(){ [].slice.call(document.querySelectorAll('select.ph-cc')).forEach(build); }
  // Re-paint every country-code button from its select's current value. Call
  // after programmatically setting a select (e.g. populating an edit modal).
  window.phSync = function(){ [].slice.call(document.querySelectorAll('select.ph-cc')).forEach(function(s){ if(s._phPaint) s._phPaint(); }); };
  if (document.readyState!=='loading') init(); else document.addEventListener('DOMContentLoaded', init);
  window.addEventListener('load', init); // catch selects injected before assets
})();
</script>
<?php endif; ?>

<div class="ph-field">
  <select name="<?= esc($ccName, 'attr') ?>" id="<?= esc($fid . '_cc', 'attr') ?>" class="ph-cc" aria-label="Country code">
    <?php foreach ($countries as $code => $meta): ?>
      <option value="<?= esc($code, 'attr') ?>"
              data-flag="<?= esc($meta[0], 'attr') ?>" data-name="<?= esc($meta[1], 'attr') ?>"
              <?= $code === $cc ? 'selected' : '' ?>>
        <?= esc($meta[0] . ' ' . $code . ' ' . $meta[1]) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <input type="tel" name="<?= esc($name, 'attr') ?>" id="<?= esc($fid, 'attr') ?>" class="ph-num"
         value="<?= esc($value, 'attr') ?>" placeholder="<?= esc($placeholder, 'attr') ?>"
         inputmode="numeric" autocomplete="tel-national"
         <?= $required ? 'required' : '' ?>>
</div>
