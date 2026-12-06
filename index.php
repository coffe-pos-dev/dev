<!doctype html><html lang="vi"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><title>Coffee POS</title>
<style>
:root{--bg:#0e1116;--card:#171c24;--line:#262d38;--tx:#e8ecf2;--mu:#8b95a5;--ok:#2fb86f;--wa:#f08a24;--er:#e5484d;--ac:#6d9eff}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--tx);font:16px/1.4 system-ui,"Segoe UI",Roboto,sans-serif;padding:env(safe-area-inset-top) 0 env(safe-area-inset-bottom)}
header{display:flex;gap:12px;align-items:center;justify-content:space-between;padding:12px 16px;border-bottom:1px solid var(--line);position:sticky;top:0;background:var(--bg);z-index:5}
main{padding:14px;max-width:1280px;margin:auto}.row{display:flex;gap:10px;flex-wrap:wrap;align-items:center}
button,input,select{font:inherit;color:var(--tx);background:var(--card);border:1px solid var(--line);border-radius:12px;padding:12px 14px;min-height:48px}
button{cursor:pointer;font-weight:600}button.p{background:var(--ac);color:#08101f;border:0}button.g{background:var(--ok);color:#06150d;border:0}button.d{color:var(--er)}
.card{background:var(--card);border:1px solid var(--line);border-radius:16px;padding:14px}.grid{display:grid;gap:12px;grid-template-columns:repeat(auto-fill,minmax(150px,1fr))}
.tb{border-width:2px;text-align:left;min-height:84px}.free{border-color:var(--ok)}.busy{border-color:var(--wa)}.pay{border-color:var(--er)}
.chip{padding:8px 12px;min-height:40px;border-radius:999px}.chip.on{background:var(--ac);color:#08101f}.mu{color:var(--mu)}.big{font-size:22px;font-weight:700}
.split{display:grid;gap:14px;grid-template-columns:1fr}@media(min-width:900px){.split{grid-template-columns:1.5fr 1fr}}
.k{border-left:6px solid var(--ac)}.k.making{border-color:var(--wa)}.k.done{border-color:var(--ok);opacity:.75}.k .big{font-size:26px}
.bar{background:var(--ok);color:#06150d;border-radius:14px;padding:12px 14px;font-weight:700}svg{width:20px;height:20px;vertical-align:-4px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
table{width:100%;border-collapse:collapse}td,th{padding:8px;border-bottom:1px solid var(--line);text-align:left}
</style></head><body><div id="app"></div><script src="app.js"></script></body></html>
