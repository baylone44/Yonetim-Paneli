<?php if (empty($GLOBALS['__ku_css'])): $GLOBALS['__ku_css'] = true; ?>
<style>
  .ku-ozet{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:.8rem;margin-bottom:1rem}
  .ku-ozet-kart{border:1px solid var(--tblr-border-color,#e3e6ea);border-left:3px solid #22d3ee;border-radius:12px;padding:.75rem 1rem;background:var(--tblr-bg-surface,transparent)}
  .ku-ozet-kart .ku-say{font-size:1.7rem;font-weight:700;line-height:1.1}
  .ku-ozet-kart .ku-et{font-size:.8rem;color:#7b8794}
  .ku-ozet-kart.ku-y{border-left-color:#22c55e}.ku-ozet-kart.ku-s{border-left-color:#a855f7}.ku-ozet-kart.ku-p{border-left-color:#f59e0b}
  .ku-kisi{display:flex;align-items:center;gap:.7rem}
  .ku-avatar{flex:0 0 auto;width:38px;height:38px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:.85rem;color:#fff;background:linear-gradient(135deg,#206bc4,#22d3ee);box-shadow:0 0 0 2px rgba(34,211,238,.25)}
  .ku-ad{font-weight:600;color:var(--tblr-body-color,inherit)}
  .ku-rozet{display:inline-block;font-size:.68rem;font-weight:700;padding:.08rem .5rem;border-radius:999px;border:1px solid}
  .ku-super{background:rgba(168,85,247,.12);color:#9333ea;border-color:rgba(168,85,247,.4)}
  .ku-yetkili{background:rgba(34,197,94,.12);color:#15803d;border-color:rgba(34,197,94,.4)}
  .ku-kisitli{background:rgba(245,158,11,.12);color:#b45309;border-color:rgba(245,158,11,.4)}
  .ku-durum::after{content:"Pasif";font-size:.78rem;margin-left:.5rem;color:#7b8794}
  .status_update input:checked ~ .ku-durum::after{content:"Aktif";color:#15803d}
  .ku-arac{display:flex;flex-wrap:wrap;gap:.6rem;align-items:center;margin-bottom:.9rem}
  .ku-kart{border:1px solid var(--tblr-border-color,#e3e6ea);border-left:3px solid #22d3ee;border-radius:12px;padding:1rem 1.1rem;margin-bottom:1rem;background:var(--tblr-bg-surface,transparent)}
  .ku-kart-baslik{display:flex;align-items:center;gap:.6rem;font-weight:700;margin-bottom:.6rem}
  .ku-kart-baslik .ku-sec{margin-left:auto;display:flex;gap:.3rem}
  .ku-yetki{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:.45rem 0;border-top:1px dashed var(--tblr-border-color,#e3e6ea)}
  .ku-yetki:first-of-type{border-top:0}
  .ku-kaydet{display:flex;justify-content:flex-end;margin-top:.5rem}
  .ku-kaydet .btn{min-width:180px}
  .ku-yapisik{position:sticky;top:0;z-index:5;background:var(--tblr-bg-surface,#fff);padding:.5rem 0;margin-bottom:.5rem}
  body.theme-dark .ku-ozet-kart,body.theme-dark .ku-kart{border-color:#1f2a37;background:#0f1722}
  body.theme-dark .ku-super{color:#c084fc}body.theme-dark .ku-yetkili{color:#6ee7a0}body.theme-dark .ku-kisitli{color:#fbbf6a}
  body.theme-dark .ku-yapisik{background:#0f1722}
  @media (max-width:640px){.ku-kaydet .btn{width:100%}}
</style>
<?php endif; ?>
