(function () {
    const $ = (s) => document.querySelector(s);
    const $$ = (s) => document.querySelectorAll(s);

    // NEW date inputs
    const startDateInput = $('#startDateInput');
    const endDateInput = $('#endDateInput');

    const applyBtn = $('#applyRangeBtn');
    const presetBtns = $$('.preset-btn');
    const feedback = $('#dashboardFeedback');

    const exportCsvBtn = $('#exportCsvBtn');
    const exportPdfBtn = $('#exportPdfBtn');

    // === Set date input defaults ===
    function setDefaultRange(startISO, endISO) {
        startDateInput.value = startISO;
        endDateInput.value = endISO;
    }

    function getRange() {
        return {
            start: startDateInput.value,
            end: endDateInput.value
        };
    }

    // === Feedback ===
    function setLoading(on, text = 'Loading...') {
        feedback.innerHTML = on
            ? `<div class="spinner-inline"></div> <span class="muted ms-2">${text}</span>`
            : '';
    }

    function setError(msg) {
        feedback.innerHTML = `<div class="alert alert-danger p-2">${msg}</div>`;
    }

    // === Fetch stats ===
    async function fetchStats(start, end) {
        setLoading(true);
        try {
            const form = new FormData();
            form.append('ajax_action', 'fetch_stats');
            form.append('start_date', start);
            form.append('end_date', end);

            const res = await fetch('home.php', { method: 'POST', body: form });
            if (!res.ok) throw new Error("Network error");

            const json = await res.json();
            setLoading(false);

            if (json.status !== 'ok') throw new Error(json.message || "Server error");

            return json;

        } catch (err) {
            setLoading(false);
            setError("Error fetching stats — " + err.message);
            throw err;
        }
    }

    // === Chart ===
    let salesChart = null;
    function renderSalesChart(recent) {
        const labels = recent.map(r => new Date(r.order_date).toLocaleDateString());
        const data = recent.map(r => parseFloat(r.item_subtotal));

        const ctx = document.getElementById('sellerSalesChart').getContext('2d');

        if (salesChart) salesChart.destroy();

        salesChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels.length ? labels : ['No data'],
                datasets: [{
                    label: 'Subtotal (₱)',
                    data: data.length ? data : [0],
                    fill: true,
                    borderColor: '#c4a079',
                    backgroundColor: 'rgba(196,160,121,0.12)',
                    pointBackgroundColor: '#8b4513',
                    pointRadius: 3
                }]
            },
            options: { maintainAspectRatio: false }
        });
    }

    // === Tables & Stats ===
    function renderOverview(stats, topProduct) {
        $('#stat-total-orders').textContent = stats.total_orders;
        $('#stat-total-income').textContent =
            '₱' + Number(stats.total_income).toFixed(2);
        $('#stat-total-quantity').textContent = stats.total_quantity;
        $('#stat-avg-order').textContent =
            '₱' + Number(stats.avg_order_value).toFixed(2);

        $('#stat-top-item').textContent =
            topProduct ? topProduct.product_name : '-';
    }

    function renderRecentSalesTable(recent) {
        const tbody = $('#recentSalesTable tbody');
        tbody.innerHTML = '';

        if (!recent || !recent.length) {
            tbody.innerHTML = `<tr><td colspan="5" class="muted">No recent sales</td></tr>`;
            return;
        }

        recent.forEach(r => {
            tbody.innerHTML += `
                <tr>
                    <td>${r.checkout_id}</td>
                    <td>${r.product_name}</td>
                    <td>${r.quantity}</td>
                    <td>₱${Number(r.item_subtotal).toFixed(2)}</td>
                    <td class="muted">${r.order_date}</td>
                </tr>`;
        });
    }

    function renderItemSummary(items) {
        const tbody = $('#itemSummaryTable tbody');
        tbody.innerHTML = '';

        if (!items || !items.length) {
            tbody.innerHTML = `<tr><td colspan="5" class="muted">No item sales</td></tr>`;
            return;
        }

        items.forEach(it => {
            tbody.innerHTML += `
                <tr>
                    <td>${it.product_name}</td>
                    <td>${it.orders_count}</td>
                    <td>${it.total_quantity_sold}</td>
                    <td>₱${Number(it.avg_price).toFixed(2)}</td>
                    <td>₱${Number(it.total_revenue).toFixed(2)}</td>
                </tr>`;
        });
    }

    // === Presets ===
    function applyPreset(type) {
        let start, end;
        const now = new Date();

        if (type === "this_month") {
            start = new Date(now.getFullYear(), now.getMonth(), 1);
            end = now;
        }
        if (type === "last_month") {
            const prev = new Date(now.getFullYear(), now.getMonth() - 1, 1);
            start = prev;
            end = new Date(prev.getFullYear(), prev.getMonth() + 1, 0);
        }
        if (type === "last_30") {
            end = now;
            start = new Date(now.getTime() - 29 * 86400000);
        }

        startDateInput.value = start.toISOString().slice(0, 10);
        endDateInput.value = end.toISOString().slice(0, 10);
    }

    // === Export CSV/PDF ===
    function exportReport(format) {
        const { start, end } = getRange();

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'generate_report.php';
        form.target = '_blank';

        const add = (n, v) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = n;
            input.value = v;
            form.appendChild(input);
        };

        add('start_date', start);
        add('end_date', end);
        add('format', format);

        document.body.appendChild(form);
        form.submit();
        form.remove();
    }

    // === INIT ===
    function init() {
        setDefaultRange(initialData.start, initialData.end);

        renderOverview(initialData.stats, initialData.top_product);
        renderRecentSalesTable(initialData.recent);
        renderItemSummary(initialData.items);
        renderSalesChart(initialData.recent);

        applyBtn.addEventListener('click', async () => {
            const { start, end } = getRange();
            const resp = await fetchStats(start, end);
            resp.stats.avg_order_value =
                resp.stats.total_orders
                    ? resp.stats.total_income / resp.stats.total_orders
                    : 0;

            renderOverview(resp.stats, resp.top_product);
            renderRecentSalesTable(resp.recent_sales);
            renderItemSummary(resp.items);
            renderSalesChart(resp.recent_sales);
        });

        presetBtns.forEach(btn =>
            btn.addEventListener('click', () => applyPreset(btn.dataset.preset))
        );

        exportCsvBtn.addEventListener('click', () => exportReport('csv'));
        exportPdfBtn.addEventListener('click', () => exportReport('pdf'));
    }

    document.addEventListener('DOMContentLoaded', init);
})();
