// Orders page JavaScript 
let currentDate = new Date();
let selectedDate = null;
let currentOrderData = null;
let calendarCurrentDate = new Date();
let isDatePickerOpen = false;
let currentDeclineOrderId = null;
let currentEditItemId = null;
let pendingCurrentPage = 1; // order pagination
let processingCurrentPage = 1;
let completedCurrentPage = 1;
let cancelledCurrentPage = 1;
let ordersPerPage = 15;
let allPendingOrders = [];
let allProcessingOrders = [];
let allCompletedOrders = [];
let allCancelledOrders = [];

// Wait for DOM to be fully loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeTabs();
    initializeTooltips();
    generateCalendar();
    initializeOrdersPagination();
});

function initializeOrdersPagination() {
    allPendingOrders = Array.from(document.querySelectorAll('#pending .orders-table tbody tr:not(.empty-state)'));
    allProcessingOrders = Array.from(document.querySelectorAll('#processing .orders-table tbody tr:not(.empty-state)'));
    allCompletedOrders = Array.from(document.querySelectorAll('#completed-order .orders-table tbody tr:not(.empty-state)'));
    allCancelledOrders = Array.from(document.querySelectorAll('#cancelled .orders-table tbody tr:not(.empty-state)'));
    
    if (allPendingOrders.length > 0) {
        updateOrdersPagination('pending');
        displayCurrentOrdersPage('pending');
    } else {
        hideOrdersPagination('pending');
    }   
    if (allProcessingOrders.length > 0) {
        updateOrdersPagination('processing');
        displayCurrentOrdersPage('processing');
    } else {
        hideOrdersPagination('processing');
    }    
    if (allCompletedOrders.length > 0) {
        updateOrdersPagination('completed');
        displayCurrentOrdersPage('completed');
    } else {
        hideOrdersPagination('completed');
    }   
    if (allCancelledOrders.length > 0) {
        updateOrdersPagination('cancelled');
        displayCurrentOrdersPage('cancelled');
    } else {
        hideOrdersPagination('cancelled');
    }
}
function getOrdersArray(tab) {
    switch(tab) {
        case 'pending': return allPendingOrders;
        case 'processing': return allProcessingOrders;
        case 'completed': return allCompletedOrders;
        case 'cancelled': return allCancelledOrders;
        default: return [];
    }
}

function getCurrentPage(tab) {
    switch(tab) {
        case 'pending': return pendingCurrentPage;
        case 'processing': return processingCurrentPage;
        case 'completed': return completedCurrentPage;
        case 'cancelled': return cancelledCurrentPage;
        default: return 1;
    }
}

function setCurrentPage(tab, page) {
    switch(tab) {
        case 'pending': pendingCurrentPage = page; break;
        case 'processing': processingCurrentPage = page; break;
        case 'completed': completedCurrentPage = page; break;
        case 'cancelled': cancelledCurrentPage = page; break;
    }
}

function updateOrdersPagination(tab) {
    const orders = getOrdersArray(tab);
    const currentPage = getCurrentPage(tab);
    const totalPages = Math.ceil(orders.length / ordersPerPage);  
    const container = document.getElementById(`${tab}PaginationControls`);
    const numbers = document.getElementById(`${tab}PaginationNumbers`);
    const prevBtn = document.getElementById(`${tab}PrevBtn`);
    const nextBtn = document.getElementById(`${tab}NextBtn`);
    
    if (!container) return;  
    if (totalPages <= 1) {
        container.classList.add('hidden');
        return;
    }
   
    container.classList.remove('hidden');  
    prevBtn.disabled = currentPage === 1;
    nextBtn.disabled = currentPage === totalPages;  
    numbers.innerHTML = '';
    
    const maxVisible = 3;
    let start = Math.max(1, currentPage - Math.floor(maxVisible / 2));
    let end = Math.min(totalPages, start + maxVisible - 1);
    
    if (end - start < maxVisible - 1) {
        start = Math.max(1, end - maxVisible + 1);
    }
    
    for (let i = start; i <= end; i++) {
        const btn = document.createElement('button');
        btn.className = `page-number ${i === currentPage ? 'active' : ''}`;
        btn.textContent = i;
        btn.onclick = () => changeOrdersPage(tab, i);
        numbers.appendChild(btn);
    }  
    updateOrdersCountDisplay(tab);
}

