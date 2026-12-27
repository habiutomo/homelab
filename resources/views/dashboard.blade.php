<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="theme-color" content="#0f2b23">
  <meta name="description" content="Dashboard interaktif untuk mempelajari load balancing level server dan site.">
  <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
  <title>Load Balancing Lab · Switchboard</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="app-shell">
  <aside class="sidebar">
    <a class="brand" href="/" aria-label="Switchboard — beranda">
      <span class="brand-mark" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9h15l-4-4M20 15H5l4 4"/></svg>
      </span>
      <span class="brand-text">switchboard<small>LOAD BALANCING LAB</small></span>
    </a>

    <div class="sidebar-group">
      <div class="side-label">WORKSPACE</div>
      <nav class="side-nav" aria-label="Navigasi utama">
        <a class="nav active" href="#overview"><span class="nav-icon" aria-hidden="true">◫</span> Overview</a>
        <a class="nav" href="#scenario"><span class="nav-icon" aria-hidden="true">⇄</span> Simulator</a>
        <a class="nav" href="#topology"><span class="nav-icon" aria-hidden="true">⌘</span> Topology</a>
        <a class="nav" href="#activity"><span class="nav-icon" aria-hidden="true">≋</span> Activity log</a>
      </nav>
    </div>

    <div class="sidebar-foot">
      <span class="live-dot" aria-hidden="true"></span>
      <div class="sidebar-foot-copy">
        <b id="sim-status-text">Simulation online</b>
        <small>Laravel · MySQL</small>
      </div>
    </div>
  </aside>

  <main class="main" id="overview">
    <header class="topbar">
      <div class="topbar-copy">
        <div class="eyebrow"><span class="eyebrow-bar" aria-hidden="true"></span> INFRASTRUCTURE / PLAYGROUND</div>
        <h1>Load balancing lab</h1>
        <p>Pelajari bagaimana trafik bergerak di dalam cluster dan antar data center secara visual.</p>
      </div>
      <div class="top-right">
        <span class="status-chip" id="system-status"><i aria-hidden="true"></i><span>All systems ready</span></span>
        <span class="avatar" title="Jtech Lab">JL</span>
      </div>
    </header>

    <section class="stats" id="stats" aria-label="Ringkasan sistem"></section>

    <section class="section-head" id="scenario">
      <div>
        <div class="eyebrow">PILIH SKENARIO</div>
        <h2>Dua level, satu alur trafik</h2>
        <p class="section-sub">Bandingkan distribusi beban lokal dan failover lintas data center.</p>
      </div>
      <div class="legend" aria-label="Legenda status">
        <span class="legend-item"><i class="healthy"></i> Healthy</span>
        <span class="legend-item"><i class="down"></i> Offline</span>
      </div>
    </section>

    <section class="mode-tabs" role="tablist" aria-label="Mode simulasi">
      <button class="mode-tab selected" type="button" role="tab" aria-selected="true" data-mode="server">
        <span class="tab-icon">01</span>
        <span class="tab-copy"><b>Server level</b><small>Node sehat dalam satu cluster</small></span>
        <span class="tab-chevron" aria-hidden="true">↗</span>
      </button>
      <button class="mode-tab" type="button" role="tab" aria-selected="false" data-mode="site">
        <span class="tab-icon">02</span>
        <span class="tab-copy"><b>Site level</b><small>Failover antar data center</small></span>
        <span class="tab-chevron" aria-hidden="true">↗</span>
      </button>
    </section>

    <section class="scenario-card">
      <div class="scenario-copy">
        <div class="eyebrow" id="scenario-kicker">SINGLE SITE · ACTIVE-ACTIVE</div>
        <h2 id="scenario-title">Sebar request ke beberapa node</h2>
        <p id="scenario-text">Load balancer membagi request ke node yang sehat dalam site yang sama. Jika satu node mati, node lain tetap melayani trafik.</p>
        <div class="route-line" aria-label="Alur request">
          <span class="route-chip">CLIENT</span>
          <span class="route-arrow" aria-hidden="true">→</span>
          <span class="route-chip route-chip-lb">LOAD BALANCER</span>
          <span class="route-arrow" aria-hidden="true">→</span>
          <span class="route-chip route-chip-dest" id="route-dest">HEALTHY NODES</span>
        </div>
        <div class="cluster-picker" id="cluster-picker">
          <label for="local-site">LOCAL CLUSTER</label>
          <div class="select-wrap">
            <select id="local-site" aria-label="Pilih local cluster untuk simulasi server level"></select>
            <span class="select-caret" aria-hidden="true">⌄</span>
          </div>
        </div>
        <div class="action-row">
          <button class="run-button" id="run-one" type="button"><span class="play-icon" aria-hidden="true">▶</span> Kirim 1 request <kbd>↵</kbd></button>
          <button class="run-batch" id="run-batch" type="button"><span aria-hidden="true">⇢</span> Kirim 10 request</button>
        </div>
      </div>
      <div class="diagram-wrap">
        <div class="diagram-title">
          <span>LIVE TOPOLOGY</span>
          <span class="pulse"><i aria-hidden="true"></i> SIMULATOR READY</span>
        </div>
        <div id="diagram" class="diagram-canvas"></div>
        <div class="diagram-foot"><span>Traffic follows healthy targets</span><span>WEIGHTED RANDOM</span></div>
      </div>
    </section>

    <section class="section-head topology-head" id="topology">
      <div>
        <div class="eyebrow">RESOURCE HEALTH</div>
        <h2>Sites &amp; nodes</h2>
        <p class="section-sub">Gunakan toggle untuk mensimulasikan kegagalan atau pemulihan target.</p>
      </div>
      <span class="topology-count" id="topology-count">3 sites · 6 nodes</span>
    </section>
    <section class="site-grid" id="site-grid"></section>

    <section class="activity-panel" id="activity">
      <div class="activity-head">
        <div>
          <div class="eyebrow">REQUEST TRACE</div>
          <h2>Recent activity</h2>
        </div>
        <div class="activity-actions">
          <span class="trace-count" id="trace-count">0 events</span>
          <span class="auto-refresh"><i aria-hidden="true"></i> LIVE</span>
          <button class="clear-button" id="clear-events" type="button">Bersihkan trace</button>
        </div>
      </div>
      <div class="activity-list" id="events"></div>
    </section>

    <footer>
      <span>LOAD BALANCING LAB <b>·</b> SWITCHBOARD</span>
      <span>Visualisasi konsep · bukan health check jaringan sungguhan</span>
    </footer>
  </main>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
</body>
</html>
