
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coupon Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 100;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            animation: fadeIn 0.3s ease;
        }

        .modal-content {
            background: #fff;
            margin: 3% auto;
            padding: 25px;
            width: 85%;
            max-height: 90vh;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
            padding-bottom: 15px;
        }

        .modal-header h2 {
            margin: 0;
            color: #333;
        }

        .closes {
            font-size: 28px;
            font-weight: bold;
            color: #999;
            cursor: pointer;
        }

        .closes:hover {
            color: #333;
        }

        .tab-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
            border-bottom: 2px solid #ddd;
        }

        .tab-btn {
            padding: 10px 20px;
            background: #f5f5f5;
            border: none;
            cursor: pointer;
            border-radius: 5px 5px 0 0;
            font-size: 14px;
            font-weight: 500;
        }

        .tab-btn.active {
            background: #c58949ff;
            color: white;
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        .form-group {
            margin-bottom: 15px;
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 5px;
            font-weight: 500;
            color: #333;
        }

        .form-group input,
        .form-group select {
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
        }

        .btn-primary {
            background: #c58949ff;
            color: white;
        }

        .btn-primary:hover {
            background: #b8764a;
        }

        .btn-secondary {
            background: #f5f5f5;
            color: #333;
            border: 1px solid #ddd;
        }

        .btn-secondary:hover {
            background: #e8e8e8;
        }

        .btn-danger {
            background: #ff6b6b;
            color: white;
        }

        .btn-danger:hover {
            background: #ff5252;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th,
        td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
            font-size: 14px;
        }

        th {
            background-color: #f9f9f9;
            font-weight: 600;
            color: #333;
        }

        tr:hover {
            background-color: #f5f5f5;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 500;
        }

        .badge-shipping {
            background: #e3f2fd;
            color: #1976d2;
        }

        .badge-paylater {
            background: #f3e5f5;
            color: #7b1fa2;
        }

        .badge-item {
            background: #e8f5e9;
            color: #388e3c;
        }

        .badge-unused {
            background: #fff3e0;
            color: #e65100;
        }

        .badge-used {
            background: #e0f2f1;
            color: #00695c;
        }

        .message {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .message.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .message.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .message.loading {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }

        .empty-state {
            text-align: center;
            padding: 30px;
            color: #999;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            .modal-content {
                width: 95%;
                padding: 15px;
            }

            table {
                font-size: 12px;
            }

            th,
            td {
                padding: 8px;
            }
        }
    </style>
</head>
<body>
    <!-- Coupon Management Modal -->
    <div id="couponModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Coupon Management</h2>
                <span class="closes">&times;</span>
            </div>

            <div class="tab-buttons">
                <button class="tab-btn active" data-tab="create-coupon">
                    <i class="fa fa-plus"></i> Create Coupon
                </button>
                <button class="tab-btn" data-tab="assign-coupon">
                    <i class="fa fa-share"></i> Assign to Customer
                </button>
                <button class="tab-btn" data-tab="manage-coupons">
                    <i class="fa fa-list"></i> Manage Coupons
                </button>
                <button class="tab-btn" data-tab="customer-coupons">
                    <i class="fa fa-ticket"></i> Customer Coupons
                </button>
            </div>

            <!-- Create Coupon Tab -->
            <div id="create-coupon" class="tab-content active">
                <h3>Create New Coupon</h3>
                <form id="createCouponForm">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="couponType">Coupon Type *</label>
                            <select id="couponType" required>
                                <option value="">Select Type</option>
                                <!-- <option value="shipping_discount">Shipping Discount</option> -->
                                <option value="pay_later">Pay Later</option>
                                <option value="item_discount">Item Discount</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="discountValue">Discount Value *</label>
                            <input type="number" id="discountValue" step="0.01" min="0" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="discountUnit">Unit *</label>
                            <select id="discountUnit" required>
                                <option value="fixed">Fixed Amount (₱)</option>
                                <option value="percentage">Percentage (%)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="maxUses">Max Uses</label>
                            <input type="number" id="maxUses" min="1" value="1">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="expiryDate">Expiry Date</label>
                        <input type="date" id="expiryDate">
                    </div>

                    <div id="createMessage"></div>

                    <div class="button-group">
                        <button type="submit" class="btn btn-primary">Create Coupon</button>
                        <button type="reset" class="btn btn-secondary">Clear</button>
                    </div>
                </form>
            </div>

            <!-- Assign Coupon Tab -->
            <div id="assign-coupon" class="tab-content">
                <h3>Assign Coupon to Customer</h3>
                <div class="form-group">
                    <label for="assignCouponId">Select Coupon *</label>
                    <select id="assignCouponId" required>
                        <option value="">Loading coupons...</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="assignBuyerId">Select Customer *</label>
                    <select id="assignBuyerId" required>
                        <option value="">Select a customer...</option>
                    </select>
                </div>

                <div id="assignMessage"></div>

                <div class="button-group">
                    <button class="btn btn-primary" onclick="assignCoupon()">Assign Coupon</button>
                    <button class="btn btn-secondary" onclick="clearAssignForm()">Clear</button>
                </div>
            </div>

            <!-- Manage Coupons Tab -->
            <div id="manage-coupons" class="tab-content">
                <h3>All Coupons</h3>
                <div id="manageCouponsMessage"></div>
                <table id="manageCouponsTable" style="display: none;">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Coupon Code</th>
                            <th>Type</th>
                            <th>Discount</th>
                            <th>Max Uses</th>
                            <th>Used</th>
                            <th>Expiry Date</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <!-- Customer Coupons Tab -->
            <div id="customer-coupons" class="tab-content">
                <h3>Customer Coupons</h3>
                <div class="form-group">
                    <label for="filterCustomer">Select Customer</label>
                    <select id="filterCustomer">
                        <option value="">Select a customer...</option>
                    </select>
                </div>
                <button class="btn btn-primary" onclick="loadCustomerCoupons()" style="margin-bottom: 15px;">Load Coupons</button>

                <div id="customerCouponsMessage"></div>
                <table id="customerCouponsTable" style="display: none;">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Coupon Code</th>
                            <th>Type</th>
                            <th>Discount</th>
                            <th>Status</th>
                            <th>Assigned Date</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        let loyalCustomers = [];
        let selectedBuyerId = null;

        // Initialize modal
        function initCouponModal() {
            const modal = document.getElementById('couponModal');
            const closeBtn = document.querySelector('.closes');

            // Tab switching
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    const tabName = this.dataset.tab;
                    switchTab(tabName);
                });
            });

            // Close modal
            closeBtn.addEventListener('click', () => {
                modal.style.display = 'none';
            });

            window.onclick = (event) => {
                if (event.target === modal) {
                    modal.style.display = 'none';
                }
            };

            // Form submission
            document.getElementById('createCouponForm').addEventListener('submit', createCoupon);

            // Load initial data
            loadCoupons();
            loadLoyalCustomers();
        }

        function switchTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });

            document.getElementById(tabName).classList.add('active');
            document.querySelector(`[data-tab="${tabName}"]`).classList.add('active');
        }

        function showMessage(elementId, message, type) {
            const msgEl = document.getElementById(elementId);
            msgEl.innerHTML = `<div class="message ${type}">${message}</div>`;
            setTimeout(() => {
                msgEl.innerHTML = '';
            }, 5000);
        }

        async function createCoupon(e) {
            e.preventDefault();
            const msgEl = document.getElementById('createMessage');

            // Get form values
            let coupon_type = document.getElementById('couponType').value;
            let discount_value = document.getElementById('discountValue').value;
            let discount_unit = document.getElementById('discountUnit').value;
            let max_uses = document.getElementById('maxUses').value;
            let expiry_date = document.getElementById('expiryDate').value || null;

            // Force pay_later to use FIXED amount (₱)
            if (coupon_type === 'pay_later') {
                discount_unit = 'fixed';
            }

            const formData = {
                coupon_type: coupon_type,
                discount_value: discount_value,
                discount_unit: discount_unit,
                max_uses: max_uses,
                expiry_date: expiry_date
            };

            try {
                msgEl.innerHTML = '<div class="message loading">Creating coupon...</div>';

                const response = await fetch('coupon/create-coupon.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify(formData)
                });

                const result = await response.json();

                if (response.ok) {
                    showMessage('createMessage', `Coupon created successfully! Code: ${result.coupon_code}`, 'success');
                    document.getElementById('createCouponForm').reset();
                    loadCoupons();
                } else {
                    showMessage('createMessage', result.error || 'Failed to create coupon', 'error');
                }
            } catch (err) {
                showMessage('createMessage', 'Error: ' + err.message, 'error');
            }
        }

        async function loadCoupons() {
            try {
                const response = await fetch('coupon/get-coupons.php');
                const data = await response.json();

                const select = document.getElementById('assignCouponId');
                select.innerHTML = '<option value="">Select a coupon...</option>';

                data.coupons.forEach(coupon => {
                    const option = document.createElement('option');
                    option.value = coupon.coupon_id;
                    option.textContent = `${coupon.coupon_code} - ${coupon.discount_value}${coupon.discount_unit === 'percentage' ? '%' : '₱'} off`;
                    select.appendChild(option);
                });

                const tbody = document.querySelector('#manageCouponsTable tbody');
                tbody.innerHTML = '';

                if (!data.coupons || data.coupons.length === 0) {
                    document.getElementById('assignCouponId').innerHTML = '<option value="">No coupons available</option>';
                    document.getElementById('manageCouponsTable').style.display = 'none';
                    document.getElementById('manageCouponsMessage').innerHTML = '<div class="empty-state">No coupons found</div>';
                    return;
                }

                document.getElementById('manageCouponsTable').style.display = 'table';
                data.coupons.forEach((coupon, index) => {
                    const row = document.createElement('tr');
                    const typeLabel = coupon.coupon_type.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                    const badgeClass = coupon.coupon_type === 'shipping_discount' ? 'badge-shipping' : coupon.coupon_type === 'pay_later' ? 'badge-paylater' : 'badge-item';

                    row.innerHTML = `
                        <td>${index + 1}</td>
                        <td><strong>${coupon.coupon_code}</strong></td>
                        <td><span class="badge ${badgeClass}">${typeLabel}</span></td>
                        <td>${coupon.discount_value}${coupon.discount_unit === 'percentage' ? '%' : '₱'}</td>
                        <td>${coupon.max_uses}</td>
                        <td>${coupon.used_count}/${coupon.max_uses}</td>
                        <td>${coupon.expiry_date ? new Date(coupon.expiry_date).toLocaleDateString() : '-'}</td>
                        <td><span class="badge badge-${coupon.status}">${coupon.status}</span></td>
                        <td>${new Date(coupon.created_at).toLocaleDateString()}</td>
                    `;
                    tbody.appendChild(row);
                });
            } catch (err) {
                console.error('Error loading coupons:', err);
            }
        }

        async function loadLoyalCustomers() {
            try {
                const response = await fetch('get_loyalty_customers.php');
                const data = await response.json();
                loyalCustomers = Array.isArray(data.customers) ? data.customers : [];
                console.log('Loyal customers:', loyalCustomers);

                // Populate customer select
                const select = document.getElementById('assignBuyerId');
                const filterSelect = document.getElementById('filterCustomer');

                [select, filterSelect].forEach(s => {
                    s.innerHTML = '<option value="">Select a customer...</option>';
                    loyalCustomers.forEach(customer => {
                        const option = document.createElement('option');
                        option.value = customer.buyer_id;
                        option.textContent = `${customer.buyer_name} (${customer.buyer_email})`;
                        s.appendChild(option);
                    });
                });
            } catch (err) {
                console.error('Error loading customers:', err);
            }
        }

        async function assignCoupon() {
            const couponId = document.getElementById('assignCouponId').value;
            const buyerId = document.getElementById('assignBuyerId').value;
            const msgEl = document.getElementById('assignMessage');

            if (!couponId || !buyerId) {
                showMessage('assignMessage', 'Please select both coupon and customer', 'error');
                return;
            }

            try {
                msgEl.innerHTML = '<div class="message loading">Assigning coupon...</div>';
                console.log('Selected couponId:', couponId);
                console.log('Selected buyerId:', buyerId);
                const response = await fetch('coupon/assign-coupon.php', {
                    method: 'POST',
                    headers: { 
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        coupon_id: parseInt(couponId),
                        buyer_id: parseInt(buyerId)
                    })
                });

                const result = await response.json();

                if (response.ok) {
                    showMessage('assignMessage', 'Coupon assigned successfully!', 'success');
                    clearAssignForm();
                } else {
                    showMessage('assignMessage', result.error || 'Failed to assign coupon', 'error');
                }
            } catch (err) {
                showMessage('assignMessage', 'Error: ' + err.message, 'error');
            }
        }

        function clearAssignForm() {
            document.getElementById('assignCouponId').value = '';
            document.getElementById('assignBuyerId').value = '';
        }

        async function loadCustomerCoupons() {
            const buyerId = document.getElementById('filterCustomer').value;
            const msgEl = document.getElementById('customerCouponsMessage');
            

            if (!buyerId) {
                showMessage('customerCouponsMessage', 'Please select a customer', 'error');
                return;
            }

            try {
                msgEl.innerHTML = '<div class="message loading">Loading coupons...</div>';

                const response = await fetch('coupon/get-buyer-coupon.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ buyer_id: parseInt(buyerId) })
                });

                const data = await response.json();
                msgEl.innerHTML = '';

                const tbody = document.querySelector('#customerCouponsTable tbody');
                tbody.innerHTML = '';

                if (data.coupons.length === 0) {
                    document.getElementById('customerCouponsTable').style.display = 'none';
                    msgEl.innerHTML = '<div class="empty-state">No coupons assigned to this customer</div>';
                    return;
                }
                
                document.getElementById('customerCouponsTable').style.display = 'table';
                data.coupons.forEach((coupon, index) => {
                    const row = document.createElement('tr');
                    const typeLabel = coupon.coupon_type.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase());
                    const badgeClass = coupon.coupon_type === 'shipping_discount' ? 'badge-shipping' : coupon.coupon_type === 'pay_later' ? 'badge-paylater' : 'badge-item';
                    const statusBadge = coupon.is_used ? 'badge-used' : 'badge-unused';
                    const statusText = coupon.is_used ? 'Used' : 'Unused';

                    row.innerHTML = `
                        <td>${index + 1}</td>
                        <td><strong>${coupon.coupon_code}</strong></td>
                        <td><span class="badge ${badgeClass}">${typeLabel}</span></td>
                        <td>${coupon.discount_value}${coupon.discount_unit === 'percentage' ? '%' : '₱'}</td>
                        <td><span class="badge ${statusBadge}">${statusText}</span></td>
                        <td>${new Date(coupon.assigned_at).toLocaleDateString()}</td>
                    `;
                    tbody.appendChild(row);
                });
            } catch (err) {
                showMessage('customerCouponsMessage', 'Error: ' + err.message, 'error');
            }
        }

        // Initialize when page loads
        document.addEventListener('DOMContentLoaded', initCouponModal);
    </script>
</body>
</html>
