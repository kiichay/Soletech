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

    // Get user plan from window object (set by PHP)
    const userPlan = window.userPlan || 'Free';
    const userStatus = window.userStatus || 'inactive';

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

    function setWarning(msg) {
        feedback.innerHTML = `<div class="alert alert-warning p-2">${msg}</div>`;
    }

    // === Check if user can export ===
    function canExport() {
        return userPlan !== 'Free' && userStatus === 'active';
    }

    // ✅ NEW: Show upgrade alert modal
    function showUpgradeAlert() {
        const alertHtml = `
            <div class="upgrade-alert-overlay" id="upgradeAlertOverlay" style="
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.6);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 9999;
            ">
                <div class="upgrade-alert-modal" style="
                    background: white;
                    border-radius: 12px;
                    padding: 30px;
                    max-width: 500px;
                    width: 90%;
                    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
                    text-align: center;
                ">
                    <div style="font-size: 60px; margin-bottom: 15px;">🔒</div>
                    <h2 style="color: #333; margin-bottom: 15px; font-size: 24px;">Premium Feature</h2>
                    <p style="color: #666; margin-bottom: 25px; font-size: 16px; line-height: 1.6;">
                        Export reports to CSV and PDF is only available for <strong>Premium users</strong>.<br>
                        Upgrade your plan to unlock this feature and access advanced analytics!
                    </p>
                    <div style="display: flex; gap: 10px; justify-content: center; margin-top: 20px;">
                        <button onclick="openSubscriptionModal()" style="
                            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                            color: white;
                            border: none;
                            padding: 12px 30px;
                            border-radius: 8px;
                            font-size: 16px;
                            font-weight: 600;
                            cursor: pointer;
                            transition: transform 0.2s;
                        " onmouseover="this.style.transform='scale(1.05)'" onmouseout="this.style.transform='scale(1)'">
                            ⭐ Upgrade Now
                        </button>
                        <button onclick="document.getElementById('upgradeAlertOverlay').remove()" style="
                            background: #f0f0f0;
                            color: #333;
                            border: none;
                            padding: 12px 30px;
                            border-radius: 8px;
                            font-size: 16px;
                            font-weight: 600;
                            cursor: pointer;
                            transition: background 0.2s;
                        " onmouseover="this.style.background='#e0e0e0'" onmouseout="this.style.background='#f0f0f0'">
                            Maybe Later
                        </button>
                    </div>
                </div>
            </div>
        `;

        // Remove existing alert if any
        const existing = document.getElementById('upgradeAlertOverlay');
        if (existing) existing.remove();

        // Add new alert
        document.body.insertAdjacentHTML('beforeend', alertHtml);

        // Close on overlay click
        document.getElementById('upgradeAlertOverlay').addEventListener('click', (e) => {
            if (e.target.id === 'upgradeAlertOverlay') {
                e.target.remove();
            }
        });

        // Close on Escape key
        const escHandler = (e) => {
            if (e.key === 'Escape') {
                const overlay = document.getElementById('upgradeAlertOverlay');
                if (overlay) overlay.remove();
                document.removeEventListener('keydown', escHandler);
            }
        };
        document.addEventListener('keydown', escHandler);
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

            if (json.status === 'blocked') {
                setWarning(json.message);
                return null;
            }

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

    // ✅ REFACTORED: Export with alert instead of disabled buttons
    function exportReport(format) {
        // Check if user can export - show alert if not
        if (!canExport()) {
            showUpgradeAlert();
            return;
        }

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

    // ✅ REFACTORED: Add visual indicator to export buttons for Free users
    function updateExportButtons() {
        if (!canExport()) {
            // Add premium badge to buttons
            exportCsvBtn.innerHTML = '📥 Export CSV <span style="background: #ffd700; color: #333; font-size: 10px; padding: 2px 6px; border-radius: 10px; margin-left: 5px;">PRO</span>';
            exportPdfBtn.innerHTML = '📄 Export PDF <span style="background: #ffd700; color: #333; font-size: 10px; padding: 2px 6px; border-radius: 10px; margin-left: 5px;">PRO</span>';

            exportCsvBtn.title = 'Upgrade to Premium to export reports';
            exportPdfBtn.title = 'Upgrade to Premium to export reports';

            // Optional: Add subtle styling to indicate premium feature
            exportCsvBtn.style.position = 'relative';
            exportPdfBtn.style.position = 'relative';
        }
    }

    // === INIT ===
    function init() {
        setDefaultRange(initialData.start, initialData.end);

        renderOverview(initialData.stats, initialData.top_product);
        renderRecentSalesTable(initialData.recent);
        renderItemSummary(initialData.items);
        renderSalesChart(initialData.recent);

        // Update export buttons based on plan
        updateExportButtons();

        applyBtn.addEventListener('click', async () => {
            const { start, end } = getRange();
            const resp = await fetchStats(start, end);

            if (!resp) return; // Blocked by plan restriction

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

        // ✅ Export buttons now show alert for Free users
        exportCsvBtn.addEventListener('click', () => exportReport('csv'));
        exportPdfBtn.addEventListener('click', () => exportReport('pdf'));

        // ✅ AUTO-FETCH stats when page loads
        autoFetchStats();
    }

    // ✅ NEW: Auto-fetch stats on page load
    async function autoFetchStats() {
        const { start, end } = getRange();
        const resp = await fetchStats(start, end);

        if (!resp) return; // Error or blocked

        resp.stats.avg_order_value =
            resp.stats.total_orders
                ? resp.stats.total_income / resp.stats.total_orders
                : 0;

        renderOverview(resp.stats, resp.top_product);
        renderRecentSalesTable(resp.recent_sales);
        renderItemSummary(resp.items);
        renderSalesChart(resp.recent_sales);
    }

    document.addEventListener('DOMContentLoaded', init);
})();