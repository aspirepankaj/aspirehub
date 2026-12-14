<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $title }}</title>
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="claude:viewport-fit-sides" content="cover">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700;800&display=swap">
<style>
:root{
  color-scheme:light;
  --navy:#10233F; --navy-soft:#2B4560;
  --paper:#F7F9F9; --sheet:#FFFFFF; --ink:#2A3439; --ink-2:#647178; --rule:#E3E9EA; --soft:#EDF3F3;
  --accent:#1E8FA6; --accent-soft:#DCEEF1; --link:#1A7A8F; --star:#E3A008;
  --r-top:#1F9D55; --r-mid:#E5AD00; --r-low:#D64532; --r-none:#8E2419; --pin-ring:#ffffff;
  --display:"Open Sans",-apple-system,BlinkMacSystemFont,"Segoe UI",Arial,sans-serif;
  --body:"Open Sans",-apple-system,BlinkMacSystemFont,"Segoe UI",Arial,sans-serif;
  --mono:"Open Sans",-apple-system,BlinkMacSystemFont,"Segoe UI",Arial,sans-serif;
}
*{box-sizing:border-box}
body{background:var(--paper);color:var(--ink);font-family:var(--body);font-size:15px;line-height:1.5;
  padding-left:max(16px,env(safe-area-inset-left,0px));padding-right:max(16px,env(safe-area-inset-right,0px));padding-block:28px 48px}
.wrap{max-width:1240px;margin:0 auto;display:flex;flex-direction:column;gap:22px}
.wrap>*{min-width:0}
h1,h2,h3{font-family:var(--display);margin:0;text-wrap:balance;letter-spacing:-.01em;color:var(--navy)}
h1{font-size:clamp(26px,4vw,38px);font-weight:800;line-height:1.1}
h2{font-size:19px;font-weight:700}
h3{font-size:16px;font-weight:700}
.label{font-family:var(--mono);font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--ink-2)}
.sheet{background:var(--sheet);border:1px solid var(--rule);border-radius:4px}
a{color:var(--link)}
select:focus-visible,button:focus-visible,a:focus-visible,[tabindex]:focus-visible{outline:2px solid var(--accent);outline-offset:2px}

