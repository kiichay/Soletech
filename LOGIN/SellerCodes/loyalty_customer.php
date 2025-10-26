<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">

<!-- Loyalty Customers Button -->
<button id="openLoyalModal" class="fa fa-handshake-o">
    <span class="tooltiptext">Loyal Customer</span>
</button>

<!-- Loyalty Customers Modal -->
<div id="loyalModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h2>Loyal Customers</h2>
        <table id="loyalTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Buyer Name</th>
                    <th>Email</th>
                    <th>Total Orders</th>
                    <th>Items Bought</th>
                    <th>Total Spent (₱)</th>
                    <th>Loyalty Level</th>
                    <th>Last Purchase</th>
                    <th>Points</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<style>
    .fa-handshake-o {
        position: fixed;
        bottom: 100px;
        right: 30px;
        font-size: 35px;
        padding: 10px;
        border-radius: 30px;
        background-color: #c58949ff;
        color: black;
        cursor: pointer;
        border: none;
    }

    .fa-handshake-o:hover {
        background-color: #ebcf9bff;
    }

    .tooltiptext {
        visibility: hidden;
        width: max-content;
        background-color: #000;
        color: #fff;
        text-align: center;
        padding: 4px 8px;
        border-radius: 5px;
        position: absolute;
        bottom: 110%;
        right: 0;
        white-space: nowrap;
        z-index: 1;
        font-size: 14px;
    }

    /* ✅ Show the tooltip when button is hovered */
    .fa-handshake-o:hover .tooltiptext {
        visibility: visible;
    }

    .modal {
        display: none;
        position: fixed;
        z-index: 100;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
    }

    .modal-content {
        background: #fff;
        margin: 5% auto;
        padding: 20px;
        width: 80%;
        border-radius: 10px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        animation: fadeIn 0.3s ease;
    }

    .close {
        float: right;
        font-size: 24px;
        cursor: pointer;
    }

    #loyalTable {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
    }

    #loyalTable th,
    #loyalTable td {
        border: 1px solid #ccc;
        padding: 8px;
        text-align: center;
    }

    #loyalTable th {
        background-color: #f4f4f4;
    }

    @keyframes fadeIn {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }
</style>

<script>
    document.getElementById('openLoyalModal').addEventListener('click', function() {
        const modal = document.getElementById('loyalModal');
        const tbody = document.querySelector('#loyalTable tbody');
        tbody.innerHTML = "<tr><td colspan='8'>Loading...</td></tr>";
        modal.style.display = "block";

        fetch('get_loyalty_customers.php')
            .then(res => res.json())
            .then(data => {
                tbody.innerHTML = "";
                if (data.customers.length === 0) {
                    tbody.innerHTML = "<tr><td colspan='8'>No loyal customers yet.</td></tr>";
                    return;
                }

                data.customers.forEach((c, index) => {
                    const row = `
          <tr>
            <td>${index + 1}</td>
            <td>${c.buyer_name}</td>
            <td>${c.buyer_email}</td>
            <td>${c.total_orders}</td>
            <td>${c.total_items_bought}</td>
            <td>₱${parseFloat(c.total_spent).toFixed(2)}</td>
            <td>${c.loyalty_level || '-'}</td>
            <td>${c.last_purchase_date || '-'}</td>
            <td>${c.points || 0}</td>
          </tr>`;
                    tbody.insertAdjacentHTML('beforeend', row);
                });
            })
            .catch(err => {
                tbody.innerHTML = "<tr><td colspan='8'>Error loading data.</td></tr>";
                console.error(err);
            });
    });

    // Close modal
    document.querySelector('.close').addEventListener('click', function() {
        document.getElementById('loyalModal').style.display = "none";
    });

    // Close when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('loyalModal');
        if (event.target === modal) {
            modal.style.display = "none";
        }
    };
</script>