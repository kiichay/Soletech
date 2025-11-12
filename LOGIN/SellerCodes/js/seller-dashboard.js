// seller-dashboard.js
// expects: initialData global variable (rendered by PHP), Chart.js loaded

(function () {
    // DOM helpers
    const $ = (sel) => document.querySelector(sel);
    const $$ = (sel) => document.querySelectorAll(sel);

    // Elements
    const startMonth = $('#startMonth');
    const startDate = $('#startDate');
    const startYear = $('#startYear');
    const endMonth = $('#endMonth');
    const endDate = $('#endDate');
    const endYear = $('#endYear');

    const applyBtn = $('#applyRangeBtn');
    const presetBtns = $$('.preset-btn');
    const feedback = $('#dashboardFeedback');

    const exportCsvBtn = $('#exportCsvBtn');
    const exportPdfBtn = $('#exportPdfBtn');

    // Initialize date selectors
    function populateDateSelectors() {
        [startDate, endDate].forEach(sel => {
            sel.innerHTML = '';
            for (let d = 1; d <= 31; d++) {
                const opt = document.createElement('option');
                opt.value = String(d).padStart(2, '0');
                opt.textContent = String(d).padStart(2, '0');
                sel.appendChild(opt);
            }
        });

        const currY = new Date().getFullYear();
        [startYear, endYear].forEach(sel => {
            sel.innerHTML = '';
            for (let y = currY - 5; y <= currY + 5; y++) {
                const o = document.createElement('option');
                o.value = String(y);
                o.textContent = String(y);
                sel.appendChild(o);
            }
        });

        // months
        for (let m = 1; m <= 12; m++) {
            const val = String(m).padStart(2, '0');
            const label = new Date(2000, m - 1, 1).toLocaleString('default', { month: 'long' });
            const o1 = document.createElement('option'); o1.value = val; o1.textContent = label;
            const o2 = o1.cloneNode(true);
            startMonth.appendChild(o1);
            endMonth.appendChild(o2);
        }
    }

    function setDefaultRange(startISO, endISO) {
        const s = startISO.split('-'); // yyyy,mm,dd
        const e = endISO.split('-');
        startYear.value = s[0]; startMonth.value = s[1]; startDate.value = s[2];
        endYear.value = e[0]; endMonth.value = e[1]; endDate.value = e[2];
    }

    function getRange() {
        const start = `${startYear.value}-${startMonth.value}-${startDate.value}`;
        const end = `${endYear.value}-${endMonth.value}-${endDate.value}`;
        return { start, end };
    }

    // spinner / error
    function setLoading(on, text = 'Loading...') {
        feedback.innerHTML = on ? `<div class="spinner-inline" aria-hidden="true"></div> <span class="muted ms-2">${text}</span>` : '';
    }
    function setError(msg) {
        feedback.innerHTML = `<div class="alert alert-danger p-2">${msg}</div>`;
    }

    // fetch stats
    async function fetchStats(start, end) {
        setLoading(true);
        try {
            const form = new FormData();
            form.append('ajax_action', 'fetch_stats');
            form.append('start_date', start);
            form.append('end_date', end);
            const res = await fetch(window.location.href, { method: 'POST', body: form });
            if (!res.ok) throw new Error('Network response not ok');
            const json = await res.json();
            if (json.status !== 'ok') throw new Error('Server returned error');
            setLoading(false);
            return json;
        } catch (err) {
            setLoading(false);
            setError('Error fetching stats — try again. (' + err.message + ')');
            throw err;
        }
    }

    // Chart render
    let salesChart = null;
    function renderSalesChart(recent) {
        const labels = (recent || []).map(r => (new Date(r.order_date)).toLocaleDateString());
        const data = (recent || []).map(r => parseFloat(r.item_subtotal));
        const ctx = document.getElementById('sellerSalesChart').getContext('2d');
        if (salesChart) salesChart.destroy();
        salesChart = new Chart(ctx, {
            type: 'line',
            data: { labels: labels.length ? labels : ['No data'], datasets: [{ label: 'Subtotal (₱)', data: data.length ? data : [0], fill: true, borderColor: '#c4a079', backgroundColor: 'rgba(196,160,121,0.12)', pointBackgroundColor: '#8b4513', pointRadius: 3 }] },
            options: { maintainAspectRatio: false, scales: { yAxes: [{ ticks: { beginAtZero: true } }] }, legend: { display: false } }
        });
    }

    // render tables / stats
    function renderOverview(stats, topProduct) {
        $('#stat-total-orders').textContent = (stats.total_orders || 0).toLocaleString();
        $('#stat-total-income').textContent = '₱' + Number(stats.total_income || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        $('#stat-total-quantity').textContent = (stats.total_quantity || 0).toLocaleString();
        $('#stat-avg-order').textContent = '₱' + Number(stats.avg_order_value || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        $('#stat-top-item').textContent = (topProduct && topProduct.product_name) ? topProduct.product_name : (stats.total_orders ? '-' : '-');
    }

    function renderRecentSalesTable(recent) {
        const tbody = $('#recentSalesTable tbody');
        tbody.innerHTML = '';
        if (!recent || !recent.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="muted">No recent sales</td></tr>';
            return;
        }
        recent.forEach(r => {
            const tr = document.createElement('tr');
            tr.innerHTML = `<td>${escapeHtml(r.checkout_id)}</td><td>${escapeHtml(r.product_name)}</td><td>${Number(r.quantity)}</td><td>₱${Number(r.item_subtotal).toFixed(2)}</td><td class="muted">${escapeHtml(r.order_date)}</td>`;
            tbody.appendChild(tr);
        });
    }

    function renderItemSummary(items) {
        const tbody = $('#itemSummaryTable tbody');
        tbody.innerHTML = '';
        if (!items || !items.length) {
            tbody.innerHTML = '<tr><td colspan="5" class="muted">No item sales</td></tr>';
            return;
        }
        items.forEach(it => {
            const tr = document.createElement('tr');
            tr.innerHTML = `<td>${escapeHtml(it.product_name)}</td><td>${Number(it.orders_count)}</td><td>${Number(it.total_quantity_sold)}</td><td>₱${Number(it.avg_price).toFixed(2)}</td><td>₱${Number(it.total_revenue).toFixed(2)}</td>`;
            tbody.appendChild(tr);
        });
    }

    function escapeHtml(s) {
        if (s == null) return '';
        return String(s).replace(/[&<>"']/g, function (m) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]; });
    }

    // Presets
    function applyPreset(preset) {
        const now = new Date();
        let start, end;
        if (preset === 'this_month') {
            start = new Date(now.getFullYear(), now.getMonth(), 1);
            end = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        } else if (preset === 'last_month') {
            const lm = new Date(now.getFullYear(), now.getMonth() - 1, 1);
            start = new Date(lm.getFullYear(), lm.getMonth(), 1);
            end = new Date(lm.getFullYear(), lm.getMonth() + 1, 0); // last day of last month
        } else if (preset === 'last_30') {
            end = new Date(now.getFullYear(), now.getMonth(), now.getDate());
            start = new Date(end.getTime() - (29 * 24 * 60 * 60 * 1000)); // last 30 days inclusive
        }
        // set selectors
        startYear.value = String(start.getFullYear());
        startMonth.value = String(start.getMonth() + 1).padStart(2, '0');
        startDate.value = String(start.getDate()).padStart(2, '0');
        endYear.value = String(end.getFullYear());
        endMonth.value = String(end.getMonth() + 1).padStart(2, '0');
        endDate.value = String(end.getDate()).padStart(2, '0');
    }

    // Export: submit a form to generate_report.php to download CSV/PDF
    function exportReport(format) {
        const { start, end } = getRange();
        // basic validation
        if (new Date(start) > new Date(end)) {
            alert('Start date must be before or equal to End date');
            return;
        }
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'generate_report.php';
        form.target = '_blank';
        const append = (name, value) => { const i = document.createElement('input'); i.type = 'hidden'; i.name = name; i.value = value; form.appendChild(i); };
        append('start_date', start);
        append('end_date', end);
        append('format', format);
        document.body.appendChild(form);
        form.submit();
        form.remove();
    }

    function getRange() {
        return {
            start: `${startYear.value}-${startMonth.value}-${startDate.value}`,
            end: `${endYear.value}-${endMonth.value}-${endDate.value}`
        };
    }

    // init
    function init() {
        populateDateSelectors();
        setDefaultRange(initialData.start, initialData.end);

        // render initial
        renderOverview(Object.assign({}, initialData.stats, { avg_order_value: initialData.stats.total_orders ? (initialData.stats.total_income / initialData.stats.total_orders) : 0 }), (initialData.items && initialData.items[0]) ? initialData.items[0] : null);
        renderRecentSalesTable(initialData.recent);
        renderItemSummary(initialData.items);
        renderSalesChart(initialData.recent);

        // events
        applyBtn.addEventListener('click', async function () {
            const range = getRange();
            try {
                const resp = await fetchStats(range.start, range.end);
                // compute avg
                resp.stats.avg_order_value = resp.stats.total_orders ? (resp.stats.total_income / resp.stats.total_orders) : 0;
                renderOverview(resp.stats, resp.top_product);
                renderRecentSalesTable(resp.recent_sales || resp.recent);
                renderItemSummary(resp.items);
                renderSalesChart(resp.recent_sales || resp.recent);
            } catch (e) { /* error already shown by fetchStats */ }
        });

        presetBtns.forEach(b => b.addEventListener('click', function () { applyPreset(this.dataset.preset); }));

        exportCsvBtn.addEventListener('click', function () { exportReport('csv'); });
        exportPdfBtn.addEventListener('click', function () { exportReport('pdf'); });
    }

    // run
    document.addEventListener('DOMContentLoaded', init);
})();
