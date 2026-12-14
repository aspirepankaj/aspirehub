<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>{{ $title ?? 'Aspire Local Rank Grids' }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;600;700;800&display=swap">
@livewireStyles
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
body{margin:0;background:var(--paper);color:var(--ink);font-family:var(--body);font-size:15px;line-height:1.5;
  padding-left:max(16px,env(safe-area-inset-left,0px));padding-right:max(16px,env(safe-area-inset-right,0px));padding-bottom:48px}
.appnav{background:#0b1a30;color:#fff;margin-inline:calc(-1 * max(16px,env(safe-area-inset-left,0px)));margin-bottom:20px;border-bottom:1px solid rgba(255,255,255,.12)}
.appnav-inner{max-width:1240px;margin:0 auto;padding:10px 16px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px}
.appnav-links{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.appnav a,.appnav button{font:inherit;font-size:13px;font-weight:600;text-decoration:none;color:#D6E4E8;padding:6px 11px;border-radius:4px;border:1px solid transparent;background:transparent;cursor:pointer}
.appnav a:hover,.appnav button:hover{background:rgba(255,255,255,.1);color:#fff}
.appnav a.active{background:var(--accent);color:#fff}
.appnav-tag{font-size:11px;letter-spacing:.1em;text-transform:uppercase;color:#7FB8C4;font-weight:700}

.wrap{max-width:1240px;margin:0 auto;display:flex;flex-direction:column;gap:22px}
.wrap>*{min-width:0}
h1,h2,h3{font-family:var(--display);margin:0;text-wrap:balance;letter-spacing:-.01em;color:var(--navy)}
h1{font-size:clamp(26px,4vw,38px);font-weight:800;line-height:1.1}
h2{font-size:19px;font-weight:700}
h3{font-size:16px;font-weight:700}
.label{font-family:var(--mono);font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--ink-2)}
.sheet{background:var(--sheet);border:1px solid var(--rule);border-radius:4px}
a{color:var(--link)}
select:focus-visible,button:focus-visible,a:focus-visible,input:focus-visible,textarea:focus-visible,[tabindex]:focus-visible{outline:2px solid var(--accent);outline-offset:2px}

.toolbar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding:12px 16px;background:var(--sheet);border:1px solid var(--rule);border-radius:4px}
.toolbar-group{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.btn{font:inherit;font-size:13px;font-weight:600;padding:6px 12px;border-radius:4px;border:1px solid var(--rule);background:var(--sheet);color:var(--ink);cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none}
.btn:hover{border-color:var(--ink-2);background:var(--soft)}
.btn-primary{background:var(--accent);border-color:var(--accent);color:#fff}
.btn-primary:hover{background:var(--link);border-color:var(--link)}
.btn-navy{background:var(--navy);border-color:var(--navy);color:#fff}
.btn-navy:hover{background:var(--navy-soft);border-color:var(--navy-soft)}
.input,select.ctrl{font:inherit;font-size:13.5px;color:var(--ink);background:var(--sheet);border:1px solid var(--rule);border-radius:4px;padding:7px 10px}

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
.formgrid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}
.field{display:flex;flex-direction:column;gap:4px}
.alert{padding:10px 14px;border-radius:4px;font-size:13.5px;border:1px solid}
.alert-err{background:#fdf2f2;border-color:#f5c2c7;color:#842029}
.alert-ok{background:#edf7f1;border-color:#badbcc;color:#0f5132}
.logbox{background:#0f172a;color:#e2e8f0;font-family:monospace;font-size:12.5px;padding:12px 14px;border-radius:4px;white-space:pre-wrap;max-height:260px;overflow:auto}
</style>
</head>
<body>
<nav class="appnav">
  <div class="appnav-inner">
    <div style="display:flex;align-items:center;gap:12px">
      <img src="{{ asset('images/aspire-logo.png') }}" alt="Aspire" style="height:24px;width:auto">
      <span class="appnav-tag">Laravel + Livewire · File Storage</span>
    </div>
    <div class="appnav-links">
      <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" wire:navigate>Dashboard</a>
      <a href="{{ route('tools') }}" class="{{ request()->routeIs('tools') ? 'active' : '' }}" wire:navigate>Scanner &amp; Lookup Tools</a>
    </div>
  </div>
</nav>

{{ $slot }}

@livewireScripts
</body>
</html>

