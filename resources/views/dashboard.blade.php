<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Load Balancing Lab</title>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="shell">
  <aside class="sidebar">
    <a class="brand" href="/"><span class="brand-mark">⇄</span><span>switchboard<small>LOAD BALANCING LAB</small></span></a>
    <div class="side-label">WORKSPACE</div><a class="nav active" href="#overview"><span>◫</span> Overview</a><a class="nav" href="#topology"><span>⌘</span> Topology</a><a class="nav" href="#activity"><span>≋</span> Activity log</a>
    <div class="side-bottom"><div class="live-dot"></div><div><b>Simulation online</b><small>Laravel · MySQL</small></div></div>
  </aside>
  <main class="main" id="overview">
    <header class="topbar"><div><div class="eyebrow">INFRASTRUCTURE / PLAYGROUND</div><h1>Load balancing lab</h1><p>Pelajari bagaimana trafik bergerak di dalam cluster dan antar data center.</p></div><div class="top-right"><span class="status-chip"><i></i> All systems ready</span><span class="avatar">JL</span></div></header>
    <section class="stats" id="stats"></section>
    <section class="section-head"><div><div class="eyebrow">PILIH SKENARIO</div><h2>Dua level, satu alur trafik</h2></div><div class="legend"><span><i class="healthy"></i> Healthy</span><span><i class="down"></i> Offline</span></div></section>
    <section class="mode-tabs"><button class="mode-tab selected" data-mode="server"><span class="tab-icon">01</span><span><b>Server level</b><small>Node dalam satu site</small></span><span class="arrow">↗</span></button><button class="mode-tab" data-mode="site"><span class="tab-icon">02</span><span><b>Site level</b><small>Failover antar data center</small></span><span class="arrow">↗</span></button></section>
    <section class="scenario-card"><div class="scenario-copy"><div class="eyebrow" id="scenario-kicker">SINGLE SITE · ACTIVE-ACTIVE</div><h2 id="scenario-title">Sebar request ke beberapa node</h2><p id="scenario-text">Load balancer membagi request ke node yang sehat dalam site yang sama. Jika satu node mati, node lain tetap melayani trafik.</p><div class="route-line"><span>CLIENT</span><b>→</b><span class="route-lb">LOAD BALANCER</span><b>→</b><span id="route-dest">HEALTHY NODES</span></div><button class="run-button" id="run-one"><span>▶</span> Kirim 1 request <kbd>↵</kbd></button><button class="run-batch" id="run-batch">Kirim 10 request</button></div><div class="diagram-wrap"><div class="diagram-title"><span>LIVE TOPOLOGY</span><span class="pulse"><i></i> SIMULATOR READY</span></div><div id="diagram"></div><div class="diagram-foot"><span>Traffic follows healthy targets</span><span>WEIGHTED RANDOM</span></div></div></section>
    <section class="section-head topology-head" id="topology"><div><div class="eyebrow">RESOURCE HEALTH</div><h2>Sites & nodes</h2></div><p>Gunakan toggle untuk mensimulasikan kegagalan.</p></section>
    <section class="site-grid" id="site-grid"></section>
    <section class="activity-panel" id="activity"><div class="activity-head"><div><div class="eyebrow">REQUEST TRACE</div><h2>Recent activity</h2></div><span class="auto-refresh"><i></i> LIVE</span></div><div class="activity-list" id="events"></div></section>
    <footer>LOAD BALANCING LAB <span>Visualisasi konsep · bukan health check jaringan sungguhan</span></footer>
  </main>
</div><div class="toast" id="toast"></div>
</body></html>