function changeOrdersPage(tab, pageNum) {
    const orders = getOrdersArray(tab);
    const totalPages = Math.ceil(orders.length / ordersPerPage);
    const currentPage = getCurrentPage(tab);
    
    if (pageNum < 1 || pageNum > totalPages || pageNum === currentPage) {
        return;
    }
    
    setCurrentPage(tab, pageNum);
    displayCurrentOrdersPage(tab);
    updateOrdersPagination(tab);

    const tableSection = document.querySelector(`#${tab} .orders-table-container`);
    if (tableSection) {
        tableSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function displayCurrentOrdersPage(tab) {
    const orders = getOrdersArray(tab);
    const currentPage = getCurrentPage(tab);   
    // Hide all orders
    orders.forEach(order => {
        order.style.display = 'none';
    });
    
    const startIndex = (currentPage - 1) * ordersPerPage;
    const endIndex = startIndex + ordersPerPage;
    
    const ordersToShow = orders.slice(startIndex, endIndex);
    ordersToShow.forEach(order => {
        order.style.display = '';
    });   
    updateOrdersCountDisplay(tab);
}

function updateOrdersCountDisplay(tab) {
    const orders = getOrdersArray(tab);
    const currentPage = getCurrentPage(tab);
    const countElement = document.getElementById(`${tab}ItemsCount`);
    
    if (countElement) {
        const startIndex = (currentPage - 1) * ordersPerPage + 1;
        const endIndex = Math.min(currentPage * ordersPerPage, orders.length);
        
        if (orders.length === 0) {
            countElement.textContent = '0 orders';
        } else {
            countElement.textContent = `${startIndex}-${endIndex} of ${orders.length}`;
        }
    }
}

function hideOrdersPagination(tab) {
    const container = document.getElementById(`${tab}PaginationControls`);
    if (container) {
        container.classList.add('hidden');
    }
}
window.changeOrdersPage = changeOrdersPage;

// Open customization fee input
function openCustomFeeInput(itemId, currentFee) {
    currentEditItemId = itemId;
    document.getElementById('custom-fee-input').value = currentFee;
    document.getElementById('customFeeModal').style.display = 'block';
}

// Close customization fee modal
function closeCustomFeeModal() {
    document.getElementById('customFeeModal').style.display = 'none';
    currentEditItemId = null;
}

// Update customization fee
async function updateCustomizationFee() {
    const newFee = parseFloat(document.getElementById('custom-fee-input').value) || 0;
    
    if (newFee < 0) {
        showNotification('Fee cannot be negative', 'error');
        return;
    }
    
    if (!currentEditItemId) {
        showNotification('No item selected', 'error');
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('checkout_item_id', currentEditItemId);
        formData.append('action', 'update_customization_fee');
        formData.append('customization_fee', newFee);

        const response = await fetch('orders.php', {
            method: 'POST',
            body: formData
        });

        if (!response.ok) {
            throw new Error('Network response was not ok');
        }

        const result = await response.json();
        
        if (result.success) {
            showNotification(result.message, 'success');
            closeCustomFeeModal();
            
            // Reload order details
            if (currentOrderData) {
                viewOrderDetails(currentOrderData.checkout_id);
            }
        } else {
            showNotification(result.message || 'Error updating fee', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error updating customization fee', 'error');
    }
}

// View order details in modal
async function viewOrderDetails(checkoutId) {
    try {
        // Show loading state
        document.getElementById('modal-order-body').innerHTML = '<div class="loading">Loading order details...</div>';
        document.getElementById('modal-order-actions').innerHTML = '';
        document.getElementById('orderDetailsModal').style.display = 'block';
        document.body.style.overflow = 'hidden';
        
        // Fetch order details
        const response = await fetch(`orders.php?get_order_details=1&checkout_id=${checkoutId}`);
        const data = await response.json();
        
        if (data.success) {
            currentOrderData = data.order;
            renderOrderModal(data.order);
        } else {
            document.getElementById('modal-order-body').innerHTML = 
                `<div class="error-message">Error: ${data.message}</div>`;
        }
    } catch (error) {
        console.error('Error fetching order details:', error);
        document.getElementById('modal-order-body').innerHTML = 
            '<div class="error-message">Error loading order details. Please try again.</div>';
    }
}

// Helper function to format payMethod date range
function formatPayMethodDate(dateString) {
    if (!dateString) return '';
    
    const endDate = new Date(dateString);
    const startDate = new Date(endDate);
    startDate.setDate(endDate.getDate() - 3); // 4-day range
    
    const startDay = startDate.getDate();
    const endDay = endDate.getDate();
    const month = endDate.toLocaleDateString('en-US', { month: 'short' });

    if (startDate.getMonth() === endDate.getMonth()) {
        return `${startDay} - ${endDay} ${month}`;
    } else {
        const startMonth = startDate.toLocaleDateString('en-US', { month: 'short' });
        return `${startDay} ${startMonth} - ${endDay} ${month}`;
    }
}

// Format date into: Month Day, Year — Hour:Minute AM/PM
function formatPayLaterDates(dateString) {
    if (!dateString) return '';

    const date = new Date(dateString);

    // Month Day, Year (alphabet month)
    const formattedDate = date.toLocaleDateString('en-US', {
        month: 'long',  // January, February, etc.
        day: 'numeric',
        year: 'numeric'
    });

    // 12-hour format time
    const formattedTime = date.toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: true
    });

    return `${formattedDate} — ${formattedTime}`;
}


// Update payMethod date function
async function updatepayMethodDate(checkoutId, newDate) {
    try {
        const formData = new FormData();
        formData.append('checkout_id', checkoutId);
        formData.append('action', 'update_payMethod_date');
        formData.append('payMethod_date', newDate);

        const response = await fetch('orders.php', {
            method: 'POST',
            body: formData
        });

        if (!response.ok) {
            throw new Error('Network response was not ok');
        }

        const result = await response.json();
        
        if (result.success) {
            showNotification(result.message, 'success');
            
            // Update the current order data and re-render modal
            currentOrderData.payMethod_date = newDate;
            renderOrderModal(currentOrderData);
        } else {
            showNotification(result.message || 'Error updating date', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error updating date', 'error');
    }
}

// Fixed image path function
function getFirstProductImage(imagePath) {
    if (!imagePath || imagePath === 'null' || imagePath === '') {
        return './images/placeholder.jpg';
    }  
    try {
        // Try to parse as JSON first (for multiple images)
        const images = JSON.parse(imagePath);
        if (Array.isArray(images) && images.length > 0) {
            const firstImage = images[0];
            if (firstImage.startsWith('uploads/')) {
                return '../../SellerCodes/' + firstImage;
            }
            return '../../SellerCodes/uploads/items/' + firstImage.split('/').pop();
        }
    } catch (e) {
        // Not JSON, treat as single image path
        if (imagePath.startsWith('uploads/')) {
            return '../../SellerCodes/' + imagePath;
        }
        return '../../SellerCodes/uploads/items/' + imagePath.split('/').pop();
    }
    
    return './images/placeholder.jpg';
}

// Render order details in modal with payment status
// Render order details in modal with payment status
function renderOrderModal(order) {
    const modalTitle = document.getElementById('modal-order-title');
    const modalBody = document.getElementById('modal-order-body');
    const modalActions = document.getElementById('modal-order-actions');

    modalTitle.textContent = `Order #${order.checkout_id}`;

    const status = (order.status || '').toLowerCase();
    const isCancelled = status === 'cancelled';

    // Check if buyer used a Pay Later coupon
    const hasPayLater = order.applied_coupons?.some(c => c.is_pay_later);
    const paylaterPaid = (order.paylater_status || '').trim().toLowerCase();

    const isPayLaterPaid =
        ['paid', 'paylater-paid', 'settled', 'completed', 'success', 'yes', '1']
            .includes(paylaterPaid);


    // ✅ Determine payment status for ALL non-cancelled orders
    const paymentMethod = (order.payment_method || '').toLowerCase();
    const requiresPayment = !['cash-pickup', 'cod', 'cash-delivery'].includes(paymentMethod);

    let paymentStatus = 'N/A';
    let paymentStatusClass = 'status-unknown';
    let paymentBadgeIcon = '';
    let isPaid = false;

    if (!isCancelled) {
        // ✅ REFACTORED: Check Pay Later status first
        if (hasPayLater && isPayLaterPaid ) {
            paymentStatus = 'PAID';
            paymentStatusClass = 'status-paid';
            paymentBadgeIcon = '✓';
            isPaid = true;
        } else if (requiresPayment) {
            // Check GCash or Xendit payment status
            if (paymentMethod.includes('gcash')) {
                paymentStatus = (order.gcash_status || 'PENDING').toString().toUpperCase();
            } else if (['online-payment', 'ewallet', 'bank-transfer'].includes(paymentMethod)) {
                paymentStatus = (order.xendit_status || 'PENDING').toString().toUpperCase();
            }

            console.log('Payment Status:', paymentStatus);

            // Set status class and icon
            if (paymentStatus === 'PAID') {
                paymentStatusClass = 'status-paid';
                paymentBadgeIcon = '✓';
                isPaid = true;
            } else if (paymentStatus === 'PENDING') {
                paymentStatusClass = 'status-pending';
                paymentBadgeIcon = '⏳';
            } else if (paymentStatus === 'FAILED') {
                paymentStatusClass = 'status-failed';
                paymentBadgeIcon = '✗';
            } else if (paymentStatus === 'EXPIRED') {
                paymentStatusClass = 'status-expired';
                paymentBadgeIcon = '⚠';
            }
        } else {
            // COD/Cash orders
            paymentStatus = 'Cash on Delivery';
            paymentStatusClass = 'status-cod';
            paymentBadgeIcon = '💵';
            isPaid = false;
        }
    }

    // ✅ Calculate totals
    const subtotal = parseFloat(order.subtotal || 0);
    const customizationFee = parseFloat(order.customization_fee || 0);
    const shippingFee = parseFloat(order.shipping_fee || 0);

    const totalBeforePayment = subtotal + customizationFee + shippingFee;

    // ✅ REFACTORED: Amount paid logic for Pay Later
    let amountPaid = 0;
    if (isPaid) {
        if (hasPayLater && isPayLaterPaid) {
            // For Pay Later, deduct the full subtotal when paid
            amountPaid = subtotal;
        } else {
            // For regular payments, use order.amount
            amountPaid = Math.round(parseFloat(order.amount || 0));
        }
    }

    const remainingBalance = Math.max(0, totalBeforePayment - amountPaid);

    let modalContent = `<div class="order-info-section">`;

    // ✅ Show payment status banner for ALL non-cancelled orders
    if (!isCancelled && requiresPayment) {
        const isPending = status === 'pending';

        // ✅ REFACTORED: Show paid status for Pay Later when paylaterPaid === 'paid'
        if (hasPayLater && isPayLaterPaid) {
            // ✅ Use paid_at date instead of pay_later_date for "Paid At"
            const paidAtDate = order.paid_at ? new Date(order.paid_at).toLocaleString() :
                (order.pay_later_date ? formatPayLaterDates(order.pay_later_date) : 'N/A');

            modalContent += `
            <div class="payment-status-banner ${paymentStatusClass}">
                <div class="payment-status-content">
                    <span class="payment-icon">${paymentBadgeIcon}</span>
                    <div class="payment-details">
                        <strong>Payment Status:</strong> 
                        <span class="payment-status-text">${paymentStatus}</span>
                        <span class="payment-date">Paid At: ${paidAtDate}</span>
                    </div>
                </div>
                <div class="payment-success" style="background: #d4edda; color: #155724; padding: 10px; margin-top: 10px; border-radius: 5px;">
                    <i class="fas fa-check-circle"></i> 
                    Pay Later payment confirmed!${isPending ? ' Order is ready to be accepted.' : ''}
                </div>
            </div>
            `;
        } else if (hasPayLater && paylaterPaid !== 'paid') {
            // Show Pay Later pending banner
            modalContent += `
            <div class="payment-status-banner status-paylater" style="background: #fff3cd; border-left: 4px solid #ffc107;">
                <div class="payment-status-content">
                    <span class="payment-icon">📅</span>
                    <div class="payment-details">
                        <strong>Payment Status:</strong> 
                        <span class="payment-status-text">PAY LATER - PENDING</span>
                        ${order.pay_later_date ? `<span class="payment-date">Due: ${formatPayLaterDates(order.pay_later_date)}</span>` : ''}
                    </div>
                </div>
                <div class="payment-info" style="background: #ffeaa7; color: #856404; padding: 10px; margin-top: 10px; border-radius: 5px;">
                    <i class="fas fa-info-circle"></i> 
                    Buyer will pay later. You can accept this order now.
                </div>
            </div>
            `;
        } else {
            // Regular payment status banner
            modalContent += `
            <div class="payment-status-banner ${paymentStatusClass}">
                <div class="payment-status-content">
                    <span class="payment-icon">${paymentBadgeIcon}</span>
                    <div class="payment-details">
                        <strong>Payment Status:</strong> 
                        <span class="payment-status-text">${paymentStatus}</span>
                        ${order.paid_at ? `<span class="payment-date">Paid: ${new Date(order.paid_at).toLocaleString()}</span>` : ''}
                    </div>
                </div>
                ${!isPaid && isPending ? `
                    <div class="payment-warning">
                        <i class="fas fa-info-circle"></i> 
                        Order can only be accepted after payment is confirmed
                    </div>
                ` : isPaid ? `
                    <div class="payment-success" style="background: #d4edda; color: #155724; padding: 10px; margin-top: 10px; border-radius: 5px;">
                        <i class="fas fa-check-circle"></i> 
                        Payment confirmed!${isPending ? ' Order is ready to be accepted.' : ''}
                    </div>
                ` : ''}
            </div>
            `;
        }
    }

    modalContent += `
        <div class="buyer-info">
            <h4>Buyer Information</h4>
            <div class="info-grid">
                <div class="info-item">
                    <span class="info-label">Name:</span>
                    <span class="info-value">${order.full_name || ''}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Email:</span>
                    <span class="info-value">${order.email || 'N/A'}</span>
                </div>
                <div class="info-item">
                    <span class="info-label">Contact:</span>
                    <span class="info-value">${order.phone_number || order.buyer_contact || 'N/A'}</span>
                </div>
                <div class="info-item">
                    <a href="/LOGIN/SellerCodes/start_chat.php?buyer_id=${order.buyer_id}" class="chat-link">
                        💬 Message Buyer
                    </a>
                </div>
            </div>
        </div>

        <div class="delivery-info">
            <h4>Order Information</h4>
            <div class="info-grid" style="display: flex; flex-wrap: wrap; gap: 20px; justify-content: space-between;">
                
                <!-- Left Column -->
                <div style="flex: 1; min-width: 250px;">
                    <div class="info-item">
                        <span class="info-label">Pay Method:</span>
                        <span class="info-value">${paymentMethod.toUpperCase()}${hasPayLater ? ' (PAY LATER)' : ''}</span>
                    </div>

                    <!-- To Get By -->
                    <div class="info-item payMethod-date-section">
                        <span class="info-label">To get by:</span>
                        <span class="info-value payMethod-date-display">
                            ${order.payMethod_date ? formatPayMethodDate(order.payMethod_date) : 'Not set'}
                            ${status === 'pending' ? `
                                <button class="edit-date-btn" onclick="openDatePicker('${order.checkout_id}', '${order.payMethod_date || ''}')">
                                    <i class="fas fa-calendar"></i>
                                </button>
                            ` : ''}
                        </span>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Order Date:</span>
                        <span class="info-value">${new Date(order.created_at).toLocaleString()}</span>
                    </div>

                    <div class="info-item">
                        <span class="info-label">Address:</span>
                        <span class="info-value">
                            ${order.street_address || ''}, ${order.barangay || ''}, 
                            ${order.city || ''}, ${order.province || ''}, 
                            ${order.region || ''} ${order.postal_code || ''}
                        </span>
                    </div>

                    <!-- Shipping Fee -->
                    <div class="info-item">
                        <span class="info-label">Shipping Fee:</span>
                        ${status === 'pending' && !['gcash-pickup', 'cash-pickup'].includes(paymentMethod)
            ? `<input type="number" id="shippingFeeInput"
                                      value="${order.shipping_fee || 0}"
                                      min="0"
                                      step="0.01"
                                      onchange="updateShippingFee('${order.checkout_id}', this.value)"
                                      style="width:100px; padding:3px; border:1px solid #ccc; border-radius:5px;">`
            : `<span class="info-value">₱${shippingFee.toLocaleString(undefined, { minimumFractionDigits: 2 })}</span>`
        }
                    </div>
                </div>

                <!-- Right Column: To Pay By / Paid At (Pay Later) -->
                ${hasPayLater ? `
                    <div style="flex: 1; min-width: 250px;">
                        <div style="margin-bottom:5px; font-size:12px; color:${paylaterPaid === 'paid' ? '#155724' : '#c57c00'}; font-style:italic;">
                            <i class="fas fa-calendar-alt"></i> Note: Buyer used a Pay Later coupon ${paylaterPaid === 'paid' ? '(PAID ✓)' : ''}
                        </div>
                        <div class="info-item payLater-date-section">
                            <span class="info-label">${paylaterPaid === 'paid' ? 'Paid At:' : 'To Pay By:'}</span>
                            <span class="info-value">
                                ${paylaterPaid === 'paid'
        ? (order.paid_at ? formatPayLaterDates(order.paid_at).toLocaleString() :
            (order.pay_later_date ? formatPayLaterDates(order.pay_later_date) : 'N/A'))
                : (status === 'pending'
                    ? `<input type="date" id="payLaterDateInput"
                                                value="${order.pay_later_date || ''}"
                                                onchange="updatePayLaterDate('${order.checkout_id}', this.value)"
                                                style="padding:3px; border:1px solid #ccc; border-radius:5px;">`
            : (order.pay_later_date ? formatPayLaterDates(order.pay_later_date) : 'Not set')
                )
            }
                            </span>
                        </div>
                    </div>
                ` : ''}
            </div>
        </div>
    </div>
    `;

    // Add cancel/decline reason section for cancelled orders
    if (isCancelled) {
        modalContent += `
            <div class="cancellation-info">
                <h4></h4>
                <div class="info-grid">
        `;

        if (order.decline_reason) {
            modalContent += `
                <div class="info-item decline-reason">
                    <span class="info-label">Declined by Seller:</span>
                    <span class="info-value decline-reason-text">${order.decline_reason}</span>
                </div>
            `;
        }

        if (order.cancel_reason) {
            modalContent += `
                <div class="info-item cancel-reason">
                    <span class="info-label">Cancelled by Buyer:</span>
                    <span class="info-value cancel-reason-text">${order.cancel_reason}</span>
                </div>
            `;
        }

        modalContent += `</div></div>`;
    }

    modalContent += `
        <div class="order-items-section">
            <h4>Order Items</h4>
            <div class="items-list">
    `;

    // Add items
    if (order.items && order.items.length > 0) {
        order.items.forEach(item => {
            let imagePath = item.image || './images/placeholder.jpg';
            if (!imagePath || imagePath === 'null' || imagePath === '') {
                imagePath = './images/placeholder.jpg';
            }

            const hasCustomization = (item.custom_color_details && item.custom_color_details !== '') ||
                (item.general_customization && item.general_customization !== '');
            const customizationFee = parseFloat(item.customization_fee || 0);

            modalContent += `
                <div class="order-item">
                    <div class="item-image">
                        <img src="${imagePath}" 
                             alt="${item.product_name || 'Product'}"
                             onerror="this.onerror=null; this.src='./images/placeholder.jpg';">
                    </div>
                    <div class="item-details">
                        <h5 class="item-name">${item.product_name || 'Unknown Product'}</h5>
                        ${item.selected_size ? `<p class="item-spec">Size: ${item.selected_size}</p>` : ''}
                        ${item.selected_color ? `<p class="item-spec">Color: ${item.selected_color.split('|')[0]}</p>` : ''}
                        ${item.custom_color_details ? `<p class="item-spec">Customization: ${item.custom_color_details}</p>` : ''}
                        ${item.general_customization ? `<p class="item-spec">Customization: ${item.general_customization}</p>` : ''}
                        <p class="item-quantity">Quantity: ${item.quantity || 1}</p>
                        ${hasCustomization && status === 'pending' ? `
                            <div class="customization-fee-section" style="background: #f1dda6ff; padding: 3px; border-radius: 6px;">
                                <span class="info-label">Customization Fee:</span>
                                <span class="customization-fee-display">
                                    ₱${customizationFee.toLocaleString(undefined, { minimumFractionDigits: 2 })}
                                    <button class="edit-custom-fee-btn" onclick="openCustomFeeInput(${item.id}, ${customizationFee})">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </span>
                            </div>
                        ` : customizationFee > 0 ? `<p class="item-custom-fee" style="background: #e2ca93ff;">+ ₱${customizationFee.toLocaleString(undefined, { minimumFractionDigits: 2 })} customization fee</p>` : ''}
                    </div>
                    <div class="item-price">
                        <span class="price">₱${parseFloat(item.product_price || 0).toLocaleString(undefined, { minimumFractionDigits: 2 })}</span>
                    </div>
                </div>
            `;
        });
    } else {
        modalContent += '<p class="no-items">No items found</p>';
    }

    modalContent += `</div></div>`;

    //Show reminder note if fees have been set
    modalContent += `
        <div class="order-summary">`;

    if ((customizationFee > 0 || shippingFee > 0) && !isCancelled) {
        modalContent += `
            <div class="fee-reminder-note" style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 12px; margin-bottom: 15px; border-radius: 5px;">
                <i class="fas fa-exclamation-triangle" style="color: #856404; margin-right: 8px;"></i>
                <span style="color: #856404; font-size: 13px; font-weight: 500;">
                    Remember to message the buyer about the additional fees before accepting the order.
                </span>
            </div>
        `;
    }
    
    // ✅ Order Summary with Payment Deduction (for all non-cancelled orders)
    modalContent += `
        <div class="order-summary">
            <div class="summary-row">
                <span class="summary-label">Subtotal:</span>
                <span class="summary-value">₱${subtotal.toLocaleString(undefined, { minimumFractionDigits: 2 })}</span>
            </div>
    `;

    if (customizationFee > 0) {
        modalContent += `
            <div class="summary-row customization-fee-row">
                <span class="summary-label">Customization Fee:</span>
                <span class="summary-value">₱${customizationFee.toLocaleString(undefined, { minimumFractionDigits: 2 })}</span>
            </div>
        `;
    }

    modalContent += `
        <div class="summary-row">
            <span class="summary-label">Shipping Fee:</span>
            <span class="summary-value">₱${shippingFee.toLocaleString(undefined, { minimumFractionDigits: 2 })}</span>
        </div>
    `;

    // ✅ Show Pay Later information if applicable
    if (hasPayLater) {
        const payLaterValue = parseFloat(order.applied_coupons?.find(c => c.is_pay_later)?.discount_value || 0);
        const payLaterBgColor = paylaterPaid === 'paid' ? '#d4edda' : '#fff3cd';
        const payLaterBorderColor = paylaterPaid === 'paid' ? '#28a745' : '#ffc107';
        const payLaterTextColor = paylaterPaid === 'paid' ? '#155724' : '#856404';

        modalContent += `
            <div class="summary-row paylater-row" style="background: ${payLaterBgColor}; padding: 8px; border-radius: 5px; border-left: 4px solid ${payLaterBorderColor};">
                <span class="summary-label" style="color: ${payLaterTextColor};">
                    <i class="fas fa-calendar-check"></i> Pay Later Coupon ${paylaterPaid === 'paid' ? '(PAID)' : ''}:
                </span>
                <span class="summary-value" style="color: ${payLaterTextColor};">
                    Up to ₱${payLaterValue.toLocaleString(undefined, { minimumFractionDigits: 2 })}
                </span>
            </div>
        `;
    }

    // ✅ REFACTORED: Show payment deduction - subtotal for Pay Later when paid
    if (!isCancelled && isPaid && amountPaid > 0) {
        const remainingBalance = Math.max(0, totalBeforePayment - amountPaid);
        modalContent += `
            <div class="summary-row total-row">
                <span class="summary-label">Total:</span>
                <span class="summary-value">₱${totalBeforePayment.toLocaleString(undefined, { minimumFractionDigits: 2 })}</span>
            </div>`;
                    if(status !== 'completed-order')
            {
           modalContent += `<div class="summary-row payment-row" style="color: #28a745; border-top: 1px dashed #ddd; padding-top: 10px; margin-top: 5px;">
                <span class="summary-label">
                    <i class="fas fa-check-circle"></i> Amount Paid${hasPayLater && isPayLaterPaid ? ' (Pay Later)' : ''}:
                </span>
                <span class="summary-value">-₱${amountPaid.toLocaleString(undefined, { minimumFractionDigits: 2 })}</span>
            </div>
            
            <div class="summary-row balance-row" style="background: #f8f9fa; padding: 10px; border-radius: 5px; font-weight: bold; font-size: 1.1em;">
                <span class="summary-label">Remaining Balance:</span>
                <span class="summary-value" style="color: ${remainingBalance === 0 ? '#28a745' : '#dc3545'};">
                    ₱${remainingBalance.toLocaleString(undefined, { minimumFractionDigits: 2 })}
                </span>
            </div>
        `;}
    } else {
        modalContent += `
            <div class="summary-row total-row">
                <span class="summary-label">Total:</span>
                <span class="summary-value">₱${totalBeforePayment.toLocaleString(undefined, { minimumFractionDigits: 2 })}</span>
            </div>
        `;
    }

    modalContent += `</div>`;
    modalBody.innerHTML = modalContent;

    // ✅ Button logic with payment validation - ALLOW PAY LATER TO BE ACCEPTED
    let actionButtons = '';

    if (status === 'pending') {
        // Seller can accept if:
        // 1. Payment is confirmed (isPaid = true) - includes Pay Later paid status
        // 2. It's a cash/COD order (requiresPayment = false)
        // 3. Buyer used Pay Later coupon (hasPayLater = true) - even if not yet paid
        const canAccept = isPaid || !requiresPayment || hasPayLater;

        if (canAccept) {
            actionButtons = `
                <button class="btn btn-success" onclick="updateOrderStatus('${order.checkout_id}', 'accept')">
                    ✓ Accept Order
                </button>
                <button class="btn btn-danger" onclick="showDeclineModal('${order.checkout_id}')">
                    ✗ Decline
                </button>
            `;
        } else {
            actionButtons = `
                <button class="btn btn-success" disabled style="opacity: 0.5; cursor: not-allowed;" 
                        title="Cannot accept until payment is confirmed">
                    ⏳ Waiting for Payment
                </button>
                <button class="btn btn-danger" onclick="showDeclineModal('${order.checkout_id}')">
                    ✗ Decline
                </button>
            `;
        }
    // } else if (status === 'completed-order') {
    //     if (order.receipt_image && order.receipt_image.trim() !== '') {
    //         actionButtons = `
    //             <button class="btn btn-primary" onclick="viewReceipt('${order.checkout_id}')">
    //                 <i class="fas fa-receipt"></i> View Receipt
    //             </button>
    //         `;
    //     } 
        // else {
        //     actionButtons = `
        //         <button class="btn btn-secondary" disabled style="opacity: 0.6;">
        //             <i class="fas fa-receipt"></i> No Receipt Uploaded
        //         </button>
        //     `;
        // }
    } else if (status === 'to receive') {
        actionButtons = `
            <button class="btn btn-primary" onclick="updateOrderStatus('${order.checkout_id}', 'complete')">
                <i class="fas fa-check-double"></i> Complete Processing
            </button>
        `;
    }

    actionButtons += `<button class="btn btn-secondary" onclick="closeOrderModal()">Close</button>`;
    modalActions.innerHTML = actionButtons;
}

// Show decline reason modal
function showDeclineModal(checkoutId) {
    currentDeclineOrderId = checkoutId;
    document.getElementById('decline-reason-text').value = '';
    document.getElementById('declineReasonModal').style.display = 'block';
}

// Close decline reason modal
function closeDeclineModal() {
    document.getElementById('declineReasonModal').style.display = 'none';
    currentDeclineOrderId = null;
}

// Confirm decline order with reason
async function confirmDeclineOrder() {
    const reason = document.getElementById('decline-reason-text').value.trim();
    
    if (!reason) {
        showNotification('Please provide a reason for declining the order', 'error');
        return;
    }
    
    if (!currentDeclineOrderId) {
        showNotification('No order selected', 'error');
        return;
    }
    
    try {
        const formData = new FormData();
        formData.append('checkout_id', currentDeclineOrderId);
        formData.append('action', 'decline');
        formData.append('decline_reason', reason);

        const response = await fetch('orders.php', {
            method: 'POST',
            body: formData
        });

        if (!response.ok) {
            throw new Error('Network response was not ok');
        }

        const result = await response.json();
        
        if (result.success) {
            showNotification(result.message, 'success');
            closeDeclineModal();
            closeOrderModal();
            
            // Wait a bit before reloading to show the notification
            setTimeout(() => {
                location.reload();
            }, 5000);
        } else {
            showNotification(result.message || 'Error declining order', 'error');
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error declining order', 'error');
    }
}

// View receipt image uploaded by buyer
function viewReceipt(checkoutId) {
    if (!checkoutId) {
        showNotification('Invalid order ID', 'error');
        return;
    }

    // Get order data
    const order = currentOrderData;
    
    if (!order || !order.receipt_image) {
        showNotification('No receipt image found for this order', 'error');
        return;
    }

    // Create receipt modal
    const receiptModal = document.createElement('div');
    receiptModal.className = 'modal';
    receiptModal.id = 'receiptViewModal';
    receiptModal.style.display = 'block';
    
    // Fix image path
    let imagePath = order.receipt_image;
    imagePath = imagePath.replace(/^\.\.?\//g, '');
    
    if (!imagePath.startsWith('http')) {
        imagePath = '../BUYER/src/' + imagePath;
    }

    
    receiptModal.innerHTML = `
        <div class="modal-content" style="max-width: 800px;">
            <div class="modal-header">
                <h3 class="modal-title">Receipt</h3>
            </div>
            <div class="modal-body" style="text-align: center; padding: 20px;">
                <div style="margin-bottom: 15px;">
                    <p style="color: #666; font-size: 14px;">
                        <strong>Buyer:</strong> ${order.full_name || 'N/A'}<br>
                        <strong>Upload Date:</strong> ${order.updated_at ? new Date(order.updated_at).toLocaleString() : 'N/A'}
                    </p>
                </div>
                <div style="max-height: 43vh; overflow-y: auto; border: 2px solid #ddd; border-radius: 8px; padding: 10px; background: #f9f9f9;">
                    <p style="margin-top: 10px; font-size: 12px; color: #999; font-style: italic;">
                        Click image to view full size
                    </p>
                    <img src="${imagePath}" 
                         alt="Payment Receipt" 
                         style="max-width: 50%; height: 50%; border-radius: 4px; cursor: zoom-in;"
                         onclick="window.open('${imagePath}', '_blank')"
                         onerror="this.onerror=null; this.src='./images/placeholder.jpg'; this.style.cursor='not-allowed';">
                </div>
            </div>
            <div class="modal-actions">
                <button class="btn btn-secondary" onclick="closeReceiptViewModal()">Close</button>
            </div>
        </div>
    `;
    
    document.body.appendChild(receiptModal);
    document.body.style.overflow = 'hidden';
}

// Close receipt view modal
function closeReceiptViewModal() {
    const modal = document.getElementById('receiptViewModal');
    if (modal) {
        modal.remove();
        document.body.style.overflow = 'auto';
    }
}

// Create mini date picker
function createDatePicker() {
    const datePicker = document.createElement('div');
    datePicker.id = 'miniDatePicker';
    datePicker.className = 'mini-date-picker';
    datePicker.innerHTML = `
        <div class="date-picker-header">
            <button type="button" class="nav-btn" onclick="changePickerMonth(-1)">‹</button>
            <span class="current-month-year"></span>
            <button type="button" class="nav-btn" onclick="changePickerMonth(1)">›</button>
        </div>
        <div class="date-picker-calendar">
            <div class="day-headers">
                <div class="day-header">S</div>
                <div class="day-header">M</div>
                <div class="day-header">T</div>
                <div class="day-header">W</div>
                <div class="day-header">T</div>
                <div class="day-header">F</div>
                <div class="day-header">S</div>
            </div>
            <div class="days-grid" id="pickerDaysGrid"></div>
        </div>
        <div class="date-picker-actions">
            <button type="button" class="btn-cancel" onclick="closeDatePicker()"></button>
            <button type="button" class="btn-today" onclick="selectToday()">Today</button>
        </div>
    `;

    document.body.appendChild(datePicker);
    return datePicker;
}

function updatePayLaterDate(checkoutId, newDate) {
    if (!newDate) return;

    // Ensure order is pending
    if (currentOrderData && currentOrderData.status.toLowerCase() !== 'pending') {
        showNotification('Cannot update Pay Later date for non-pending orders', 'error');
        return;
    }

    // Send AJAX request to update the date
    fetch('update_pay_later_date.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ checkout_id: checkoutId, pay_later_date: newDate })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            showNotification('Pay Later date updated successfully', 'success');
            currentOrderData.pay_later_date = newDate;

            // Optional: re-render modal
        } else {
            showNotification(data.message || 'Failed to update Pay Later date', 'error');
        }
    })
    .catch(err => {
        console.error(err);
        showNotification('Error updating Pay Later date', 'error');
    });
}


// Open date picker - only for pending orders
function openDatePicker(checkoutId, currentDate) {
    // Check if current order is still pending
    if (currentOrderData && currentOrderData.status.toLowerCase() !== 'pending') {
        showNotification('Cannot update date for non-pending orders', 'error');
        return;
    }

    if (isDatePickerOpen) {
        closeDatePicker();
        return;
    }
    
    let datePicker = document.getElementById('miniDatePicker');
    if (!datePicker) {
        datePicker = createDatePicker();
    }
    
    // Set current date for calendar
    if (currentDate && currentDate !== '') {
        calendarCurrentDate = new Date(currentDate);
    } else {
        calendarCurrentDate = new Date();
        calendarCurrentDate.setDate(calendarCurrentDate.getDate() + 7); // Default to 1 week from now
    }
    
    // Store checkout ID for later use
    datePicker.dataset.checkoutId = checkoutId;
    
    generateDatePickerCalendar();
    
    // Position the date picker near the button
    const editButton = event.target.closest('.edit-date-btn');
    const rect = editButton.getBoundingClientRect();
    datePicker.style.position = 'fixed';
    datePicker.style.top = (rect.bottom + 5) + 'px';
    datePicker.style.left = Math.max(10, rect.left - 150) + 'px';
    datePicker.style.zIndex = '1001';
    
    datePicker.style.display = 'block';
    isDatePickerOpen = true;
    
    // Close picker when clicking outside
    setTimeout(() => {
        document.addEventListener('click', closeDatePickerOnOutsideClick);
    }, 100);
}

// Close date picker
function closeDatePicker() {
    const datePicker = document.getElementById('miniDatePicker');
    if (datePicker) {
        datePicker.style.display = 'none';
        isDatePickerOpen = false;
        document.removeEventListener('click', closeDatePickerOnOutsideClick);
    }
}

// Close picker when clicking outside
function closeDatePickerOnOutsideClick(event) {
    const datePicker = document.getElementById('miniDatePicker');
    const editButton = document.querySelector('.edit-date-btn');
    
    if (datePicker && !datePicker.contains(event.target) && 
        (!editButton || !editButton.contains(event.target))) {
        closeDatePicker();
    }
}

// Generate date picker calendar
function generateDatePickerCalendar() {
    const monthYear = document.querySelector('.current-month-year');
    const daysGrid = document.getElementById('pickerDaysGrid');
    
    if (!monthYear || !daysGrid) return;
    
    // Clear previous days
    daysGrid.innerHTML = '';
    
    // Set month/year display
    const months = ['January', 'February', 'March', 'April', 'May', 'June', 
                    'July', 'August', 'September', 'October', 'November', 'December'];
    monthYear.textContent = `${months[calendarCurrentDate.getMonth()]} ${calendarCurrentDate.getFullYear()}`;
    
    // Get calendar data
    const firstDay = new Date(calendarCurrentDate.getFullYear(), calendarCurrentDate.getMonth(), 1).getDay();
    const daysInMonth = new Date(calendarCurrentDate.getFullYear(), calendarCurrentDate.getMonth() + 1, 0).getDate();
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    
    // Add empty cells for days before month start
    for (let i = 0; i < firstDay; i++) {
        const emptyDay = document.createElement('div');
        emptyDay.className = 'picker-day empty';
        daysGrid.appendChild(emptyDay);
    }
    
    // Add days of the month
    for (let day = 1; day <= daysInMonth; day++) {
        const dayElement = document.createElement('div');
        dayElement.className = 'picker-day';
        dayElement.textContent = day;
        
        const dayDate = new Date(calendarCurrentDate.getFullYear(), calendarCurrentDate.getMonth(), day);
        dayDate.setHours(0, 0, 0, 0);
        
        // Disable past dates (except today)
        if (dayDate < today) {
            dayElement.classList.add('disabled');
        } else {
            dayElement.addEventListener('click', () => selectPickerDate(dayDate));
        }
        
        // Highlight today
        if (dayDate.getTime() === today.getTime()) {
            dayElement.classList.add('today');
        }
        
        daysGrid.appendChild(dayElement);
    }
}

// Change picker month
function changePickerMonth(direction) {
    calendarCurrentDate.setMonth(calendarCurrentDate.getMonth() + direction);
    generateDatePickerCalendar();
}

// Select date from picker
function selectPickerDate(date) {
    const datePicker = document.getElementById('miniDatePicker');
    const checkoutId = datePicker.dataset.checkoutId;
    const dateString = date.toISOString().split('T')[0];
    
    updatepayMethodDate(checkoutId, dateString);
    closeDatePicker();
}

// Select today
function selectToday() {
    const today = new Date();
    selectPickerDate(today);
}

// Close order modal
function closeOrderModal() {
    document.getElementById('orderDetailsModal').style.display = 'none';
    document.body.style.overflow = 'auto';
    currentOrderData = null;
    // Also close date picker if open
    if (isDatePickerOpen) {
        closeDatePicker();
    }
}

// Tab functionality
function initializeTabs() {
    const tabButtons = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');

    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetTab = this.getAttribute('data-tab');
            
            // Remove active class from all buttons and contents
            tabButtons.forEach(btn => btn.classList.remove('active'));
            tabContents.forEach(content => content.classList.remove('active'));

            // Add active class to clicked button and corresponding content
            this.classList.add('active');
            const targetContent = document.getElementById(targetTab);
            if (targetContent) {
                targetContent.classList.add('active');
            }
        });
    });
}

