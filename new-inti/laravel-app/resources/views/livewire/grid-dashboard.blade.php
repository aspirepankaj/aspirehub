@php
  use App\Services\LocalGridService;
@endphp

<div class="wrap">
  {{-- Project selector + Export toolbar --}}
  <div class="toolbar">
    <div class="toolbar-group">
      <label for="project-select" class="label">Scan Folder</label>
      @if(!empty($projects))
        <select id="project-select" class="ctrl" wire:model.live="projectId">
          @foreach($projects as $p)
            <option value="{{ $p['id'] }}">
              {{ $p['title'] }} ({{ $p['id'] }}) — {{ $p['ready_runs'] }}/{{ $p['total_runs'] }} ready
            </option>
          @endforeach
        </select>
      @else
        <span class="note">No <code>meta.json</code> projects found in <code>storage/app/grids</code>.</span>
      @endif
    </div>

    @if($activeRun)
      <div class="toolbar-group">
        <button type="button" class="btn btn-navy" wire:click="downloadHtml" wire:loading.attr="disabled">
          Download Standalone HTML
        </button>
        <button type="button" class="btn" wire:click="downloadCsv('pins')">pins.csv</button>
        <button type="button" class="btn" wire:click="downloadCsv('locations')">locations.csv</button>
        <button type="button" class="btn" wire:click="downloadCsv('competitors')">competitors.csv</button>
      </div>
    @endif
  </div>

  @if($notice)
    <div class="alert alert-err">{{ $notice }}</div>
  @endif

  @if(!$activeRun)
    <div class="sheet section">
      <h2>No collected grid data yet</h2>
      <p class="note">
        Run a scan and collect results from <a href="{{ route('tools') }}" wire:navigate>Scanner &amp; Lookup Tools</a>
        or via Artisan CLI (<code>php artisan grid:scan</code> &amp; <code>php artisan grid:collect</code>).
      </p>
    </div>
  @else
    @php
      $meta = $built['meta'];
      $all = $built['all'];
      $data = $activeRun['data'];
      $map = $activeRun['map'];
      $short = $meta['short'] ?? $data['client'];
      $full = $meta['full'] ?? $data['client'];
      $region = $meta['region'] ?? '';
      $site = $meta['site'] ?? 'location';
      $viewBy = $meta['view_by'] ?? 'location';
      $n = count($data['pins']);
      $cityTitle = preg_replace('/,\s*[A-Z]{2}$/', '', (string) $data['location']);
      $scannedFormatted = $data['scanned'] ?? '';
      if ($scannedFormatted !== '') {
          try {
              $scannedFormatted = \Carbon\Carbon::parse($scannedFormatted)->format('M j, Y');
          } catch (\Throwable) {
              // keep raw
          }
      }
      $metrics = $data['metrics'];
      $target = $analysis['target'];
      $leader = $analysis['leader'];
      $rival = $analysis['rival'];
      $labels = $analysis['labels'];
      $siblings = $analysis['siblings'];
      $nameFor = $analysis['nameFor'];
      $targetCid = (string) $data['targetCid'];
      $focus = $analysis['byCid'][$viewCid] ?? $target;
    @endphp

    <header class="brandband">
      <div class="bandtop">
        <img class="logo" src="{{ asset('images/aspire-logo.png') }}" alt="Aspire Digital Solutions">
        <span class="bandlabel">Local rank grids · {{ $region }}</span>
      </div>
      <div class="titleblock">
        <div>
          <h1>{{ $full }}, <span>{{ $cityTitle }}</span></h1>
          <div class="sub">
            <span class="kw">{{ $data['keyword'] }}</span> &nbsp;<span>{{ $data['address'] }}</span>
          </div>
          @if(!empty($data['note']))
            <div class="locnote">{{ $data['note'] }}</div>
          @endif
        </div>
        <div class="meta">
          <div><span class="label">Scanned</span><span class="v">{{ $scannedFormatted }}</span></div>
          <div><span class="label">Grid</span><span class="v">{{ $data['cols'] }} × {{ $data['rows'] }} ({{ $n }} pins)</span></div>
          <div><span class="label">Spacing</span><span class="v">{{ $data['spacing'] }} mi</span></div>
          <div><span class="label">Device</span><span class="v">Mobile</span></div>
          <div><span class="label">Results per pin</span><span class="v">Top 100</span></div>
          <div><span class="label">Source</span><span class="v">DataForSEO</span></div>
        </div>
      </div>
    </header>

    <p class="portfolio">
      <b>{{ $portfolio['count'] }}</b> {{ $portfolio['label'] }} ·
      <b>{{ $portfolio['pins'] }}</b> pins scanned ·
      in the 3-pack at <b>{{ $portfolio['top3'] }}</b> ({{ $portfolio['pct'] }}%) ·
      #1 at <b>{{ $portfolio['top1'] }}</b> ·
      average rank across all grids <b>{{ $portfolio['avg'] }}</b>
    </p>

    <nav class="locs" aria-label="Choose a location">
      @foreach($all as $run)
        @php
          $rd = $run['data'];
          $rn = count($rd['pins']);
          $rTarget = null;
          foreach ($rd['comps'] as $rc) {
              if ((string) $rc['cid'] === (string) $rd['targetCid']) {
                  $rTarget = $rc;
                  break;
              }
          }
          $cardTitle = $viewBy === 'keyword'
              ? LocalGridService::kwLabel((string) $rd['keyword'])
              : preg_replace('/,\s*[A-Z]{2}$/', '', (string) $rd['location']);
          $pressed = $run['slug'] === $activeRun['slug'] ? 'true' : 'false';
        @endphp
        <button
          type="button"
          class="loc"
          wire:key="run-{{ $run['slug'] }}"
          wire:click="selectRun('{{ $run['slug'] }}')"
          aria-pressed="{{ $pressed }}"
        >
          <span class="mini" style="grid-template-columns:repeat({{ $rd['cols'] }},9px)">
            @foreach($rd['pins'] as $mp)
              @php $mr = $rTarget['ranks'][$mp['id']] ?? null; @endphp
              <i style="background:{{ LocalGridService::rankColor($mr !== null ? (int) $mr : null) }}"></i>
            @endforeach
          </span>
          <span class="city">{{ $cardTitle }}</span>
          <span class="stat">Avg rank <b>{{ $rd['metrics']['found'] ? number_format((float) $rd['metrics']['atrp'], 2) : '20+' }}</b></span>
          <span class="stat">
            <span class="nw">3-pack <b>{{ (int) round((float) $rd['metrics']['solv'] * $rn / 100) }}/{{ $rn }}</b></span> ·
            <span class="nw">#1 <b>{{ $rd['metrics']['top1'] }}</b></span>
          </span>
        </button>
      @endforeach
    </nav>

    <section class="metrics" aria-label="Summary for {{ $short }}">
      <div class="metric">
        <span class="label">Average rank</span>
        <span class="n">{{ $metrics['found'] ? number_format((float) $metrics['atrp'], 2) : '20+' }}</span>
        <p>Mean Maps position across all pins</p>
      </div>
      <div class="metric">
        <span class="label">In the 3-pack</span>
        <span class="n">{{ (int) round((float) $metrics['solv'] * $n / 100) }} <small>of {{ $n }} pins</small></span>
        <p>Pins where the listing ranks 1 to 3</p>
      </div>
      <div class="metric">
        <span class="label">Ranked #1</span>
        <span class="n">{{ $metrics['top1'] }} <small>of {{ $n }} pins</small></span>
        <p>Pins where {{ $short }} is the first result</p>
      </div>
      <div class="metric">
        <span class="label">Grid leader</span>
        <span class="n" style="font-size:20px;line-height:1.25;padding-top:6px">
          {{ (string) $leader['cid'] === $targetCid ? $short : ($labels[(string) $leader['cid']] ?? $leader['name']) }}
        </span>
        <p>
          @if((string) $leader['cid'] === $targetCid)
            Best average rank. Next: {{ $labels[(string) $rival['cid']] ?? $rival['name'] }}, {{ number_format((float) $rival['atrp'], 2) }}
          @else
            Avg rank {{ number_format((float) $leader['atrp'], 2) }} vs {{ $short }} {{ $metrics['found'] ? number_format((float) $target['atrp'], 2) : 'not in top 20' }}
          @endif
        </p>
      </div>
    </section>

    <section class="sheet plate">
      <div class="mapside">
        <div class="maphead">
          <h2>
            {{ $viewCid === $targetCid ? "Where {$short} ranks" : 'Where ' . ($labels[$viewCid] ?? $focus['name']) . ' ranks' }}
          </h2>
          <div class="viewas">
            <label for="viewas" class="label">Show grid for</label>
            <select id="viewas" wire:model.live="viewCid">
              @foreach($data['comps'] as $c)
                @php $cid = (string) $c['cid']; @endphp
                <option value="{{ $cid }}">
                  {{ $cid === $targetCid ? "{$short} (client)" : ($labels[$cid] ?? $c['name']) }}
                </option>
              @endforeach
            </select>
          </div>
        </div>

        <div class="mapframe" style="aspect-ratio: {{ $map['w'] }} / {{ $map['h'] }}">
          @if(!empty($map['src']))
            <img src="{{ $map['src'] }}" alt="Street map around {{ $data['address'] }}">
          @endif
          <svg viewBox="0 0 {{ $map['w'] }} {{ $map['h'] }}" role="img" aria-label="Search points on a street map, each showing a Google Maps rank">
            @if(empty($map['src']))
              @for($x = 0; $x <= $map['w']; $x += 40)
                <line x1="{{ $x }}" x2="{{ $x }}" y1="0" y2="{{ $map['h'] }}" stroke="var(--rule)" stroke-width="1" />
              @endfor
              @for($y = 0; $y <= $map['h']; $y += 40)
                <line y1="{{ $y }}" y2="{{ $y }}" x1="0" x2="{{ $map['w'] }}" stroke="var(--rule)" stroke-width="1" />
              @endfor
            @endif

            @foreach($projectedComps as $pc)
              <rect
                x="{{ $pc['svg_x'] - 5 }}"
                y="{{ $pc['svg_y'] - 5 }}"
                width="10"
                height="10"
                transform="rotate(45 {{ $pc['svg_x'] }} {{ $pc['svg_y'] }})"
                class="biz {{ $pc['highlight'] ? 'hl' : '' }}"
              >
                <title>{{ $pc['label'] }}, {{ $pc['address'] }}</title>
              </rect>
              @if($pc['highlight'])
                <g class="flag">
                  <text x="{{ $pc['svg_x'] + 9 }}" y="{{ $pc['svg_y'] - 8 }}">{{ $pc['label'] }}</text>
                </g>
              @endif
            @endforeach

            @if($homePoint)
              <g class="home">
                @if(!$homeOnPin)
                  <circle cx="{{ $homePoint['x'] }}" cy="{{ $homePoint['y'] }}" r="7" class="hdot" />
                @endif
                <text
                  x="{{ $homeOnPin ? $homePoint['x'] : $homePoint['x'] + 11 }}"
                  y="{{ $homeOnPin ? $homePoint['y'] + 37 : $homePoint['y'] + 4 }}"
                  @if($homeOnPin) text-anchor="middle" @endif
                >{{ $short }}</text>
              </g>
            @endif

            @foreach($projectedPins as $pp)
              @php
                $isSel = $pp['id'] === $selectedPin['id'];
                $rkLabel = $pp['focus_rank'] ? ('Rank ' . $pp['focus_rank']) : 'Not in top 20';
              @endphp
              <g
                class="pin {{ $isSel ? 'sel' : '' }}"
                tabindex="0"
                role="button"
                aria-label="{{ $rkLabel }} at this pin"
                wire:key="pin-{{ $activeRun['slug'] }}-{{ $pp['id'] }}"
                wire:click="selectPin('{{ $pp['id'] }}')"
                wire:keydown.enter="selectPin('{{ $pp['id'] }}')"
              >
                <circle cx="{{ $pp['svg_x'] }}" cy="{{ $pp['svg_y'] }}" r="21" class="halo" />
                <circle cx="{{ $pp['svg_x'] }}" cy="{{ $pp['svg_y'] }}" r="17" class="dot" fill="{{ $pp['fill'] }}" />
                <text x="{{ $pp['svg_x'] }}" y="{{ $pp['svg_y'] + 5.5 }}" text-anchor="middle">{{ $pp['focus_rank'] ?? '20+' }}</text>
              </g>
            @endforeach
          </svg>
        </div>

        <div class="legend">
          <span><i class="sw" style="background:var(--r-top)"></i>1–3</span>
          <span><i class="sw" style="background:var(--r-mid)"></i>4–10</span>
          <span><i class="sw" style="background:var(--r-low)"></i>11–20</span>
          <span><i class="sw" style="background:var(--r-none)"></i>Not in top 20</span>
          <label><input type="checkbox" wire:model.live="showCompetitors"> Show competitor locations</label>
        </div>
      </div>

      @php
        $py = (float) $selectedPin['y'];
        $px = (float) $selectedPin['x'];
        $ns = $py > 0.01 ? (abs($py) . ' mi north') : ($py < -0.01 ? (abs($py) . ' mi south') : '');
        $ew = $px > 0.01 ? (abs($px) . ' mi east') : ($px < -0.01 ? (abs($px) . ' mi west') : '');
        $dirParts = array_filter([$ns, $ew]);
        $pinTitle = !empty($dirParts) ? (implode(', ', $dirParts) . " of the {$site}") : "At the {$site}";
        $targetPinRank = $target['ranks'][$selectedPin['id']] ?? null;
        $top3 = array_slice($selectedPin['top'] ?? [], 0, 3);
        $moreLimit = $showAllResults ? 17 : 7;
        $moreList = array_slice($selectedPin['top'] ?? [], 3, $moreLimit);
      @endphp

      <aside class="pack" aria-live="polite">
        <header>
          <span class="label">Map pack at this pin</span>
          <h2>{{ $pinTitle }}</h2>
          <span class="where">{{ number_format((float) $selectedPin['lat'], 5) }}, {{ number_format((float) $selectedPin['lng'], 5) }}</span>
          <span class="yourrank">
            <span class="chip" style="background:{{ LocalGridService::rankColor($targetPinRank !== null ? (int) $targetPinRank : null) }}">
              {{ $targetPinRank ?? '20+' }}
            </span>
            {{ $short }}'s rank here
          </span>
        </header>

        <div class="cards">
          @foreach($top3 as $t)
            @php
              $tcid = (string) ($t['c'] ?? '');
              $cardCls = $tcid === $targetCid ? ' me' : ($tcid === $viewCid ? ' focus' : '');
              $filledStars = isset($t['s']) ? (int) round((float) $t['s']) : 0;
            @endphp
            <div class="card{{ $cardCls }}">
              <span class="pos">{{ $t['r'] }}</span>
              <div>
                <div class="nm">{{ $nameFor($tcid, $t['n'] ?? '', $t['a'] ?? '') }}</div>
                <div class="rating">
                  @if(!empty($t['s']))
                    <b>{{ number_format((float) $t['s'], 1) }}</b>
                    <span class="stars" aria-hidden="true">{{ str_repeat('★', $filledStars) }}<span class="off">{{ str_repeat('★', 5 - $filledStars) }}</span></span>
                    <span>({{ $t['v'] }})</span>
                  @else
                    No reviews
                  @endif
                </div>
                <div class="sub">{{ implode(' · ', array_filter([$t['cat'] ?? null, $t['a'] ?? null])) }}</div>
              </div>
            </div>
          @endforeach
        </div>

        <div class="packhd">
          <span class="label">More results</span>
          <button class="linkbtn" type="button" wire:click="toggleShowAll">
            {{ $showAllResults ? 'Show fewer' : 'Show 11–20' }}
          </button>
        </div>

        <ol class="more">
          @foreach($moreList as $t)
            @php $tcid = (string) ($t['c'] ?? ''); @endphp
            <li class="{{ $tcid === $targetCid ? 'me' : '' }}">
              <span class="rk">{{ $t['r'] }}</span>
              <span class="nm">{{ $nameFor($tcid, $t['n'] ?? '', $t['a'] ?? '') }}</span>
              <span class="rv">{{ !empty($t['s']) ? "★ {$t['s']} · {$t['v']}" : 'no reviews' }}</span>
            </li>
          @endforeach
        </ol>

        <div class="packfoot">
          @if(!empty($selectedPin['url']))
            <a href="{{ $selectedPin['url'] }}" target="_blank" rel="noopener">Open this search in Google Maps</a>
          @endif
          <p class="note">Click any pin on the map to see what Google showed from that spot. Your own results in the link may differ a little, since Google personalizes Maps.</p>
        </div>
      </aside>
    </section>

    <section class="sheet" aria-label="Key findings">
      <div class="findings">
        @foreach($analysis['findings'] as $f)
          <div class="finding">
            <span class="tag {{ $f['tag'] }}">{{ $f['tag_label'] }}</span>
            <h3>{{ $f['title'] }}</h3>
            <p>{{ $f['body'] }}</p>
          </div>
        @endforeach
      </div>
    </section>

    <section class="sheet section">
      <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;align-items:baseline">
        <h2>Who else shows up</h2>
        <span class="note">Ranked by average position across the grid. Click a row to put its grid on the map.</span>
      </div>
      <div class="tablewrap">
        <table>
          <thead>
            <tr>
              <th>Business</th>
              <th class="num">Avg rank</th>
              <th class="num">3-pack pins</th>
              <th class="num">#1 pins</th>
              <th class="num">Rating</th>
              <th class="num">Miles from {{ $short }}</th>
            </tr>
          </thead>
          <tbody>
            @foreach(array_slice($data['comps'], 0, 10) as $c)
              @php
                $cid = (string) $c['cid'];
                $top3Pins = (int) round((float) $c['solv'] * $n / 100);
                $isMe = $cid === $targetCid;
              @endphp
              <tr
                class="clickable {{ $isMe ? 'me' : '' }}"
                tabindex="0"
                wire:key="comp-{{ $activeRun['slug'] }}-{{ $cid }}"
                wire:click="selectCompetitor('{{ $cid }}')"
                wire:keydown.enter="selectCompetitor('{{ $cid }}')"
              >
                <td>
                  <span class="nm">{{ $isMe ? $short : ($labels[$cid] ?? $c['name']) }}</span>
                  <span class="addr">
                    {{ $c['address'] ?? '' }}{{ !empty($siblings[$cid]) ? ' · same practice (links to the same website)' : '' }}
                  </span>
                </td>
                <td class="num">{{ number_format((float) $c['atrp'], 2) }}</td>
                <td class="num">{{ $top3Pins }}<span class="bar" style="width:{{ $top3Pins * 3 }}px"></span></td>
                <td class="num">{{ $c['top1'] }}</td>
                <td class="num">{{ !empty($c['rating']) ? "{$c['rating']} ({$c['votes']})" : 'none' }}</td>
                <td class="num">{{ $isMe ? '0' : number_format((float) $c['dist'], 1) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <p class="note">Average rank counts a pin where the business is outside the top 20 as 21, so businesses that drop off part of the grid aren't flattered.</p>
    </section>

    <section class="sheet section">
      <h2>How this was measured</h2>
      <div class="method">
        <p><b>Pins.</b> {{ $n }} points in a {{ $data['cols'] }} × {{ $data['rows'] }} grid, {{ $data['spacing'] }} mile apart, with the center pin directly on the {{ $site }}.</p>
        <p><b>Search.</b> A Google Maps search for "{{ $data['keyword'] }}" from each pin's exact coordinates, as a mobile user, at map zoom 14, with results not limited to the visible area.</p>
        <p><b>Rank.</b> The listing's position in Google's Maps results at that pin, matched by Google listing ID, so the client's other locations are not counted.</p>
        <p><b>Map.</b> Street map from Google Maps. Pins are placed at their exact scan coordinates. Ranking data from DataForSEO, about ${{ number_format($n * 0.0006, 3) }} for this scan.</p>
      </div>
    </section>

    <p class="note" style="text-align:center">Prepared by Aspire Digital Solutions · Ranking data from DataForSEO · Map data from Google</p>
  @endif
</div>