.brandband{background:var(--navy);color:#fff;border-radius:4px;padding:22px 26px 24px;display:flex;flex-direction:column;gap:18px}
.bandtop{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px 20px}
.bandtop .logo{height:34px;width:auto;display:block}
.bandlabel{font-size:12px;font-weight:700;letter-spacing:.22em;text-transform:uppercase;color:#7FB8C4}
.brandband h1{color:#fff}
.brandband .label{color:#A9C2C9}
.brandband .meta .v{color:#fff}
.brandband .kw{background:rgba(255,255,255,.12);color:#fff}
.brandband .locnote{color:#fff;background:rgba(229,173,0,.18)}
.titleblock{display:grid;grid-template-columns:1fr auto;gap:18px 32px;align-items:end}
.titleblock .sub{color:#B6CBD1;margin-top:6px}
.kw{display:inline-block;font-family:var(--mono);font-size:14px;background:var(--accent-soft);color:var(--accent);padding:2px 8px;border-radius:3px}
.meta{display:grid;grid-template-columns:repeat(3,auto);gap:4px 22px}
.meta div{display:flex;flex-direction:column}
.meta .v{font-family:var(--mono);font-size:13px}
@media (max-width:760px){.titleblock{grid-template-columns:1fr}.meta{grid-template-columns:repeat(2,auto)}}

.metrics{display:grid;grid-template-columns:repeat(4,1fr);border:1px solid var(--rule);border-radius:4px;background:var(--sheet)}
.metric{padding:14px 18px;display:flex;flex-direction:column;gap:2px;min-width:0}
.metric+.metric{border-left:1px solid var(--rule)}
.metric .n{font-family:var(--display);font-size:32px;font-weight:800;font-variant-numeric:tabular-nums;line-height:1.1}
.metric .n small{font-size:15px;font-weight:600;color:var(--ink-2)}
.metric p{margin:0;color:var(--ink-2);font-size:13px}
@media (max-width:760px){.metrics{grid-template-columns:repeat(2,1fr)}.metric:nth-child(3){border-left:0}.metric:nth-child(n+3){border-top:1px solid var(--rule)}}

.locnote{margin-top:8px;font-size:13px;color:var(--ink);background:color-mix(in srgb,var(--r-mid) 18%,transparent);border-left:3px solid var(--r-mid);padding:6px 10px;border-radius:2px;max-width:70ch}
.portfolio{margin:0;font-size:14px;color:var(--ink-2)}
.portfolio b{color:var(--ink);font-variant-numeric:tabular-nums}
.locs{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:10px}
.loc{display:grid;grid-template-columns:auto minmax(0,1fr);gap:4px 12px;align-items:center;text-align:left;font:inherit;color:var(--ink);background:var(--sheet);border:1px solid var(--rule);border-radius:4px;padding:10px 12px;cursor:pointer}
.loc:hover{border-color:var(--ink-2)}
.loc[aria-pressed="true"]{border-color:var(--accent);box-shadow:inset 0 0 0 1px var(--accent);background:var(--accent-soft)}
.loc .mini{grid-row:span 3;display:grid;gap:2px}
.loc .mini i{width:9px;height:9px;border-radius:2px;display:block}
.loc .city{font-family:var(--display);font-weight:700;font-size:16px;line-height:1.2}
.loc .stat{font-size:12.5px;color:var(--ink-2);font-variant-numeric:tabular-nums}
.loc .stat b{color:var(--ink);font-weight:600}
.loc .nw{white-space:nowrap}

.plate{display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:0;overflow:hidden}
@media (max-width:960px){.plate{grid-template-columns:minmax(0,1fr)}}
.mapside{display:flex;flex-direction:column;min-width:0;border-right:1px solid var(--rule)}
@media (max-width:960px){.mapside{border-right:0;border-bottom:1px solid var(--rule)}}
.maphead{display:flex;flex-wrap:wrap;gap:10px 16px;align-items:center;justify-content:space-between;padding:14px 16px}
.maphead>*{min-width:0}
.viewas{display:flex;flex-wrap:wrap;align-items:center;gap:8px;min-width:0}
.viewas select{min-width:0;flex:1 1 200px;font:inherit;font-size:13px;color:var(--ink);background:var(--sheet);border:1px solid var(--rule);border-radius:3px;padding:5px 8px}
.mapframe{position:relative;width:100%;aspect-ratio:1/1;background:var(--soft);max-width:100%}
.mapframe img{position:absolute;inset:0;width:100%;height:100%;display:block;max-width:none}
.mapframe img[hidden]{display:none}
.mapframe svg{position:absolute;inset:0;width:100%;height:100%}
.pin{cursor:pointer}
.pin .dot{stroke:var(--pin-ring);stroke-width:2.5;filter:drop-shadow(0 1px 2px rgba(0,0,0,.45))}
.pin text{font-family:var(--display);font-weight:800;font-size:15px;fill:#fff;pointer-events:none;paint-order:stroke;stroke:rgba(0,0,0,.18);stroke-width:1px}
.pin .halo{fill:none;stroke:none}
.pin.sel .halo{stroke:#111;stroke-width:3}
.pin:focus{outline:none}
.pin:focus-visible .halo{stroke:#245c8f;stroke-width:3.5}
.home .hdot{fill:#245c8f;stroke:#fff;stroke-width:2.5;filter:drop-shadow(0 1px 2px rgba(0,0,0,.5))}
.home text,.flag text{font-family:var(--body);font-weight:600;font-size:11.5px;fill:#111;paint-order:stroke;stroke:#fff;stroke-width:3.5px;stroke-linejoin:round}
.biz{fill:#3a4440;stroke:#fff;stroke-width:1.5}
.biz.hl{fill:#245c8f}
.legend{display:flex;flex-wrap:wrap;gap:6px 16px;font-size:12.5px;color:var(--ink-2);padding:10px 16px 12px}
.legend span{display:inline-flex;align-items:center;gap:6px}
.legend label{display:inline-flex;align-items:center;gap:6px;cursor:pointer}
.sw{width:12px;height:12px;border-radius:50%;display:inline-block;border:2px solid #fff;box-shadow:0 0 0 1px var(--rule)}

.pack{display:flex;flex-direction:column;min-width:0}
.pack header{padding:14px 16px 10px;display:flex;flex-direction:column;gap:3px;border-bottom:1px solid var(--rule)}
.pack .where{font-size:13px;color:var(--ink-2)}
.pack .yourrank{display:inline-flex;align-items:center;gap:8px;font-size:13px;margin-top:4px}
.chip{display:inline-flex;align-items:center;justify-content:center;min-width:26px;height:26px;padding:0 6px;border-radius:13px;color:#fff;font-family:var(--display);font-weight:800;font-size:13px}
.cards{display:flex;flex-direction:column}
.card{display:grid;grid-template-columns:28px minmax(0,1fr);gap:4px 10px;padding:12px 16px;border-bottom:1px solid var(--soft)}
.card .pos{font-family:var(--display);font-weight:800;font-size:18px;color:var(--ink-2);line-height:1.25}
.card .nm{font-weight:600;color:var(--link);overflow-wrap:anywhere;line-height:1.3}
.card.me{background:var(--accent-soft)}
.card.me .nm{color:var(--ink)}
.card.focus .nm{text-decoration:underline;text-underline-offset:3px}
.card .rating{font-size:13px;color:var(--ink-2);display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.stars{color:var(--star);letter-spacing:1px;font-size:13px}
.stars .off{color:var(--rule)}
.card .sub{font-size:12.5px;color:var(--ink-2);overflow-wrap:anywhere}
.packhd{padding:10px 16px 4px;display:flex;justify-content:space-between;align-items:baseline}
.more{list-style:none;margin:0;padding:0 8px 6px}
.more li{display:grid;grid-template-columns:30px minmax(0,1fr) auto;gap:8px;align-items:baseline;padding:5px 8px;border-top:1px solid var(--soft);font-size:14px}
.more li .rk{font-family:var(--mono);color:var(--ink-2);text-align:right}
.more li .rv{font-family:var(--mono);font-size:12px;color:var(--ink-2);white-space:nowrap}
.more li.me{background:var(--accent-soft);font-weight:600;border-radius:3px}
.linkbtn{background:none;border:0;padding:0;font:inherit;font-size:13px;color:var(--link);cursor:pointer;text-decoration:underline}
.packfoot{padding:10px 16px 14px;display:flex;flex-direction:column;gap:6px;font-size:13px;margin-top:auto}
.note{font-size:12.5px;color:var(--ink-2);margin:0}

.tablewrap{overflow-x:auto}
table{border-collapse:collapse;width:100%;min-width:640px;font-size:14px}
th{font-family:var(--mono);font-size:11px;letter-spacing:.07em;text-transform:uppercase;color:var(--ink-2);text-align:left;font-weight:700;padding:10px 12px;border-bottom:1px solid var(--navy)}
td{padding:9px 12px;border-bottom:1px solid var(--soft);vertical-align:top}
td.num,th.num{text-align:right;font-family:var(--mono);font-variant-numeric:tabular-nums}
tr.me td{background:var(--accent-soft);font-weight:600}
tr.clickable{cursor:pointer}
tr.clickable:hover td{background:color-mix(in srgb,var(--accent-soft) 55%,transparent)}
.addr{display:block;font-size:12px;color:var(--ink-2);font-weight:400}
.bar{display:inline-block;height:8px;border-radius:2px;background:var(--r-top);vertical-align:middle;margin-left:8px}
.section{padding:18px 18px 14px;display:flex;flex-direction:column;gap:12px}
.findings{display:grid;grid-template-columns:repeat(3,minmax(0,1fr))}
.finding{padding:16px 18px;display:flex;flex-direction:column;gap:6px}
.finding+.finding{border-left:1px solid var(--rule)}
.finding p{margin:0;font-size:14px}
.tag{align-self:flex-start;font-family:var(--mono);font-size:10.5px;letter-spacing:.08em;text-transform:uppercase;padding:2px 6px;border-radius:2px;border:1px solid currentColor}
.tag.data{color:var(--r-top)}
.tag.read{color:#b7791f}
@media (max-width:860px){.findings{grid-template-columns:1fr}.finding+.finding{border-left:0;border-top:1px solid var(--rule)}}
.method{font-size:13px;color:var(--ink-2);display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:8px 28px}
.method p{margin:0}
.method b{color:var(--ink);font-weight:600}
@media (prefers-reduced-motion:no-preference){.pin .dot{transition:fill .25s ease}}
</style>
</head>
<body>
<div class="wrap">
  <header class="brandband">
   <div class="bandtop"><img class="logo" src="{{ $logoUri }}" alt="Aspire Digital Solutions"><span class="bandlabel">Local rank grids · {{ $region }}</span></div>
   <div class="titleblock">
    <div>
      <h1>{{ $full }}, <span id="h-city"></span></h1>
      <div class="sub"><span class="kw" id="h-kw"></span> &nbsp;<span id="h-addr"></span></div>
      <div class="locnote" id="h-note" hidden></div>
    </div>
    <div class="meta">
      <div><span class="label">Scanned</span><span class="v" id="m-date"></span></div>
      <div><span class="label">Grid</span><span class="v" id="m-grid"></span></div>
      <div><span class="label">Spacing</span><span class="v" id="m-space"></span></div>
      <div><span class="label">Device</span><span class="v">Mobile</span></div>
      <div><span class="label">Results per pin</span><span class="v">Top 100</span></div>
      <div><span class="label">Source</span><span class="v">DataForSEO</span></div>
    </div>
   </div>
  </header>

  <p class="portfolio" id="portfolio"></p>
  <nav class="locs" id="locs" aria-label="Choose a location"></nav>

  <section class="metrics" aria-label="Summary for {{ $short }}">
    <div class="metric"><span class="label">Average rank</span><span class="n" id="k-arp"></span><p>Mean Maps position across all pins</p></div>
    <div class="metric"><span class="label">In the 3-pack</span><span class="n" id="k-solv"></span><p>Pins where the listing ranks 1 to 3</p></div>
    <div class="metric"><span class="label">Ranked #1</span><span class="n" id="k-top1"></span><p>Pins where {{ $short }} is the first result</p></div>
    <div class="metric"><span class="label">Grid leader</span><span class="n" id="k-lead" style="font-size:20px;line-height:1.25;padding-top:6px"></span><p id="k-lead-sub"></p></div>
  </section>

  <section class="sheet plate">
    <div class="mapside">
      <div class="maphead">
        <h2 id="map-title">Where {{ $short }} ranks</h2>
        <div class="viewas">
          <label for="viewas" class="label">Show grid for</label>
          <select id="viewas"></select>
        </div>
      </div>
      <div class="mapframe" id="mapframe">
        <img id="basemap" alt="" src="">
        <svg id="map" viewBox="0 0 640 640" role="img" aria-label="Search points on a street map, each showing a Google Maps rank"></svg>
      </div>
      <div class="legend">
        <span><i class="sw" style="background:var(--r-top)"></i>1–3</span>
        <span><i class="sw" style="background:var(--r-mid)"></i>4–10</span>
        <span><i class="sw" style="background:var(--r-low)"></i>11–20</span>
        <span><i class="sw" style="background:var(--r-none)"></i>Not in top 20</span>
        <label><input type="checkbox" id="showbiz"> Show competitor locations</label>
      </div>
    </div>

    <aside class="pack" aria-live="polite">
      <header>
        <span class="label">Map pack at this pin</span>
        <h2 id="p-title"></h2>
        <span class="where" id="p-coords"></span>
        <span class="yourrank" id="p-rank"></span>
      </header>
      <div class="cards" id="p-cards"></div>
      <div class="packhd"><span class="label">More results</span><button class="linkbtn" id="p-toggle" type="button">Show 11–20</button></div>
      <ol class="more" id="p-more"></ol>
      <div class="packfoot">
        <a id="p-url" href="#" target="_blank" rel="noopener">Open this search in Google Maps</a>
        <p class="note">Click any pin on the map to see what Google showed from that spot. Your own results in the link may differ a little, since Google personalizes Maps.</p>
      </div>
    </aside>
  </section>

  <section class="sheet" aria-label="Key findings">
    <div class="findings">
      <div class="finding"><span class="tag data">From the scan</span><h3 id="f1h"></h3><p id="f1"></p></div>
      <div class="finding"><span class="tag data">From the scan</span><h3 id="f2h">Competitors within a half mile</h3><p id="f2"></p></div>
      <div class="finding"><span class="tag read">Interpretation</span><h3 id="f3h"></h3><p id="f3"></p></div>
    </div>
  </section>

  <section class="sheet section">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;align-items:baseline">
      <h2>Who else shows up</h2>
      <span class="note">Ranked by average position across the grid. Click a row to put its grid on the map.</span>
    </div>
    <div class="tablewrap">
      <table>
        <thead><tr><th>Business</th><th class="num">Avg rank</th><th class="num">3-pack pins</th><th class="num">#1 pins</th><th class="num">Rating</th><th class="num">Miles from {{ $short }}</th></tr></thead>
        <tbody id="comp-body"></tbody>
      </table>
    </div>
    <p class="note">Average rank counts a pin where the business is outside the top 20 as 21, so businesses that drop off part of the grid aren't flattered.</p>
  </section>

  <section class="sheet section">
    <h2>How this was measured</h2>
    <div class="method">
      <p><b>Pins.</b> <span id="m-pins"></span></p>
      <p><b>Search.</b> A Google Maps search for "<span id="m-kw"></span>" from each pin's exact coordinates, as a mobile user, at map zoom 14, with results not limited to the visible area.</p>
      <p><b>Rank.</b> The listing's position in Google's Maps results at that pin, matched by Google listing ID, so the client's other locations are not counted.</p>
      <p><b>Map.</b> Street map from Google Maps. Pins are placed at their exact scan coordinates. Ranking data from DataForSEO, about $<span id="m-cost"></span> for this scan.</p>
    </div>
  </section>
  <p class="note" style="text-align:center">Prepared by Aspire Digital Solutions · Ranking data from DataForSEO · Map data from Google</p>
</div>

<script>
const ALL = {!! $allJson !!};
const VIEW_BY = @js($viewBy);
const SHORT_NAME = @js($short);
const SITE_LABEL = @js($site);
const kwLabel = k => k.replace(/\b(sibo|eboo|aba|iv)\b/gi, m => m.toUpperCase()).replace(/^./, c => c.toUpperCase());
function mount(DATA, MAP){
  const $ = id => document.getElementById(id);
  ['viewas','showbiz','p-toggle'].forEach(id => { const o = $(id); const c = o.cloneNode(true); if (id==='showbiz') c.checked = o.checked; o.replaceWith(c); });
  $('viewas').textContent = '';
  $('h-city').textContent = DATA.location.replace(/,\s*[A-Z]{2}$/,'');
  $('basemap').alt = `Street map around ${DATA.address}`;
  $('h-kw').textContent = DATA.keyword; $('m-kw').textContent = DATA.keyword;
  $('h-note').hidden = !DATA.note; $('h-note').textContent = DATA.note || '';
  const T = DATA.targetCid, comps = DATA.comps, n = DATA.pins.length;
  const byCid = Object.fromEntries(comps.map(c => [c.cid, c]));
  const target = byCid[T];
  let view = T, showAll = false;
  let selPin = DATA.pins.reduce((a,p)=>{const da=Math.hypot(a.x,a.y), dp=Math.hypot(p.x,p.y); return (dp<da-1e-9 || (Math.abs(dp-da)<1e-9 && (target.ranks[p.id]||99)<(target.ranks[a.id]||99))) ? p : a;}, DATA.pins[0]).id;

  const shortName = s => s.replace(/\s+-\s+ABA Therapy.*$/i,'').replace(/\s+\|.*$/,'');
  const city = a => (a||'').split(',').slice(-2,-1)[0]?.trim() || '';
  const dup = new Set(), seen = {};
  comps.forEach(c => { const k = shortName(c.name); if (seen[k]) dup.add(k); seen[k] = 1; });
  const label = c => { const k = shortName(c.name); return dup.has(k) ? `${k} (${city(c.address)})` : k; };
  const nameFor = (cid, raw, addr) => byCid[cid] ? label(byCid[cid]) : (dup.has(shortName(raw)) ? `${shortName(raw)} (${city(addr)})` : shortName(raw));
  const color = r => r==null||r>20 ? 'var(--r-none)' : r<=3 ? 'var(--r-top)' : r<=10 ? 'var(--r-mid)' : 'var(--r-low)';
  const stars = v => { if (v==null) return ''; const f = Math.round(v); return `<span class="stars" aria-hidden="true">${'★'.repeat(f)}<span class="off">${'★'.repeat(5-f)}</span></span>`; };

  const TILE = 256*Math.pow(2, MAP.zoom);
  const wx = lng => (lng+180)/360*TILE;
  const wy = lat => { const s = Math.sin(lat*Math.PI/180); return (0.5 - Math.log((1+s)/(1-s))/(4*Math.PI))*TILE; };
  const cx0 = wx(MAP.center[1]), cy0 = wy(MAP.center[0]);
  const X = lng => MAP.w/2 + (wx(lng)-cx0), Y = lat => MAP.h/2 + (wy(lat)-cy0);

  const dt = new Date(DATA.scanned.replace(' +00:00','Z').replace(' ','T'));
  $('m-date').textContent = isNaN(dt) ? DATA.scanned : dt.toLocaleDateString('en-US',{month:'short',day:'numeric',year:'numeric'});
  $('m-grid').textContent = `${DATA.cols} × ${DATA.rows} (${n} pins)`;
  $('m-space').textContent = `${DATA.spacing} mi`;
  $('h-addr').textContent = DATA.address;
  const M = DATA.metrics;
  $('k-arp').textContent = M.found ? M.atrp.toFixed(2) : '20+';
  $('k-solv').innerHTML = `${Math.round(M.solv*n/100)} <small>of ${n} pins</small>`;
  $('k-top1').innerHTML = `${M.top1} <small>of ${n} pins</small>`;
  const dom = s => (s||'').replace(/^www\./,'').toLowerCase();
  const sib = c => c.cid!==T && !!c.domain && !!target.domain && dom(c.domain)===dom(target.domain);
  const ext = comps.filter(c=>!sib(c));
  const leader = ext[0];
  const rival = leader.cid===T ? ext[1] : leader;
  $('k-lead').textContent = leader.cid===T ? SHORT_NAME : label(leader);
  $('k-lead-sub').textContent = leader.cid===T ? `Best average rank. Next: ${label(rival)}, ${rival.atrp.toFixed(2)}` : `Avg rank ${leader.atrp.toFixed(2)} vs ${SHORT_NAME} ${M.found ? target.atrp.toFixed(2) : 'not in top 20'}`;
  const mid = (DATA.cols-1)/2;
  $('m-pins').textContent = `${n} points in a ${DATA.cols} × ${DATA.rows} grid, ${DATA.spacing} mile apart, with the center pin directly on the ${SITE_LABEL}.`;
  $('m-cost').textContent = (n*0.0006).toFixed(3);

  const rk = p => target.ranks[p.id] ?? 21;
  const avg = a => (a.reduce((s,v)=>s+v,0)/a.length);
  const edges = {
    north: DATA.pins.filter(p=>p.row===0), south: DATA.pins.filter(p=>p.row===DATA.rows-1),
    west: DATA.pins.filter(p=>p.col===0), east: DATA.pins.filter(p=>p.col===DATA.cols-1)};
  const inner = DATA.pins.filter(p=>p.row>0&&p.row<DATA.rows-1&&p.col>0&&p.col<DATA.cols-1);
  const ea = Object.fromEntries(Object.entries(edges).map(([k,v])=>[k,avg(v.map(rk))]));
  const order = Object.keys(ea).sort((a,b)=>ea[b]-ea[a]);
  const pair = new Set(order.slice(0,2));
  const diag = (pair.has('south')&&pair.has('west'))?'southwest':(pair.has('south')&&pair.has('east'))?'southeast':(pair.has('north')&&pair.has('west'))?'northwest':(pair.has('north')&&pair.has('east'))?'northeast':order[0];
  const centerRank = rk(DATA.pins.find(p=>p.row===mid&&p.col===mid));
  const maxR = Math.max(...DATA.pins.map(rk));
  const others = comps.filter(c=>c.cid!==T && !sib(c)).sort((a,b)=>a.dist-b.dist);
  const closest = others[0];
  const deep = DATA.deep || {};
  if (M.found===0) {
    const anyDeep = Object.values(deep).filter(v=>v);
    $('f1h').textContent = `Not in the top 20 at any pin`;
    $('f1').textContent = `This listing doesn't appear in Google's top 20 for "${DATA.keyword}" at any of the ${n} pins, including the pin on its own address.` + (anyDeep.length ? ` It shows up further down at ${anyDeep.length} pins (best #${Math.min(...anyDeep)}).` : ` It isn't in the top 100 at any pin either.`) + (() => { const rc = DATA.pins.map(p=>p.n_results||0); const lo = Math.min(...rc), hi = Math.max(...rc); return hi < 20 ? ` Google returned only ${lo===hi ? lo : lo+' to '+hi} business${hi===1?'':'es'} per pin for this search, so the field is small.` : ''; })();
  } else if (maxR===1) {
    $('f1h').textContent = `#1 at every pin`;
    $('f1').textContent = `${SHORT_NAME} is the first Maps result at all ${n} pins, out to ${(DATA.cols-1)/2*DATA.spacing} miles in every direction.` + (closest ? ` The closest competing listing in these results is ${closest.dist.toFixed(1)} miles away.` : '');
  } else if (maxR<=3) {
    $('f1h').textContent = `In the 3-pack at every pin`;
    const non1 = DATA.pins.filter(p=>rk(p)>1);
    $('f1').textContent = `${SHORT_NAME} ranks #1 at ${n-non1.length} of ${n} pins and never drops below #${maxR}. The pins where it isn't #1 are on the ${order[0]} edge (average #${ea[order[0]].toFixed(1)}).`;
  } else {
    $('f1h').textContent = `Strongest near the ${SITE_LABEL}, weakest to the ${diag}`;
    const edgeTxt = order.map(k=>`${k} #${ea[k].toFixed(1)}`).join(', ');
    const worst = DATA.pins.filter(p=>rk(p)>=Math.min(10, maxR)).sort((a,b)=>rk(b)-rk(a)).slice(0,5);
    const far = worst.every(p=>Math.hypot(p.x,p.y)>=2-1e-6);
    $('f1').textContent = `${SHORT_NAME} ranks #${centerRank} at the ${SITE_LABEL} and averages #${avg(inner.map(rk)).toFixed(1)} across the inner ring of pins. By outer edge, averages are ${edgeTxt}.` + (worst.length ? ` Its weakest pins (#${worst.map(rk).join(', #')}) are ${far?'all 2 or more miles out':'mostly toward the edges'}.` : '');
  }
  const near = others.filter(c=>c.dist<=0.55);
  const words = ['No','One','Two','Three','Four','Five','Six'];
  const rv = c => c.votes ? `${c.votes} reviews` : 'no reviews';
  $('f2h').textContent = `${words[near.length]||near.length} competitor${near.length===1?'':'s'} within about a half mile`;
  $('f2').textContent = (near.length ? near.map(c=>`${label(c)} (${c.dist<0.1?'across the street':c.dist.toFixed(1)+' mi'})`).join(', ') + '.' : (closest ? `The closest competing listing in these results is ${label(closest)}, ${closest.dist.toFixed(1)} miles away.` : '')) + ` ${label(rival)} makes the 3-pack at ${Math.round(rival.solv*n/100)} pins to ${SHORT_NAME}'s ${Math.round(target.solv*n/100)}.`;
  const tv = target.votes||0, rvn = rival.votes||0;
  if (M.found===0) {
    const cats = {}; comps.filter(c=>c.cid!==T && c.category).forEach(c => cats[c.category] = (cats[c.category]||0)+1);
    const topCats = Object.entries(cats).sort((x,y)=>y[1]-x[1]).slice(0,2).map(e=>e[0]);
    $('f3h').textContent = 'Not matched to this search';
    $('f3').textContent = `This isn't a ranking gap. Google isn't returning the listing for "${DATA.keyword}" at all` + (target.votes ? `, even with ${target.votes} reviews` : '') + `.` +
      (target.category ? ` The listing's primary category is ${target.category}` + (topCats.length ? `; the businesses that do appear are mostly ${topCats.join(' or ')}.` : '.') : '') +
      ` Adding this service to the Google listing, mentioning it in the listing description, and linking it to a dedicated service page are the usual first steps. The scan can't confirm which of these Google is missing.`;
  } else if (leader.cid===T) {
    const gap = rival.atrp - target.atrp;
    $('f3h').textContent = gap < 0.75 ? 'A narrow lead' : 'A clear lead';
    $('f3').textContent = `${SHORT_NAME} leads the grid (average #${target.atrp.toFixed(2)} vs #${rival.atrp.toFixed(2)} for ${label(rival)}).` + (tv < rvn
      ? ` It does so with ${tv} Google reviews to ${rvn} for ${label(rival)}. The scan can't show what drives rankings, but the review gap is the most visible difference between the two listings and the most direct thing ${SHORT_NAME} can change.`
      : ` It also has more Google reviews (${tv} vs ${rv(rival)}), so reviews aren't an obvious weak spot here.`);
  } else {
    $('f3h').textContent = `${label(rival)} leads this grid`;
    $('f3').textContent = `${label(rival)} averages #${rival.atrp.toFixed(2)} to ${SHORT_NAME}'s #${target.atrp.toFixed(2)}.` + (tv < rvn
      ? ` ${SHORT_NAME} has ${tv} Google reviews to its ${rvn}. The scan can't prove reviews cause the gap, but review count is the most visible difference between the two listings.`
      : ` ${SHORT_NAME} has as many or more reviews (${tv} vs ${rvn}), so review count doesn't explain the gap.` + (rival.dist < 0.5 ? ` The leader is only ${rival.dist.toFixed(1)} miles away, so the two listings compete for the same searchers. Comparing primary category, listing name and the website page each listing links to is the next step.` : ` Comparing primary category, listing name and the website page each listing links to is the next step.`));
  }

  const sel = $('viewas');
  comps.forEach(c => { const o = document.createElement('option'); o.value = c.cid; o.textContent = c.cid===T ? `${SHORT_NAME} (client)` : label(c); sel.appendChild(o); });
  sel.value = T;
  sel.addEventListener('change', () => { view = sel.value; render(); });
  $('showbiz').addEventListener('change', render);
  $('p-toggle').addEventListener('click', () => { showAll = !showAll; renderPack(); });

  const svg = $('map'), NS = 'http://www.w3.org/2000/svg';
  svg.setAttribute('viewBox', `0 0 ${MAP.w} ${MAP.h}`); $('mapframe').style.aspectRatio = `${MAP.w}/${MAP.h}`;
  const el = (t, a, parent) => { const e = document.createElementNS(NS,t); for (const k in a) e.setAttribute(k,a[k]); (parent||svg).appendChild(e); return e; };
  const hasBase = !!MAP.src; if (hasBase) $('basemap').src = MAP.src; $('basemap').hidden = !hasBase;

  function render(){
    svg.textContent = '';
    if (!hasBase) {
      for (let x=0;x<=MAP.w;x+=40) el('line',{x1:x,x2:x,y1:0,y2:MAP.h,stroke:'var(--rule)','stroke-width':1});
      for (let y=0;y<=MAP.h;y+=40) el('line',{y1:y,y2:y,x1:0,x2:MAP.w,stroke:'var(--rule)','stroke-width':1});
    }
    const focus = byCid[view];
    if ($('showbiz').checked || view!==T) {
      comps.forEach(c => {
        if (c.cid===T) return;
        if (!$('showbiz').checked && c.cid!==view) return;
        const x = X(c.lng), y = Y(c.lat); if (x<0||x>MAP.w||y<0||y>MAP.h) return;
        const b = el('rect',{x:x-5,y:y-5,width:10,height:10,transform:`rotate(45 ${x} ${y})`,class:'biz'+(c.cid===view?' hl':'')});
        el('title',{},b).textContent = `${label(c)}, ${c.address}`;
        if (c.cid===view) { const f = el('g',{class:'flag'}); el('text',{x:x+9,y:y-8},f).textContent = label(c); }
      });
    }
    const hx = X(target.lng), hy = Y(target.lat);
    const h = el('g',{class:'home'});
    const onPin = DATA.pins.some(p => Math.hypot(X(p.lng)-hx, Y(p.lat)-hy) < 4);
    if (!onPin) el('circle',{cx:hx,cy:hy,r:7,class:'hdot'},h);
    el('text', onPin ? {x:hx, y:hy+37, 'text-anchor':'middle'} : {x:hx+11, y:hy+4}, h).textContent = SHORT_NAME;

    DATA.pins.forEach(p => {
      const r = focus.ranks[p.id];
      const x = X(p.lng), y = Y(p.lat);
      const g = el('g',{class:'pin'+(p.id===selPin?' sel':''),tabindex:0,role:'button','aria-label':`${r?('Rank '+r):'Not in top 20'} at this pin`});
      el('circle',{cx:x,cy:y,r:21,class:'halo'},g);
      el('circle',{cx:x,cy:y,r:17,class:'dot',fill:color(r)},g);
      el('text',{x,y:y+5.5,'text-anchor':'middle'},g).textContent = r ? r : '20+';
      const pick = () => { selPin = p.id; showAll = false; render(); };
      g.addEventListener('click', pick);
      g.addEventListener('keydown', e => { if (e.key==='Enter'||e.key===' ') { e.preventDefault(); pick(); } });
    });
    $('map-title').textContent = view===T ? `Where ${SHORT_NAME} ranks` : `Where ${label(focus)} ranks`;
    renderPack(); renderTable();
  }

  function renderPack(){
    const p = DATA.pins.find(q=>q.id===selPin);
    const ns = p.y>0.01?`${Math.abs(p.y)} mi north`:p.y<-0.01?`${Math.abs(p.y)} mi south`:'';
    const ew = p.x>0.01?`${Math.abs(p.x)} mi east`:p.x<-0.01?`${Math.abs(p.x)} mi west`:'';
    $('p-title').textContent = (ns||ew) ? [ns,ew].filter(Boolean).join(', ') + ` of the ${SITE_LABEL}` : `At the ${SITE_LABEL}`;
    $('p-coords').textContent = `${p.lat.toFixed(5)}, ${p.lng.toFixed(5)}`;
    const tr = target.ranks[p.id];
    $('p-rank').innerHTML = `<span class="chip" style="background:${color(tr)}">${tr??'20+'}</span> ${SHORT_NAME}'s rank here`;
    const cards = $('p-cards'); cards.textContent = '';
    p.top.slice(0,3).forEach(t => {
      const d = document.createElement('div');
      d.className = 'card' + (t.c===T?' me':(t.c===view?' focus':''));
      d.innerHTML = `<span class="pos">${t.r}</span><div><div class="nm"></div><div class="rating">${t.s?`<b>${t.s.toFixed(1)}</b> ${stars(t.s)} <span>(${t.v})</span>`:'No reviews'}</div><div class="sub"></div></div>`;
      d.querySelector('.nm').textContent = nameFor(t.c, t.n, t.a);
      d.querySelector('.sub').textContent = [t.cat, t.a].filter(Boolean).join(' · ');
      cards.appendChild(d);
    });
    const more = $('p-more'); more.textContent = '';
    p.top.slice(3, showAll?20:10).forEach(t => {
      const li = document.createElement('li'); if (t.c===T) li.className='me';
      li.innerHTML = `<span class="rk">${t.r}</span><span class="nm"></span><span class="rv">${t.s?`★ ${t.s} · ${t.v}`:'no reviews'}</span>`;
      li.querySelector('.nm').textContent = nameFor(t.c, t.n, t.a);
      more.appendChild(li);
    });
    $('p-toggle').textContent = showAll ? 'Show fewer' : 'Show 11–20';
    $('p-url').href = p.url;
  }

  function renderTable(){
    const body = $('comp-body'); body.textContent='';
    comps.slice(0,10).forEach(c => {
      const tr = document.createElement('tr');
      tr.className = 'clickable' + (c.cid===T?' me':''); tr.tabIndex = 0;
      const top3 = Math.round(c.solv*n/100);
      tr.innerHTML = `<td><span class="nm"></span><span class="addr"></span></td><td class="num">${c.atrp.toFixed(2)}</td><td class="num">${top3}<span class="bar" style="width:${top3*3}px"></span></td><td class="num">${c.top1}</td><td class="num">${c.rating?`${c.rating} (${c.votes})`:'none'}</td><td class="num">${c.cid===T?'0':c.dist.toFixed(1)}</td>`;
      tr.querySelector('.nm').textContent = c.cid===T ? SHORT_NAME : label(c);
      tr.querySelector('.addr').textContent = (c.address||'') + (sib(c) ? ' · same practice (links to the same website)' : '');
      const go = () => { view = c.cid; sel.value = c.cid; render(); $('mapframe').scrollIntoView({block:'center'}); };
      tr.addEventListener('click', go);
      tr.addEventListener('keydown', e => { if (e.key==='Enter') go(); });
      body.appendChild(tr);
    });
  }
  render();
}

(function(){
  const nav = document.getElementById('locs');
  const col = r => r==null||r>20 ? 'var(--r-none)' : r<=3 ? 'var(--r-top)' : r<=10 ? 'var(--r-mid)' : 'var(--r-low)';
  ALL.forEach(L => {
    const D = L.data, tgt = D.comps.find(c=>c.cid===D.targetCid), n = D.pins.length;
    const b = document.createElement('button'); b.type = 'button'; b.className = 'loc'; b.dataset.slug = L.slug;
    b.innerHTML = `<span class="mini" style="grid-template-columns:repeat(${D.cols},9px)">${D.pins.map(p=>`<i style="background:${col(tgt.ranks[p.id])}"></i>`).join('')}</span>
      <span class="city"></span><span class="stat">Avg rank <b>${D.metrics.found ? D.metrics.atrp.toFixed(2) : '20+'}</b></span><span class="stat"><span class="nw">3-pack <b>${Math.round(D.metrics.solv*n/100)}/${n}</b></span> · <span class="nw">#1 <b>${D.metrics.top1}</b></span></span>`;
    b.querySelector('.city').textContent = VIEW_BY==='keyword' ? kwLabel(D.keyword) : D.location.replace(/,\s*[A-Z]{2}$/,'');
    b.addEventListener('click', () => { if (location.hash.slice(1) !== L.slug) location.hash = L.slug; else show(L.slug); });
    nav.appendChild(b);
  });
  const tot = ALL.reduce((a,L)=>{const D=L.data,n=D.pins.length; a.pins+=n; a.top3+=Math.round(D.metrics.solv*n/100); a.top1+=D.metrics.top1; a.sum+=D.metrics.atrp*n; return a;},{pins:0,top3:0,top1:0,sum:0});
  document.getElementById('portfolio').innerHTML = `<b>${ALL.length}</b> ${VIEW_BY==='keyword' ? 'keywords' : 'locations'} · <b>${tot.pins}</b> pins scanned · in the 3-pack at <b>${tot.top3}</b> (${Math.round(100*tot.top3/tot.pins)}%) · #1 at <b>${tot.top1}</b> · average rank across all grids <b>${(tot.sum/tot.pins).toFixed(2)}</b>`;
  function show(slug){
    const L = ALL.find(l=>l.slug===slug) || ALL[0];
    mount(L.data, L.map);
    nav.querySelectorAll('.loc').forEach(b => b.setAttribute('aria-pressed', String(b.dataset.slug===L.slug)));
  }
  window.addEventListener('hashchange', () => show(location.hash.slice(1)));
  show(location.hash.slice(1) || ALL[0].slug);
})();
</script>
</body>
</html>

