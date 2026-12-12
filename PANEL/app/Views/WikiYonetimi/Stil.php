<style>
  .wy-hero{display:flex;flex-wrap:wrap;gap:16px;align-items:center;justify-content:space-between;margin-bottom:18px}
  .wy-hero h1{margin:0;font-size:1.6rem}
  .wy-hero p{margin:2px 0 0;color:var(--tblr-secondary,#667382)}
  .wy-seg{display:inline-flex;background:rgba(128,128,128,.12);border-radius:10px;padding:4px;gap:4px}
  .wy-seg a{padding:7px 16px;border-radius:8px;text-decoration:none;color:inherit;font-weight:600;font-size:.9rem}
  .wy-seg a.on{background:var(--tblr-primary,#206bc4);color:#fff}
  .wy-seg a:not(.on):hover{background:rgba(128,128,128,.18)}
  .wy-steps{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:18px}
  .wy-step{display:flex;gap:12px;align-items:flex-start;padding:12px 14px;border:1px solid rgba(128,128,128,.25);border-radius:12px}
  .wy-step b.n{flex:none;width:28px;height:28px;border-radius:50%;background:var(--tblr-primary,#206bc4);color:#fff;display:flex;align-items:center;justify-content:center;font-size:.85rem}
  .wy-step div{font-size:.85rem;line-height:1.35}
  .wy-step strong{display:block;font-size:.95rem}
  @media(max-width:768px){.wy-steps{grid-template-columns:1fr}}
  .wy-side .list-group-item{border:0;border-radius:10px!important;margin-bottom:4px;padding:11px 14px;cursor:pointer;display:flex;gap:10px;align-items:center;background:transparent}
  .wy-side .list-group-item:hover{background:rgba(128,128,128,.12)}
  .wy-side .list-group-item.active{background:var(--tblr-primary,#206bc4);color:#fff}
  .wy-side .list-group-item .t{flex:1;min-width:0}
  .wy-side .list-group-item .t b{display:block;font-size:.95rem}
  .wy-side .list-group-item .t small{opacity:.75;font-size:.76rem}
  .wy-cnt{background:rgba(128,128,128,.25);border-radius:20px;padding:1px 9px;font-size:.78rem;font-weight:700}
  .wy-side .active .wy-cnt{background:rgba(255,255,255,.3)}
  .wy-title{font-size:1.15rem;font-weight:700;margin:0}
  .wy-help{color:var(--tblr-secondary,#667382);margin:4px 0 16px;font-size:.9rem}
  .wy-chips{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
  .wy-chip{border:1px solid rgba(128,128,128,.35);background:transparent;color:inherit;border-radius:20px;padding:5px 14px;font-size:.88rem;cursor:pointer}
  .wy-chip.on{background:var(--tblr-primary,#206bc4);border-color:transparent;color:#fff}
  .wy-chip i{font-style:normal;opacity:.8;margin-left:4px}
  .wy-grid{display:grid;grid-template-columns:1fr 1fr 70px;gap:10px;align-items:center}
  .wy-grid.one{grid-template-columns:1fr 70px}
  .wy-head{font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.04em;color:var(--tblr-secondary,#667382);padding:0 4px 6px}
  .wy-row{display:contents}
  .wy-cell{display:flex;gap:8px;align-items:center;min-width:0;padding:7px 0;border-top:1px solid rgba(128,128,128,.14)}
  .wy-cell .wy-v{width:96px;flex:none}
  .wy-cell .wy-n{flex:1;min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600}
  .wy-n.text-muted{font-weight:400}
  .wy-bad{color:#d63939}
  .wy-empty{padding:26px;text-align:center;border:2px dashed rgba(128,128,128,.3);border-radius:12px;color:var(--tblr-secondary,#667382)}
  .wy-add{margin-top:16px;padding:14px;border-radius:12px;background:rgba(32,107,196,.07);border:1px solid rgba(32,107,196,.25)}
  .wy-add h4{margin:0 0 10px;font-size:.95rem}
  .wy-sug{position:absolute;z-index:50;left:0;right:0;background:var(--tblr-bg-surface,#fff);border:1px solid rgba(128,128,128,.4);border-radius:8px;max-height:240px;overflow:auto;box-shadow:0 8px 24px rgba(0,0,0,.28)}
  .wy-sug div{padding:8px 12px;cursor:pointer}
  .wy-sug div:hover{background:rgba(32,107,196,.18)}
  .wy-bar{position:sticky;bottom:0;z-index:30;margin:18px -4px 0;padding:12px 16px;border-radius:12px;display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;background:var(--tblr-bg-surface,#fff);border:1px solid rgba(128,128,128,.35);box-shadow:0 -4px 18px rgba(0,0,0,.18)}
  .wy-state{display:flex;gap:8px;align-items:center;font-weight:600}
  .wy-dot{width:10px;height:10px;border-radius:50%;background:#2fb344}
  .wy-state.dirty .wy-dot{background:#f59f00;animation:wyp 1.2s infinite}
  @keyframes wyp{50%{opacity:.35}}
  .wy-menu-grp{margin-bottom:18px}
  .wy-menu-grp h4{font-size:.8rem;text-transform:uppercase;letter-spacing:.05em;color:var(--tblr-secondary,#667382);margin:0 0 8px}
  .wy-menu-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:8px}
  .wy-sw{display:flex;gap:10px;align-items:center;padding:9px 12px;border:1px solid rgba(128,128,128,.28);border-radius:10px;cursor:pointer;margin:0}
  .wy-sw:hover{background:rgba(128,128,128,.08)}
  .wy-sw.off{opacity:.55}
  .wy-pg{display:flex;flex-wrap:wrap;gap:6px}
  .wy-pg a{text-decoration:none}
  .wy-code{font-family:Consolas,monospace;background:rgba(128,128,128,.16);border-radius:6px;padding:1px 6px;font-size:.82rem}
  .wy-tags{display:flex;gap:6px;flex-wrap:wrap;margin:6px 0 10px}
  .wy-ban{max-width:100%;border-radius:8px;border:1px solid rgba(128,128,128,.35);display:block}
</style>
