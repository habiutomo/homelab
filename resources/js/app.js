import './bootstrap';

const initialMode = new URLSearchParams(window.location.search).get('mode');
let mode = initialMode === 'site' ? 'site' : 'server';
let localSiteId = null;
let data = { sites: [], events: [], summary: { routed: 0, unavailable: 0, total: 0 } };
let busy = false;

const $ = (selector) => document.querySelector(selector);
const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[char]);
const connectorSvg = '<svg class="flow-connector" viewBox="0 0 40 24" aria-hidden="true"><path d="M2 12 H29"/><path class="arrow-head" d="M28 7 L36 12 L28 17 Z"/></svg>';

const api = async (url, options = {}) => {
    const response = await fetch(url, {
        ...options,
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').content,
            ...(options.headers || {}),
        },
    });
    let result = null;
    try { result = await response.json(); } catch { result = null; }
    if (!response.ok) throw new Error(result?.message || `Request gagal (${response.status})`);
    return result;
};

async function refresh() {
    data = await api('/api/dashboard');
    if (localSiteId === null && data.sites.length) localSiteId = data.sites[0].id;
    render();
}

function renderStatus() {
    const sites = data.sites;
    const nodes = sites.flatMap((site) => site.nodes || []);
    const healthySites = sites.filter((site) => site.is_healthy);
    const healthyNodes = nodes.filter((node) => node.is_healthy && healthySites.some((site) => site.id === node.site_id));
    const down = (sites.length - healthySites.length) + (nodes.length - healthyNodes.length);

    const chip = $('#system-status');
    chip.classList.remove('degraded', 'critical');
    let label = 'All systems ready';
    if (down > 0 && healthyNodes.length > 0) {
        label = `${down} target offline`;
        chip.classList.add('degraded');
    } else if (healthyNodes.length === 0) {
        label = 'Traffic unavailable';
        chip.classList.add('critical');
    }
    chip.querySelector('span').textContent = label;
    $('#sim-status-text').textContent = healthyNodes.length > 0 ? 'Simulation online' : 'All targets down';
    $('#topology-count').textContent = `${sites.length} sites · ${nodes.length} nodes`;
    $('#trace-count').textContent = `${data.summary?.total ?? data.events.length} events`;
}

function renderStats() {
    const sites = data.sites;
    const nodes = sites.flatMap((site) => site.nodes || []);
    const healthySites = sites.filter((site) => site.is_healthy).length;
    const healthyNodes = nodes.filter((node) => node.is_healthy && sites.find((site) => site.id === node.site_id)?.is_healthy).length;
    const requests = data.summary?.routed ?? data.events.filter((event) => event.status === 'routed').length;
    const unavailable = data.summary?.unavailable ?? 0;

    const cards = [
        ['ACTIVE SITES', `${healthySites}<small> / ${sites.length}</small>`, '⌂', `${sites.length - healthySites} site offline`, sites.length - healthySites ? 'tone-warn' : ''],
        ['HEALTHY NODES', `${healthyNodes}<small> / ${nodes.length}</small>`, '▦', `${nodes.length - healthyNodes} node unavailable`, nodes.length - healthyNodes ? 'tone-warn' : ''],
        ['ROUTED REQUESTS', `${requests}`, '↗', unavailable ? `${unavailable} request gagal` : 'total request berhasil', unavailable ? 'tone-danger' : ''],
        ['ROUTING MODES', '02', '⇄', 'server level · site level', ''],
    ];

    $('#stats').innerHTML = cards.map(([label, value, icon, hint, tone]) =>
        `<article class="stat-card ${tone}"><div class="stat-top"><span class="stat-label">${label}</span><span class="stat-icon" aria-hidden="true">${icon}</span></div><strong>${value}</strong><small class="stat-hint">${hint}</small></article>`
    ).join('');
}

function selectedSite() {
    return data.sites.find((site) => site.id === localSiteId) || data.sites[0] || null;
}

function renderClusterPicker() {
    const picker = $('#cluster-picker');
    picker.hidden = mode !== 'server';
    if (mode !== 'server') return;

    const current = selectedSite()?.id;
    $('#local-site').innerHTML = data.sites
        .map((site) => `<option value="${site.id}" ${site.id === current ? 'selected' : ''}>${escapeHtml(site.name)} (${escapeHtml(site.code)})</option>`)
        .join('');
    localSiteId = current ?? null;
}

