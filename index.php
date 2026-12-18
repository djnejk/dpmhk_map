<!doctype html>
<html lang="cs">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>MHD Hradec Králové – živá mapa vozidel (MHD, IREDO, vlaky)</title>
  <link rel="icon" type="image/png" sizes="32x32" href="/_icons/bus.png">
  <link rel="shortcut icon" href="/_icons/bus.png">

  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

  <style>
    :root {
      --mhd-red: #ee0000;
      --nav-h: 48px;
      --panel-w: 420px;
      --panel-gap: 12px;
    }

    html,
    body {
      height: 100%;
      margin: 0;
      overflow: hidden;
    }

    /* Navbar */
    .navbar {
      position: fixed;
      top: 0;
      left: 0;
      right: 0;
      height: var(--nav-h);
      z-index: 3000;
      background: var(--mhd-red);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 12px;
      box-shadow: 0 6px 18px rgba(0, 0, 0, 0.18);
      font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
    }

    .navbar .brand {
      font-weight: 900;
      letter-spacing: 0.2px;
      font-size: 18px;
    }

    .navbar .nav-actions {
      display: flex;
      gap: 8px;
      align-items: center;
    }

    .navbar button {
      height: 34px;
      border: 1px solid rgba(255, 255, 255, 0.35);
      background: rgba(255, 255, 255, 0.12);
      color: #fff;
      border-radius: 10px;
      padding: 0 10px;
      cursor: pointer;
      font-weight: 700;
      font-family: inherit;
    }

    .navbar button:hover {
      background: rgba(255, 255, 255, 0.20);
    }

    /* Map container */
    #map {
      position: fixed;
      inset: var(--nav-h) 0 0;
      box-sizing: border-box;
      padding-right: calc(var(--panel-w) + var(--panel-gap));
    }

    body.panel-hidden #map {
      padding-right: 0;
    }

    #map .leaflet-top.leaflet-left {
      top: 0;
      left: 50%;
      transform: translateX(-50%);
      display: flex;
      gap: 8px;
    }
    #map .leaflet-top.leaflet-left .leaflet-control { margin: 10px 0 0; }
    #map .leaflet-control-zoom { display: flex; }
    #map .leaflet-control-zoom a { border-bottom: 0; border-radius: 0; }
    #map .leaflet-control-zoom a:first-child { border-right: 1px solid #ccc; }
    #map .location-status { top: 40px; left: 0; transform: translateX(-70%); }

    #predictionProgress {
      position: fixed;
      top: calc(var(--nav-h) + 10px);
      right: 12px;
      z-index: 2000;
      padding: 8px 11px;
      border-radius: 9px;
      background: rgba(255,255,255,.96);
      color: #172539;
      font: 600 12px/1.4 system-ui, sans-serif;
      box-shadow: 0 2px 8px #0003;
      pointer-events: none;
    }
    #predictionProgress strong { display: block; margin-bottom: 4px; font-size: 13px; }
    #predictionProgress div { display: flex; justify-content: space-between; gap: 8px; font-weight: 400; }
    #predictionProgress b { margin-left: 6px; color: #bd111b; font-variant-numeric: tabular-nums; }
    body:not(.panel-hidden) #predictionProgress { display: none; }
    @media (max-width: 760px) {
      #predictionProgress {
        top: calc(var(--nav-h) + 52px);
        right: 8px;
        padding: 4px 6px;
        font-size: 10px;
        line-height: 1.25;
        border-radius: 6px;
      }
      #predictionProgress strong { font-size: 11px; margin-bottom: 1px; }
      #predictionProgress div { gap: 5px; }
      #predictionProgress b { margin-left: 0; }
      #recenterVehicle:not([hidden]) + #predictionProgress { top: calc(var(--nav-h) + 100px); }
    }

    #recenterVehicle {
      position: fixed;
      top: calc(var(--nav-h) + 52px);
      left: 50%;
      transform: translateX(-50%);
      z-index: 2200;
      padding: 12px 20px;
      border: 0;
      border-radius: 999px;
      background: white;
      color: #172539;
      font: 600 14px system-ui, sans-serif;
      box-shadow: 0 2px 8px #0003;
      cursor: pointer;
    }

    #recenterVehicle svg {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      pointer-events: none;
      fill: none;
      stroke: var(--mhd-red);
      stroke-width: 3;
      stroke-dasharray: 100 100;
    }
    #recenterVehicle rect {
      width: calc(100% - 3px);
      height: calc(100% - 3px);
      rx: auto;
      ry: calc(50% - 1.5px);
    }

    /* Right control panel */
    .panel {
      position: fixed;
      top: calc(var(--nav-h) + var(--panel-gap));
      right: var(--panel-gap);
      width: var(--panel-w);
      max-height: calc(100vh - var(--nav-h) - 2 * var(--panel-gap));
      overflow: auto;
      z-index: 2500;
      background: rgba(255, 255, 255, 0.96);
      border-radius: 14px;
      box-shadow: 0 10px 22px rgba(0, 0, 0, 0.18);
      font-family: system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      color: #111;
    }

    body.panel-hidden .panel {
      display: none;
    }

    .panel .section {
      padding: 12px 12px;
      border-top: 1px solid rgba(0, 0, 0, 0.08);
    }

    .panel .section:first-child {
      border-top: 0;
    }

    .panel h3 {
      margin: 0 0 8px 0;
      font-size: 14px;
      font-weight: 900;
      color: #111;
    }

    .panel small {
      color: #555;
      display: block;
      margin-top: 4px;
      line-height: 1.3;
    }

    .status {
      font-weight: 800;
      margin-bottom: 6px;
    }

    /* Search */
    .search {
      display: grid;
      grid-template-columns: 1fr 1fr auto;
      gap: 8px;
      align-items: end;
      margin-top: 8px;
    }

    .search label {
      display: block;
      font-size: 12px;
      color: #333;
      margin-bottom: 4px;
      font-weight: 700;
    }

    .search input {
      width: 100%;
      box-sizing: border-box;
      border: 1px solid rgba(0, 0, 0, 0.2);
      border-radius: 10px;
      padding: 8px 10px;
      font-size: 14px;
      outline: none;
    }

    .search input:focus {
      border-color: rgba(0, 0, 0, 0.35);
      box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.06);
    }

    .search button {
      height: 38px;
      border: 1px solid rgba(0, 0, 0, 0.2);
      background: #fff;
      border-radius: 10px;
      padding: 0 12px;
      cursor: pointer;
      font-weight: 900;
    }

    .search button:hover {
      background: rgba(0, 0, 0, 0.04);
    }

    .pill {
      display: inline-block;
      margin-top: 8px;
      padding: 3px 10px;
      border-radius: 999px;
      background: rgba(0, 0, 0, 0.06);
      font-size: 12px;
      color: #222;
      font-weight: 700;
    }

    .search-help {
      margin-top: 8px;
      font-size: 12px;
      color: #444;
      line-height: 1.3;
    }

    .search-help code {
      background: rgba(0, 0, 0, 0.06);
      padding: 1px 6px;
      border-radius: 8px;
      font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
      font-size: 11px;
    }

    /* Toggles */
    .toggles {
      display: grid;
      gap: 6px;
    }

    #modelFilter { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    #modelFilter .model-category, #modelFilter > label:first-child {
      grid-column: 1 / -1;
      font-weight: 700;
    }
    #modelFilter .model-category { margin-top: 5px; }
    #modelFilter label:has(:indeterminate) { border-color: #94b9ef; }
    #modelFilter label:has(:checked) { background: #e8f1ff; border-color: #94b9ef; }

    .toggle {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 8px 10px;
      border-radius: 12px;
      border: 1px solid rgba(0, 0, 0, 0.10);
      background: rgba(0, 0, 0, 0.02);
      cursor: pointer;
      user-select: none;
    }

    .toggle:hover {
      background: rgba(0, 0, 0, 0.04);
    }

    .toggle input {
      width: 18px;
      height: 18px;
      margin: 0;
      cursor: pointer;
    }

    .toggle .t-title {
      font-weight: 800;
      font-size: 13px;
      color: #111;
    }

    .toggle .t-sub {
      font-size: 12px;
      color: #555;
      font-weight: 600;
    }

    .err {
      color: #b00020;
      margin-top: 8px;
      font-weight: 700;
    }

    .vehicle-json-switch {
      display: flex;
      gap: 3px;
      padding: 3px;
      margin-bottom: 6px;
      background: #f0f0f0;
      border-radius: 9px;
    }
    .vehicle-json-switch button {
      flex: 1;
      padding: 6px 9px;
      cursor: pointer;
      border: 0;
      border-radius: 6px;
      background: transparent;
      color: #333;
      font: 600 13px system-ui, sans-serif;
    }
    .vehicle-json-switch button[aria-pressed="true"] { background: #c41624; color: white; }

    pre.json {
      margin: 0;
      max-height: none;
      overflow: auto;
      font-size: 12px;
      line-height: 1.25;
      background: #f6f6f6;
      padding: 8px;
      border-radius: 10px;
      border: 1px solid #e3e3e3;
      white-space: pre-wrap;
      word-break: break-word;
    }

    .leaflet-tooltip.line-label {
      background: rgba(255, 255, 255, 0.92);
      border: 1px solid rgba(0, 0, 0, 0.25);
      border-radius: 8px;
      padding: 1px 6px;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.12);
      font: 700 12px/1.1 system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      color: #222;
    }

    .leaflet-tooltip.stop-label {
      background: rgba(255, 255, 255, 0.9);
      border: 1px solid rgba(0, 0, 0, 0.18);
      border-radius: 8px;
      padding: 1px 6px;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.10);
      font: 600 11px/1.1 system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      color: #222;
    }

    .nav-left {
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .brand-logo {
      width: 22px;
      height: 22px;
      object-fit: contain;
    }

    @media (max-width: 980px) {
      :root {
      --mhd-red: #ee0000;
        --panel-w: 360px;
      }
    }

    @media (max-width: 760px) {
      :root {
      --mhd-red: #ee0000;
        --panel-w: 92vw;
      }

      #map {
        padding-right: 0;
      }

      /* na mobilu panel překryje mapu (je to ok) */
      .panel {
        left: 4vw;
        right: 4vw;
        width: auto;
      }
    }
    #trip {
      position: fixed;
      top: calc(var(--nav-h) + 12px);
      bottom: 24px;
      left: 12px;
      display: flex;
      flex-direction: column;
      transform: translateX(calc(-100% - 40px));
      visibility: hidden;
      transition: transform .26s ease, visibility 0s .26s;
      z-index: 2100;
      width: min(360px, calc(50vw - 80px));
      background: white;
      color: #172539;
      font: 14px/1.35 system-ui, sans-serif;
      border-radius: 14px;
      overflow: hidden;
      box-shadow: 0 4px 24px #13233838;
    }
    #trip header, #trip li { display: flex; align-items: center; gap: 10px; padding: 9px 14px; }
    #trip header { border-bottom: 1px solid #dae1eb; }
    #tripLine { background: var(--mhd-red); color: white; border-radius: 7px; padding: 5px 10px; font-size: 19px; }
    #tripTitle, #trip li span { flex: 1; }
    #tripClose { background: none; border: 0; font-size: 24px; cursor: pointer; color: inherit; }
    #tripStops { margin: 0; padding: 6px 0; overscroll-behavior: contain; overflow-y: auto; }
    #trip li { position: relative; font-variant-numeric: tabular-nums; }
    #trip li::before {
      content: ''; width: 8px; height: 8px; border: 2px solid var(--mhd-red);
      border-radius: 50%; background: white; z-index: 1;
    }
    #trip li::after { content: ''; position: absolute; left: 19px; width: 2px; height: 100%; background: var(--mhd-red); }
    #trip li:first-child::after { top: 50%; }
    #trip li:last-child::after { bottom: 50%; }
    #trip li.past { color: #667487; }
    #trip li.next { background: #ffeded; color: #a50e19; font-weight: 700; }
    #trip li.next::before { background: var(--mhd-red); }
    #trip li.past + li.next > span::before {
      content: "";
      position: absolute;
      z-index: 2;
      left: 20px;
      top: 0;
      width: 14px;
      height: 10px;
      transform: translate(-50%, -50%);
      background: var(--mhd-red);
      clip-path: polygon(0 0, 50% 48%, 100% 0, 100% 38%, 50% 100%, 0 38%);
    }
    #tripStops b { color: #c41624; min-width: 3ch; text-align: right; }
    #tripStops b:empty { display: none; }
    #tripNote { padding: 7px 14px; color: #536378; font-size: 12px; }
    #trip.open { transform: translate(0); visibility: visible; transition-delay: 0s; }
    #trip header { flex: none; gap: 4px; padding: 6px 8px 6px 14px; }
    #tripSummary { display: flex; gap: 10px; align-items: center; flex: 1; min-width: 0; }
    #tripClose { width: 40px; height: 40px; flex: none; }
    #vehicleData { flex: 1; min-height: 0; overflow: auto; padding: 12px; box-sizing: border-box; border-bottom: 1px solid #ddd; }
    #routeData { flex: 1; min-height: 0; display: flex; flex-direction: column; }
    #vehicleData { overscroll-behavior: contain; }
    #tripTabs { display: flex; flex: none; border-bottom: 1px solid #ddd; }
    #tripTabs button { flex: 1; cursor: pointer; padding: 13px 0; background: white; border: 0; color: #505664; font-weight: 600; }
    #tripTabs button[aria-pressed=true] { color: #bd111b; box-shadow: inset 0 -3px var(--mhd-red); }
    #trip:not(.show-data) #vehicleData, #trip.show-data #routeData { display: none; }
    #tripDelay { display: none; }
    #tripTitle { min-width: 0; overflow-wrap: anywhere; }
    #tripVehicle { display: flex; align-items: center; gap: 4px; flex: none; }
    #tripVehicle img { width: 48px; height: 28px; object-fit: contain; }
    @media (max-width: 800px) {
      #trip {
        top: auto; bottom: 0; left: 0; width: 100%;
        height: min(72dvh, calc(100dvh - var(--nav-h) - 58px));
        border-radius: 18px 18px 0 0;
        transform: translateY(calc(100% + 30px));
        padding-bottom: env(safe-area-inset-bottom);
        box-sizing: border-box;
      }
      #trip.open { transform: translateY(calc(100% - 68px - env(safe-area-inset-bottom))); }
      #trip.open.expanded { transform: translateY(0); }
      #trip header {
        position: relative; background: white;
        height: 68px; box-sizing: border-box; padding-top: 14px; touch-action: none;
        user-select: none; cursor: grab;
      }
      #trip:not(.expanded) header { box-shadow: 0 env(safe-area-inset-bottom) white; }
      #trip header::before {
        content: ""; position: absolute; width: 42px; height: 4px; background: #bac1ca;
        top: 7px; left: 50%; transform: translateX(-50%); border-radius: 4px;
      }
      #tripSummary { height: 100%; }
      #tripTitle { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
      #tripDelay { display: block; white-space: nowrap; }
      #tripSummary { gap: 6px; }
      #tripVehicle { flex-direction: column; gap: 0; font-size: 12px; }
      #tripVehicle img { width: 40px; height: 21px; }
      #trip:not(.expanded) > :not(header) {
        visibility: hidden;
        transition: visibility 0s .26s;
      }
    }
    @media (prefers-reduced-motion: reduce) { #trip { transition: none; } }
    .city-center button, .my-location button {
      display: grid;
      place-items: center;
      width: 30px;
      height: 30px;
      padding: 0;
      border: none;
      border-radius: 2px;
      background: white;
      color: #222;
      cursor: pointer;
    }
    .city-center button:hover, .my-location button:hover, .my-location button:disabled { color: var(--mhd-red); background: #f4f4f4; }
    .my-location button:disabled { cursor: wait; }
    .location-status:not(:empty) {
      position: absolute;
      top: 0;
      left: 40px;
      width: max-content;
      max-width: min(230px, 60vw);
      background: white;
      padding: 7px 10px;
      border-radius: 6px;
      box-shadow: 0 2px 8px #0003;
      font: 14px/1.35 system-ui, sans-serif;
    }
  </style>
</head>

<body class="panel-hidden">
  <div class="navbar" id="navbar">
    <div class="nav-left">
      <img src="_icons/bus.png" alt="logo" class="brand-logo">
      <span class="brand">dpmhk_map</span>
    </div>

    <div class="nav-actions">
      <button id="btnPanel" type="button">Zobrazit panel</button>
      <button id="btnFullscreen" type="button">Fullscreen</button>
    </div>
  </div>

  <div id="map"></div>
  <button id="recenterVehicle" type="button" hidden>
    Vycentrovat
    <svg aria-hidden="true"><rect x="1.5" y="1.5" pathLength="100"/></svg>
  </button>
  <div id="predictionProgress" hidden>
    <strong>Predikce polohy vozů</strong>
    <div>Načteno tras <b id="routeCount"></b></div>
    <div>Predikujících vozů <b id="vehiclePredictionCount">0/0</b></div>
  </div>

  <aside id="trip" inert aria-label="Detail spoje">
    <header>
      <div id="tripSummary">
        <b id="tripLine"></b>
        <strong id="tripTitle"></strong>
        <span id="tripVehicle" title="Evidenční číslo vozu">
          <img alt=""><b></b>
        </span>
        <b id="tripDelay"></b>
      </div>
      <button id="tripClose" type="button" aria-label="Zavřít detail">×</button>
    </header>
    <div id="tripTabs" role="group" aria-label="Obsah detailu">
      <button type="button" aria-controls="routeData" aria-pressed="true">Informace o trase</button>
      <button type="button" aria-controls="vehicleData" aria-pressed="false">Data vozu</button>
    </div>
    <div id="vehicleData"></div>
    <div id="routeData">
      <ol id="tripStops"></ol>
      <div id="tripNote"></div>
    </div>
  </aside>

  <!-- unified panel -->
  <div class="panel" id="panel">
    <div class="section">
      <h3>Neoficiální mapová aplikace pro MHD, linkové bus a vlaky v Hradci Králové</h3>
    </div>

    <div class="section">
      <h3>Vyhledávání</h3>
      <div class="search">
        <div>
          <label for="filterLine">Filtrovat podle linky</label>
          <input id="filterLine" type="text" inputmode="text" placeholder="např. 1, 7, 17, 24, 2*…" />
        </div>

        <div>
          <label for="filterBus">…nebo podle ev. čísla vozu</label>
          <input id="filterBus" type="text" inputmode="numeric" placeholder="např. 37, 402, 4**, *6" />
        </div>

        <div>
          <button id="filterClear" type="button" title="Vymazat filtr">×</button>
        </div>
      </div>

      <div class="search-help">
        <div>🔎 Více hodnot odděluj čárkou: <code>37, 402, 203</code></div>
        <div>✱ <code>*</code> nahrazuje číslici: <code>4**</code>, <code>*6</code></div>
        <div>📌 Příklad: <code>7, 203, 4**, *6</code></div>
      </div>

      <div id="filterPill" class="pill" style="display:none;"></div>
      <div id="error" class="err" style="display:none;"></div>
    </div>

    <div class="section">
      <h3 id="modelHeading">Model vozidla MHD</h3>
      <div id="modelFilter" class="toggles" role="group" aria-labelledby="modelHeading">
        <label class="toggle"><input id="allModels" type="checkbox" checked />Všechny</label>
      </div>
    </div>

    <div class="section">
      <h3>Vrstvy</h3>
      <div class="toggles">
        <label class="toggle">
          <input id="tgVehicles" type="checkbox" checked />
          <div>
            <div class="t-title">Vozidla MHD</div>
            <div class="t-sub">RTD feed</div>
          </div>
        </label>

        <label class="toggle">
          <input id="tgStops" type="checkbox" checked />
          <div>
            <div class="t-title">Zastávky</div>
            <div class="t-sub">zobrazovat od určitého zoomu</div>
          </div>
        </label>

        <label class="toggle">
          <input id="tgIredoBus" type="checkbox" checked />
          <div>
            <div class="t-title">Linkové autobusy</div>
            <div class="t-sub">IREDO (A)</div>
          </div>
        </label>

        <label class="toggle">
          <input id="tgIredoTrain" type="checkbox" checked />
          <div>
            <div class="t-title">Vlaky</div>
            <div class="t-sub">IREDO (V)</div>
          </div>
        </label>
      </div>
    </div>

    <div class="section">
      <h3>Zobrazované vozy</h3>
      <div class="toggles">
        <label class="toggle">
          <input id="tgWithLine" type="checkbox" checked />
          <div>
            <div class="t-title">Vozidla s linkou</div>
          </div>
        </label>

        <label class="toggle">
          <input id="tgNoLine" type="checkbox" />
          <div>
            <div class="t-title">Vozidla bez linky</div>
          </div>
        </label>

        <label class="toggle">
          <input id="tgManip" type="checkbox" checked />
          <div>
            <div class="t-title">Manipulační jízda (Přejezd)</div>
          </div>
        </label>

        <label class="toggle">
          <input id="tgOffline" type="checkbox" />
          <div>
            <div class="t-title">Nekomunikující vozy (com=0)</div>
          </div>
        </label>

        <label class="toggle">
          <input id="tgUnknown" type="checkbox" checked />
          <div>
            <div class="t-title">„Neznámý“ řidič</div>
          </div>
        </label>

        <label class="toggle">
          <input id="tgGhost" type="checkbox" />
          <div>
            <div class="t-title" id="ghostLbl">GHOST (age ≥ 5 min)</div>
          </div>
        </label>
      </div>
    </div>

    <div class="section">
      <h3>Ikonky vozidel MHD</h3>
      <label class="toggle">
        <input id="tgVehicleIcons" type="checkbox" checked />
        <div>
          <div class="t-title">Zapnout ikonky podle konkrétního vozu</div>
          <div class="t-sub">Ikonky jednotlivých vozů vygenerovala AI. Po vypnutí se zobrazí univerzální ikonky podle typu vozidla.</div>
        </div>
      </label>
    </div>

    <div class="section">
      <h3>Predikce polohy vozidel MHD</h3>
      <label class="toggle">
        <input id="predictAll" type="checkbox" checked />
        <div>
          <div class="t-title">Predikce polohy všech vozidel MHD</div>
          <div class="t-sub" id="routeProgress">Čekám na seznam linek…</div>
        </div>
      </label>
    </div>

    <div class="section">
      <h3>Predikce polohy aktuálně sledovaného vozidla MHD</h3>
      <div class="toggles">
        <label class="toggle">
          <input id="predictRoute" type="checkbox" checked />
          <span class="t-title">Predikce pomocí linkové trasy</span>
        </label>
        <label class="toggle">
          <input id="predictIcon" type="checkbox" checked />
          <span class="t-title">Predikce posouváním samotné ikonky</span>
        </label>
      </div>
      <small>Pohyb ikonky vyžaduje predikci trasy. Poloha je odhad podle poslední známé rychlosti.</small>
    </div>

    <div class="section">
      <h3>Popisky u bodů</h3>
      <div class="toggles">
        <label class="toggle">
          <input id="tgLblLine" type="checkbox" checked />
          <div>
            <div class="t-title">Číslo linky</div>
          </div>
        </label>

        <label class="toggle">
          <input id="tgLblBus" type="checkbox" />
          <div>
            <div class="t-title">Evidenční číslo vozu</div>
          </div>
        </label>

        <label class="toggle">
          <input id="tgLblDelay" type="checkbox" />
          <div>
            <div class="t-title">Zpoždění/předjetí</div>
          </div>
        </label>

        <label class="toggle">
          <input id="tgLblNp" type="checkbox" />
          <div>
            <div class="t-title">Počet cestujících</div>
          </div>
        </label>

      </div>
    </div>

    <div class="section">
      <div style="font-weight:900; font-size:15px;">RTD Vehicles + zastávky + iredo</div>
      <div class="status" id="status">Načítám…</div>

      <small><b>Koncepční test / prototyp</b> (orientační zobrazení, bez garance přesnosti)</small>
      <small>Zdroj RTD: dpmhk.qrbus.me (přes vlastní proxy kvůli CORS)</small>
      <small>Zdroj iredo: iredo.online (POST /map/mapData)</small>
      <small>Zastávky od zoomu <b id="minZoomStopsTxt">13</b></small>
      <small>Sledování: <span id="followTxt">vypnuto</span></small>
    </div>

  </div>

  <script>
    // ====== VEHICLE ICONS (PNG) ======
    const VEHICLE_ICON_CFG = {
      trolley: {
        url: "/_icons/tbus.png",
        size: [40, 40],
        anchor: [22, 22],
        tooltipAnchor: [0, -14]
      },
      electro: {
        url: "/_icons/ebus.png",
        size: [40, 40],
        anchor: [22, 22],
        tooltipAnchor: [0, -14]
      },
      bus: {
        url: "/_icons/bus.png",
        size: [40, 40],
        anchor: [22, 22],
        tooltipAnchor: [0, -14]
      }
    };

    const IREDO_ICON_CFG = {
      train: {
        url: "/_icons/vlak.png",
        size: [40, 40],
        anchor: [22, 22],
        tooltipAnchor: [0, -14]
      },
      lbus: {
        url: "/_icons/lbus.png",
        size: [40, 40],
        anchor: [22, 22],
        tooltipAnchor: [0, -14]
      }
    };

    const iconCache = new Map();

    function makeLeafletIcon(cfg) {
      const key = `${cfg.url}|${cfg.size.join(",")}|${cfg.anchor.join(",")}|${cfg.tooltipAnchor.join(",")}`;
      if (iconCache.has(key)) return iconCache.get(key);
      const icon = L.icon({
        iconUrl: cfg.url,
        iconSize: cfg.size,
        iconAnchor: cfg.anchor,
        tooltipAnchor: cfg.tooltipAnchor
      });
      iconCache.set(key, icon);
      return icon;
    }

    const vehicleModels = <?= json_encode(json_decode(file_get_contents(__DIR__ . '/vehicle-models.json'), true, 512, JSON_THROW_ON_ERROR), JSON_HEX_TAG) ?>;
    const modelByNumber = new Map();
    for (const model of vehicleModels) {
      if (model.icon) {
        model.icon.anchor = model.icon.size.map(length => length / 2);
        model.icon.tooltipAnchor = [0, -10];
      }
      for (const number of model.numbers) modelByNumber.set(number, model);
    }

    function getVehicleModel(vehicle) {
      return modelByNumber.get(Number(vehicle?.b));
    }

    function getVehicleTypeByBusNumber(b) {
      const n = Number(b);
      if (n >= 1 && n <= 99) return "trolley";
      if (n >= 400 && n <= 499) return "electro";
      return "bus";
    }

    function getVehicleIconFor(v) {
      const model = getVehicleModel(v);
      if (tgVehicleIcons.checked && model?.icon) return makeLeafletIcon(model.icon);
      const type = model?.category ?? getVehicleTypeByBusNumber(v?.b);
      return makeLeafletIcon(VEHICLE_ICON_CFG[type] ?? VEHICLE_ICON_CFG.bus);
    }

    function getIredoIconFor(conn) {
      const vt = String(conn?.vehicleType ?? "").toUpperCase();
      if (vt === "V") return makeLeafletIcon(IREDO_ICON_CFG.train);
      return makeLeafletIcon(IREDO_ICON_CFG.lbus);
    }

    // ====== Mapy.com tiles ======
    const API_KEY = "Vhiv6CDerr9rs81menIfRRvGbAfZO5XnxxkWa3xawSM";
    const LogoControl = L.Control.extend({
      options: {
        position: "bottomleft"
      },
      onAdd: function() {
        const container = L.DomUtil.create("div");
        const link = L.DomUtil.create("a", "", container);
        link.setAttribute("href", "http://mapy.com/");
        link.setAttribute("target", "_blank");
        link.innerHTML = '<img src="https://api.mapy.com/img/api/logo.svg" width="100px" />';
        L.DomEvent.disableClickPropagation(link);
        return container;
      }
    });

    // ====== app config ======
    const CENTER = [50.20960451929457, 15.833433585999199];

    const BASE = "/proxy.php";
    const RTD_URL = BASE + "?path=/index/getAllRtdVehicles";
    const LINES_URL = BASE + "?path=/index/getLinesWithRoutes";
    const PLATFORMS_URL = BASE + "?path=/index/getAllPlatforms";

    const VEH_REFRESH_MS = 5000;
    const LINES_REFRESH_MS = 5 * 60 * 1000;

    const MIN_ZOOM_STOPS = 0;
    document.getElementById("minZoomStopsTxt").textContent = String(MIN_ZOOM_STOPS);

    const followTxt = document.getElementById("followTxt");

    const GHOST_MINUTES = 5;
    const GHOST_AGE_SEC = GHOST_MINUTES * 60;
    document.getElementById("ghostLbl").textContent = `GHOST (age ≥ ${GHOST_MINUTES} min)`;

    const IREDO_URL = "/iredo-proxy.php";

    // ====== Leaflet map ======
    const map = L.map("map").setView(CENTER, 13);

    const attrMapy = '<a href="https://api.mapy.com/copyright" target="_blank">&copy; Seznam.cz a.s. a další</a>';
    const mapyBasic = L.tileLayer(`https://api.mapy.com/v1/maptiles/basic/256/{z}/{x}/{y}?apikey=${API_KEY}`, {
      minZoom: 0,
      maxZoom: 19,
      attribution: attrMapy
    });
    const mapyNamesOverlay = L.tileLayer(`https://api.mapy.com/v1/maptiles/names-overlay/256/{z}/{x}/{y}?apikey=${API_KEY}`, {
      minZoom: 0,
      maxZoom: 19,
      attribution: attrMapy
    });
    mapyBasic.addTo(map);
    mapyNamesOverlay.addTo(map);
    function flyToPosition(point, zoom) {
      pauseFollowing();
      map.flyTo(point, zoom, {
        duration: 0.7, animate: !matchMedia("(prefers-reduced-motion: reduce)").matches
      });
    }

    const locationControl = L.control({ position: "topleft" });
    locationControl.onAdd = function () {
      const box = L.DomUtil.create("div", "leaflet-bar my-location");
      L.DomEvent.disableClickPropagation(box);
      const button = L.DomUtil.create("button", "", box);
      button.type = "button";
      button.title = "Zobrazit moji polohu";
      button.setAttribute("aria-label", button.title);
      button.innerHTML = '<svg aria-hidden="true" width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3" fill="currentColor"/><path d="M12 0v4m0 16v4M0 12h4m16 0h4"/></svg>';
      const status = L.DomUtil.create("div", "location-status", box);
      status.setAttribute("role", "status");
      const positionLayer = L.layerGroup().addTo(map);
      let timer;

      function finish(message) {
        button.disabled = false;
        status.textContent = message;
        if (message) timer = setTimeout(() => status.textContent = "", 6000);
      }

      button.addEventListener("click", () => {
        clearTimeout(timer);
        if (!navigator.geolocation) {
          finish("Poloha není dostupná. Použijte HTTPS nebo localhost.");
          return;
        }
        button.disabled = true;
        status.textContent = "Zjišťuji polohu…";
        navigator.geolocation.getCurrentPosition(({ coords }) => {
          finish("");
          const point = [coords.latitude, coords.longitude];
          positionLayer.clearLayers();
          L.circle(point, {
            radius: coords.accuracy, color: "#1769df", weight: 1, fillOpacity: 0.1, interactive: false
          }).addTo(positionLayer);
          L.circleMarker(point, {
            radius: 8, color: "white", weight: 3, fillColor: "#1769df", fillOpacity: 1
          }).bindTooltip("Moje poloha · přesnost ±" + Math.round(coords.accuracy) + " m").addTo(positionLayer);
          flyToPosition(point, Math.max(map.getZoom(), 16));
        }, error => {
          finish(error.code === 1
            ? "Povolte přístup k poloze v nastavení webu."
            : "Polohu se nepodařilo zjistit. Zkuste to znovu.");
        }, { enableHighAccuracy: true, timeout: 12000 });
      });
      return box;
    };
    locationControl.addTo(map);

    const fixedLatitude = 50.210446;
    const fixedLongitude = 15.830734;
    const cityControl = L.control({ position: "topleft" });
    cityControl.onAdd = function () {
      const box = L.DomUtil.create("div", "leaflet-bar city-center");
      L.DomEvent.disableClickPropagation(box);
      const button = L.DomUtil.create("button", "", box);
      button.type = "button";
      button.title = "Vycentrovat na Hradec Králové";
      button.setAttribute("aria-label", button.title);
      button.innerHTML = '<img src="/_icons/hradec.png" width="24" height="24" alt="">';
      button.addEventListener("click", () => {
        flyToPosition([fixedLatitude, fixedLongitude], map.getZoom());
      });
      return box;
    };
    cityControl.addTo(map);
    new LogoControl().addTo(map);

    const vehiclesLayer = L.layerGroup().addTo(map);
    const stopsLayer = L.layerGroup();
    const iredoBusLayer = L.layerGroup().addTo(map);
    const iredoTrainLayer = L.layerGroup().addTo(map);

    // ====== panel toggles -> layer visibility ======
    const tgVehicles = document.getElementById("tgVehicles");
    const tgStops = document.getElementById("tgStops");
    const tgIredoBus = document.getElementById("tgIredoBus");
    const tgIredoTrain = document.getElementById("tgIredoTrain");

    function syncLayerVisibility() {
      if (tgVehicles.checked) {
        if (!map.hasLayer(vehiclesLayer)) map.addLayer(vehiclesLayer);
      } else {
        if (selectedTrip) closeTrip();
        if (map.hasLayer(vehiclesLayer)) map.removeLayer(vehiclesLayer);
      }

      refreshVehiclesByFilters();

      if (tgStops.checked) {
        maybeShowStopsByZoom(true);
      } else {
        if (map.hasLayer(stopsLayer)) map.removeLayer(stopsLayer);
      }

      if (tgIredoBus.checked) {
        if (!map.hasLayer(iredoBusLayer)) map.addLayer(iredoBusLayer);
      } else {
        if (map.hasLayer(iredoBusLayer)) map.removeLayer(iredoBusLayer);
      }

      if (tgIredoTrain.checked) {
        if (!map.hasLayer(iredoTrainLayer)) map.addLayer(iredoTrainLayer);
      } else {
        if (map.hasLayer(iredoTrainLayer)) map.removeLayer(iredoTrainLayer);
      }

      // iredo timer řízení
      if (isIredoEnabled()) {
        loadAndRenderIredo();
        restartIredoTimer();
      } else {
        stopIredoTimerAndHideMarkers();
      }
    }

    tgVehicles.addEventListener("change", syncLayerVisibility);
    tgStops.addEventListener("change", syncLayerVisibility);
    tgIredoBus.addEventListener("change", syncLayerVisibility);
    tgIredoTrain.addEventListener("change", syncLayerVisibility);

    // ====== filters + label toggles in panel ======
    const filterState = {
      showOffline: false,
      showUnknownDriver: true,
      showGhost: false,
      showWithLine: true,
      showNoLine: false,
      showManipulation: true
    };

    const labelState = {
      showLine: true,
      showBusNumber: false,
      showDelay: false,
      showNp: false
    };


    const tgWithLine = document.getElementById("tgWithLine");
    const tgNoLine = document.getElementById("tgNoLine");
    const tgManip = document.getElementById("tgManip");
    const tgOffline = document.getElementById("tgOffline");
    const tgUnknown = document.getElementById("tgUnknown");
    const tgGhost = document.getElementById("tgGhost");

    const tgLblLine = document.getElementById("tgLblLine");
    const tgLblBus = document.getElementById("tgLblBus");
    const tgLblDelay = document.getElementById("tgLblDelay");
    const tgLblNp = document.getElementById("tgLblNp");

    function syncFilterStateFromPanel() {
      filterState.showWithLine = !!tgWithLine.checked;
      filterState.showNoLine = !!tgNoLine.checked;
      filterState.showManipulation = !!tgManip.checked;
      filterState.showOffline = !!tgOffline.checked;
      filterState.showUnknownDriver = !!tgUnknown.checked;
      filterState.showGhost = !!tgGhost.checked;

      refreshVehiclesByFilters();
    }

    function syncLabelStateFromPanel() {
      labelState.showLine = !!tgLblLine.checked;
      labelState.showBusNumber = !!tgLblBus.checked;
      labelState.showDelay = !!tgLblDelay.checked;
      labelState.showNp = !!tgLblNp.checked;
      refreshVehicleTooltips();
    }


    [tgWithLine, tgNoLine, tgManip, tgOffline, tgUnknown, tgGhost].forEach(el => el.addEventListener("change", syncFilterStateFromPanel));
    [tgLblLine, tgLblBus, tgLblDelay, tgLblNp].forEach(el => el.addEventListener("change", syncLabelStateFromPanel));

    // ====== search filter ======
    const searchState = {
      line: "",
      bus: ""
    };
    const filterLineEl = document.getElementById("filterLine");
    const filterBusEl = document.getElementById("filterBus");
    const filterClearEl = document.getElementById("filterClear");

    function setFilterPill() {
      const pill = document.getElementById("filterPill");
      const line = searchState.line.trim();
      const bus = searchState.bus.trim();
      if (!line && !bus) {
        pill.style.display = "none";
        pill.textContent = "";
        return;
      }
      pill.style.display = "inline-block";
      pill.textContent = bus ? `Filtr: ev. číslo = ${bus}` : `Filtr: linka = ${line}`;
    }

    const selectedModels = new Set();
    const modelFilter = document.getElementById("modelFilter");
    const allModels = document.getElementById("allModels");
    const categories = { bus: "Autobusy", electro: "Elektrobusy", trolley: "Trolejbusy" };
    const modelGroups = [];

    function addModelCheckbox(text, isCategory = false) {
      const label = document.createElement("label");
      label.className = isCategory ? "toggle model-category" : "toggle";
      const input = document.createElement("input");
      input.type = "checkbox";
      label.append(input, text);
      modelFilter.append(label);
      return input;
    }

    function syncModelCheckboxes() {
      allModels.checked = selectedModels.size === 0;
      for (const { parent, children } of modelGroups) {
        let count = 0;
        for (const { model, input } of children) {
          input.checked = selectedModels.has(model);
          if (input.checked) count++;
        }
        parent.checked = count === children.length;
        parent.indeterminate = count > 0 && !parent.checked;
      }
    }

    function selectModels(models, checked) {
      for (const model of models) {
        if (checked) selectedModels.add(model);
        else selectedModels.delete(model);
      }
      syncModelCheckboxes();
      applySearchFilters();
    }

    for (const [category, title] of Object.entries(categories)) {
      const models = vehicleModels.filter(model => model.category === category);
      if (!models.length) continue;
      const parent = addModelCheckbox(title, true);
      parent.addEventListener("change", () => selectModels(models, parent.checked));
      const children = models.map(model => {
        const input = addModelCheckbox(model.name);
        input.addEventListener("change", () => selectModels([model], input.checked));
        return { model, input };
      });
      modelGroups.push({ category, parent, children });
    }

    const countLabels = new Map();
    for (const input of modelFilter.querySelectorAll("input")) {
      const count = document.createElement("span");
      count.textContent = "(0)";
      count.style.fontVariantNumeric = "tabular-nums";
      input.parentElement.append(count);
      countLabels.set(input, count);
    }

    function updateModelCounts() {
      refreshPredictionCount();
      const counts = new Map();
      let total = 0;
      for (const [key, marker] of vehicleMarkers) {
        if (!map.hasLayer(marker)) continue;
        const vehicle = vehicleLastData.get(key);
        const model = getVehicleModel(vehicle);
        const category = model?.category ?? getVehicleTypeByBusNumber(vehicle?.b);
        counts.set(category, (counts.get(category) ?? 0) + 1);
        if (model) counts.set(model, (counts.get(model) ?? 0) + 1);
        total++;
      }
      countLabels.get(allModels).textContent = `(${total})`;
      for (const { category, parent, children } of modelGroups) {
        countLabels.get(parent).textContent = `(${counts.get(category) ?? 0})`;
        for (const { model, input } of children) {
          countLabels.get(input).textContent = `(${counts.get(model) ?? 0})`;
        }
      }
    }

    function resetModelFilter() {
      selectedModels.clear();
      syncModelCheckboxes();
    }

    allModels.addEventListener("change", () => {
      resetModelFilter();
      applySearchFilters();
    });

    function applySearchFilters() {
      setFilterPill();
      refreshVehiclesByFilters();
    }

    function syncSearchFromInputs() {
      searchState.line = filterLineEl?.value ?? "";
      searchState.bus = filterBusEl?.value ?? "";
      applySearchFilters();
    }

    filterLineEl.addEventListener("input", () => {
      if (filterBusEl.value) filterBusEl.value = "";
      syncSearchFromInputs();
    });

    filterBusEl.addEventListener("input", () => {
      if (filterLineEl.value) filterLineEl.value = "";
      syncSearchFromInputs();
    });

    filterClearEl.addEventListener("click", () => {
      resetModelFilter();
      filterLineEl.value = "";
      filterBusEl.value = "";
      syncSearchFromInputs();
    });

    // ====== utilities ======
    function setError(msg) {
      const el = document.getElementById("error");
      if (!msg) {
        el.style.display = "none";
        el.textContent = "";
      } else {
        el.style.display = "block";
        el.textContent = msg;
      }
    }

    function setStatus(text) {
      document.getElementById("status").textContent = text;
    }

    function withNoCache(url) {
      const t = Date.now();
      const sep = url.includes("?") ? "&" : "?";
      return url + sep + "t=" + t;
    }

    function normalizeCoord(x) {
      const n = Number(x);
      if (!Number.isFinite(n)) return null;
      if (Math.abs(n) > 180) return n / 100000;
      return n;
    }

    function escapeHtml(s) {
      return String(s)
        .replaceAll("&", "&amp;")
        .replaceAll("<", "&lt;")
        .replaceAll(">", "&gt;")
        .replaceAll('"', "&quot;")
        .replaceAll("'", "&#039;");
    }

    function escapeRegex(s) {
      return String(s).replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
    }

    function patternToRegex(pattern, {
      caseInsensitive = false
    } = {}) {
      let p = String(pattern ?? "").trim();
      if (!p) return null;

      const chars = [...p];
      let out = "^";
      for (let i = 0; i < chars.length; i++) {
        const ch = chars[i];
        if (ch === "*") {
          const isLast = i === chars.length - 1;
          out += isLast ? ".*" : ".";
        } else {
          out += escapeRegex(ch);
        }
      }
      out += "$";
      return new RegExp(out, caseInsensitive ? "i" : "");
    }

    function matchesAnyPatternList(value, listText, {
      caseInsensitive = false
    } = {}) {
      const val = String(value ?? "").trim();
      if (!val) return false;

      const patterns = String(listText ?? "")
        .split(",")
        .map(s => s.trim())
        .filter(Boolean);

      if (!patterns.length) return true;

      for (const pat of patterns) {
        if (!pat.includes("*")) {
          if (caseInsensitive) {
            if (val.toLowerCase() === pat.toLowerCase()) return true;
          } else {
            if (val === pat) return true;
          }
          continue;
        }
        const re = patternToRegex(pat, {
          caseInsensitive
        });
        if (re && re.test(val)) return true;
      }
      return false;
    }

    // ====== vehicle logic ======
    const vehicleMarkers = new Map(); // key -> marker
    const vehicleLastData = new Map(); // key -> last vehicle object

    const tgVehicleIcons = document.getElementById("tgVehicleIcons");
    tgVehicleIcons.addEventListener("change", () => {
      if (selectedTrip?.vehicle) updateTripBadge(selectedTrip.vehicle);
      for (const [key, marker] of vehicleMarkers) {
        const icon = getVehicleIconFor(vehicleLastData.get(key));
        if (marker.options.icon !== icon) marker.setIcon(icon);
      }
    });

    const routesByLine = new Map();
    const lineNumberMap = new Map();
    let lastLinesLoadedAt = 0;

    let platformsLoaded = false;
    let platformsLoading = false;
    let platformsCount = 0;
    let platformsRendered = 0;

    let prevVehiclePos = new Map();


    function ageSeconds(v) {
      const t = Date.parse(v?.l);
      if (!Number.isFinite(t)) return Infinity;
      return (Date.now() - t) / 1000;
    }

    function isGhost(v) {
      return ageSeconds(v) >= GHOST_AGE_SEC;
    }

    function isUnknownDriver(v) {
      const dr = String(v?.dr ?? "").toLowerCase();
      return dr.includes("unknown") || dr.includes("uknown") || dr.includes("unkown");
    }

    function hasLine(v) {
      const ln = v?.ln;
      return ln != null && String(ln).trim() !== "";
    }

    function isNoLine(v) {
      const ln = v?.ln;
      return ln == null || String(ln).trim() === "";
    }

    function getResolvedLineLabel(v) {
      const raw = v?.ln;
      if (raw == null) return "—";
      const asNum = Number(raw);
      if (Number.isFinite(asNum) && lineNumberMap.has(asNum)) return String(lineNumberMap.get(asNum));
      return String(raw).trim() || "—";
    }

    function getLineLabel(v) {
      const lbl = getResolvedLineLabel(v);
      return lbl && lbl !== "—" ? lbl : "—";
    }

    function isManipulationRide(v) {
      const label = String(getLineLabel(v) ?? "").toLowerCase();
      return label.includes("přejezd") || label.includes("prejezd");
    }

    function shouldShowVehicle(v) {
      if (selectedModels.size && !selectedModels.has(getVehicleModel(v))) return false;
      // search: bus OR line
      const rawBus = String(searchState.bus ?? "").trim();
      const rawLine = String(searchState.line ?? "").trim();

      if (rawBus) {
        const b = String(v?.b ?? "").trim();
        if (!matchesAnyPatternList(b, rawBus)) return false;
      } else if (rawLine) {
        const ln = String(getLineLabel(v) ?? "").trim();
        if (!matchesAnyPatternList(ln, rawLine, {
            caseInsensitive: true
          })) return false;
      }

      const isManip = isManipulationRide(v);
      const isOffline = Number(v?.com) === 0;
      const isUnknown = isUnknownDriver(v);
      const isGhostV = isGhost(v);
      const isNoLn = isNoLine(v);
      const isWithLn = hasLine(v);

      const selected = [
        filterState.showWithLine,
        filterState.showNoLine,
        filterState.showManipulation,
        filterState.showOffline,
        filterState.showUnknownDriver,
        filterState.showGhost
      ].filter(Boolean).length;

      if (selected === 1) {
        if (filterState.showWithLine) return isWithLn;
        if (filterState.showNoLine) return isNoLn;
        if (filterState.showManipulation) return isManip;
        if (filterState.showOffline) return isOffline;
        if (filterState.showUnknownDriver) return isUnknown;
        if (filterState.showGhost) return isGhostV;
        return true;
      }

      if (!filterState.showManipulation && isManip) return false;
      if (!filterState.showOffline && isOffline) return false;
      if (!filterState.showUnknownDriver && isUnknown) return false;
      if (!filterState.showGhost && isGhostV) return false;

      if (!filterState.showNoLine && isNoLn) return false;
      if (!filterState.showWithLine && isWithLn) return false;

      return true;
    }

    function refreshVehiclesByFilters() {
      for (const [key, marker] of vehicleMarkers) {
        const v = vehicleLastData.get(key);
        if (!v) continue;
        const show = shouldShowVehicle(v);
        const onMap = vehiclesLayer.hasLayer(marker);
        if (show && !onMap) marker.addTo(vehiclesLayer);
        if (!show && selectedTrip?.key === key) closeTrip();
        if (!show && onMap) vehiclesLayer.removeLayer(marker);
        syncFleetVehicle(key);
      }
      updateModelCounts();
    }

    // tooltip label builder
    function formatDelayShortColored(v) {
      const delaySec = Number(v?.d);
      if (!Number.isFinite(delaySec) || delaySec === 0) return {
        text: "0",
        color: "#2e7d32"
      };
      const abs = Math.abs(delaySec);
      const sign = delaySec > 0 ? "+" : "−";
      const mm = Math.floor(abs / 60);
      const ss = abs % 60;
      let color;
      if (abs <= 20) color = "#2e7d32";
      else if (abs <= 60) color = "#1565c0";
      else if (abs <= 180) color = "#f9a825";
      else color = "#c62828";
      return {
        text: `${sign}${mm}:${String(ss).padStart(2, "0")}`,
        color
      };
    }

    function getVehicleTooltipLabel(v) {
      const parts = [];

      if (labelState.showLine) {
        const line = getLineLabel(v);
        if (line && line !== "—") parts.push(line);
      }

      if (labelState.showBusNumber) {
        const b = v?.b;
        if (b != null && String(b).trim() !== "") {
          parts.push(`<span style="color:#ff0055">${String(b)}</span>`);
        }
      }

      if (labelState.showDelay) {
        const {
          text,
          color
        } = formatDelayShortColored(v);
        parts.push(`<span style="color:${color}">${text}</span>`);
      }

      // NEW: passengers np (modře)
      if (labelState.showNp) {
        const np = v?.np;
        if (np != null && String(np).trim() !== "") {
          parts.push(`<span style="color:#1565c0">${escapeHtml(String(np))}</span>`);
        }
      }

      return parts.length ? parts.join(" • ") : "—";
    }


    function refreshVehicleTooltips() {
      for (const [key, marker] of vehicleMarkers) {
        const v = vehicleLastData.get(key);
        if (!v) continue;
        const tt = marker.getTooltip();
        if (!tt) continue;
        const newText = getVehicleTooltipLabel(v);
        if (tt.getContent() !== newText) marker.setTooltipContent(newText);
      }
    }

    function formatPersonName(name) {
      if (!name) return "—";
      return escapeHtml(
        String(name).toLowerCase().split(/\s+/).map(w => w.charAt(0).toLocaleUpperCase("cs-CZ") + w.slice(1)).join(" ")
      );
    }

    const vehicleFields = <?= json_encode(json_decode(file_get_contents(__DIR__ . '/vehicle-fields.json'), true, 512, JSON_THROW_ON_ERROR), JSON_HEX_TAG) ?>;
    let formattedVehicleJson = false;

    function formatVehicleFields(vehicle) {
      return Object.fromEntries(Object.entries(vehicle).map(([key, value]) => {
        const name = Object.hasOwn(vehicleFields, key) ? vehicleFields[key] : null;
        return [name && !Object.hasOwn(vehicle, name) ? name : `*${key}*`, value];
      }));
    }

    document.getElementById("vehicleData").addEventListener("click", event => {
      const button = event.target.closest(".vehicle-json-switch button");
      if (!button) return;
      formattedVehicleJson = button.dataset.view === "formatted";
      const container = button.closest(".popup-scroll");
      for (const option of container.querySelectorAll(".vehicle-json-switch button")) {
        option.setAttribute("aria-pressed", String(option === button));
      }
      for (const block of container.querySelectorAll("pre[data-view]")) {
        block.hidden = block.dataset.view !== button.dataset.view;
      }
    }, true);

    function vehicleDataHtml(vehicle, lat, lon) {
      const delaySec = Number(vehicle.d);
      let delayText = "včas";
      let delayColor = "#2e7d32";
      if (Number.isFinite(delaySec) && delaySec !== 0) {
        const sign = delaySec > 0 ? "+" : "−";
        const abs = Math.abs(delaySec);
        const mm = Math.floor(abs / 60);
        const ss = abs % 60;
        delayText = `${sign}${mm}:${String(ss).padStart(2, "0")}`;
        delayColor = delaySec > 0 ? "#c62828" : "#1565c0";
      }

      return `
        <div class="popup-scroll">
          <div style="font-weight:700;margin-bottom:6px;">
            Vozidlo: ${escapeHtml(vehicle.b)} | Linka: ${escapeHtml(getLineLabel(vehicle))}
          </div>
          <div style="font-size:12px;color:#333;margin-bottom:8px;">
            Typ vozu: <b>${escapeHtml(getVehicleModel(vehicle)?.name ?? "Neuvedeno")}</b><br>
            Poloha: ${lat.toFixed(6)}, ${lon.toFixed(6)}<br>
            com: ${escapeHtml(vehicle.com ?? "—")}
            | dr: ${formatPersonName(vehicle.dr)}
            | age: ${escapeHtml(Math.round(ageSeconds(vehicle) / 60))} min
            <br>
            Zpoždění:
            <b style="color:${delayColor}">${delayText}</b> | Počet cestujících:
            <b>${escapeHtml(vehicle.np ?? "—")}</b>
          </div>
          <div class="vehicle-json-switch" role="group" aria-label="Zobrazení dat vozidla">
            <button type="button" data-view="original" aria-pressed="${!formattedVehicleJson}">Originál</button>
            <button type="button" data-view="formatted" aria-pressed="${formattedVehicleJson}">Formátovaná</button>
          </div>
          <pre class="json" data-view="original" ${formattedVehicleJson ? "hidden" : ""}>${escapeHtml(JSON.stringify(vehicle, null, 2))}</pre>
          <pre class="json" data-view="formatted" ${formattedVehicleJson ? "" : "hidden"}>${escapeHtml(JSON.stringify(formatVehicleFields(vehicle), null, 2))}</pre>
        </div>
      `;
    }

    async function loadLinesMappingIfNeeded(force = false) {
      const now = Date.now();
      if (!force && (now - lastLinesLoadedAt) < LINES_REFRESH_MS && lineNumberMap.size) return;

      try {
        const res = await fetch(withNoCache(LINES_URL), {
          cache: "no-store"
        });
        if (!res.ok) throw new Error(`Lines HTTP ${res.status}`);
        const data = await res.json();
        const lines = Array.isArray(data?.lines) ? data.lines : (Array.isArray(data) ? data : []);
        lineNumberMap.clear();
        routesByLine.clear();
        for (const line of lines) {
          const id = Number(line?.id);
          for (const route of line.routes ?? []) {
            routesByLine.set(`${line.lineNumberText}/${route.name}`, { lineId: id, routeId: route.id });
          }
          const txt = line?.lineNumberText ?? line?.numberText ?? line?.number ?? line?.name;
          if (Number.isFinite(id) && txt != null && String(txt).trim() !== "") lineNumberMap.set(id, String(txt));
        }
        lastLinesLoadedAt = now;
        refreshVehicleTooltips();
        applySearchFilters();
      } catch (e) {
        console.warn("Lines mapping fetch failed:", e);
      }
    }

    // Detail vybraného spoje MHD
    const routeColor = getComputedStyle(document.documentElement).getPropertyValue('--mhd-red').trim();
    const tripLayer = L.layerGroup().addTo(map);
    const trip = document.getElementById("trip");
    const tripStops = document.getElementById("tripStops");
    const tripNote = document.getElementById("tripNote");
    const tripTitle = document.getElementById("tripTitle");
    let selectedTrip = null;

    const vehicleData = document.getElementById("vehicleData");
    const summary = document.getElementById("tripSummary");
    const mobileTrip = matchMedia("(max-width: 800px)");
    const tabs = document.querySelectorAll("#tripTabs button");
    let drag = null;

    const tripVehicle = document.getElementById("tripVehicle");
    function updateTripBadge(v) {
      const icon = tripVehicle.querySelector("img");
      const url = getVehicleIconFor(v).options.iconUrl;
      if (icon.getAttribute("src") !== url) icon.src = url;
      tripVehicle.querySelector("b").textContent = v.b ?? "—";
    }

    function showVehicleData(show) {
      trip.classList.toggle("show-data", show);
      for (const tab of tabs) {
        tab.setAttribute("aria-pressed", String((tab.getAttribute("aria-controls") === "vehicleData") === show));
      }
      if (!show && selectedTrip) scrollToNextStop(selectedTrip.next);
    }
    tabs.forEach(tab => tab.addEventListener("click", () => {
      showVehicleData(tab.getAttribute("aria-controls") === "vehicleData");
    }));

    function expandTrip(expanded) {
      trip.classList.toggle("expanded", expanded);
      if (selectedTrip && trip.classList.contains("open")) centerVehicle();
      if (mobileTrip.matches) {
        summary.setAttribute("role", "button");
        summary.tabIndex = 0;
        summary.setAttribute("aria-expanded", String(expanded));
      } else {
        for (const attr of ["role", "tabindex", "aria-expanded"]) summary.removeAttribute(attr);
      }
    }
    mobileTrip.addEventListener("change", () => {
      expandTrip(false);
      if (selectedTrip) scrollToNextStop(selectedTrip.next);
    });
    summary.addEventListener("click", event => {
      if (mobileTrip.matches && event.detail === 0) expandTrip(!trip.classList.contains("expanded"));
    });
    summary.addEventListener("keydown", event => {
      if (event.key === "Enter" || event.key === " ") {
        event.preventDefault();
        expandTrip(!trip.classList.contains("expanded"));
      }
    });
    const tripHeader = trip.querySelector("header");
    tripHeader.addEventListener("pointerdown", event => {
      if (!mobileTrip.matches || !event.isPrimary || event.target.closest("button")) return;
      tripHeader.setPointerCapture(event.pointerId);
      drag = { start: event.clientY, expanded: trip.classList.contains("expanded") };
    });
    tripHeader.addEventListener("pointermove", event => {
      if (!drag || !event.isPrimary) return;
      const delta = event.clientY - drag.start;
      if (Math.abs(delta) < 5) return;
      const distance = trip.clientHeight - tripHeader.offsetHeight - parseFloat(getComputedStyle(trip).paddingBottom);
      trip.style.transition = "none";
      trip.style.transform = "translateY(" + Math.max(0, Math.min(distance, (drag.expanded ? 0 : distance) + delta)) + "px)";
      trip.classList.add("expanded");
    });
    function finishDrag(event) {
      if (!drag) return;
      const delta = event.clientY - drag.start;
      const expanded = event.type === "pointercancel" ? drag.expanded :
        Math.abs(delta) < 6 ? !drag.expanded : Math.abs(delta) < 30 ? drag.expanded : delta < 0;
      drag = null;
      trip.style.removeProperty("transition");
      trip.style.removeProperty("transform");
      expandTrip(expanded);
    }
    tripHeader.addEventListener("pointerup", finishDrag);
    tripHeader.addEventListener("pointercancel", finishDrag);

    function scrollToNextStop(next) {
      const row = tripStops.children[next];
      if (row) tripStops.scrollTop = row.offsetTop - tripStops.firstElementChild.offsetTop - 40;
    }

    // Posun mapy a značky řídí stejná animace Leafletu, bez změny zoomu.
    function followAnchor() {
      const center = map.getSize().divideBy(2);
      if (!mobileTrip.matches) {
        // Rozměry bez animace vysouvání panelu.
        center.x += (trip.offsetLeft + trip.offsetWidth) / 2;
      } else if (trip.classList.contains("expanded")) {
        center.y = (map.getSize().y - trip.offsetHeight + 48) / 2;
      }
      return center.round();
    }

    function finishVehicleMove() {
      map.off("move", moveSelectedMarker);
      if (selectedTrip?.target) {
        vehicleMarkers.get(selectedTrip.key)?.setLatLng(selectedTrip.target);
        selectedTrip.target = null;
      }
    }

    function moveSelectedMarker() {
      if (selectedTrip?.target) {
        vehicleMarkers.get(selectedTrip.key)?.setLatLng(map.containerPointToLatLng(selectedTrip.anchor));
      }
    }

    function centerVehicle(position) {
      if (!selectedTrip) return;
      const marker = vehicleMarkers.get(selectedTrip.key);
      if (!marker) return;
      if (!recenterButton.hidden) {
        if (position) marker.setLatLng(position);
        return;
      }
      map.stop();
      finishVehicleMove();
      const anchor = followAnchor();
      const offset = map.latLngToContainerPoint(position ?? marker.getLatLng()).subtract(anchor).round();
      if (!offset.x && !offset.y) {
        if (position) marker.setLatLng(position);
        return;
      }
      if (position && map.latLngToContainerPoint(marker.getLatLng()).distanceTo(anchor) <= 2) {
        selectedTrip.target = position;
        selectedTrip.anchor = anchor;
        map.on("move", moveSelectedMarker);
      } else if (position) marker.setLatLng(position);
      selectedTrip.centering = true;
      map.panBy(offset, {
        duration: position ? 0.9 : 0.55,
        animate: !matchMedia("(prefers-reduced-motion: reduce)").matches
      });
    }
    map.on("moveend", () => {
      if (selectedTrip) selectedTrip.centering = false;
      finishVehicleMove();
    });
    const recenterButton = document.getElementById("recenterVehicle");
    const countdownBorder = recenterButton.querySelector("rect");
    const resumeDelay = 5000;
    let countdown;
    let followTimer;

    function resetCountdown() {
      clearTimeout(followTimer);
      countdown?.cancel();
    }

    function clearFollowPause() {
      resetCountdown();
      recenterButton.hidden = true;
    }

    function resumeFollowing() {
      clearFollowPause();
      centerVehicle();
    }

    function scheduleResume() {
      if (recenterButton.hidden) return;
      resetCountdown();
      countdown = countdownBorder.animate(
        [{ strokeDashoffset: "0" }, { strokeDashoffset: "-100" }],
        { duration: resumeDelay, easing: "linear", fill: "forwards" }
      );
      followTimer = setTimeout(resumeFollowing, resumeDelay);
    }

    function pauseFollowing(gestureActive = false) {
      if (!selectedTrip) return;
      finishVehicleMove();
      recenterButton.hidden = false;
      if (gestureActive) resetCountdown();
      else scheduleResume();
    }

    recenterButton.addEventListener("click", resumeFollowing);
    map.on("dragstart zoomstart", () => {
      pauseFollowing(true);
    });
    map.on("dragend zoomend", scheduleResume);
    map.on("resize", () => requestAnimationFrame(() => centerVehicle()));
    map.getContainer().addEventListener("keydown", event => {
      if (event.key.startsWith("Arrow")) pauseFollowing();
    });

    function closeTrip() {
      if (selectedTrip) {
        map.stop();
        finishVehicleMove();
        restoreGps(selectedTrip);
        clearFollowPause();
        followTxt.textContent = "vypnuto";
      }
      const closedKey = selectedTrip?.key;
      selectedTrip?.controller.abort();
      selectedTrip = null;
      refreshPredictionCount();
      if (closedKey) queueMicrotask(() => syncFleetVehicle(closedKey));
      tripLayer.clearLayers();
      if (drag) finishDrag({ type: "pointercancel" });
      trip.classList.remove("open");
      trip.inert = true;
    }
    document.getElementById("tripClose").addEventListener("click", closeTrip);
    map.on("click", closeTrip);
    document.addEventListener("keydown", e => {
      if (e.key === "Escape") closeTrip();
    });

    async function tripRequest(endpoint, payload, signal) {
      const response = await fetch(BASE + "?path=/index/" + endpoint, {
        method: "POST", signal,
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(payload)
      });
      if (!response.ok) throw new Error(endpoint + " HTTP " + response.status);
      return response.json();
    }

    const predictAll = document.getElementById("predictAll");
    const routeProgress = document.getElementById("routeProgress");
    const predictionProgress = document.getElementById("predictionProgress");
    const routeCount = document.getElementById("routeCount");
    const vehiclePredictionCount = document.getElementById("vehiclePredictionCount");
    let countFrame = null;

    function refreshPredictionCount() {
      if (countFrame !== null) return;
      countFrame = requestAnimationFrame(() => {
        countFrame = null;
        let visible = 0;
        let predicting = 0;
        for (const [key, marker] of vehicleMarkers) {
          if (!map.hasLayer(marker)) continue;
          visible++;
          const state = selectedTrip?.key === key ? selectedTrip : fleet.get(key);
          if (state?.predictingIcon && state.predictionFrame != null) predicting++;
        }
        vehiclePredictionCount.textContent = `${predicting}/${visible}`;
      });
    }

    const routeCache = new Map();
    const pendingRoutes = new Map();
    const retryAfter = new Map();
    const fleet = new Map();
    let loadingFleet = false;

    function routeKey(route) {
      return route.lineId + "/" + route.routeId;
    }

    // Ukládají se pouze data tras, nikoli vozidla nebo jejich polohy.
    const geometryStore = window.caches?.open("dpmhk-routes-v1").catch(() => null);
    const geometryLifetime = 6 * 60 * 60 * 1000;

    async function readGeometry(route, background) {
      const store = await geometryStore;
      const url = new URL("/_routes/" + routeKey(route), location.origin);
      if (store) {
        try {
          const saved = await store.match(url);
          if (saved && Date.now() - Number(saved.headers.get("X-Saved-At")) < geometryLifetime) {
            return await saved.json();
          }
        } catch { /* Bez úložiště pokračujeme přes proxy. */ }
      }
      if (background) {
        await new Promise(resolve => setTimeout(resolve, 300));
      }
      const data = await tripRequest("getRoute", route);
      if (store && data.lines?.[0]?.routes?.[0]?.segments?.length) {
        const response = new Response(JSON.stringify(data), { headers: { "X-Saved-At": Date.now() } });
        store.put(url, response).catch(() => {});
      }
      return data;
    }

    async function loadGeometry(route, background = false) {
      const key = routeKey(route);
      if (routeCache.has(key)) return routeCache.get(key);
      if (pendingRoutes.has(key)) return pendingRoutes.get(key);
      const request = readGeometry(route, background).then(data => {
        const segments = data.lines?.[0]?.routes?.[0]?.segments;
        if (!segments?.length) throw new Error("Chybí úseky trasy");
        segments.sort((a, b) => a.segmentOrder - b.segmentOrder);
        const paths = segments.map(s => s.points.sort((a, b) => a.order - b.order)
          .map(p => [normalizeCoord(p.latitude), normalizeCoord(p.longitude)]));
        const geometry = { segments, paths };
        routeCache.set(key, geometry);
        retryAfter.delete(key);
        return geometry;
      }).catch(error => {
        retryAfter.set(key, Date.now() + 120000);
        throw error;
      }).finally(() => pendingRoutes.delete(key));
      pendingRoutes.set(key, request);
      return request;
    }

    function stopFleetPrediction(key, reset = true) {
      const state = fleet.get(key);
      if (!state) return;
      cancelAnimationFrame(state.predictionFrame);
      if (reset) restoreGps(state);
      fleet.delete(key);
      refreshPredictionCount();
    }

    function syncFleetVehicle(key) {
      const v = vehicleLastData.get(key);
      const marker = vehicleMarkers.get(key);
      if (!predictAll.checked || !v || key === selectedTrip?.key || !map.hasLayer(marker)
          || isManipulationRide(v) || v.pdf > 0 || !Number(v.com) || !(v.s > 0)) {
        stopFleetPrediction(key);
        return;
      }
      const route = routesByLine.get(`${v.ln}/${v.rn}`);
      const geometry = route && routeCache.get(routeKey(route));
      if (!geometry) return stopFleetPrediction(key);
      let state = fleet.get(key);
      if (state?.paths !== geometry.paths) {
        stopFleetPrediction(key);
        state = { key, paths: geometry.paths, background: true };
        fleet.set(key, state);
      }
      state.next = geometry.segments.findIndex(s => s.points.some(p => p.segmentPointId === v.spi)) + 1;
      updatePrediction(state, v);
    }

    async function preloadRoutes() {
      if (loadingFleet || !predictAll.checked || !routesByLine.size || !vehicleLastData.size) return;
      loadingFleet = true;
      try {
        const routes = new Map();
        for (const [label, route] of routesByLine) {
          if (!/^p[řr]ejezd\//i.test(label)) routes.set(routeKey(route), route);
        }
        while (predictAll.checked && !document.hidden) {
          const remaining = [...routes.keys()].filter(k => !routeCache.has(k));
          const count = `${routes.size - remaining.length}/${routes.size}`;
          routeProgress.textContent = `Načtené trasy: ${count}`;
          routeCount.textContent = count;
          predictionProgress.hidden = false;
          const queue = new Set(remaining.filter(k => !(retryAfter.get(k) > Date.now())));
          if (!queue.size) break;
          let key = queue.values().next().value;
          for (const v of vehicleLastData.values()) {
            const route = routesByLine.get(`${v.ln}/${v.rn}`);
            if (v.com && route && queue.has(routeKey(route))) {
              key = routeKey(route);
              break;
            }
          }
          try {
            await loadGeometry(routes.get(key), true);
            for (const [id, v] of vehicleLastData) {
              const route = routesByLine.get(`${v.ln}/${v.rn}`);
              if (route && routeKey(route) === key) syncFleetVehicle(id);
            }
          } catch {
            // Nedostupnou variantu přeskočíme a později zkusíme znovu.
          }
        }
      } finally {
        loadingFleet = false;
      }
    }

    predictAll.addEventListener("change", () => {
      for (const key of vehicleMarkers.keys()) syncFleetVehicle(key);
      if (predictAll.checked) preloadRoutes();
      else {
        predictionProgress.hidden = true;
        routeProgress.textContent = "Ostatní vozy zobrazují poslední GPS polohu.";
      }
    });
    document.addEventListener("visibilitychange", preloadRoutes);

    function tripId(v) {
      return [v.ln, v.rn, v.tn, v.o].join("/");
    }

    async function selectTrip(key) {
      const v = vehicleLastData.get(key);
      if (!v) return;
      stopFleetPrediction(key);
      const previous = selectedTrip?.key === key ? selectedTrip : null;
      if (previous) {
        restoreGps(previous);
        previous.controller.abort();
        tripLayer.clearLayers();
      } else {
        closeTrip();
      }
      const state = selectedTrip = {
        key, id: tripId(v), controller: new AbortController()
      };
      const signal = state.controller.signal;
      tripStops.replaceChildren();
      if (!previous) {
        vehicleData.scrollTop = 0;
        showVehicleData(false);
        expandTrip(false);
        trip.inert = false;
        trip.classList.add("open");
        centerVehicle();
      }
      followTxt.textContent = "vůz " + v.b;
      document.getElementById("tripLine").textContent = getLineLabel(v);
      tripTitle.textContent = "Trasa spoje";
      tripNote.textContent = "Načítám zastávky…";
      updateTrip(v);
      const route = routesByLine.get(`${v.ln}/${v.rn}`);
      if (!route) {
        tripNote.textContent = "Pro tento vůz není dostupná trasa.";
        return;
      }
      try {
        const { segments, paths } = await loadGeometry(route);
        if (state !== selectedTrip) return;
        const first = segments[0];
        const stops = [
          [first.startPlatformName, first.startLatitude, first.startLongitude],
          ...segments.map(s => [s.endPlatformName, s.endLatitude, s.endLongitude])
        ];
        state.paths = paths;
        const path = paths.flat();
        const stroke = { weight: 5, interactive: false, color: routeColor };
        state.outline = L.polyline(path, { ...stroke, color: "white", weight: 8 }).addTo(tripLayer);
        state.muted = L.polyline(path, { ...stroke, color: "#969da6" }).addTo(tripLayer);
        state.upcoming = L.polyline([], stroke).addTo(tripLayer);
        state.active = L.polyline([], { ...stroke, noClip: true }).addTo(tripLayer);
        signal.addEventListener("abort", () => cancelAnimationFrame(state.predictionFrame), { once: true });
        tripTitle.textContent = "→ " + stops.at(-1)[0];
        for (const [name, lat, lon] of stops) {
          L.circleMarker([normalizeCoord(lat), normalizeCoord(lon)], {
            radius: 5, color: routeColor, fillColor: "white", fillOpacity: 1, weight: 2
          }).bindTooltip(escapeHtml(name)).addTo(tripLayer);
          const row = document.createElement("li");
          const label = document.createElement("span");
          label.textContent = name;
          row.append(label, document.createElement("time"), document.createElement("b"));
          tripStops.append(row);
        }
        if (isManipulationRide(v)) {
          state.transferStops = stops.map(([, lat, lon]) => [normalizeCoord(lat), normalizeCoord(lon)]);
          const marker = vehicleMarkers.get(key);
          const redraw = () => drawTransfer(state, marker.getLatLng());
          marker.on("move", redraw);
          signal.addEventListener("abort", () => marker.off("move", redraw), { once: true });
        }
        state.segments = segments;
        updateTrip(vehicleLastData.get(key));
      } catch (error) {
        if (signal.aborted) return;
        tripLayer.clearLayers();
        tripStops.replaceChildren();
        tripNote.textContent = "Trasu se nepodařilo načíst. ";
        const retry = document.createElement("button");
        retry.type = "button";
        retry.textContent = "Zkusit znovu";
        retry.onclick = () => selectTrip(key);
        tripNote.append(retry);
        console.warn(error);
        return;
      }
      try {
        tripNote.textContent = "Načítám jízdní řád…";
        const platformIds = [state.segments[0].startPlatformID, ...state.segments.map(s => s.endPlatformID)];
        const result = await tripRequest("getTripsOnPlatform", { platformIds }, signal);
        if (state !== selectedTrip) return;

        // QRbus vrací odjezdy za všechna nástupiště společně, bez ID u jednotlivých časů.
        const line = result.lines?.find(l => l.id === route.lineId);
        const variant = line?.routes?.find(r => r.id === route.routeId);
        const times = variant?.trips?.filter(t => String(t.number) === String(v.tn))
          .sort((a, b) => a.timeUnix - b.timeUnix).map(t => t.time);
        if (times?.length !== platformIds.length || times.some(t => !Number.isFinite(t) || t < 0)) {
          tripNote.textContent = "Pro tento spoj není dostupný úplný jízdní řád.";
          return;
        }
        state.times = times;
        tripNote.textContent = "Jízdní řád";
        updateTrip(vehicleLastData.get(key));
      } catch (error) {
        if (signal.aborted) return;
        tripNote.textContent = "Jízdní řád se nepodařilo načíst.";
        console.warn(error);
      }
    }

    const ROUTE_SNAP_RADIUS_METERS = 40;

    // Promítáme pouze na aktuální úsek, aby se nevybrala jiná část stejné linky.
    function remainingSegment(path, position) {
      const crs = map.options.crs;
      const point = crs.project(position);
      let nearest = null;
      let distance = ROUTE_SNAP_RADIUS_METERS;
      let start = 0;
      let a = crs.project(L.latLng(path[0]));
      for (let i = 1; i < path.length; i++) {
        const b = crs.project(L.latLng(path[i]));
        const candidate = crs.unproject(L.LineUtil.closestPointOnSegment(point, a, b));
        const meters = position.distanceTo(candidate);
        if (meters <= distance) {
          distance = meters;
          nearest = candidate;
          start = i;
        }
        a = b;
      }
      return nearest ? [nearest, ...path.slice(start).map(p => L.latLng(p))] : null;
    }

    const predictRoute = document.getElementById("predictRoute");
    const predictIcon = document.getElementById("predictIcon");
    for (const toggle of [predictRoute, predictIcon]) {
      toggle.addEventListener("change", () => {
        if (toggle === predictIcon && predictIcon.checked) predictRoute.checked = true;
        if (!predictRoute.checked) predictIcon.checked = false;
        if (!selectedTrip?.segments) return;
        updatePrediction(selectedTrip, selectedTrip.vehicle);
        if (!selectedTrip.predictingIcon) centerVehicle();
      });
    }

    function restoreGps(state) {
      if (!state.predictingIcon) return;
      state.predictingIcon = false;
      vehicleMarkers.get(state.key)?.setLatLng(state.gps);
    }

    let predictionPan = false;
    function movePredictedIcon(state, position) {
      const marker = vehicleMarkers.get(state.key);
      if (!marker) return;
      marker.setLatLng(position);
      if (state.background || !recenterButton.hidden || state.centering) return;
      const offset = map.latLngToContainerPoint(position).subtract(followAnchor()).round();
      if (!offset.x && !offset.y) return;
      // Posun při predikci nemá vyvolávat další dotazy na IREDO.
      predictionPan = true;
      try {
        map.panBy(offset, { animate: false });
      } finally {
        predictionPan = false;
      }
    }

    // Přejezd nemá uliční geometrii. Zlom sleduje značku i během posunu mapy.
    function drawTransfer(state, position) {
      const stops = state.transferStops;
      const next = state.next > 0 ? state.next : 1;
      const past = [...stops.slice(0, next), position];
      const future = stops.slice(next);
      state.outline.setLatLngs([...past, ...future]);
      state.muted.setLatLngs(past);
      state.upcoming.setLatLngs([position, ...future]);
    }

    function updatePrediction(state, v) {
      if (state.transferStops) return;
      // Novou předpověď zakládáme na GPS, ne na animovaném pohybu značky.
      const lat = normalizeCoord(v.la ?? v.lat ?? v.latitude);
      const lon = normalizeCoord(v.lo ?? v.lon ?? v.lng ?? v.longitude);
      const useRoute = state.background || predictRoute.checked;
      const useIcon = state.background || predictIcon.checked;
      const sample = [state.next, lat, lon, v.l, v.s, v.com, v.gpsi, useRoute, useIcon].join("/");
      if (state.predictionSample === sample) return;
      state.predictionSample = sample;
      refreshPredictionCount();
      cancelAnimationFrame(state.predictionFrame);

      const wasPredicting = state.predictingIcon;
      state.gps = L.latLng(lat, lon);
      const path = state.paths[state.next - 1];
      if (!path?.length) {
        restoreGps(state);
        state.active?.setLatLngs([]);
        return;
      }
      const points = !useRoute || Number(v.gpsi) === 1 ? null : remainingSegment(path, state.gps);
      // Červená překrývá šedý podklad. Mimo toleranci zůstane celý úsek červený.
      state.active?.setLatLngs(points ?? path);
      const speed = Number(v.s) / 3.6;
      if (!points || !Number.isFinite(speed) || speed <= 0 || Number(v.com) === 0) {
        restoreGps(state);
        return;
      }

      if (!useIcon) restoreGps(state);
      else {
        if (!state.background) finishVehicleMove();
        state.predictingIcon = true;
      }
      const from = wasPredicting ? vehicleMarkers.get(state.key)?.getLatLng() : null;

      const start = performance.now();
      let index = 0;
      let passed = 0;
      let lastFrame = 0;
      function advance(now) {
        if (state.background && now - lastFrame < 65) {
          state.predictionFrame = requestAnimationFrame(advance);
          return;
        }
        lastFrame = now;
        const meters = speed * (now - start) / 1000;
        while (index + 1 < points.length) {
          const a = points[index], b = points[index + 1];
          const length = a.distanceTo(b);
          if (passed + length > meters) {
            const fraction = (meters - passed) / length;
            const head = L.latLng(a.lat + (b.lat - a.lat) * fraction, a.lng + (b.lng - a.lng) * fraction);
            state.active?.setLatLngs([head, ...points.slice(index + 1)]);
            if (state.predictingIcon) {
              const t = Math.min(1, (now - start) / 700);
              const corrected = from && t < 1 ? L.latLng(
                from.lat + (head.lat - from.lat) * t,
                from.lng + (head.lng - from.lng) * t
              ) : head;
              movePredictedIcon(state, corrected);
            }
            state.predictionFrame = requestAnimationFrame(advance);
            return;
          }
          passed += length;
          index++;
        }
        state.active?.setLatLngs([]);
        if (state.predictingIcon) movePredictedIcon(state, points.at(-1));
        state.predictionFrame = null;
        refreshPredictionCount();
      }
      state.predictionFrame = requestAnimationFrame(advance);
    }

    function updateTrip(v) {
      const state = selectedTrip;
      if (state.id !== tripId(v)) return selectTrip(state.key);
      if (state.vehicle !== v) {
        state.vehicle = v;
        updateTripBadge(v);
        const lat = normalizeCoord(v.la ?? v.lat ?? v.latitude);
        const lon = normalizeCoord(v.lo ?? v.lon ?? v.lng ?? v.longitude);
        const top = vehicleData.scrollTop;
        vehicleData.innerHTML = vehicleDataHtml(v, lat, lon);
        vehicleData.scrollTop = top;
      }
      const minutes = Math.round(v.d / 60);
      const delay = v.d > 0 ? (minutes ? "+" + minutes : "+<1") : "";
      document.getElementById("tripDelay").textContent = delay ? delay + " min" :
        v.d < 0 ? "−" + (Math.round(-v.d / 60) || "<1") + " min" : v.d === 0 ? "Včas" : "—";
      if (!state.segments) return;
      const current = state.segments.findIndex(s => s.points.some(p => p.segmentPointId === v.spi));
      const next = v.pdf > 0 ? 0 : current < 0 ? -1 : current + 1;
      if (state.next !== next) {
        // Zastávka s indexem N ukončuje úsek N − 1.
        state.next = next;
        if (state.transferStops) drawTransfer(state, vehicleMarkers.get(state.key).getLatLng());
        else state.upcoming.setLatLngs(state.paths.slice(Math.max(0, next)).flat());
        if (next >= 0) scrollToNextStop(next);
      }
      updatePrediction(state, v);
      const rows = [...tripStops.children];
      rows.forEach((row, i) => {
        row.className = i === next ? "next" : i < next ? "past" : "";
        // Čas je počet sekund od místní půlnoci, bez korekce podle polohy či zpoždění.
        row.querySelector("time").textContent = state.times
          ? new Date(state.times[i] * 1000).toISOString().slice(11, 16) : "—";
        row.lastElementChild.textContent = state.times ? delay : "";
      });

    }

    // Stops
    function getPlatformLatLon(p) {
      const rawLat = p.lat ?? p.latitude ?? p.la ?? p.y;
      const rawLon = p.long ?? p.longitude ?? p.lo ?? p.lon ?? p.lng ?? p.x;
      const lat = normalizeCoord(rawLat);
      const lon = normalizeCoord(rawLon);
      if (lat == null || lon == null) return null;
      if (Math.abs(lat) > 90 || Math.abs(lon) > 180) return null;
      return [lat, lon];
    }

    function stopPopupHtml(p) {
      const name = p.name ?? p.n ?? "—";
      const city = p.city ?? p.c ?? "";
      const platf = p.platf ?? p.platformNumber ?? p.pn ?? "";
      const id = p.id ?? p.pid ?? "—";
      return `
        <div style="font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif">
          <div style="font-weight:700;margin-bottom:6px;">
            ${escapeHtml(name)} ${platf ? `<span style="color:#666;">[${escapeHtml(platf)}]</span>` : ""}
          </div>
          <div style="font-size:12px;color:#333;margin-bottom:8px;">
            ${city ? `Město: ${escapeHtml(city)}<br>` : ""}ID: ${escapeHtml(id)}
          </div>
          <pre class="json">${escapeHtml(JSON.stringify(p, null, 2))}</pre>
        </div>
      `;
    }

    async function loadPlatformsOnce() {
      if (platformsLoaded || platformsLoading) return;
      platformsLoading = true;
      try {
        const res = await fetch(withNoCache(PLATFORMS_URL), {
          cache: "no-store"
        });
        if (!res.ok) throw new Error(`Platforms HTTP ${res.status}`);
        const data = await res.json();
        const platforms = Array.isArray(data?.platforms) ? data.platforms : (Array.isArray(data) ? data : []);
        platformsCount = platforms.length;
        platformsRendered = 0;
        stopsLayer.clearLayers();

        for (const p of platforms) {
          const ll = getPlatformLatLon(p);
          if (!ll) continue;

          const name = p.name ?? p.n ?? "Zastávka";
          const platf = p.platf ?? p.platformNumber ?? p.pn ?? "";
          const label = platf ? `${name} [${platf}]` : `${name}`;

          const m = L.circleMarker(ll, {
            radius: 3,
            weight: 1,
            fillOpacity: 0.35,
            color: "#ff0000"
          });
          m.bindTooltip(label, {
            permanent: false,
            direction: "top",
            offset: [0, -6],
            opacity: 0.95,
            className: "stop-label"
          });
          m.bindPopup(() => stopPopupHtml(p), {
            maxWidth: 460
          });
          m.addTo(stopsLayer);
          platformsRendered++;
        }
        platformsLoaded = true;
      } catch (e) {
        console.error("Platforms fetch failed:", e);
        setError("Nepodařilo se načíst zastávky/platformy: " + (e?.message ?? e));
      } finally {
        platformsLoading = false;
      }
    }

    function maybeShowStopsByZoom(force = false) {
      if (!tgStops.checked && !force) return;

      const z = map.getZoom();
      if (z >= MIN_ZOOM_STOPS && tgStops.checked) {
        loadPlatformsOnce();
        if (!map.hasLayer(stopsLayer)) map.addLayer(stopsLayer);
      } else {
        if (map.hasLayer(stopsLayer)) map.removeLayer(stopsLayer);
      }
    }

    function distApproxMeters(a, b) {
      const R = 6371000;
      const toRad = (x) => (x * Math.PI) / 180;
      const x = toRad(b.lon - a.lon) * Math.cos(toRad((a.lat + b.lat) / 2));
      const y = toRad(b.lat - a.lat);
      return Math.sqrt(x * x + y * y) * R;
    }

    let vehicleRequest = 0;
    let lastVehicleResponse = 0;
    async function loadAndRenderVehicles() {
      const request = ++vehicleRequest;
      const t0 = performance.now();
      try {
        setError(null);

        await loadLinesMappingIfNeeded(false);

        const res = await fetch(withNoCache(RTD_URL), {
          cache: "no-store"
        });
        if (!res.ok) throw new Error(`RTD HTTP ${res.status}`);

        const data = await res.json();
        if (request < lastVehicleResponse) return;
        lastVehicleResponse = request;
        if (!Array.isArray(data?.vehicles) || !data.vehicles.length) throw new Error("Chybí data vozidel");
        const vehicles = data.vehicles;

        // Několik palubních jednotek může hlásit tentýž vůz s různými spoji.
        // Vyber jeden záznam dřív, než se změní trasa, filtry nebo sledování.
        const latest = new Map();
        let placed = 0;

        const newPos = new Map();
        let movedVehicles = 0;



        for (const v of vehicles) {
          const lat = normalizeCoord(v.la ?? v.lat ?? v.latitude);
          const lon = normalizeCoord(v.lo ?? v.lon ?? v.lng ?? v.longitude);
          if (lat == null || lon == null) continue;
          if (Math.abs(lat) > 90 || Math.abs(lon) > 180) continue;

          const key = getVehicleKey(v);
          const timestamp = Date.parse(v.l) || 0;
          const prior = latest.get(key);
          if (prior && (prior.timestamp > timestamp ||
              (prior.timestamp === timestamp && Number(prior.v.com) >= Number(v.com)))) continue;
          latest.set(key, { v, lat, lon, timestamp });
        }

        for (const [key, { v, lat, lon }] of latest) {
          if (selectedTrip?.key === key) selectedTrip.missed = 0;
          newPos.set(key, {
            lat,
            lon
          });

          const prev = prevVehiclePos.get(key);
          if (prev) {
            const d = distApproxMeters(prev, {
              lat,
              lon
            });
            if (d >= 3) movedVehicles++;
          }

          vehicleLastData.set(key, v);
          if (selectedTrip?.key === key) updateTrip(v);

          const tooltipText = getVehicleTooltipLabel(v);

          let marker = vehicleMarkers.get(key);
          if (!marker) {
            marker = L.marker([lat, lon], {
              icon: getVehicleIconFor(v)
            });

            marker.bindTooltip(tooltipText, {
              permanent: true,
              direction: "top",
              offset: [0, -6],
              opacity: 0.95,
              className: "line-label"
            });

            marker.on("click", () => selectTrip(key));
            vehicleMarkers.set(key, marker);

            if (shouldShowVehicle(v) && map.hasLayer(vehiclesLayer)) marker.addTo(vehiclesLayer);
          } else {
            if (selectedTrip?.key === key && !selectedTrip.predictingIcon) centerVehicle([lat, lon]);

            const newIcon = getVehicleIconFor(v);
            if (marker.options.icon !== newIcon) marker.setIcon(newIcon);

            const tt = marker.getTooltip();
            if (tt) {
              const newText = getVehicleTooltipLabel(v);
              if (tt.getContent() !== newText) marker.setTooltipContent(newText);
            }

            const show = shouldShowVehicle(v) && map.hasLayer(vehiclesLayer);
            const onMap = vehiclesLayer.hasLayer(marker);
            if (show && !onMap) marker.addTo(vehiclesLayer);
            if (!show && selectedTrip?.key === key) closeTrip();
            if (!show && onMap) vehiclesLayer.removeLayer(marker);
          }

          if (selectedTrip?.key !== key) {
            syncFleetVehicle(key);
            if (!fleet.get(key)?.predictingIcon) marker.setLatLng([lat, lon]);
          }
          placed++;
        }

        for (const [key, marker] of vehicleMarkers) {
          if (!latest.has(key)) {
            if (selectedTrip?.key === key) {
              selectedTrip.missed = (selectedTrip.missed ?? 0) + 1;
              if (selectedTrip.missed <= 2) continue;
            }
            if (vehiclesLayer.hasLayer(marker)) vehiclesLayer.removeLayer(marker);
            stopFleetPrediction(key, false);
            vehicleMarkers.delete(key);
            vehicleLastData.delete(key);
            if (selectedTrip?.key === key) closeTrip();
          }
        }

        updateModelCounts();
        prevVehiclePos = newPos;
        preloadRoutes();
        const ms = Math.round(performance.now() - t0);
        const stopsInfo = platformsLoaded ? ` | Platformy: ${platformsRendered}/${platformsCount}` : ` | Platformy: (zoom ≥ ${MIN_ZOOM_STOPS})`;
        setStatus(`Vozidla: ${placed}/${latest.size} | moved>=3m: ${movedVehicles}${stopsInfo} | ${new Date().toLocaleTimeString("cs-CZ")} | ${ms} ms`);
      } catch (e) {
        console.error("Fetch/render error:", e);
        setStatus("Nepodařilo se načíst vozidla.");
        setError(String(e?.message ?? e));
      }
    }

    function getVehicleKey(v) {
      if (v.vid != null) return `vid:${v.vid}`;
      if (v.id != null) return `id:${v.id}`;
      return `fallback:${v.ln ?? ""}:${v.li ?? ""}:${v.la ?? ""}:${v.lo ?? ""}`;
    }

    // ====== iredo: state + render ======
    const iredoMarkers = new Map();
    let iredoRefreshTimer = null;
    let lastIredoRefreshIntervalSec = 10;

    function isIredoEnabled() {
      return map.hasLayer(iredoBusLayer) || map.hasLayer(iredoTrainLayer);
    }

    function stopIredoTimerAndHideMarkers() {
      if (iredoRefreshTimer) clearInterval(iredoRefreshTimer);
      iredoRefreshTimer = null;
      for (const [id, m] of iredoMarkers) {
        if (iredoBusLayer.hasLayer(m)) iredoBusLayer.removeLayer(m);
        if (iredoTrainLayer.hasLayer(m)) iredoTrainLayer.removeLayer(m);
      }
      const base = document.getElementById("status").textContent || "";
      setStatus(base.replace(/\|\s*iredo:.*$/, ""));
    }

    function iredoPayloadFromMap() {
      const b = map.getBounds();
      return {
        w: b.getWest(),
        s: b.getSouth(),
        e: b.getEast(),
        n: b.getNorth(),
        zoom: map.getZoom()
      };
    }

    function iredoTooltipText(c) {
      const vt = String(c?.vehicleType ?? "").toUpperCase();
      const kind = vt === "V" ? "Vlak" : "Bus";
      const line = c?.extLineName ?? c?.lineNumber ?? c?.trainNumber ?? c?.name ?? "—";
      const delay = Number(c?.delay);
      const delayTxt = Number.isFinite(delay) ? `${delay} min` : "—";
      return `${kind} ${escapeHtml(String(line))} • ${escapeHtml(delayTxt)}`;
    }

    function iredoPopupHtml(c) {
      const vt = String(c?.vehicleType ?? "").toUpperCase();
      const kind = vt === "V" ? "Vlak" : "Linkový autobus";
      const title = c?.name ?? c?.extLineName ?? "—";

      return `
        <div class="popup-scroll" style="max-height:260px; overflow:auto; font-family:system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif">
          <div style="font-weight:700;margin-bottom:6px;">
            ${escapeHtml(kind)}: ${escapeHtml(title)}
          </div>
          <div style="font-size:12px;color:#333;margin-bottom:8px;">
            Dopravce: ${escapeHtml(c?.operator ?? "—")}<br>
            ${escapeHtml(c?.dep ?? "—")} (${escapeHtml(c?.depTime ?? "—")})
            → ${escapeHtml(c?.dest ?? "—")} (${escapeHtml(c?.destTime ?? "—")})<br>
            Zpoždění: <b>${escapeHtml(String(c?.delay ?? "—"))} min</b><br>
            Čas vzorku: ${escapeHtml(c?.time ?? "—")}
          </div>
          <pre class="json">${escapeHtml(JSON.stringify(c, null, 2))}</pre>
        </div>
      `;
    }

    async function loadAndRenderIredo() {
      if (!isIredoEnabled()) return;

      try {
        const payload = iredoPayloadFromMap();

        const res = await fetch(IREDO_URL, {
          method: "POST",
          headers: {
            "Content-Type": "application/json"
          },
          body: JSON.stringify(payload),
          cache: "no-store"
        });
        if (!res.ok) throw new Error(`IREDO HTTP ${res.status}`);
        const data = await res.json();

        const conns = Array.isArray(data?.connections) ? data.connections : [];
        const seen = new Set();

        let countA = 0,
          countV = 0;

        for (const c of conns) {
          const id = String(c?.id ?? "");
          if (!id) continue;

          const lat = Number(c?.lat);
          const lon = Number(c?.lon);
          if (!Number.isFinite(lat) || !Number.isFinite(lon)) continue;

          const vt = String(c?.vehicleType ?? "").toUpperCase();
          const isTrain = vt === "V";
          const isBus = vt === "A";
          if (!isTrain && !isBus) continue;

          seen.add(id);

          if (isTrain) countV++;
          if (isBus) countA++;

          let m = iredoMarkers.get(id);
          const ttText = iredoTooltipText(c);

          if (!m) {
            m = L.marker([lat, lon], {
              icon: getIredoIconFor(c)
            });
            m.bindTooltip(ttText, {
              permanent: false,
              direction: "top",
              offset: [0, -6],
              opacity: 0.95,
              className: "line-label"
            });
            m.bindPopup(() => iredoPopupHtml(c), {
              maxWidth: 460
            });
            iredoMarkers.set(id, m);
          } else {
            m.setLatLng([lat, lon]);
            const newIcon = getIredoIconFor(c);
            if (m.options.icon !== newIcon) m.setIcon(newIcon);

            const tt = m.getTooltip();
            if (tt && tt.getContent() !== ttText) m.setTooltipContent(ttText);

            if (m.isPopupOpen()) m.setPopupContent(iredoPopupHtml(c));
          }

          // do správné vrstvy jen pokud je zapnutá
          const layer = isTrain ? iredoTrainLayer : iredoBusLayer;
          const shouldBeOnMap = map.hasLayer(layer);
          const isOn = layer.hasLayer(m);

          if (shouldBeOnMap && !isOn) m.addTo(layer);
          if (!shouldBeOnMap && isOn) layer.removeLayer(m);
        }

        // remove old
        for (const [id, m] of iredoMarkers) {
          if (!seen.has(id)) {
            if (iredoBusLayer.hasLayer(m)) iredoBusLayer.removeLayer(m);
            if (iredoTrainLayer.hasLayer(m)) iredoTrainLayer.removeLayer(m);
            iredoMarkers.delete(id);
          }
        }

        const ri = Number(data?.refreshInterval);
        if (Number.isFinite(ri) && ri > 0 && ri !== lastIredoRefreshIntervalSec) {
          lastIredoRefreshIntervalSec = ri;
          restartIredoTimer();
        }

        // append iredo info to status
        const base = document.getElementById("status").textContent || "";
        const iredoInfo = ` | iredo: A=${countA} V=${countV} (z=${data?.initialZoom ?? map.getZoom()})`;
        if (!base.includes("| iredo:")) setStatus(base + iredoInfo);
        else setStatus(base.replace(/\|\s*iredo:.*$/, "") + iredoInfo);
      } catch (e) {
        console.error("IREDO fetch/render error:", e);
        setError("IREDO: " + String(e?.message ?? e));
      }
    }

    function restartIredoTimer() {
      if (iredoRefreshTimer) clearInterval(iredoRefreshTimer);
      iredoRefreshTimer = null;
      if (!isIredoEnabled()) return;
      const ms = Math.max(3000, Math.round(lastIredoRefreshIntervalSec * 1000));
      iredoRefreshTimer = setInterval(loadAndRenderIredo, ms);
    }

    // iredo refresh on map move (only if enabled)
    map.on("moveend", () => {
      if (!predictionPan && isIredoEnabled()) loadAndRenderIredo();
    });

    // ====== Navbar: panel + fullscreen ======
    const btnPanel = document.getElementById("btnPanel");
    const btnFullscreen = document.getElementById("btnFullscreen");

    function setPanelVisible(v) {
      document.body.classList.toggle("panel-hidden", !v);
      btnPanel.textContent = v ? "Skrýt panel" : "Zobrazit panel";
      // po změně rozměrů je dobré Leaflet přepočítat
      setTimeout(() => map.invalidateSize(), 0);
    }

    let panelVisible = false;
    btnPanel.addEventListener("click", () => {
      panelVisible = !panelVisible;
      setPanelVisible(panelVisible);
    });

    async function toggleFullscreen() {
      try {
        if (!document.fullscreenElement) await document.documentElement.requestFullscreen();
        else await document.exitFullscreen();
      } catch (e) {
        console.warn("Fullscreen failed:", e);
      }
    }
    btnFullscreen.addEventListener("click", toggleFullscreen);

    document.addEventListener("fullscreenchange", () => {
      const on = !!document.fullscreenElement;
      btnFullscreen.textContent = on ? "Ukončit fullscreen" : "Fullscreen";
      setTimeout(() => map.invalidateSize(), 0);
    });

    // ====== start ======
    // init panel states
    syncLayerVisibility();
    syncFilterStateFromPanel();
    syncLabelStateFromPanel();

    // stops by zoom
    maybeShowStopsByZoom();
    map.on("zoomend", () => maybeShowStopsByZoom());

    // load vehicles periodic
    loadAndRenderVehicles();
    setInterval(loadAndRenderVehicles, VEH_REFRESH_MS);

    // iredo initial
    loadAndRenderIredo();
    restartIredoTimer();

    // ensure correct size after initial layout
    setTimeout(() => map.invalidateSize(), 0);
  </script>
</body>

<