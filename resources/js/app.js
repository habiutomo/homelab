import './bootstrap';

let mode = 'server';
let data = { sites: [], events: [] };
const $ = (selector) => document.querySelector(selector);
const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[char]);
const api = async (url, options = {}) => {
    const response = await fetch(url, { ...options, headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, ...(options.headers || {}) } });
    const result = await response.json();
    if (!response.ok) throw new Error(result.message || 'Request gagal');
    return result;
};

async function refresh() {
    data = await api('/api/dashboard');
    render();
}

function renderStats() {
    const sites = data.sites;
    const nodes = sites.flatMap((site) => site.nodes || []);
    const healthySites = sites.filter((site) => site.is_healthy).length;
    const healthyNodes = nodes.filter((node) => node.is_healthy && sites.find((site) => site.id === node.site_id)?.is_healthy).length;
    const requests = data.events.filter((event) => event.status === 'routed').length;
    $('#stats').innerHTML = [
        ['ACTIVE SITES', `${healthySites}<small> / ${sites.length}</small>`, '⌂', `${sites.length - healthySites} site offline`],
        ['HEALTHY NODES', `${healthyNodes}<small> / ${nodes.length}</small>`, '▦', `${nodes.length - healthyNodes} node unavailable`],
        ['ROUTED REQUESTS', `${requests}`, '↗', 'dalam trace terbaru'],
        ['ROUTING MODES', '02', '⇄', 'server level · site level'],
    ].map(([label, value, icon, hint]) => `<article class="stat-card"><div class="stat-top"><span>${label}</span><b>${icon}</b></div><strong>${value}</strong><small class="stat-hint">${hint}</small></article>`).join('');
}

function renderDiagram() {
    if (mode === 'server') {
        const site = data.sites[0];
        const nodes = site?.nodes || [];
        $('#diagram').innerHTML = `<div class="flow-row"><div class="client-box"><span class="flow-icon">◉</span><b>Client</b><small>incoming traffic</small></div><span class="connector">······ <b>→</b></span><div class="lb-box"><span class="flow-icon">⇄</span><b>HAProxy</b><small>load balancer</small></div><span class="connector">······ <b>→</b></span><div class="target-list">${nodes.map((node) => `<div class="target-box ${node.is_healthy && site.is_healthy ? '' : 'is-down'}"><span class="node-cube">▦</span><span><b>${escapeHtml(node.name)}</b><small>${escapeHtml(node.address)}</small></span><i class="health-indicator"></i></div>`).join('') || '<div class="empty">Belum ada node</div>'}</div></div><div class="diagram-caption">Semua node pada <b>${escapeHtml(site?.name || 'site')}</b> berbagi trafik</div>`;
        $('#route-dest').textContent = 'HEALTHY NODES';
    } else {
        $('#diagram').innerHTML = `<div class="global-box"><span>◎</span><b>Global load balancer</b><small>DNS / Anycast</small></div><div class="fan-lines">${data.sites.map((site) => `<span class="fan ${site.is_healthy ? '' : 'is-down'}">╱</span>`).join('')}</div><div class="site-diagram">${data.sites.map((site) => `<div class="site-column ${site.is_healthy ? '' : 'is-down'}"><div class="site-node"><i class="health-indicator"></i><b>${escapeHtml(site.code)}</b><small>${escapeHtml(site.city)}</small></div><div class="down-line"></div><div class="cluster-box"><span>▦</span><b>${(site.nodes || []).filter((node) => node.is_healthy).length} healthy nodes</b><small>local cluster</small></div></div>`).join('')}</div><div class="diagram-caption">Site mati? Trafik dialihkan ke site sehat berikutnya.</div>`;
        $('#route-dest').textContent = 'HEALTHY SITES';
    }
}