// Initialize tooltips for action buttons
function initializeTooltips() {
    const acceptBtns = document.querySelectorAll('.accept-btn');
    const declineBtns = document.querySelectorAll('.decline-btn');
    const viewBtns = document.querySelectorAll('.view-btn');
    
    acceptBtns.forEach(btn => {
        btn.setAttribute('title', 'Accept Order');
    });
    
    declineBtns.forEach(btn => {
        btn.setAttribute('title', 'Decline Order');
    });
    
    viewBtns.forEach(btn => {
        btn.setAttribute('title', 'View Details');
    });
}

// Update order status function (modified to handle decline with modal)
async function updateOrderStatus(checkoutId, action) {
    // Show decline modal for decline action
    if (action === 'decline') {
        showDeclineModal(checkoutId);
        return;
    }
    
    // Show loading state
    const button = event.target.closest('.btn');
    const originalContent = button.innerHTML;
    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
    button.disabled = true;
    
    try {
        const formData = new FormData();
        formData.append('checkout_id', checkoutId);
        formData.append('action', action);

        const response = await fetch('orders.php', {
            method: 'POST',
            body: formData
        });

        if (!response.ok) {
            throw new Error('Network response was not ok');
        }

        const result = await response.json();
        
        if (result.success) {
            // Show success message with animation
            showNotification(result.message, 'success');
            
            // Close modal if open
            closeOrderModal();
            
            // Wait a bit before reloading to show the notification
            setTimeout(() => {
                location.reload();
            }, 3000);
        } else {
            showNotification(result.message || 'Error updating order status', 'error');
            // Restore button state
            button.innerHTML = originalContent;
            button.disabled = false;
        }
    } catch (error) {
        console.error('Error:', error);
        showNotification('Error updating order status', 'error');
        // Restore button state
        button.innerHTML = originalContent;
        button.disabled = false;
    }
}

