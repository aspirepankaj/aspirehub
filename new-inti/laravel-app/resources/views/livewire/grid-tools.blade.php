<div class="wrap">
  <header class="brandband">
    <div class="bandtop">
      <img class="logo" src="{{ asset('images/aspire-logo.png') }}" alt="Aspire Digital Solutions">
      <span class="bandlabel">Scanner &amp; Lookup Tools · File-Based</span>
    </div>
    <div class="titleblock">
      <div>
        <h1>Local Rank Grid Runner</h1>
        <div class="sub">Check DataForSEO balance, look up Google Business CIDs, and run 5 × 5 geo-grid scans without a database.</div>
      </div>
      <div class="meta">
        <div><span class="label">DFS_LOGIN</span><span class="v">{{ $credStatus['DFS_LOGIN'] ? 'Configured' : 'Missing' }}</span></div>
        <div><span class="label">DFS_PASSWORD</span><span class="v">{{ $credStatus['DFS_PASSWORD'] ? 'Configured' : 'Missing' }}</span></div>
        <div><span class="label">GMAPS_KEY</span><span class="v">{{ $credStatus['GMAPS_KEY'] ? 'Configured' : 'Missing' }}</span></div>
      </div>
    </div>
  </header>

  @if($errorMessage)
    <div class="alert alert-err">{{ $errorMessage }}</div>
  @endif
  @if($successMessage)
    <div class="alert alert-ok">{{ $successMessage }}</div>
  @endif

  {{-- Balance & Pending Runs --}}
  <section class="sheet section">
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:12px">
      <div>
        <h2>1. DataForSEO Balance</h2>
        <p class="note">Estimated scan cost: 25 pins × $0.0006 = $0.015 per grid (+ ~$0.02 for listing lookups).</p>
      </div>
      <div style="display:flex;align-items:center;gap:12px">
        @if($balanceText !== null)
          <span class="kw" style="font-size:16px;font-weight:700">Balance: {{ $balanceText }}</span>
        @endif
        <button type="button" class="btn btn-navy" wire:click="checkBalance" wire:loading.attr="disabled">
          Check Balance
        </button>
      </div>
    </div>

    @if(!empty($pendingRuns))
      <div style="border-top:1px solid var(--rule);padding-top:12px">
        <h3 style="margin-bottom:8px">Pending uncollected scans</h3>
        <div style="display:flex;flex-wrap:wrap;gap:8px">
          @foreach($pendingRuns as $pr)
            <button type="button" class="btn" wire:click="collectRun(@js($pr['dir']))" wire:loading.attr="disabled">
              Collect: {{ $pr['label'] }}
            </button>
          @endforeach
        </div>
      </div>
    @endif
  </section>

  {{-- Find Listings / Maps --}}
  <section class="sheet section">
    <h2>2. Find Google Listing &amp; CID</h2>
    <div class="formgrid">
      <div class="field">
        <label class="label" for="lookup-mode">Lookup Endpoint</label>
        <select id="lookup-mode" class="ctrl" wire:model.live="lookupMode">
          <option value="listings">find-listings (Business Listings API)</option>
          <option value="maps">find-maps (Google Maps Live SERP)</option>
        </select>
      </div>
      <div class="field">
        <label class="label" for="lookup-query">{{ $lookupMode === 'listings' ? 'Business Name' : 'Maps Query' }}</label>
        <input id="lookup-query" type="text" class="input" wire:model="lookupQuery" placeholder="e.g. Vein Institute">
      </div>
      <div class="field">
        <label class="label" for="lookup-near">Coordinates (lat,lng)</label>
        <input id="lookup-near" type="text" class="input" wire:model="lookupNear" placeholder="41.25,-73.20">
      </div>
      @if($lookupMode === 'listings')
        <div class="field">
          <label class="label" for="lookup-radius">Radius (km)</label>
          <input id="lookup-radius" type="number" class="input" wire:model="lookupRadiusKm">
        </div>
      @else
        <div class="field">
          <label class="label" for="lookup-zoom">Zoom</label>
          <input id="lookup-zoom" type="number" class="input" wire:model="lookupZoom">
        </div>
      @endif
    </div>
    <div>
      <button type="button" class="btn btn-primary" wire:click="runLookup" wire:loading.attr="disabled">
        <span wire:loading.remove wire:target="runLookup">Search Listings</span>
        <span wire:loading wire:target="runLookup">Searching DataForSEO...</span>
      </button>
    </div>

    @if(!empty($lookupResults))
      <div class="tablewrap">
        <table>
          <thead>
            <tr>
              <th>Title</th>
              <th>Address</th>
              <th>CID</th>
              <th>Coords</th>
              <th>Category</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            @foreach($lookupResults as $idx => $it)
              <tr>
                <td>
                  <strong>{{ $it['title'] ?? '' }}</strong>
                  <span class="addr">{{ $it['domain'] ?? '' }}</span>
                </td>
                <td>{{ $it['address'] ?? '' }}</td>
                <td style="font-family:monospace;font-size:12px">{{ $it['cid'] ?? '' }}</td>
                <td style="font-family:monospace;font-size:12px">{{ $it['latitude'] ?? '' }}, {{ $it['longitude'] ?? '' }}</td>
                <td>{{ $it['category'] ?? '' }}</td>
                <td>
                  <button type="button" class="btn" wire:click="useListing({{ $idx }})">Use in Scan</button>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </section>

  {{-- New Scan Form --}}
  <section class="sheet section">
    <div>
      <h2>3. Create Config &amp; Run 5 × 5 Scan</h2>
      <p class="note">Writes <code>meta.json</code> and <code>config.json</code> into <code>storage/app/grids/&lt;client&gt;/&lt;date&gt;/&lt;run&gt;/</code>. Note: scanning posts 25 pins with a 4-second delay (~100s total) to avoid DataForSEO 40201 pauses.</p>
    </div>

    <div class="formgrid">
      <div class="field">
        <label class="label">Client Name</label>
        <input type="text" class="input" wire:model="client" placeholder="Terrain Health">
      </div>
      <div class="field">
        <label class="label">Short Name</label>
        <input type="text" class="input" wire:model="shortName" placeholder="Terrain Health">
      </div>
      <div class="field">
        <label class="label">Location (City, ST)</label>
        <input type="text" class="input" wire:model="location" placeholder="Wilton, CT">
      </div>
      <div class="field">
        <label class="label">Region</label>
        <input type="text" class="input" wire:model="region" placeholder="Wilton, Connecticut">
      </div>
      <div class="field">
        <label class="label">Keyword</label>
        <input type="text" class="input" wire:model="keyword" placeholder="functional medicine">
      </div>
      <div class="field">
        <label class="label">Scan Date</label>
        <input type="date" class="input" wire:model="scanDate">
      </div>
      <div class="field">
        <label class="label">Street Address</label>
        <input type="text" class="input" wire:model="address" placeholder="372 Danbury Rd #220, Wilton, CT 06897">
      </div>
      <div class="field">
        <label class="label">Target CID</label>
        <input type="text" class="input" wire:model="targetCid" placeholder="14697483524556723266">
      </div>
      <div class="field">
        <label class="label">Center Latitude</label>
        <input type="text" class="input" wire:model="lat" placeholder="41.2071604">
      </div>
      <div class="field">
        <label class="label">Center Longitude</label>
        <input type="text" class="input" wire:model="lng" placeholder="-73.4302852">
      </div>
      <div class="field">
        <label class="label">Target Domain</label>
        <input type="text" class="input" wire:model="targetDomain" placeholder="terrainhealth.org">
      </div>
      <div class="field">
        <label class="label">Site Word / View Mode</label>
        <div style="display:flex;gap:8px">
          <input type="text" class="input" wire:model="siteType" placeholder="clinic" style="width:50%">
          <select class="ctrl" wire:model="viewBy" style="width:50%">
            <option value="location">view_by: location</option>
            <option value="keyword">view_by: keyword</option>
          </select>
        </div>
      </div>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:10px">
      <button type="button" class="btn" wire:click="saveConfigOnly" wire:loading.attr="disabled">
        Save config.json Only
      </button>
      <button type="button" class="btn btn-primary" wire:click="runScanAndCollect" wire:loading.attr="disabled">
        <span wire:loading.remove wire:target="runScanAndCollect">Run Scan (25 pins) &amp; Collect</span>
        <span wire:loading wire:target="runScanAndCollect">Scanning &amp; Collecting (~2 min)...</span>
      </button>
    </div>

    @if($logs !== '')
      <div class="logbox">{{ $logs }}</div>
    @endif
  </section>

  <section class="sheet section">
    <h2>Artisan CLI Equivalents</h2>
    <div class="logbox">php artisan grid:balance
php artisan grid:find-listings --name="Vein Institute" --near="41.25,-73.20" --radius-km=60
php artisan grid:find-maps --query="Vein Institute Milford CT" --at="41.24,-73.03" --zoom=12
php artisan grid:scan storage/app/grids/sample-data/terrain-health/2026-12-02/functional-medicine/config.json
php artisan grid:collect storage/app/grids/sample-data/terrain-health/2026-12-02/functional-medicine
php artisan grid:build storage/app/grids/sample-data/terrain-health/2026-12-02/meta.json terrain.html
php artisan grid:export storage/app/grids/sample-data/terrain-health/2026-12-02/meta.json terrain-export</div>
  </section>
</div>

