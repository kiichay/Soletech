

<!-- Updated Loyalty Customers Button with Coupon Integration -->
<button id="openLoyalModal" class="fa fa-handshake-o">
    <span class="tooltiptext">Loyal Customer</span>
</button>

<!-- Loyalty Customers Modal -->
<div id="loyalModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h2>Loyal Customers</h2>
        
        <!-- Add button to open coupon modal -->
        <button id="openCouponMgmt" class="btn-action" style="margin-bottom: 15px; padding: 10px 15px; background: #c58949ff; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: 500;">
            <i class="fa fa-gift"></i> Manage Coupons
        </button>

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
                    <th>Actions</th>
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
        max-height: 85vh;
        border-radius: 10px;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        animation: fadeIn 0.3s ease;
        overflow-y: auto;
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
        font-size: 13px;
    }

    #loyalTable th {
        background-color: #f4f4f4;
        font-weight: 600;
    }

    .btn-coupon {
        padding: 5px 10px;
        background: #c58949ff;
        color: white;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        font-size: 12px;
        font-weight: 500;
    }

    .btn-coupon:hover {
        background: #b8764a;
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
        tbody.innerHTML = "<tr><td colspan='10'>Loading...</td></tr>";
        modal.style.display = "block";

        fetch('get_loyalty_customers.php')
            .then(res => res.json())
            .then(data => {
                tbody.innerHTML = "";
                if (data.customers.length === 0) {
                    tbody.innerHTML = "<tr><td colspan='10'>No loyal customers yet.</td></tr>";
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
              <td><button class="btn-coupon" onclick="assignQuickCoupon(${c.buyer_id})">Give Coupon</button></td>
            </tr>`;
                    tbody.insertAdjacentHTML('beforeend', row);
                });
            })
            .catch(err => {
                tbody.innerHTML = "<tr><td colspan='10'>Error loading data.</td></tr>";
                console.error(err);
            });
    });

    function assignQuickCoupon(buyerId) {
        // Store the buyer ID and open coupon modal
        window.selectedBuyerId = buyerId;
        document.getElementById('couponModal').style.display = 'block';
        document.getElementById('assignBuyerId').value = buyerId;
        switchTab('assign-coupon');
    }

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

    document.getElementById('openCouponMgmt').addEventListener('click', function() {
        document.getElementById('couponModal').style.display = 'block';
    });
</script>