// Show notification function
function showNotification(message, type = 'info', duration = 5000) {
    // Remove existing notifications
    const existingNotifications = document.querySelectorAll(`.notification-${type}`);
    existingNotifications.forEach(notification => {
        if (notification.parentElement) {
            notification.remove();
        }
    });

    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <i class="fas fa-${getNotificationIcon(type)}"></i>
            <span>${message}</span>
        </div>
        <button class="notification-close" onclick="closeNotification(this.parentElement)">
            <i class="fas fa-times"></i>
        </button>
    `;
    
    // Add progress bar
    const progressBar = document.createElement('div');
    progressBar.className = 'notification-progress';
    notification.appendChild(progressBar);
    
    // Add to page
    document.body.appendChild(notification);

    // Animate in
    setTimeout(() => {
        notification.classList.add('show');
    }, 100);

    // Auto remove after specified duration
    setTimeout(() => {
        closeNotification(notification);
    }, duration);
    
    console.log(`Notification: ${type} - ${message}`);
    return notification;
}

function closeNotification(notification) {
    if (!notification || !notification.parentElement) return;
    
    notification.classList.add('hiding');
    
    setTimeout(() => {
        if (notification.parentElement) {
            notification.remove();
        }
    }, 300);
}

/**
 * Get icon for notification type
 */
function getNotificationIcon(type) {
    const icons = {
        success: 'check-circle',
        error: 'exclamation-circle',
        warning: 'exclamation-triangle',
        info: 'info-circle'
    };
    return icons[type] || 'info-circle';
}

// Generate mini calendar (existing function)
function generateCalendar() {
    const calendarEl = document.getElementById('miniCalendar');
    const monthEl = document.getElementById('currentMonth');
    
    if (!calendarEl || !monthEl) return;
    
    // Clear calendar
    calendarEl.innerHTML = '';
    
    // Update month display
    const months = ['January', 'February', 'March', 'April', 'May', 'June', 
                    'July', 'August', 'September', 'October', 'November', 'December'];
    monthEl.textContent = `${months[currentDate.getMonth()]} ${currentDate.getFullYear()}`;
    
    // Add day headers
    const dayHeaders = ['S', 'M', 'T', 'W', 'T', 'F', 'S'];
    dayHeaders.forEach(day => {
        const dayHeader = document.createElement('div');
        dayHeader.className = 'calendar-day-header';
        dayHeader.textContent = day;
        calendarEl.appendChild(dayHeader);
    });
    
    // Get first day of month and number of days
    const firstDay = new Date(currentDate.getFullYear(), currentDate.getMonth(), 1).getDay();
    const daysInMonth = new Date(currentDate.getFullYear(), currentDate.getMonth() + 1, 0).getDate();
    const daysInPrevMonth = new Date(currentDate.getFullYear(), currentDate.getMonth(), 0).getDate();
    
    // Add previous month's trailing days
    for (let i = firstDay - 1; i >= 0; i--) {
        const dayEl = document.createElement('div');
        dayEl.className = 'calendar-day other-month';
        dayEl.textContent = daysInPrevMonth - i;
        calendarEl.appendChild(dayEl);
    }
    
    // Add current month's days
    const today = new Date();
    for (let day = 1; day <= daysInMonth; day++) {
        const dayEl = document.createElement('div');
        dayEl.className = 'calendar-day';
        dayEl.textContent = day;
        
        // Check if it's today
        if (currentDate.getFullYear() === today.getFullYear() && 
            currentDate.getMonth() === today.getMonth() && 
            day === today.getDate()) {
            dayEl.classList.add('today');
        }
        
        calendarEl.appendChild(dayEl);
    }
    
    // Add next month's leading days
    const totalCells = calendarEl.children.length - 7;
    const remainingCells = 42 - totalCells - 7;
    for (let day = 1; day <= remainingCells; day++) {
        const dayEl = document.createElement('div');
        dayEl.className = 'calendar-day other-month';
        dayEl.textContent = day;
        calendarEl.appendChild(dayEl);
    }
}

// Close modal when clicking outside
document.addEventListener('click', function(e) {
    const orderModal = document.getElementById('orderDetailsModal');
    const declineModal = document.getElementById('declineReasonModal');
    
    if (e.target === orderModal) {
        closeOrderModal();
    }
    
    if (e.target === declineModal) {
        closeDeclineModal();
    }
});

// Keyboard shortcuts
document.addEventListener('keydown', function(e) {
    // Alt + 1-4 for tab switching
    if (e.altKey && e.key >= '1' && e.key <= '4') {
        e.preventDefault();
        const tabIndex = parseInt(e.key) - 1;
        const tabs = document.querySelectorAll('.tab-btn');
        if (tabs[tabIndex]) {
            tabs[tabIndex].click();
        }
    }
    
    // Escape to close modal or notifications or date picker
    if (e.key === 'Escape') {
        const orderModal = document.getElementById('orderDetailsModal');
        const declineModal = document.getElementById('declineReasonModal');
        
        if (declineModal && declineModal.style.display === 'block') {
            closeDeclineModal();
        } else if (orderModal && orderModal.style.display === 'block') {
            closeOrderModal();
        } else if (isDatePickerOpen) {
            closeDatePicker();
        } else {
            const notification = document.querySelector('.notification');
            if (notification) {
                closeNotification(notification.querySelector('.notification-close'));
            }
        }
    }
});

async function updateShippingFee(checkoutId, shippingFee) {
    try {
        const formData = new FormData();
        formData.append('checkout_id', checkoutId);
        formData.append('shipping_fee', shippingFee);

        const response = await fetch('update_shipping_fee.php', {
            method: 'POST',
            body: formData
        });

        const result = await response.json();
        if (result.success) {
            showNotification('Shipping fee updated.', 'success');
        } else {
            showNotification(result.message || 'Failed to update shipping fee', 'error');
        }
    } catch (error) {
        console.error('Error updating shipping fee:', error);
        showNotification('Error updating shipping fee', 'error');
    }
}


// Add CSS animations for notifications, modal, and date picker
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
    
    .notification-content {
        display: flex;
        align-items: center;
        gap: 10px;
        flex: 1;
    }
    
    .notification-close {
        background: none;
        border: none;
        cursor: pointer;
        padding: 4px;
        border-radius: 4px;
        opacity: 0.7;
        transition: opacity 0.2s;
    }
    
    .notification-close:hover {
        opacity: 1;
    }
    
    .tab-content {
        transition: opacity 0.3s ease, transform 0.3s ease;
    }
    
    /* Modal Styles */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
        animation: fadeIn 0.3s ease;
    }
    
    .modal-content {
        background-color: #fefefe;
        margin: 5% auto;
        padding: 0;
        border-radius: 10px;
        width: 80%;
        max-width: 800px;
        max-height: 80vh;
        overflow-y: auto;
        animation: slideInModal 0.3s ease;
    }
    
    /* Hide the scrollbar */
    .modal-content::-webkit-scrollbar {
      width: 6px;
      /* height: 0; */
    }

    .modal-content::-webkit-scrollbar-thumb {
       background: transparent;
       border-radius: 3px;
    }

    .modal-content::-webkit-scrollbar-track {
      background: transparent;
     border-radius: 3px;
    }
    
    @keyframes slideInModal {
        from {
            transform: translateY(-50px);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
    
    .modal-header {
        padding: 20px;
        background: #bba07fff;
        color: white;
        border-radius: 10px 10px 0 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .modal-title {
        margin: 0;
        font-family: 'Poppins', sans-serif;
        font-size: 1.5em;
        font-weight: 600;
    }
    
    .close-btn {
        background: none;
        border: none;
        color: white;
        font-size: 24px;
        cursor: pointer;
        padding: 0;
        width: 30px;
        height: 30px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        transition: background 0.2s;
    }
    
    .close-btn:hover {
        background: rgba(255,255,255,0.2);
    }
    
    .modal-body {
        padding: 20px;
    }
    
    .modal-actions {
        padding: 20px;
        border-top: 1px solid #eee;
        text-align: right;
        display: flex;
        gap: 10px;
        justify-content: flex-end;
    }

    /* Cancellation Info Styles */
    .cancellation-info {
        margin-bottom: 20px;
        padding: 15px;
        background: #fff5f5;
        border: 1px solid #fed7d7;
        border-radius: 8px;
    }
    
    .cancellation-info h4 {
        margin: 0 0 15px 0;
        color: #c53030;
        font-family: 'Poppins', sans-serif;
    }
    
    .decline-reason .decline-reason-text {
        color: #c53030;
        font-style: italic;
        font-weight: 500;
    }
    
    .cancel-reason .cancel-reason-text {
        color: #d69e2e;
        font-style: italic;
        font-weight: 500;
    }
    
    /* Mini Date Picker Styles */
    .mini-date-picker {
        position: relative;
        background: white;
        border: 1px solid #ddd;
        border-radius: 8px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        width: 180px;
        font-family: 'Poppins', sans-serif;
        z-index: 1001;
        display: none;
    }
    
    .date-picker-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 0px;
        background: #f8f9fa;
        border-bottom: 1px solid #eee;
        border-radius: 8px 8px 0 0;
    }
    
    .nav-btn {
        background: none;
        border: none;
        font-size: 13px;
        cursor: pointer;
        padding: 0px;
        border-radius: 0px;
        transition: background 0.2s;
        color: #666;
        font-weight: bold;
    }
    
    .nav-btn:hover {
        background: #e9ecef;
        color: #333;
    }
    
    .current-month-year {
        font-size: 11px;
        font-weight: 600;
        color: #333;
    }
    
    .date-picker-calendar {
        padding: 8px;
        height: 139px;
    }
    
    .day-headers {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 2px;
        margin-bottom: 5px;
    }
    
    .day-header {
        text-align: center;
        font-size: 10px;
        font-weight: 600;
        color: #666;
        padding: 4px;
    }
    
    .days-grid {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 0px;
    }
    
    .picker-day {
        aspect-ratio: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        border-radius: 4px;
        font-size: 10px;
        transition: all 0.2s;
        position: relative;
    }
    
    .picker-day:not(.empty):not(.disabled):hover {
        background: #e3f2fd;
        color: #1976d2;
    }
    
    .picker-day.today {
        background: #1976d2;
        color: white;
        font-weight: 600;
    }
    
    .picker-day.today:hover {
        background: #1565c0;
    }
    
    .picker-day.disabled {
        color: #ccc;
        cursor: not-allowed;
    }
    
    .picker-day.empty {
        cursor: default;
    }
    
    .date-picker-actions {
        padding: 12px;
        border-top: 0px solid #eee;
        display: flex;
        justify-content: space-between;
        gap: 8px;
    }
    
    .btn-cancel, .btn-today {
        padding: 3px 9px;
        border: 1px solid #f5f5f5;
        border-radius: 4px;
        background: white;
        cursor: pointer;
        font-size: 10px;
        transition: all 0.2s;
        font-family: inherit;
    }
    
    .btn-cancel:hover {
        background: #f5f5f5;
        border-color: #f5f5f5;
    }
    
    .btn-today {
        background: #007bff;
        color: white;
        border-color: #007bff;
    }
    
    .btn-today:hover {
        background: #0056b3;
        border-color: #0056b3;
    }
    
    /* Order Modal Specific Styles */
    .order-info-section {
        margin-bottom: 20px;
    }
    
    .buyer-info, .delivery-info {
        margin-bottom: 5px;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 8px;
    }
    
    .buyer-info h4, .delivery-info h4 {
        margin: 0 0 15px 0;
        color: #b88c58;
        font-family: 'Poppins', sans-serif;
    }
    
    .info-grid {
        display: grid;
        gap: 10px;
    }
    
    .info-item {
        display: flex;
        align-items: center;
    }

    .info-item .chat-link{
    text-decoration: none; 
    padding: 8px; 
    background-color: #ecc7b6ff; 
    border: 1px solid #383838ff; 
    border-radius: 10px; color: #494343ff;
    }

    .info-item .chat-link:hover{
        background-color: #b88c58;
        color: white;
    }
    
    .info-label {
        font-weight: 600;
        min-width: 170px;
        color: #555;
    }
    
    .info-value {
        color: #333;
        position: relative;
    }
    
    /* payMethod Date Styling */
    .payMethod-date-section .info-value {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .payMethod-date-display {
        font-weight: 500;
        color: #302e2dff;
    }
    
    .edit-date-btn {
        background: none;
        border: 1px solid #ddd;
        color: #424140ff;
        padding: 4px 8px;
        border-radius: 4px;
        cursor: pointer;
        font-size: 12px;
        transition: all 0.2s;
    }
    
    .edit-date-btn:hover {
        background: #b88c58;
        color: white;
        border-color: #b88c58;
    }
    
    .order-items-section h4 {
        margin: 0 0 15px 0;
        margin-left: 17px;
        color: #b88c58;
        font-family: 'Poppins', sans-serif;
    }
    
    .items-list {
        border: 1px solid #eee;
        border-radius: 8px;
        overflow-y: auto;
        width: 100%;
    }
    
    .order-item {
        display: grid;
        grid-template-columns: 180px 200px 320px;
        align-items: center;
        padding: 0px;
        border-bottom: 1px solid #eee;
        gap: 0;
        margin-top: 0px;
    }
    
    .order-item:last-child {
        border-bottom: none;
    }
    
    .item-image {
        flex-shrink: 0;
        width: 100px;
        height:100px;
    }
    
    .item-image img {
        width: 100px;
        height:100px;
        object-fit: cover;
        border-radius: 8px;
        border: 1px solid #ddd;
    }
    
    .item-details {
        flex-grow: 1;
        display: flex;
        flex-direction: column;
        gap: 0;
        width: 310px;
        align-items: flex-start;
        text-align: left;
        box-sizing: border-box;
    }
    
    .item-name {
        margin: 10px 0 5px 0;
        font-family: 'Poppins', sans-serif;
        font-weight: 600;
        color: #333;
        font-size: 14px;
        min-width: 100px;
    }
    
    .item-spec, .item-quantity{
        margin: 0 0 0 0;
        font-size: 13px;
        color: #666;
        align-items: flex-start;
    }
    
    .item-price {
        flex-shrink: 0;
        text-align: right;
    }
    
    .price {
        display: block;
        font-weight: 600;
        color: #b88c58;
        font-size: 16px;
    }
    
    .order-summary {
        margin-top: 0px;
        padding: 15px;
        background: #f8f9fa;
        border-radius: 8px;
    }
    
    .summary-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 8px;
    }
    
    .summary-row:last-child {
        margin-bottom: 0;
    }
    
    /* Customization fee styling in item details */
    .item-customization {
       color: #b88c58 !important;
      font-weight: 500;
    }

    .item-custom-fee {
     margin: 5px 0 0 0;
     font-size: 12px;
     color: #b88c58;
     font-weight: 500;
     font-style: italic;
    }

/* Customization fee section with edit button */
.customization-fee-section {
    display: flex;
    align-items: center;
    margin-top: 8px;
    gap: 5px;
}

.customization-fee-section .info-label {
    font-weight: 600;
    color: #555;
    font-size: 13px;
    min-width: auto;
}

.customization-fee-display {
    display: flex;
    align-items: center;
    gap: 8px;
    font-weight: 500;
    color: #b88c58;
}

.edit-custom-fee-btn {
    background: none;
    border: 1px solid #ddd;
    color: #424140ff;
    padding: 3px 6px;
    border-radius: 4px;
    cursor: pointer;
    font-size: 11px;
    transition: all 0.2s;
}

.edit-custom-fee-btn:hover {
    background: #b88c58;
    color: white;
    border-color: #b88c58;
}

/* Customization fee row in summary */
.customization-fee-row {
    color: #b88c58;
    border-top: 1px solid #f0f0f0;
    padding-top: 8px;
    margin-top: 8px;
}

.customization-fee-row .summary-label {
    font-weight: 500;
}

.customization-fee-row .summary-value {
    color: #b88c58;
    font-weight: 600;
}
    
    .total-row {
        border-top: 1px solid #ddd;
        padding-top: 8px;
        font-weight: 600;
        font-size: 18px;
        color: #b88c58;
    }
    
    .no-items {
        padding: 20px;
        text-align: center;
        color: #888;
        font-style: italic;
    }
    
    .loading, .error-message {
        padding: 20px;
        text-align: center;
        color: #666;
    }
    
    .error-message {
        color: #dc3545;
    }
    
    /* Button Styles */
    .btn {
        padding: 10px 20px;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-family: 'Poppins', sans-serif;
        font-weight: 500;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s;
    }
    
    .btn-success {
        background: #28a745;
        color: white;
    }
    
    .btn-success:hover:not(:disabled) {
        background: #218838;
    }
    
    .btn-danger {
        background: #dc3545;
        color: white;
    }
    
    .btn-danger:hover:not(:disabled) {
        background: #c82333;
    }
    
    .btn-primary {
        background: #007bff;
        color: white;
    }
    
    .btn-primary:hover:not(:disabled) {
        background: #0056b3;
    }
    
    .btn-secondary {
        background: #6c757d;
        color: white;
    }
    
    .btn-secondary:hover:not(:disabled) {
        background: #545b62;
    }
    
    .btn:disabled {
        opacity: 0.6;
        cursor: not-allowed;
    }
    
    /* Responsive Modal and Date Picker */
    @media (max-width: 768px) {
        .modal-content {
            width: 95%;
            margin: 10px auto;
            max-height: 90vh;
        }
        
        .order-item {
            grid-template-columns: 1fr;
            text-align: center;
            gap: 10px;
        }
        
        .item-image {
            justify-self: center;
        }
        
        .item-price {
            justify-self: center;
            text-align: center;
        }
        
        .info-item {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .info-label {
            min-width: auto;
            margin-bottom: 5px;
        }
        
        .modal-actions {
            flex-direction: column;
        }
        
        .btn {
            width: 100%;
            justify-content: center;
        }
        
        .payMethod-date-section .info-value {
            flex-direction: column;
            align-items: flex-start;
            gap: 5px;
        }
        
        .mini-date-picker {
            width: calc(100vw - 20px);
            left: 10px !important;
            right: 10px;
        }
    }
`;
document.head.appendChild(style);