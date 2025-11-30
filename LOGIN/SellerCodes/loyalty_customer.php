

<!-- Updated Loyalty Customers Button with Coupon Integration -->
<button id="openLoyalModal" class="fa fa-handshake-o" style="font-size: 35px;">
    <span class="tooltiptext">Loyal Customer</span>
</button>


<button id="openPayLaterModal" class="price" title="Pay Later">
    <span class="tooltiptext">Pay Later</span>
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


<!-- Pay Later Modal -->
<div id="payLaterModal" class="modal">
    <div class="modal-content pay-later-modal">
        <span class="close-pay-later">&times;</span>
        <h2>Pay Later Tracking</h2>
        <table id="payLaterTable">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Buyer Name</th>
                    <th>Email</th>
                    <th>Contact No.</th>
                    <th>Order ID</th>
                    <th>Total to Pay (₱)</th>
                    <th>Created at</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<style>
    .fa-handshake-o {
        position: fixed;
        bottom: 30px;
        right: 30px;
        padding: 10px;
        border-radius: 30px;
        background-color: #c58949ff;
        color: black;
        cursor: pointer;
        border: none;
    }

    .price::before {
    content: "₱";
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

        #openPayLaterModal {
        position: fixed;
        bottom: 110px;
        right: 30px;
        font-size: 30px;
        padding: 6px 25px 6px 25px;
        border-radius: 30px;
        background-color: #c58949ff;
        cursor: pointer;
        border: none;
        transition: background-color 0.3s ease;
    }

    #openPayLaterModal:hover {
        background-color: #b8764a;
    }

    #openPayLaterModal .tooltiptext {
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

    #openPayLaterModal:hover .tooltiptext {
        visibility: visible;
    }

    .pay-later-modal {
        width: 85%;
    }

    #payLaterTable {
        width: 100%;
        border-collapse: collapse;
        margin-top: 15px;
    }

    #payLaterTable th,
    #payLaterTable td {
        border: 1px solid #ddd;
        padding: 10px;
        text-align: center;
    }

    #payLaterTable th {
        background-color: #e8f4f8;
        font-weight: bold;
    }

    #payLaterTable tbody tr {
        transition: background-color 0.2s ease;
    }

    #payLaterTable tbody tr:hover {
        background-color: #f0f8ff;
    }

    /* Status styling for overdue items */
    .status-pending {
        background-color: #fffacd;
        color: #856404;
        padding: 4px 8px;
        border-radius: 4px;
        font-weight: 500;
    }

    .status-overdue {
        background-color: #f8d7da;
        color: #721c24;
        padding: 4px 8px;
        border-radius: 4px;
        font-weight: 500;
    }

    .close-pay-later {
        float: right;
        font-size: 24px;
        cursor: pointer;
    }

    @keyframes slideIn {
        from {
            opacity: 0;
            transform: translateY(-10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .modal-content {
        animation: slideIn 0.3s ease;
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
                // Format last purchase date
                const lastPurchase = c.last_purchase_date
                    ? new Date(c.last_purchase_date).toLocaleDateString('en-US', { day: '2-digit', month: 'short', year: 'numeric' })
                    : "-";

                const row = `
                    <tr>
                      <td>${index + 1}</td>
                      <td>${c.buyer_name}</td>
                      <td>${c.buyer_email}</td>
                      <td>${c.total_orders}</td>
                      <td>${c.total_items_bought}</td>
                      <td>₱${parseFloat(c.total_spent).toFixed(2)}</td>
                      <td>${c.loyalty_level || '-'}</td>
                      <td>${lastPurchase}</td>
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

document.getElementById('openPayLaterModal').addEventListener('click', function () {
    const modal = document.getElementById('payLaterModal');
    const tbody = document.querySelector('#payLaterTable tbody');

    tbody.innerHTML = "<tr><td colspan='10'>Loading...</td></tr>";
    modal.style.display = "block";

    fetchPayLaterData();

    function fetchPayLaterData() {
        fetch('get_pay_later.php')
            .then(res => res.json())
            .then(data => {
                tbody.innerHTML = "";

                if (!data.customers || data.customers.length === 0) {
                    tbody.innerHTML = "<tr><td colspan='10'>No pay later records.</td></tr>";
                    return;
                }

                // Map customers by unique email
                const customerMap = {};

                data.customers.forEach(c => {
                    const key = `${c.buyer_email}-${c.checkout_id}`;
                    if (!customerMap[key]) {
                        customerMap[key] = {
                            buyer_name: c.buyer_name,
                            buyer_email: c.buyer_email,
                            buyer_contactnumber: c.buyer_contactnumber,
                            checkout_id: c.checkout_id,
                            total_due: parseFloat(c.total_due) || 0,
                            created_at: c.created_at,
                            due_date: c.due_date ?? "—",
                            status: c.status ?? "unpaid"
                        };
                    } else {
                        customerMap[key].total_due += parseFloat(c.total_due) || 0;
                    }
                });

                let index = 1;

                Object.values(customerMap).forEach(c => {
                    const isPaid = c.status.toLowerCase() === 'paid';

                    // Format dates
                    const createdAt = c.created_at && c.created_at !== "—"
                        ? new Date(c.created_at).toLocaleDateString('en-US', { day: '2-digit', month: 'short', year: 'numeric' })
                        : "—";

                    const dueDate = c.due_date && c.due_date !== "—"
                        ? new Date(c.due_date).toLocaleDateString('en-US', { day: '2-digit', month: 'short', year: 'numeric' })
                        : "—";

                    const row = `
                        <tr>
                            <td>${index++}</td>
                            <td><strong>${c.buyer_name}</strong></td>
                            <td>${c.buyer_email}</td>
                            <td>${c.buyer_contactnumber}</td>
                            <td>${c.checkout_id ?? "—"}</td>
                            <td>₱${c.total_due.toFixed(2)}</td>
                            <td>${createdAt}</td>
                            <td>${dueDate}</td>
                            <td class="${isPaid ? 'status-paid' : 'status-pending'}">${c.status}</td>
                            <td>
                                ${
                                    !isPaid
                                    ? `<button class="btn-action-pay" onclick="markAsPaid('${c.checkout_id}', '${c.buyer_email}')">Mark Paid</button>`
                                    : `<span style="color:green;font-weight:600;">✔ Paid</span>`
                                }
                            </td>
                        </tr>
                    `;
                    tbody.insertAdjacentHTML('beforeend', row);
                });

            })
            .catch(err => {
                tbody.innerHTML = "<tr><td colspan='9'>Error loading data.</td></tr>";
                console.error(err);
            });
    }

    // Function to mark a record as paid
    window.markAsPaid = function(checkoutId, buyerEmail) {
        if (!confirm("Are you sure you want to mark this record as Paid?")) return;

        fetch('update_pay_later_status.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ checkout_id: checkoutId, buyer_email: buyerEmail })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                showNotification('Payment status updated to Paid', 'success');
                // Refresh the table
                fetchPayLaterData();
            } else {
                showNotification(data.message || 'Failed to update status', 'error');
            }
        })
        .catch(err => {
            console.error(err);
            showNotification('Error updating status', 'error');
        });
    };
});


     document.querySelector('.close-pay-later').addEventListener('click', function() {
        document.getElementById('payLaterModal').style.display = "none";
    });

    window.onclick = function(event) {
        const loyalModal = document.getElementById('loyalModal');
        const payLaterModal = document.getElementById('payLaterModal');
        if (event.target === loyalModal) {
            loyalModal.style.display = "none";
        }
        if (event.target === payLaterModal) {
            payLaterModal.style.display = "none";
        }
    };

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