function renderDiagram() {
    if (mode === 'server') {
        const site = selectedSite();
        const nodes = site?.nodes || [];
        const targets = nodes.length
            ? nodes.map((node) => `<div class="target-box ${node.is_healthy && site.is_healthy ? '' : 'is-down'}"><span class="node-cube" aria-hidden="true">▦</span><span class="target-copy"><b>${escapeHtml(node.name)}</b><small>${escapeHtml(node.address)}</small></span><span class="weight-tag">W${escapeHtml(node.weight)}</span><i class="health-indicator" aria-hidden="true"></i></div>`).join('')
            : '<div class="empty">Belum ada node</div>';

        $('#diagram').innerHTML = `<div class="flow-row">
            <div class="endpoint-box"><span class="endpoint-icon" aria-hidden="true">◉</span><b>Client</b><small>incoming</small></div>
            ${connectorSvg}
            <div class="endpoint-box"><span class="endpoint-icon" aria-hidden="true">⇄</span><b>HAProxy</b><small>load balancer</small></div>
            ${connectorSvg}
            <div class="target-list">${targets}</div>
        </div><div class="diagram-caption">Semua node pada <b>${escapeHtml(site?.name || 'site')}</b> berbagi trafik</div>`;
        $('#route-dest').textContent = site ? `HEALTHY NODES @ ${site.code}` : 'HEALTHY NODES';
    } else {
        const count = data.sites.length;
        const paths = data.sites.map((site, index) => {
            const x = count === 1 ? 150 : 30 + (index * 240) / (count - 1);
            return `<path class="${site.is_healthy ? '' : 'fan-down'}" d="M150 2 C150 24, ${x} 16, ${x} 42"/>`;
        }).join('');

        const columns = data.sites.map((site) => {
            const healthyNodes = site.is_healthy ? (site.nodes || []).filter((node) => node.is_healthy).length : 0;
            return `<div class="site-column ${site.is_healthy ? '' : 'is-down'}">
                <div class="site-node"><i class="health-indicator" aria-hidden="true"></i><b>${escapeHtml(site.code)}</b><small>${escapeHtml(site.city)}</small>${site.is_healthy ? '' : '<span class="offline-badge">OFFLINE</span>'}</div>
                <div class="down-line"></div>
                <div class="cluster-box"><span aria-hidden="true">▦</span><b>${healthyNodes} healthy nodes</b><small>W${escapeHtml(site.weight)} · local cluster</small></div>
            </div>`;
        }).join('');

        $('#diagram').innerHTML = `<div class="global-box"><span aria-hidden="true">◎</span><b>Global load balancer</b><small>DNS / Anycast</small></div>
            <svg class="fan-connectors" viewBox="0 0 300 44" preserveAspectRatio="none" aria-hidden="true">${paths}</svg>
            <div class="site-diagram">${columns}</div>
            <div class="diagram-caption">Site mati? Trafik dialihkan ke site sehat berikutnya.</div>`;
        $('#route-dest').textContent = 'HEALTHY SITES';
    }
}

function renderSites() {
    $('#site-grid').innerHTML = data.sites.map((site) => {
        const siteHealthy = site.is_healthy;
        const rows = (site.nodes || []).map((node) => {
            const active = siteHealthy && node.is_healthy;
            return `<div class="node-row ${active ? '' : 'muted'}"><span class="tiny-node" aria-hidden="true">▦</span><span class="node-copy"><b>${escapeHtml(node.name)}</b><small>${escapeHtml(node.address)} · W${escapeHtml(node.weight)}</small></span><label class="switch" title="Toggle kesehatan node"><input type="checkbox" data-type="node" data-id="${node.id}" ${node.is_healthy ? 'checked' : ''} aria-label="Status ${escapeHtml(node.name)}"><span></span></label></div>`;
        }).join('');

        return `<article class="site-card ${siteHealthy ? '' : 'site-offline'}">
            <div class="site-card-top"><div class="location-mark" aria-hidden="true">⌖</div><div class="site-ident"><b>${escapeHtml(site.name)}</b><small>${escapeHtml(site.city)} · ${escapeHtml(site.code)}</small></div><label class="switch" title="Toggle kesehatan site"><input type="checkbox" data-type="site" data-id="${site.id}" ${siteHealthy ? 'checked' : ''} aria-label="Status ${escapeHtml(site.name)}"><span></span></label></div>
            <div class="node-list">${rows}</div>
            <div class="site-card-foot"><span class="site-status"><i class="${siteHealthy ? 'healthy' : 'down'}"></i>${siteHealthy ? 'Site operational' : 'Site offline'}</span><span>WEIGHT ${escapeHtml(site.weight)}</span></div>
        </article>`;
    }).join('');
}