function renderSites() {
    $('#site-grid').innerHTML = data.sites.map((site) => `<article class="site-card"><div class="site-card-top"><div class="location-mark">⌖</div><div class="site-ident"><b>${escapeHtml(site.name)}</b><small>${escapeHtml(site.city)} · ${escapeHtml(site.code)}</small></div><label class="switch" title="Toggle kesehatan site"><input type="checkbox" data-type="site" data-id="${site.id}" ${site.is_healthy ? 'checked' : ''}><span></span></label></div><div class="node-list">${(site.nodes || []).map((node) => `<div class="node-row"><span class="tiny-node">▦</span><span><b>${escapeHtml(node.name)}</b><small>${escapeHtml(node.address)}</small></span><label class="switch mini" title="Toggle kesehatan node"><input type="checkbox" data-type="node" data-id="${node.id}" ${node.is_healthy ? 'checked' : ''}><span></span></label></div>`).join('')}</div><div class="site-card-foot"><span><i class="${site.is_healthy ? 'healthy' : 'down'}"></i>${site.is_healthy ? 'Site operational' : 'Site offline'}</span><span>WEIGHT ${site.weight}</span></div></article>`).join('');
}

function renderEvents() {
    $('#events').innerHTML = data.events.length ? data.events.map((event) => `<div class="event-row"><span class="event-mark ${event.status === 'routed' ? 'ok' : 'failed'}">${event.status === 'routed' ? '↗' : '!'}</span><div class="event-main"><b>${event.status === 'routed' ? `${escapeHtml(event.node?.name || 'node')} · ${escapeHtml(event.site?.code || 'site')}` : 'No healthy target'}</b><small>${escapeHtml(event.message)} · ${event.mode === 'server' ? 'server level' : 'site level'}</small></div><time>${new Date(event.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' })}</time></div>`).join('') : '<div class="empty-events">Belum ada request. Jalankan simulasi untuk melihat trace.</div>';
}

function render() { renderStats(); renderDiagram(); renderSites(); renderEvents(); }
function setMode(next) {
    mode = next;
    document.querySelectorAll('.mode-tab').forEach((tab) => tab.classList.toggle('selected', tab.dataset.mode === mode));
    $('#scenario-kicker').textContent = mode === 'server' ? 'SINGLE SITE · ACTIVE-ACTIVE' : 'MULTI SITE · FAILOVER';
    $('#scenario-title').textContent = mode === 'server' ? 'Sebar request ke beberapa node' : 'Alihkan request antar data center';
    $('#scenario-text').textContent = mode === 'server' ? 'Load balancer membagi request ke node yang sehat dalam site yang sama. Jika satu node mati, node lain tetap melayani trafik.' : 'Global load balancer memilih site sehat. Jika satu data center tidak tersedia, request dialihkan ke site lain yang memiliki node aktif.';
    renderDiagram();
}

document.querySelectorAll('.mode-tab').forEach((tab) => tab.addEventListener('click', () => setMode(tab.dataset.mode)));
async function simulate(count) {
    const button = $('#run-one'); button.disabled = true;
    try { await api('/api/simulate', { method: 'POST', body: JSON.stringify({ mode, count }) }); await refresh(); }
    catch (error) { showToast(error.message); }
    finally { button.disabled = false; }
}
$('#run-one').addEventListener('click', () => simulate(1));
$('#run-batch').addEventListener('click', () => simulate(10));
document.addEventListener('keydown', (event) => { if (event.key === 'Enter' && !['INPUT', 'BUTTON'].includes(document.activeElement.tagName)) simulate(1); });
$('#site-grid').addEventListener('change', async (event) => {
    const input = event.target.closest('input[data-type]'); if (!input) return;
    input.disabled = true;
    try { await api(`/api/targets/${input.dataset.type}/${input.dataset.id}/health`, { method: 'PATCH', body: JSON.stringify({ is_healthy: input.checked }) }); await refresh(); }
    catch (error) { input.checked = !input.checked; showToast(error.message); }
});
let toastTimer;
function showToast(message) { const toast = $('#toast'); toast.textContent = message; toast.classList.add('visible'); clearTimeout(toastTimer); toastTimer = setTimeout(() => toast.classList.remove('visible'), 2600); }
refresh().catch((error) => showToast(`Tidak bisa memuat dashboard: ${error.message}`));
