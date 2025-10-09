let myChart = null;
let myBarChart = null;

function filterByMonth(value) {
    if (!value) return;

    // ========== 1. Fetch Sales Data ==========
    fetch("getSalesData.php?month=" + encodeURIComponent(value))
        .then(response => response.json())
        .then(data => {
            const tableContainer = document.getElementById("salesTable");
            const chartWrapper = document.getElementById("chartWrapper");

            if (tableContainer) tableContainer.style.display = "none";
            if (chartWrapper) chartWrapper.style.display = "none";

            // ✅ Update Table
            if (tableContainer) {
                if (data.tableData && data.tableData.length > 0) {
                    let tableRows = "<tr><th>No.</th><th>Name</th><th>Category</th><th>Price</th><th>No. of Sold items</th></tr>";
                    data.tableData.forEach(row => {
                        tableRows += `<tr>
                            <td>${row.rowNum}</td>
                            <td>${row.ORDER_NAME}</td>
                            <td>${row.ORDER_CATEGORY}</td>
                            <td>${row.PRICE_ITEM}</td>
                            <td style='color: red;'>${row.SOLD_ITEMS}</td>
                        </tr>`;
                    });

                    tableContainer.innerHTML = tableRows;
                    tableContainer.style.display = "block";
                } else {
                    tableContainer.innerHTML = "<p style='padding:10px; color:#555; font-size: 15px;'>No data found.</p>";
                    tableContainer.style.display = "block";
                }
            }

            // ✅ Update Pie Chart (Chart.js v2.9.4 syntax)
            if (myChart) {
                myChart.destroy();
                myChart = null;
            }

            if (data.chartLabels && data.chartLabels.length > 0 && chartWrapper) {
                chartWrapper.style.display = "block";
                const ctx = document.getElementById("myChart").getContext("2d");
                myChart = new Chart(ctx, {
                    type: "pie",
                    data: {
                        labels: data.chartLabels,
                        datasets: [{
                            backgroundColor: ["#b91d47", "#00aba9", "#2b5797", "#e8c3b9", "#1e7145"],
                            data: data.chartValues
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        title: {
                            display: true,
                            text: "TOP 5 BEST SELLING ITEMS"
                        },
                        // If using datalabels plugin v2.x, you can configure here
                        plugins: {
                            datalabels: {
                                color: '#fff',
                                font: {
                                    weight: 'bold',
                                    size: 16
                                }
                            }
                        }
                    }
                });
            } else if (chartWrapper) {
                chartWrapper.style.display = "none";
            }
        })
        .catch(err => {
            console.error("Error fetching sales data:", err);
        });

    // ========== 2. Fetch Income Data ==========
    fetch("getIncomedata.php?month=" + encodeURIComponent(value))
        .then(response => response.json())
        .then(data => {
            var Month = data.months || [];
            var Income = data.income || [];
            var pesoSign = "₱ ";

            // ✅ Completed orders = last 6 months sold items
            if (document.getElementById('completed-orders'))
                document.getElementById('completed-orders').innerText = data.sold_item ?? '-';

            // ✅ Display last month and current month income
            if (document.getElementById('last-income'))
                document.getElementById('last-income').innerText = (data.last_income != 0)
                    ? pesoSign + data.last_income : data.last_income;

            if (document.getElementById('current-income'))
                document.getElementById('current-income').innerText = (data.current_income != 0)
                    ? pesoSign + data.current_income : data.current_income;

            // ✅ Update Bar Chart (Chart.js v2.9.4 syntax)
            if (myBarChart) {
                myBarChart.destroy();
                myBarChart = null;
            }

            const ctxBar = document.getElementById("myBar").getContext("2d");
            myBarChart = new Chart(ctxBar, {
                type: "bar",
                data: {
                    labels: Month,
                    datasets: [{
                        backgroundColor: "#9E7243",
                        data: Income
                        // 'borderRadius' and 'borderSkipped' are Chart.js v3/v4 only
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    legend: { display: false },
                    title: {
                        display: true,
                        text: "Monthly Income"
                    },
                    // Datalabels config (if you load the plugin)
                    plugins: {
                        datalabels: {
                            color: '#fff',
                            anchor: 'end',
                            align: 'top',
                            font: {
                                weight: 'bold',
                                size: 14
                            }
                        }
                    }
                }
            });
        })
        .catch(err => {
            console.error("Error fetching income data:", err);
        });

    // ========== 3. Inventory Data ==========
    fetch("get_inventory_data.php?month=" + encodeURIComponent(value))
        .then(res => {
            if (!res.ok) throw new Error("Network response was not ok");
            return res.json();
        })
        .then(data => {
            if (data.error) {
                alert(data.error);
                return;
            }
            const inv = data.inventory_stats || {};
            const stock_in = data.stock_in || {};
            const out_del = data.out_delivery || {};
            const out_pick = data.out_pickup || {};

            document.getElementById('total-items').textContent = Number(inv.total_items ?? 0).toLocaleString();
            document.getElementById('in-stock').textContent = Number(inv.in_stock ?? 0).toLocaleString();
            document.getElementById('low-stock').textContent = Number(inv.low_stock ?? 0).toLocaleString();
            document.getElementById('out-of-stock').textContent = Number(inv.out_of_stock ?? 0).toLocaleString();

            document.getElementById('production-in').textContent = '+' + Number(stock_in.item_quantity ?? 0).toLocaleString();
            document.getElementById('consumption-out').textContent = '-' + Number(out_del.out_delivery ?? 0).toLocaleString();
            document.getElementById('transfers-out').textContent = '-' + Number(out_pick.out_pickup ?? 0).toLocaleString();

            const pesoFormat = (value) =>
                '₱' + Number(value ?? 0).toLocaleString(undefined, { minimumFractionDigits: 2 });

            document.getElementById('total-value').textContent = pesoFormat(inv.total_value);
            document.getElementById('low-stock-value').textContent = pesoFormat(inv.low_stock_value);
            document.getElementById('dead-stock-value').textContent = pesoFormat(inv.total_value * 0.05);
        })
        .catch(err => {
            console.error('Fetch error:', err);
            alert('Server error: please check your console or network tab.');
        });
}