function renderEvents() {
    $('#events').innerHTML = data.events.length
        ? data.events.map((event) => {
            const routed = event.status === 'routed';
            const target = routed ? `${escapeHtml(event.node?.name || 'node')} · ${escapeHtml(event.site?.code || 'site')}` : 'No healthy target';
            return `<div class="event-row"><span class="event-mark ${routed ? 'ok' : 'failed'}" aria-hidden="true">${routed ? '↗' : '!'}</span><div class="event-main"><b>${target}<span class="event-mode">${event.mode === 'server' ? 'server level' : 'site level'}</span></b><small>${escapeHtml(event.message)}</small></div><time>${new Date(event.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' })}</time></div>`;
        }).join('')
        : '<div class="empty-events"><b aria-hidden="true">≋</b>Belum ada request. Jalankan simulasi untuk melihat trace.</div>';
}

function render() { renderStatus(); renderStats(); renderClusterPicker(); renderDiagram(); renderSites(); renderEvents(); }

function setMode(next) {
    mode = next;
    document.querySelectorAll('.mode-tab').forEach((tab) => {
        const selected = tab.dataset.mode === mode;
        tab.classList.toggle('selected', selected);
        tab.setAttribute('aria-selected', String(selected));
    });
    $('#scenario-kicker').textContent = mode === 'server' ? 'SINGLE SITE · ACTIVE-ACTIVE' : 'MULTI SITE · FAILOVER';
    $('#scenario-title').textContent = mode === 'server' ? 'Sebar request ke beberapa node' : 'Alihkan request antar data center';
    $('#scenario-text').textContent = mode === 'server' ? 'Load balancer membagi request ke node yang sehat dalam site yang sama. Jika satu node mati, node lain tetap melayani trafik.' : 'Global load balancer memilih site sehat. Jika satu data center tidak tersedia, request dialihkan ke site lain yang memiliki node aktif.';
    renderClusterPicker();
    renderDiagram();
}

document.querySelectorAll('.mode-tab').forEach((tab) => tab.addEventListener('click', () => setMode(tab.dataset.mode)));
$('#local-site').addEventListener('change', (event) => { localSiteId = Number(event.target.value); renderDiagram(); });

async function simulate(count) {
    if (busy) return;
    busy = true;
    const buttons = [$('#run-one'), $('#run-batch')];
    buttons.forEach((button) => { button.disabled = true; });
    try {
        await api('/api/simulate', { method: 'POST', body: JSON.stringify({ mode, count, ...(mode === 'server' && localSiteId ? { site_id: localSiteId } : {}) }) });
        await refresh();
    } catch (error) {
        showToast(error.message);
    } finally {
        busy = false;
        buttons.forEach((button) => { button.disabled = false; });
    }
}

$('#run-one').addEventListener('click', () => simulate(1));
$('#run-batch').addEventListener('click', () => simulate(10));
document.addEventListener('keydown', (event) => { if (event.key === 'Enter' && !['INPUT', 'BUTTON', 'SELECT'].includes(document.activeElement.tagName)) simulate(1); });

$('#site-grid').addEventListener('change', async (event) => {
    const input = event.target.closest('input[data-type]'); if (!input) return;
    input.disabled = true;
    try {
        await api(`/api/targets/${input.dataset.type}/${input.dataset.id}/health`, { method: 'PATCH', body: JSON.stringify({ is_healthy: input.checked }) });
        await refresh();
    } catch (error) {
        input.checked = !input.checked;
        input.disabled = false;
        showToast(error.message);
    }
});

$('#clear-events').addEventListener('click', async () => {
    const button = $('#clear-events');
    button.disabled = true;
    try {
        await api('/api/events', { method: 'DELETE' });
        await refresh();
        showToast('Trace berhasil dibersihkan.');
    } catch (error) {
        showToast(error.message);
    } finally {
        button.disabled = false;
    }
});

let toastTimer;
function showToast(message) { const toast = $('#toast'); toast.textContent = message; toast.classList.add('visible'); clearTimeout(toastTimer); toastTimer = setTimeout(() => toast.classList.remove('visible'), 2600); }

setMode(mode);
refresh().catch((error) => showToast(`Tidak bisa memuat dashboard: ${error.message}`));
setInterval(() => {
    if (!busy && document.visibilityState === 'visible') refresh().catch(() => {});
}, 15000);
