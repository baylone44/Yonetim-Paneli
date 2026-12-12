<?php if (empty($GLOBALS['__ay_css'])): $GLOBALS['__ay_css'] = true; ?>
<style>
  /* Ayarlar sayfasi modern tasarim (yalnizca bu sayfalarda) */
  .ay-sekmeler{padding:.9rem 1rem .4rem;border-bottom:1px solid var(--tblr-border-color,#e6e7e9);display:flex;flex-wrap:wrap;gap:.4rem 1.6rem}
  .ay-grup{min-width:0}
  .ay-grup-baslik{font-size:.68rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#7b8794;margin:0 0 .35rem .15rem}
  .ay-pilller,.ay-pills{display:flex;flex-wrap:wrap;gap:.35rem;margin:0;padding:0;list-style:none}
  .ay-pills a{display:inline-flex;align-items:center;gap:.4rem;padding:.38rem .75rem;border-radius:999px;border:1px solid var(--tblr-border-color,#dfe3e8);color:inherit;text-decoration:none;font-size:.86rem;transition:all .15s}
  .ay-pills a:hover{border-color:#22d3ee;box-shadow:0 0 0 3px rgba(34,211,238,.12)}
  .ay-pills a.active{background:linear-gradient(135deg,#206bc4,#22d3ee);color:#fff;border-color:transparent;box-shadow:0 2px 10px rgba(34,211,238,.35)}
  .ay-pills svg{width:18px;height:18px;flex:0 0 auto}
  .ay-govde{padding:1.1rem}
  .ay-kart{border:1px solid var(--tblr-border-color,#e3e6ea);border-left:3px solid #22d3ee;border-radius:12px;padding:1rem 1.1rem;margin-bottom:1rem;background:var(--tblr-bg-surface,transparent)}
  .ay-kart-baslik{display:flex;align-items:center;gap:.55rem;font-weight:700;font-size:1rem;margin-bottom:.15rem}
  .ay-kart-baslik .ay-ik{width:30px;height:30px;border-radius:9px;background:rgba(34,211,238,.14);color:#0891b2;display:inline-flex;align-items:center;justify-content:center}
  .ay-kart-baslik .ay-ik svg{width:18px;height:18px}
  .ay-kart-alt{color:#7b8794;font-size:.84rem;margin:0 0 .9rem 2.35rem}
  .ay-alan{margin-bottom:.9rem}
  .ay-alan .form-label{font-weight:600;margin-bottom:.25rem}
  .ay-aciklama{display:block;margin-top:.25rem;font-size:.8rem;color:#7b8794;line-height:1.35}
  .ay-rozet{display:inline-block;font-size:.7rem;font-weight:700;padding:.1rem .5rem;border-radius:999px;background:rgba(34,211,238,.14);color:#0891b2;margin-left:.4rem;vertical-align:middle}
  .ay-kaydet{display:flex;justify-content:flex-end;margin-top:.4rem}
  .ay-kaydet .btn{min-width:180px}
  body.theme-dark .ay-kart{border-color:#1f2a37;border-left-color:#22d3ee;background:#0f1722}
  body.theme-dark .ay-kart-baslik .ay-ik{color:#22d3ee}
  body.theme-dark .ay-pills a{border-color:#1f2a37}
  body.theme-dark .ay-sekmeler{border-color:#1f2a37}
  @media (max-width:640px){.ay-kart-alt{margin-left:0}.ay-kaydet .btn{width:100%}}
</style>
<?php endif; ?>
