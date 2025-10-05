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

            // ✅ Update Pie Chart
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
                        plugins: {
                            title: {
                                display: true,
                                text: "TOP 5 SELLING ITEMS"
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

            // ✅ Update Bar Chart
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
                        data: Income,
                        borderRadius: 10,
                        borderSkipped: false
                    }]
                },
                options: {
                    plugins: {
                        legend: { display: false },
                        title: {
                            display: true,
                            text: "Monthly Income"
                        }
                    }
                }
            });
        })
        .catch(err => {
            console.error("Error fetching income data:", err);
        });
}