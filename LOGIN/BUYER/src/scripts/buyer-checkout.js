// buyer-checkout.js 

// Track current order and ratings
let currentOrderId = null;
let currentRating = 0;
let currentOrderData = {};
let ordersData = {};
let selectedCancelReason = '';

let isEditingRating = false;
let existingFeedbackData = null;

// Reorder system variables
let currentReorderProduct = null;
let currentReorderImageIndex = 0;
let currentReorderImageArray = [];
let selectedReorderSize = null;
let selectedReorderColor = null;
let isReorderCustomColor = false;
let reorderCheckoutItems = [];
let reorderReviewCarouselInterval = null;
const REORDER_ADDRESS_KEY = 'reorder_saved_address';
const reorderLocationCache = {
    regions: null,
    provinces: {},
    cities: {},
    barangays: {}
};

// PAGINATION VARIABLES
const ITEMS_PER_PAGE = 5; // Adjust this number as needed
let currentPage = {
    pending: 1,
    toreceive: 1,
    completed: 1,
    cancelled: 1
};
let totalPages = {
    pending: 1,
    toreceive: 1,
    completed: 1,
    cancelled: 1
};
let allOrdersData = {
    pending: {},
    toreceive: {},
    completed: {},
    cancelled: {}
};

// Load orders when page opens
document.addEventListener('DOMContentLoaded', function () {
    fetchOrders('pending');
    filterOrders('pending');
});

// Get orders from server
function fetchOrders(status) {
    const container = document.getElementById(status + '-orders');

    if (container) {
        container.innerHTML = '<div class="loading">Loading orders...</div>';
    }

    // Return the fetch promise so we can use . then() when calling it
    return fetch('./Backend/fetch-checkoutOrders.php? status=' + status, {
        method: 'GET',
        headers: { 'Content-Type': 'application/json' }
    })
        .then(response => {
            if (!response.ok) throw new Error('Network response was not ok');
            return response.json();
        })
        .then(data => {
            console.log(`Fetch response for ${status}:`, data);

            if (data.success) {
                allOrdersData[status] = data.orders;
                ordersData = { ...ordersData, ...data. orders };
                
                const orderCount = Object.keys(data.orders).length;
                totalPages[status] = Math.ceil(orderCount / ITEMS_PER_PAGE);
                currentPage[status] = 1;
                
                renderOrders(status);
                
                return data; // Return the data
            } else {
                if (container) {
                    container.innerHTML = `<div class="error-message">${data.message || 'Failed to load orders'}</div>`;
                }
                throw new Error(data.message || 'Failed to load orders');
            }
        })
        .catch(error => {
            console.error('Error fetching orders:', error);
            if (container) {
                container.innerHTML = '<div class="error-message">Error loading orders.  Please try again later.</div>';
            }
            throw error;
        });
}
// Display orders on page
// New function to render orders with pagination
function renderOrders(status) {
    const container = document.getElementById(status + '-orders');

    if (!container) {
        console.error('Container not found for status:', status);
        return;
    }

    const orders = allOrdersData[status];

    if (!orders || Object.keys(orders).length === 0) {
        container.innerHTML = `<div class="no-orders">No ${status} orders found</div>`;
        return;
    }

    // Calculate pagination
    const orderEntries = Object.entries(orders);
    const totalOrders = orderEntries.length;
    const reversedEntries = orderEntries.reverse(); //order show newest first (decrement)
    const startIndex = (currentPage[status] - 1) * ITEMS_PER_PAGE;
    const endIndex = startIndex + ITEMS_PER_PAGE;
    // const ordersToDisplay = orderEntries.slice(startIndex, endIndex);
    const ordersToDisplay = reversedEntries.slice(startIndex, endIndex);

    // Clear container
    container.innerHTML = '';

    // Create wrapper for orders
    const ordersWrapper = document.createElement('div');
    ordersWrapper.className = 'orders-wrapper';

    // Render each order card
    ordersToDisplay.forEach(([orderId, order]) => {
        const orderCard = document.createElement('div');
        orderCard.className = 'product-card';
        orderCard.onclick = function () {
            openCheckoutModal(orderId);
        };

        const imagesDiv = document.createElement('div');
        imagesDiv.className = 'product-images';

        const maxImagesToShow = Math.min(3, order.items.length);

        for (let i = 0; i < maxImagesToShow; i++) {
            const img = document.createElement('img');
            const imageSrc = order.items[i].image;
            img.src = imageSrc && imageSrc !== 'placeholder-image.jpg' ? imageSrc : 'assets/images/placeholder-image.jpg';
            img.alt = order.items[i].product_name;
            img.className = 'product-image';
            img.onerror = function () {
                this.src = 'assets/images/placeholder-image.jpg';
            };
            imagesDiv.appendChild(img);
        }

        if (order.items.length > 1) {
            const countBadge = document.createElement('div');
            countBadge.className = 'items-count-badge';
            countBadge.textContent = order.items.length;
            imagesDiv.appendChild(countBadge);
        }

        const infoDiv = document.createElement('div');
        infoDiv.className = 'product-info';

        const summary = document.createElement('h3');
        summary.className = 'order-summary';
        summary.textContent = `Order #${order.checkout_id}`;

        const details = document.createElement('p');
        details.className = 'product-details';
        details.textContent = order.items.length > 1
            ? `Multiple Items - ${order.items.length} Products`
            : order.items[0].product_name;
            
        // Shipping fee line
        const shipping = document.createElement('p');
        shipping.className = 'shipping-fee';
        shipping.textContent = `Shipping Fee: ₱${parseFloat(order.shipping_fee || 0).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        })}`;

        const total = document.createElement('p');
        total.className = 'total-items';
        total.textContent = `Total: ₱${Math.round(
            parseFloat(order.total) - (parseFloat(order.amount_paid) || 0)
        ).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

        infoDiv.appendChild(summary);
        infoDiv.appendChild(details);
        infoDiv.appendChild(shipping); 
        infoDiv.appendChild(total);

        const statusBadge = document.createElement('div');
        statusBadge.className = `status-badge status-${status.toLowerCase()}`;

        const statusTexts = {
            'pending': 'Pending',
            'toreceive': 'To Receive',
            'completed': 'Completed',
            'cancelled': 'Cancelled'
        };
        statusBadge.textContent = statusTexts[status] || status.charAt(0).toUpperCase() + status.slice(1);

        orderCard.appendChild(imagesDiv);
        orderCard.appendChild(infoDiv);
        orderCard.appendChild(statusBadge);
        ordersWrapper.appendChild(orderCard);
    });

    container.appendChild(ordersWrapper);

    // Add pagination controls (UPDATED WITH PAGE NUMBERS)
    if (totalPages[status] > 1) {
        const paginationDiv = document.createElement('div');
        paginationDiv.className = 'pagination-controls';

        // Previous button
        const prevBtn = document.createElement('button');
        prevBtn.className = 'pagination-btn prev-btn';
        prevBtn.disabled = currentPage[status] === 1;
        prevBtn.onclick = () => {
            if (currentPage[status] > 1) {
                currentPage[status]--;
                renderOrders(status);
            }
        };
        paginationDiv.appendChild(prevBtn);

        // Page numbers container
        const pageNumbersDiv = document.createElement('div');
        pageNumbersDiv.className = 'page-numbers';

        // Calculate which page numbers to show
        let startPage = Math.max(1, currentPage[status] - 2);
        let endPage = Math.min(totalPages[status], currentPage[status] + 2);

        // Adjust if we're at the beginning or end
        if (currentPage[status] <= 3) {
            endPage = Math.min(5, totalPages[status]);
        }
        if (currentPage[status] >= totalPages[status] - 2) {
            startPage = Math.max(1, totalPages[status] - 4);
        }

        // First page + ellipsis if needed
        if (startPage > 1) {
            const firstBtn = document.createElement('button');
            firstBtn.className = 'pagination-btn';
            firstBtn.textContent = '1';
            firstBtn.onclick = () => {
                currentPage[status] = 1;
                renderOrders(status);
            };
            pageNumbersDiv.appendChild(firstBtn);

            if (startPage > 2) {
                const ellipsis = document.createElement('span');
                ellipsis.className = 'page-ellipsis';
                ellipsis.textContent = '...';
                pageNumbersDiv.appendChild(ellipsis);
            }
        }

        // Middle page numbers
        for (let i = startPage; i <= endPage; i++) {
            const pageBtn = document.createElement('button');
            pageBtn.className = 'pagination-btn';
            if (i === currentPage[status]) {
                pageBtn.classList.add('active');
            }
            pageBtn.textContent = i;
            pageBtn.onclick = () => {
                currentPage[status] = i;
                renderOrders(status);
            };
            pageNumbersDiv.appendChild(pageBtn);
        }

        // Last page + ellipsis if needed
        if (endPage < totalPages[status]) {
            if (endPage < totalPages[status] - 1) {
                const ellipsis = document.createElement('span');
                ellipsis.className = 'page-ellipsis';
                ellipsis.textContent = '...';
                pageNumbersDiv.appendChild(ellipsis);
            }

            const lastBtn = document.createElement('button');
            lastBtn.className = 'pagination-btn';
            lastBtn.textContent = totalPages[status];
            lastBtn.onclick = () => {
                currentPage[status] = totalPages[status];
                renderOrders(status);
            };
            pageNumbersDiv.appendChild(lastBtn);
        }

        paginationDiv.appendChild(pageNumbersDiv);

        // Next button
        const nextBtn = document.createElement('button');
        nextBtn.className = 'pagination-btn next-btn';
        nextBtn.disabled = currentPage[status] === totalPages[status];
        nextBtn.onclick = () => {
            if (currentPage[status] < totalPages[status]) {
                currentPage[status]++;
                renderOrders(status);
            }
        };
        paginationDiv.appendChild(nextBtn);

        container.appendChild(paginationDiv);
    }
}

function scrollToTop() {
    const mainContent = document.querySelector('.main-content');
    if (mainContent) {
        mainContent.scrollTop = 0;
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
}


// Switch between order tabs
function filterOrders(status) {
    console.log('Filtering orders for status:', status);

    document.querySelectorAll('.order-section').forEach(section => {
        section.classList.remove('active');
    });

    const targetContainer = document.getElementById(status + '-orders');
    if (targetContainer) {
        targetContainer.classList.add('active');
    }

    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });

    const targetTab = document.getElementById(status + '-tab');
    if (targetTab) {
        targetTab.classList.add('active');
    }

    // Check if orders already loaded
    if (allOrdersData[status] && Object.keys(allOrdersData[status]).length > 0) {
        renderOrders(status);
    } else {
        fetchOrders(status);
    }
}

function cancelOrderSuccess(status) {
    fetchOrders('pending');
    fetchOrders('cancelled');
}

function markAsReceivedSuccess() {
    fetchOrders('toreceive');
    fetchOrders('completed');
}

const originalMarkAsReceived = window.markAsReceived;
window.markAsReceived = function() {
    if (!currentOrderId) {
        alert('No order selected');
        return;
    }

    fetch('./Backend/mark-as-received.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ checkout_id: currentOrderId })
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                closeCheckoutModal();
                delete ordersData[currentOrderId];
                
                // Refresh both tabs
                fetchOrders('toreceive');
                fetchOrders('completed');
                
                setTimeout(() => {
                    filterOrders('completed');
                }, 500);
            } else {
                showToast('Failed to mark order as received: ' + data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error marking order as received:', error);
            showToast('Error updating order status. Please try again later.', 'error');
        });
};

// Update existing confirm cancel order function
const originalConfirmCancelOrder = window.confirmCancelOrder;
window.confirmCancelOrder = function() {
    if (!selectedCancelReason) {
        alert('Please select a reason for cancellation');
        return;
    }

    fetch('./Backend/cancel-orders.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            checkout_id: currentOrderId,
            cancel_reason: selectedCancelReason
        })
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                closeCancelModal();
                closeCheckoutModal();
                
                // Refresh both tabs
                fetchOrders('pending');
                fetchOrders('cancelled');
            } else {
                alert('Failed to cancel order: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error cancelling order:', error);
            alert('Error cancelling order. Please try again later.');
        });
};

// Format date for pickup/delivery
function formatPayMethodDate(dateString) {
    if (!dateString) return '';

    const endDate = new Date(dateString);
    const startDate = new Date(endDate);
    startDate.setDate(endDate.getDate() - 3);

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


// Open order details popup
function openCheckoutModal(orderId) {
    currentOrderId = orderId;
    const orderData = ordersData[orderId];

    if (!orderData) {
        console.error('Order not found:', orderId);
        return;
    }

    const modalTitle = document.getElementById('modal-title');
    const modalDetails = document.getElementById('modal-product-details');
    const modalActions = document.getElementById('modal-actions');

    // modalTitle.textContent = `Order #${orderData.checkout_id}`;

    let modalContent = '';

    modalContent = '<div class="products-list">';

    orderData.items.forEach(item => {
        const imageSrc = item.image && item.image !== 'placeholder-image.jpg'
            ? item.image
            : 'assets/images/placeholder-image.jpg';

        modalContent += `
            <div class="product-item">
                <img src="${imageSrc}" alt="${item.product_name}" class="product-item-image" 
                     onerror="this.src='assets/images/placeholder-image.jpg'" />
                <div class="product-item-info">
                    <div class="product-item-name">${item.product_name}</div>
                    ${item.product_brand ? `<div class="product-item-details">${item.product_brand}</div>` : ''}
                    <div class="product-item-details">
                        ${item.selected_size ? `Size: ${item.selected_size}` : ''} 
                        ${item.selected_color ? `Color: ${item.selected_color.split('|')[0]}` : ''}
                    </div>
                    ${item.general_customization ? `<div class="product-item-details">Customization: ${item.general_customization}</div>` : ''}
                    <div class="product-item-quantity">Qty: ${item.quantity}x</div>
                </div>
                <div class="product-item-price">₱${parseFloat(item.product_price).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</div>
            </div>
        `;
    });

    modalContent += '</div>';

    // ✅ Check if order uses PayLater (Xendit or Coupon)
    const isPayLater = orderData.has_paylater === true || orderData.has_paylater === 1;
    const payLaterType = orderData.paylater_type; // 'xendit' or 'coupon'
    const payLaterStatus = orderData.paylater_status || 'PENDING';

    const payLaterPending = isPayLater && (
        payLaterStatus === 'PENDING' ||
        payLaterStatus === 'pending' ||
        payLaterStatus === 'UNPAID' ||
        payLaterStatus === 'unpaid'
    );

    const payLaterPaid = isPayLater && (
        payLaterStatus === 'PAID' ||
        payLaterStatus === 'paid'
    );

    modalContent += `
        <div class="order-summary-section">
            <div class="product-detail-item">
                <span class="detail-label">Order ID:</span>
                <span class="detail-value">#${orderData.checkout_id}</span>
            </div>
            <div class="product-detail-item">
                <span class="detail-label">Order Date:</span>
                <span class="detail-value">${new Date(orderData.created_at).toLocaleDateString()}</span>
            </div>
            ${orderData.payMethod_date ? `
                <div class="product-detail-item payMethod-info">
                    <span class="detail-label">Get by:</span>
                    <span class="detail-value payMethod-date">${formatPayMethodDate(orderData.payMethod_date)}</span>
                </div>
            ` : ''}
            <div class="product-detail-item">
                <span class="detail-label">Payment Method:</span>
                <span class="detail-value">${orderData.payment_method.toUpperCase()}</span>
            </div>
            
            ${isPayLater ? `
                <div class="product-detail-item paylater-info" style="background: ${payLaterPending ? '#fff3cd' : '#d4edda'}; padding: 10px; border-radius: 6px; margin: 8px 0;">
                    <span class="detail-label" style="font-weight: 600; color: ${payLaterPending ? '#856404' : '#155724'};">
                        💳 PayLater ${payLaterType === 'coupon' ? '(Coupon)' : '(Xendit)'} Status:
                    </span>
                    <span class="detail-value" style="font-weight: 600; color: ${payLaterPending ? '#856404' : '#155724'};">
                        ${payLaterStatus}
                    </span>
                </div>
                ${payLaterPending ? `
                    <div class="paylater-warning" style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 12px; margin: 10px 0; border-radius: 4px;">
                        <div style="color: #856404; font-weight: 600; margin-bottom: 6px;">⚠️ Action Required</div>
                        <div style="color: #856404; font-size: 14px; line-height: 1.5;">
                            You used <strong>PayLater ${payLaterType === 'coupon' ? 'Coupon' : ''}</strong> for this order. 
                            ${payLaterType === 'coupon'
                    ? `<br><strong>Due Date:</strong> ${orderData.coupon_due_date ? new Date(orderData.coupon_due_date).toLocaleDateString() : 'Not set'}<br>`
                    : ''
                }
                            Please check your <strong>PayLater Orders</strong> in the dashboard to complete your payment.
                        </div>
                    </div>
                ` : ''}
            ` : ''}
            
            ${(orderData.payment_method.toLowerCase() === 'gcash-pickup' || orderData.payment_method.toLowerCase() === 'cash-pickup') ? `
                <div class="product-detail-item">
                    <span class="detail-label">Seller Infos:</span>
                    <span class="detail-value">${orderData.pickup_location || 'N/A'}</span>
                </div>
            ` : ''}
            ${orderData.receipt_image ? `
                <div class="product-detail-item">
                   <button class="detail-label" style="background: #635942ff; padding: 5px; color: #f1edecff; width: 120px; border-radius: 5px;" onclick="payReceipt()">Show Receipt</button>
                </div>
            ` : ''}
            ${orderData.customization_fee && parseFloat(orderData.customization_fee) > 0 ? `
                <div class="product-detail-item">
                     <span class="detail-label">Subtotal:</span>
                     <span class="detail-value">₱${parseFloat(orderData.subtotal).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</span>
                </div>
                <div class="product-detail-item">
                    <span class="detail-label">Customization Fee:</span>
                    <span class="detail-value">₱${parseFloat(orderData.customization_fee).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</span>
                 </div>
            ` : ''}
                ${orderData.total && parseFloat(orderData.total) > 0 ? `
                    <div class="product-detail-item">
                        <span class="detail-label">Total Price:</span>
                        <span class="detail-value" style="color: green">₱${parseFloat(orderData.total).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</span>
                    </div>
                ` : `
                    <div class="product-detail-item">
                        <span class="detail-label">Total Price:</span>
                        <span class="detail-value">₱0.00</span>
                    </div>
                `}
            ${orderData.shipping_fee && parseFloat(orderData.shipping_fee) > 0 ? `
                    <div class="product-detail-item">
                        <span class="detail-label">Shipping Fee:</span>
                        <span class="detail-value" style="color: #5da709ff">+₱${parseFloat(orderData.shipping_fee).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</span>
                    </div>
                ` : `
                    <div class="product-detail-item">
                        <span class="detail-label">Shipping Fee:</span>
                        <span class="detail-value">₱0.00</span>
                    </div>
                `}
                ${orderData.amount_paid && parseFloat(orderData.amount_paid) > 0 ? `
                    <div class="product-detail-item">
                        <span class="detail-label">Amount Paid ${isPayLater ? '(PayLater)' : ''}:</span>
                        <span class="detail-value" style="color: red">-₱${Math.round(parseFloat(orderData.amount_paid)).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</span>
                    </div>
                ` : `
                    <div class="product-detail-item">
                        <span class="detail-label">Amount Paid:</span>
                        <span class="detail-value">₱0.00</span>
                    </div>
                `}
                <div class="product-detail-item">
                    <span class="detail-label">Total Payment:</span>
                    <span class="detail-value" style="color: green; font-weight: medium;">₱${Math.round(
                    parseFloat(orderData.total) +
                    (parseFloat(orderData.shipping_fee) || 0) - (parseFloat(orderData.amount_paid) || 0)
                ).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</span>
                </div>
    `;

    if (orderData.status.toLowerCase() === 'cancelled' && orderData.decline_reason) {
        modalContent += `
            <div class="product-detail-item decline-reason">
                <span class="detail-label">Decline Reason:</span>
                <span class="detail-value decline-reason-text">${orderData.decline_reason}</span>
            </div>
        `;
    }

    if (orderData.status.toLowerCase() === 'cancelled' && orderData.cancel_reason) {
        modalContent += `
            <div class="product-detail-item cancel-reason">
                <span class="detail-label">Cancel Reason:</span>
                <span class="detail-value cancel-reason-text">${orderData.cancel_reason}</span>
            </div>
        `;
    }

    modalContent += '</div>';
    modalDetails.innerHTML = modalContent;

    const status = orderData.status.toLowerCase();
    console.log('Order status:', status);

    // ✅ Modified action buttons to include PayLater warning for pending orders
    if (status === 'pending') {
        if (payLaterPending) {
            modalActions.innerHTML = `
                <div class="paylater-pending-actions" style="width: 100%;">
                    <div class="status-message" style="text-align: center; padding: 12px; background: #fff3cd; color: #856404; border-radius: 8px; font-weight: 600; margin-bottom: 10px;">
                        ⏳ PayLater Payment Pending - Check Dashboard
                    </div>
                    <button class="btn btn-cancel" onclick="cancelOrder()">Cancel Order</button>
                </div>
            `;
        } else {
            modalActions.innerHTML = '<button class="btn btn-cancel" onclick="cancelOrder()">Cancel Order</button>';
        }
    } else if (status === 'to receive') {
        if (payLaterPending) {
            modalActions.innerHTML = `
                <div class="status-message" style="text-align: center; padding: 12px; background: #fff3cd; color: #856404; border-radius: 8px; font-weight: 600;">
                    💳 Complete PayLater Payment in Dashboard
                </div>
            `;
        } else {
            modalActions.innerHTML = '<div class="status-message" style="text-align: center; padding: 12px; background: #dac995ff; color: #856404; border-radius: 8px; font-weight: 600;">⏳ Processing your order...</div>';
        }
    } else if (status === 'completed') {
        // ✅ FIXED: Only show "Received" button for status "Completed"
        // Don't show upload receipt button if PayLater is pending
        if (payLaterPending) {
            modalActions.innerHTML = 
                // <div class="status-message" style="text-align: center; padding: 12px; background: #fff3cd; color: #856404; border-radius: 8px; font-weight: 600; margin-bottom: 10px;">
                //     💳 Complete PayLater Payment Before Confirming Receipt
                // </div>
                 `<button class="btn btn-received" onclick="markAsReceived()" disabled style="opacity: 0.5; cursor: not-allowed;">Received</button>`;
        } else {
            modalActions.innerHTML = 
            // <button class="btn btn-receipt" style="background: #3f495fff; color: #f1edecff;" onclick="payReceipt()">Upload Receipt</button>
            `
                <button class="btn btn-received" onclick="markAsReceived()">Received</button>`;
        }
    } else if (status === 'completed-order') {
        // ✅ FIXED: For "Completed-Order" status, only show Rate/Edit Rating and Reorder buttons
        // Check has_feedback properly 
        const hasFeedback = orderData.has_feedback == 1 ||
            orderData.has_feedback === 1 ||
            orderData.has_feedback === '1';

        console.log('🔍 Order feedback status:', {
            checkout_id: orderData.checkout_id,
            has_feedback: orderData.has_feedback,
            has_feedback_type: typeof orderData.has_feedback,
            hasFeedback: hasFeedback
        });

        // Show Edit Rating button if already rated, Rate button if not
        if (hasFeedback) {
            modalActions.innerHTML = `
                <button class="btn btn-edit-rating" onclick="editRating()">Edit Rating</button>
                <button class="btn btn-reorder" onclick="reorderProduct()">Reorder</button>
            `;
        } else {
            modalActions.innerHTML = `
                <button class="btn btn-rate" onclick="openRatingModal()">Rate</button>
                <button class="btn btn-reorder" onclick="reorderProduct()">Reorder</button>
            `;
        }
    } else if (status === 'cancelled' || status === 'cancelled-order') {
        modalActions.innerHTML = '<button class="btn btn-reorder" onclick="reorderProduct()">Reorder</button>';
    } else {
        modalActions.innerHTML = '';
        console.warn('Unknown status:', orderData.status);
    }

    document.getElementById('orderModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}
// =====================================================
// RATING MEDIA UPLOAD FUNCTIONS
// =====================================================

// Initialize file preview when rating modal opens
let ratingMediaFiles = [];

function initializeRatingMediaPreview() {
    const fileInput = document.getElementById('ratingMediaInput');
    const previewContainer = document.getElementById('ratingMediaPreview');
    
    if (!fileInput || !previewContainer) return;
    
    fileInput.addEventListener('change', function(e) {
        const newFiles = Array.from(e.target.files);
        
        // Validate file limits
        const imageCount = ratingMediaFiles.filter(f => f.type.startsWith('image/')).length + 
                          newFiles.filter(f => f.type.startsWith('image/')).length;
        const videoCount = ratingMediaFiles.filter(f => f.type.startsWith('video/')).length + 
                          newFiles.filter(f => f.type.startsWith('video/')).length;
        
        if (imageCount > 5) {
            showToast('Maximum 5 images allowed', 'warning');
            fileInput.value = '';
            return;
        }
        
        if (videoCount > 2) {
            showToast('Maximum 2 videos allowed', 'warning');
            fileInput.value = '';
            return;
        }
        
        // Validate individual file sizes
        for (const file of newFiles) {
            if (file.size > 10 * 1024 * 1024) {
                showToast(`File ${file.name} is too large (Max 10MB)`, 'error');
                fileInput.value = '';
                return;
            }
        }
        
        // Add new files to array
        ratingMediaFiles = [...ratingMediaFiles, ...newFiles];
        
        // Clear input
        fileInput.value = '';
        
        // Render preview
        renderRatingMediaPreview();
    });
}

// Render media preview
function renderRatingMediaPreview() {
    const previewContainer = document.getElementById('ratingMediaPreview');
    if (!previewContainer) return;
    
    previewContainer.innerHTML = '';
    
    if (ratingMediaFiles.length === 0) {
        return;
    }
    
    ratingMediaFiles.forEach((file, index) => {
        const reader = new FileReader();
        const previewItem = document.createElement('div');
        previewItem.className = 'rating-media-preview-item';
        previewItem.style.cssText = `
            position: relative; 
            width: 90px; 
            height: 90px; 
            border-radius: 8px; 
            overflow: hidden; 
            border: 2px solid #8B4513;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        `;
        
        reader.onload = function(e) {
            if (file.type.startsWith('image/')) {
                previewItem.innerHTML = `
                    <img src="${e.target.result}" 
                         style="width: 100%; height: 100%; object-fit: cover;"
                         alt="Preview ${index + 1}">
                    <button onclick="removeRatingFile(${index})" 
                            class="remove-media-btn"
                            style="position: absolute; top: 4px; right: 4px; 
                                   background: rgba(220, 53, 69, 0.9); color: white; 
                                   border: none; border-radius: 50%; width: 24px; 
                                   height: 24px; cursor: pointer; font-size: 14px;
                                   font-weight: bold; display: flex; align-items: center;
                                   justify-content: center; transition: all 0.2s;"
                            onmouseover="this.style.background='rgba(220, 53, 69, 1)'; this.style.transform='scale(1.1)'"
                            onmouseout="this.style.background='rgba(220, 53, 69, 0.9)'; this.style.transform='scale(1)'">×</button>
                `;
            } else if (file.type.startsWith('video/')) {
                previewItem.innerHTML = `
                    <video style="width: 100%; height: 100%; object-fit: cover;">
                        <source src="${e.target.result}" type="${file.type}">
                    </video>
                    <div style="position: absolute; top: 50%; left: 50%; 
                               transform: translate(-50%, -50%); color: white; 
                               font-size: 28px; text-shadow: 0 2px 4px rgba(0,0,0,0.5);
                               pointer-events: none;">▶</div>
                    <div style="position: absolute; bottom: 4px; left: 4px; right: 4px;
                               background: rgba(0,0,0,0.7); color: white; font-size: 9px;
                               padding: 2px 4px; border-radius: 3px; text-align: center;">VIDEO</div>
                    <button onclick="removeRatingFile(${index})" 
                            class="remove-media-btn"
                            style="position: absolute; top: 4px; right: 4px; 
                                   background: rgba(220, 53, 69, 0.9); color: white; 
                                   border: none; border-radius: 50%; width: 24px; 
                                   height: 24px; cursor: pointer; font-size: 14px;
                                   font-weight: bold; display: flex; align-items: center;
                                   justify-content: center; transition: all 0.2s;"
                            onmouseover="this.style.background='rgba(220, 53, 69, 1)'; this.style.transform='scale(1.1)'"
                            onmouseout="this.style.background='rgba(220, 53, 69, 0.9)'; this.style.transform='scale(1)'">×</button>
                `;
            }
        };
        
        reader.readAsDataURL(file);
        previewContainer.appendChild(previewItem);
    });
}

// Remove file from preview
function removeRatingFile(index) {
    ratingMediaFiles.splice(index, 1);
    renderRatingMediaPreview();
    showToast('File removed', 'info');
}

window.removeRatingFile = removeRatingFile;

// Close order details popup
function closeCheckoutModal() {
    document.getElementById('orderModal').classList.remove('show');
    document.body.style.overflow = 'auto';
}

// Open cancel order popup
function openCancelModal() {
    closeCheckoutModal();
    document.getElementById('cancelModal').classList.add('show');
    document.body.style.overflow = 'hidden';

    document.getElementById('cancelReasonForm').reset();
    selectedCancelReason = '';
    document.getElementById('confirmCancelBtn').disabled = true;

    document.querySelectorAll('.cancel-reason-option').forEach(option => {
        option.classList.remove('selected');
    });
}

// Close cancel popup
function closeCancelModal() {
    document.getElementById('cancelModal').classList.remove('show');
    document.body.style.overflow = 'auto';
}

// Track selected cancel reason
document.addEventListener('DOMContentLoaded', function () {
    const cancelReasons = document.querySelectorAll('input[name="cancel_reason"]');
    const confirmBtn = document.getElementById('confirmCancelBtn');

    if (confirmBtn) {
        cancelReasons.forEach(radio => {
            radio.addEventListener('change', function () {
                selectedCancelReason = this.value;
                confirmBtn.disabled = false;

                document.querySelectorAll('.cancel-reason-option').forEach(option => {
                    option.classList.remove('selected');
                });
                this.closest('.cancel-reason-option').classList.add('selected');
            });
        });
    }
});


// Send cancel request to server
function confirmCancelOrder() {
    if (!selectedCancelReason) {
        alert('Please select a reason for cancellation');
        return;
    }

    fetch('./Backend/cancel-orders.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            checkout_id: currentOrderId,
            cancel_reason: selectedCancelReason
        })
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                closeCancelModal();
                closeCheckoutModal();
                fetchOrders('pending');
                fetchOrders('cancelled');
            } else {
                alert('Failed to cancel order: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error cancelling order:', error);
            alert('Error cancelling order. Please try again later.');
        });
}

// Start cancel process
function cancelOrder() {
    openCancelModal();
}

// Mark order as received
function markAsReceived() {
    if (!currentOrderId) {
        alert('No order selected');
        return;
    }

    fetch('./Backend/mark-as-received.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ checkout_id: currentOrderId })
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                closeCheckoutModal();
                delete ordersData[currentOrderId];
                fetchOrders('toreceive');
                fetchOrders('completed');
                setTimeout(() => {
                    filterOrders('completed');
                }, 500);
            } else {
                showToast('Failed to mark order as received: ' + data.message, 'error');
            }
        })
        .catch(error => {
            console.error('Error marking order as received:', error);
            showToast('Error updating order status. Please try again later.', 'error');
        });
}

// Open receipt modal for payment proof upload
function payReceipt() {
    if (!currentOrderId) {
        showToast('No order selected', 'error');
        return;
    }

    const orderData = ordersData[currentOrderId];
    if (!orderData) {
        showToast('Order data not found', 'error');
        return;
    }

    closeCheckoutModal();
    openReceiptModal(orderData);
}

// Open receipt upload modal
function openReceiptModal(orderData) {
    const modal = document.getElementById('receiptModal');
    if (!modal) {
        console.error('Receipt modal not found');
        return;
    }

    // Populate order details
    document.getElementById('receiptOrderId').textContent = '#' + orderData.checkout_id;
    document.getElementById('receiptTotal').textContent = '₱' + parseFloat(orderData.total).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    document.getElementById('receiptPaymentMethod').textContent = orderData.payment_method.toUpperCase();

    // Check if receipt already exists
    if (orderData.receipt_image && orderData.receipt_image.trim() !== '') {
        // Show existing receipt
        showExistingReceipt(orderData.receipt_image);
    } else {
        // Show upload section
        document.getElementById('receiptImagePreview').style.display = 'none';
        document.getElementById('receiptImagePreview').src = '';
        document.getElementById('receiptFileInput').value = '';
        document.getElementById('receiptUploadSection').style.display = 'block';
        document.getElementById('receiptImageContainer').style.display = 'none';
        document.getElementById('receiptExistingContainer').style.display = 'none';
        
        const submitBtn = document.getElementById('btnSubmitReceipt');
        if (submitBtn) {
            submitBtn.style.display = 'block';
            submitBtn.disabled = false;
        }
    }

    modal.classList.add('show');
    document.body.style.overflow = 'hidden';
}

// Show existing uploaded receipt
function showExistingReceipt(receiptPath) {
    document.getElementById('receiptUploadSection').style.display = 'none';
    document.getElementById('receiptImageContainer').style.display = 'none';
    
    // Show existing receipt container
    const existingContainer = document.getElementById('receiptExistingContainer');
    if (existingContainer) {
        existingContainer.style.display = 'block';
        
        const existingImage = document.getElementById('receiptExistingImage');
        if (existingImage) {
            // Fix image path
            let imagePath = receiptPath;
            if (!imagePath.startsWith('http') && !imagePath.startsWith('./') && !imagePath.startsWith('../')) {
                imagePath = './' + imagePath;
            }
            existingImage.src = imagePath;
        }
    }
    
    // Hide submit button
    const submitBtn = document.getElementById('btnSubmitReceipt');
    if (submitBtn) {
        submitBtn.style.display = 'none';
    }
    
    // showToast('Payment proof already uploaded', 'info');
}

// Close receipt modal
function closeReceiptModal() {
    const modal = document.getElementById('receiptModal');
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = 'auto';
    }
}

// Handle receipt image selection
function handleReceiptImageSelect(event) {
    const file = event.target.files[0];
    if (!file) return;

    // Validate file type
    const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    if (!validTypes.includes(file.type)) {
        showToast('Please select a valid image file (JPG, PNG, or GIF)', 'error');
        event.target.value = '';
        return;
    }

    // Validate file size (max 5MB)
    const maxSize = 5 * 1024 * 1024; // 5MB
    if (file.size > maxSize) {
        showToast('Image size must be less than 5MB', 'error');
        event.target.value = '';
        return;
    }

    // Preview the image
    const reader = new FileReader();
    reader.onload = function(e) {
        const preview = document.getElementById('receiptImagePreview');
        preview.src = e.target.result;
        preview.style.display = 'block';
        document.getElementById('receiptUploadSection').style.display = 'none';
        document.getElementById('receiptImageContainer').style.display = 'block';
    };
    reader.readAsDataURL(file);
}

// Remove receipt image
function removeReceiptImage() {
    document.getElementById('receiptImagePreview').style.display = 'none';
    document.getElementById('receiptImagePreview').src = '';
    document.getElementById('receiptFileInput').value = '';
    document.getElementById('receiptUploadSection').style.display = 'block';
    document.getElementById('receiptImageContainer').style.display = 'none';
}

// Submit receipt with payment proof
function submitReceipt() {
    const fileInput = document.getElementById('receiptFileInput');
    
    if (!fileInput.files || fileInput.files.length === 0) {
        showToast('Please upload a payment proof image', 'warning');
        return;
    }

    const formData = new FormData();
    formData.append('checkout_id', currentOrderId);
    formData.append('receipt_image', fileInput.files[0]);

    const submitBtn = document.getElementById('btnSubmitReceipt');
    const originalText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = '📤 Uploading...';

    fetch('./Backend/upload-receipt.php', {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Payment proof uploaded successfully!', 'success');
                
                // Update the order data with the receipt path
                if (ordersData[currentOrderId]) {
                    ordersData[currentOrderId].receipt_image = data.receipt_path;
                }
                
                closeReceiptModal();
                fetchOrders('toreceive');
            } else {
                throw new Error(data.message || 'Failed to upload receipt');
            }
        })
        .catch(error => {
            console.error('Error uploading receipt:', error);
            showToast('❌ ' + error.message, 'error');
        })
        .finally(() => {
            submitBtn.disabled = false;
            submitBtn.textContent = originalText;
        });
}


// Open rating popup
function openRatingModal() {
    closeCheckoutModal();
    document.getElementById('ratingModal').classList.add('show');

    currentRating = 0;
    document.querySelectorAll('.star').forEach(star => {
        star.classList.remove('active');
    });
    document.getElementById('rating-comment').value = '';
    
    // Reset file input and preview
    const fileInput = document.getElementById('ratingMediaInput');
    const previewContainer = document.getElementById('ratingMediaPreview');
    if (fileInput) fileInput.value = '';
    if (previewContainer) previewContainer.innerHTML = '';
    
    // Initialize file preview
    initializeRatingMediaPreview();
}

// Close rating popup
function closeRatingModal() {
    document.getElementById('ratingModal').classList.remove('show');
    document.body.style.overflow = 'auto';

    // Reset edit state
    isEditingRating = false;
    existingFeedbackData = null;
    
    // Reset modal title and button text
    const modalTitle = document.querySelector('#ratingModal .modal-title');
    if (modalTitle) {
        modalTitle.textContent = 'Rate Your Order';
    }
    
    const submitBtn = document.querySelector('.btn-rate');
    if (submitBtn) {
        submitBtn.textContent = 'Submit Rating';
        submitBtn.removeAttribute('data-editing');
    }
}

// Edit existing rating
window.editRating = function() {
    if (!currentOrderId) {
        showToast('No order selected', 'error');
        return;
    }
    
    console.log('📝 Editing rating for order:', currentOrderId);
    
    // Set edit mode BEFORE any async operations
    isEditingRating = true;
    
    // Fetch existing feedback
    fetch(`./Backend/get-existing-feedback.php?checkout_id=${currentOrderId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.feedback) {
                existingFeedbackData = data.feedback;
                
                console.log('📋 Existing feedback loaded:', existingFeedbackData);
                
                // Close checkout modal first
                closeCheckoutModal();
                
                // Open rating modal
                document.getElementById('ratingModal').classList.add('show');
                document.body.style.overflow = 'hidden';
                
                // Change modal title and button text
                const modalTitle = document.querySelector('#ratingModal .modal-title');
                if (modalTitle) {
                    modalTitle.textContent = 'Update your Rating';
                }
                
                const submitBtn = document.querySelector('.btn-rate');
                if (submitBtn) {
                    submitBtn.textContent = 'Update Rating';
                    submitBtn.setAttribute('data-editing', 'true');
                }
                
                // Pre-fill rating stars
                if (data.feedback.rating) {
                    currentRating = Math.floor(data.feedback.rating);
                    updateStarDisplay(currentRating);
                }
                
                // Pre-fill review text
                const commentBox = document.getElementById('rating-comment');
                if (commentBox && data.feedback.review) {
                    commentBox.value = data.feedback.review;
                }
                
                // Don't convert to File objects, just display URLs             
                // Display existing media as image/video previews (NOT as Files)
                const previewContainer = document.getElementById('ratingMediaPreview');
                if (previewContainer && data.feedback.media && data.feedback.media.length > 0) {
                    previewContainer.innerHTML = ''; // Clear first
                    
                    data.feedback.media.forEach((item, index) => {
                        const previewItem = document.createElement('div');
                        previewItem.className = 'rating-media-preview-item existing-media';
                        previewItem.setAttribute('data-existing-path', item.path);
                        previewItem.style.cssText = `
                            position: relative; 
                            width: 90px; 
                            height: 90px; 
                            border-radius: 8px; 
                            overflow: hidden; 
                            border: 2px solid #8B4513;
                            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
                        `;
                        
                        const mediaUrl = './' + item.path;
                        
                        if (item.type === 'image') {
                            previewItem.innerHTML = `
                                <img src="${mediaUrl}" 
                                     style="width: 100%; height: 100%; object-fit: cover;"
                                     alt="Existing media ${index + 1}"
                                     onerror="this.parentElement.innerHTML='<div style=\\'display:flex;align-items:center;justify-content:center;height:100%;color:#999;font-size:10px;\\'>Failed</div>'">
                                <button onclick="removeExistingMedia(this)" 
                                        class="remove-media-btn"
                                        style="position: absolute; top: 4px; right: 4px; 
                                               background: rgba(220, 53, 69, 0.9); color: white; 
                                               border: none; border-radius: 50%; width: 24px; 
                                               height: 24px; cursor: pointer; font-size: 14px;
                                               font-weight: bold; display: flex; align-items: center;
                                               justify-content: center; transition: all 0.2s;"
                                        onmouseover="this.style.background='rgba(220, 53, 69, 1)'; this.style.transform='scale(1.1)'"
                                        onmouseout="this.style.background='rgba(220, 53, 69, 0.9)'; this.style.transform='scale(1)'">×</button>
                            `;
                        } else if (item.type === 'video') {
                            previewItem.innerHTML = `
                                <video style="width: 100%; height: 100%; object-fit: cover;" muted>
                                    <source src="${mediaUrl}" type="video/mp4">
                                </video>
                                <div style="position: absolute; top: 50%; left: 50%; 
                                           transform: translate(-50%, -50%); color: white; 
                                           font-size: 28px; text-shadow: 0 2px 4px rgba(0,0,0,0.5);
                                           pointer-events: none;">▶</div>
                                <button onclick="removeExistingMedia(this)" 
                                        class="remove-media-btn"
                                        style="position: absolute; top: 4px; right: 4px; 
                                               background: rgba(220, 53, 69, 0.9); color: white; 
                                               border: none; border-radius: 50%; width: 24px; 
                                               height: 24px; cursor: pointer; font-size: 14px;
                                               font-weight: bold; display: flex; align-items: center;
                                               justify-content: center; transition: all 0.2s;"
                                        onmouseover="this.style.background='rgba(220, 53, 69, 1)'; this.style.transform='scale(1.1)'"
                                        onmouseout="this.style.background='rgba(220, 53, 69, 0.9)'; this.style.transform='scale(1)'">×</button>
                            `;
                        }
                        
                        previewContainer.appendChild(previewItem);
                    });
                } else if (previewContainer) {
                    previewContainer.innerHTML = ''; // Clear if no media
                }
                
                // Initialize file preview handlers (for NEW uploads)
                initializeRatingMediaPreview();
                
                console.log('✅ Rating modal opened in EDIT mode');
            } else {
                showToast('Failed to load existing rating', 'error');
                isEditingRating = false;
            }
        })
        .catch(error => {
            console.error('Error loading rating:', error);
            showToast('Error loading rating data', 'error');
            isEditingRating = false;
        });
};

// Function to remove existing media (mark for deletion)
window.removeExistingMedia = function(button) {
    const previewItem = button.closest('.rating-media-preview-item');
    if (previewItem) {
        previewItem.remove();
        // showToast('Existing media removed', 'info');
    }
};

// Handle star clicks
document.querySelectorAll('.star').forEach(star => {
    star.addEventListener('click', function () {
        currentRating = parseInt(this.dataset.rating);

        document.querySelectorAll('.star').forEach((s, index) => {
            if (index < currentRating) {
                s.classList.add('active');
            } else {
                s.classList.remove('active');
            }
        });
    });
});

// Star hover effects
document.addEventListener('DOMContentLoaded', function () {
    const stars = document.querySelectorAll('.star');

    stars.forEach((star) => {
        star.addEventListener('click', function () {
            currentRating = parseInt(this.dataset.rating);
            updateStarDisplay(currentRating);
        });

        star.addEventListener('mouseenter', function () {
            const hoverRating = parseInt(this.dataset.rating);
            updateStarDisplay(hoverRating);
        });
    });

    const starsContainer = document.getElementById('rating-stars');
    if (starsContainer) {
        starsContainer.addEventListener('mouseleave', function () {
            updateStarDisplay(currentRating);
        });
    }
});

// Update star colors
function updateStarDisplay(rating) {
    document.querySelectorAll('.star').forEach((star, index) => {
        if (index < rating) {
            star.classList.add('active');
        } else {
            star.classList.remove('active');
        }
    });
}

// Submit rating to server
function submitRating() {
    const comment = document.getElementById('rating-comment').value;

    if (currentRating === 0) {
        showToast('Please select a rating', 'warning');
        return;
    }

    // Get the actual current order data
    const currentOrder = ordersData[currentOrderId];
    
    // Check has_feedback as number (1), string ("1"), or boolean (true)
    const hasFeedbackInData = currentOrder?. has_feedback == 1 || 
                              currentOrder?.has_feedback === 1 || 
                              currentOrder?.has_feedback === '1';
    
    const isActuallyEditing = isEditingRating || 
                              (existingFeedbackData !== null) || 
                              hasFeedbackInData;

    // DETECT CHANGES IF EDITING
    if (isActuallyEditing && existingFeedbackData) {
        const hasRatingChanged = currentRating !== Math.floor(existingFeedbackData.rating);
        const hasReviewChanged = comment. trim() !== (existingFeedbackData.review || ''). trim();
        
        // Check if media changed
        const existingMediaPaths = [];
        document.querySelectorAll('.rating-media-preview-item.existing-media').forEach(item => {
            const path = item.getAttribute('data-existing-path');
            if (path) existingMediaPaths.push(path);
        });
        
        const originalMediaPaths = (existingFeedbackData.media || []).map(m => m.path);
        const hasMediaRemoved = originalMediaPaths.length !== existingMediaPaths.length;
        const hasNewMedia = ratingMediaFiles.length > 0;
        
        const hasAnyChanges = hasRatingChanged || hasReviewChanged || hasMediaRemoved || hasNewMedia;
        
        // IF NO CHANGES, JUST CLOSE MODAL
        if (! hasAnyChanges) {
            showToast('No changes detected', 'info');
            setTimeout(() => closeRatingModal(), 1000);
            return;
        }
    }

    // debug
    console.log('📝 Submitting rating:', {
        checkout_id: currentOrderId,
        rating: currentRating,
        comment: comment,
        media_count: ratingMediaFiles.length,
        is_edit: isActuallyEditing,
        '---DEBUG---': '---',
        isEditingRating: isEditingRating,
        existingFeedbackData: existingFeedbackData,
        currentOrder: currentOrder,
        has_feedback_value: currentOrder?.has_feedback,
        has_feedback_type: typeof currentOrder?.has_feedback,
        hasFeedbackInData: hasFeedbackInData,
        '🎯 WILL_SEND_TO_BACKEND': isActuallyEditing ?  'EDIT MODE' : 'NEW MODE'
    });

    // Use FormData
    const formData = new FormData();
    formData.append('checkout_id', currentOrderId);
    formData.append('rating', currentRating);
    formData.append('comment', comment);
    formData.append('is_edit', isActuallyEditing ?  'true' : 'false');
    
    // Collect existing media paths (ones that weren't removed)
    const existingMediaPaths = [];
    document.querySelectorAll('.rating-media-preview-item.existing-media'). forEach(item => {
        const path = item.getAttribute('data-existing-path');
        if (path) existingMediaPaths. push(path);
    });

    // Send existing media paths to keep
    if (existingMediaPaths.length > 0) {
        formData.append('existing_media', JSON.stringify(existingMediaPaths));
    }

    // Append media files
    if (ratingMediaFiles && ratingMediaFiles.length > 0) {
        for (let i = 0; i < ratingMediaFiles.length; i++) {
            formData. append('media[]', ratingMediaFiles[i]);
        }
        console.log(`📎 Attaching ${ratingMediaFiles.length} files`);
    }

    // Disable submit button
    const submitBtn = document.querySelector('.btn-rate');
    const originalText = submitBtn?. textContent || '';
    if (submitBtn) {
        submitBtn. disabled = true;
        submitBtn.textContent = isActuallyEditing ? 'Updating...' : 'Submitting...';
    }

    // Send FormData
    fetch('./Backend/submit-rating.php', {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            console.log('✅ Response from backend:', data);
            
            if (data.data) {
                console.log('🔍 Backend says:', {
                    was_edit: data.data.is_edit,
                    message: data.message,
                    products_rated: data.data.products_rated
                });
            }
            
            if (data.success) {
                // Show correct message based on backend response
                const message = data.data && data.data.is_edit ?  
                    'Feedback updated successfully!' : 
                    'Thank you for your feedback!';
                const toastType = data.data && data.data.is_edit ? 'success' : 'success';
                
                showToast(message, toastType);

                // Update has_feedback in ordersData
                if (ordersData[currentOrderId]) {
                    ordersData[currentOrderId].has_feedback = 1;
                    console.log('✅ Updated ordersData[' + currentOrderId + ']. has_feedback = 1');
                }

                // Update allOrdersData too
                const status = currentOrder?.status?. toLowerCase() || 'completed';
                const statusKey = status === 'completed-order' ? 'completed' : status;
                if (allOrdersData[statusKey] && allOrdersData[statusKey][currentOrderId]) {
                    allOrdersData[statusKey][currentOrderId].has_feedback = 1;
                    console. log('✅ Updated allOrdersData[' + statusKey + '][' + currentOrderId + '].has_feedback = 1');
                }

                // Reset state
                ratingMediaFiles = [];
                isEditingRating = false;
                existingFeedbackData = null;

                closeRatingModal();
                
                // Refresh to get updated data from server
                fetchOrders('completed'). then(() => {
                    console.log('✅ Orders refreshed from server');
                });
            } else {
                showToast('Failed to submit rating: ' + data.message, 'error');
            }
        })
        .catch(error => {
            console.error('❌ Error submitting rating:', error);
            showToast('Error submitting rating.  Please try again later.', 'error');
        })
        .finally(() => {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = originalText || 'Submit Rating';
            }
        });
}

// Show notification message
function showToast(message, type = 'success') {
    const existingToast = document.querySelector('.toast-notification'); 
    if (existingToast) {
        existingToast. remove();
    }

    const toast = document.createElement('div');
    toast.className = 'toast-notification';

    const colors = {
        success: { bg: '#28a745', icon: '✓' },
        error: { bg: '#dc3545', icon: '✕' },
        warning: { bg: '#ffc107', icon: '⚠' },
        info: { bg: '#17a2b8', icon: 'ℹ' }
        // info: { bg: '#28a745', icon: '✓' }
    };

    const color = colors[type] || colors. success;

    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: ${color.bg};
        color: white;
        padding: 16px 24px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        display: flex;
        align-items: center;
        gap: 12px;
        z-index: 100000;
        animation: slideIn 0.3s ease-out;
        font-size: 14px;
        font-weight: 500;
        max-width: 350px;
    `;

    toast.innerHTML = `
        <span style="font-size: 18px; font-weight: bold;">${color.icon}</span>
        <span>${message}</span>
    `;

    if (! document.querySelector('#toast-styles')) {  // ✅ FIXED: No space
        const style = document.createElement('style');
        style.id = 'toast-styles';
        style. textContent = `
            @keyframes slideIn {
                from {
                    transform: translateX(400px);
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
                    transform: translateX(400px);
                    opacity: 0;
                }
            }
        `;
        document.head. appendChild(style);
    }

    document.body.appendChild(toast);

    setTimeout(() => {
        toast.style.animation = 'slideOut 0. 3s ease-out';
        setTimeout(() => toast.remove(), 400);
    }, 4000);
}

window.showToast = showToast;


// Close popup when clicking outside
document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('click', function (e) {
        if (e.target === this) {
            this.classList.remove('show');
            document.body.style.overflow = 'auto';
        }
    });
});


// REORDER SYSTEM STARTS HERE


// Click reorder button
window.reorderProduct = async function () {
    console.log('🔄 Reorder button clicked');
    const orderData = ordersData[currentOrderId];

    if (!orderData || !orderData.items || orderData.items.length === 0) {
        showToast('No items found for reorder', 'error');
        return;
    }

    const itemToReorder = orderData.items[0];

    try {
        const response = await fetch(`./Backend/checkout-get-product-details.php?product_id=${itemToReorder.product_id}`);
        const data = await response.json();

        console.log('📦 Product data received:', data);

        if (data.success && data.product) {
            closeCheckoutModal();

            setTimeout(() => {
                openReorderProductModal(data.product, itemToReorder);
            }, 300);

        } else {
            showToast(data.message || 'Product not found or no longer available', 'error');
        }

    } catch (error) {
        console.error('❌ Error fetching product for reorder:', error);
        showToast('Failed to load product details', 'error');
    }
};


function showDeliveryNote() {
    const noteContainer = document.getElementById('deliveryNote');
    if (!noteContainer) return;

    const paymentMethod = document.getElementById('paymentMethod')?.value || "";

    const isDelivery = paymentMethod.includes("delivery");

    if (isDelivery) {
        noteContainer.innerHTML = `
            <div style="
                margin-top:10px;
                padding:10px;
                background:#fff7e6;
                color:#8B4513;
                border-left:4px solid #d4a574;
                border-radius:4px;
                font-size:13px;
            ">
                📌 <strong>Note:</strong> Shipping fee will be based on <strong>Maxim delivery rates</strong>.
            </div>`;
    } else {
        noteContainer.innerHTML = "";
    }
}
window.showDeliveryNote = showDeliveryNote;

// Open reorder product modal
function openReorderProductModal(product, originalOrderItem) {
    console.log('📂 Opening reorder modal with product:', product);

    const productData = {
        id: product.shoe_id,
        name: product.shoe_name,
        images: parseReorderImages(product.shoe_image),
        price: parseFloat(product.shoe_price) || 0,
        sale: parseFloat(product.shoe_sale) || 0,
        rating: parseFloat(product.average_rating) || 0,
        sales: parseInt(product.total_sales_quantity) || 0,
        description: product.shoe_description || 'No description',
        sizes: parseJSON(product.shoe_size, []),
        colors: parseJSON(product.shoe_color, []),
        material: product.shoe_material || 'Not specified',
        stock: parseInt(product.shoe_stock) || 0,
        wholesale_tiers: product.wholesale_tiers || '',

        sellerId: parseInt(product.seller_id) || 0,
        sellerName: product.seller_username || 'Unknown Seller',
        sellerFirstname: product.seller_firstname || '',
        sellerLastname: product.seller_lastname || '',
        sellerMiddleinitial: product.seller_middleinitial || '',
        sellerImage: product.seller_profileimage || '',
        sellerContact: product.seller_contactnumber || '',
        sellerAddress: product.seller_address || '',

        _reorderData: {
            originalSize: originalOrderItem.selected_size,
            originalColor: originalOrderItem.selected_color,
            originalQuantity: parseInt(originalOrderItem.quantity) || 1,
            originalCustomization: originalOrderItem.general_customization || '',
            isCustomColor: originalOrderItem.is_custom_color || false,
            customColorDetails: originalOrderItem.custom_color_details || ''
        }
    };

    currentReorderProduct = productData;
    window.currentReorderProduct = productData;

    processReorderImages();
    fillReorderModalData();
    showReorderProductModal();

    setTimeout(() => {
        prefillReorderSelections(productData._reorderData);
    }, 500);
}

// Parse and fix image paths
function parseReorderImages(imageJson) {
    let images = [];

    try {
        if (!imageJson || imageJson === 'null' || imageJson === 'undefined') {
            return ['./assets/images/placeholder-image.jpg'];
        }

        const parsed = JSON.parse(imageJson);
        if (Array.isArray(parsed) && parsed.length > 0) {
            images = parsed.filter(img => img && typeof img === 'string' && img.trim() !== '');
        }
    } catch (error) {
        console.warn('Image parse error:', error);
        return ['./assets/images/placeholder-image.jpg'];
    }

    const fixedImages = images.map(img => {
        if (img.startsWith('uploads/')) {
            return '../../SellerCodes/' + img;
        } else if (img.startsWith('./uploads/')) {
            return '../../SellerCodes/' + img.substring(2);
        } else if (img.startsWith('../../SellerCodes/')) {
            return img;
        } else {
            return '../../SellerCodes/uploads/items/' + img.split('/').pop();
        }
    });

    return fixedImages.length > 0 ? fixedImages : ['./assets/images/placeholder-image.jpg'];
}

// Process reorder images
function processReorderImages() {
    if (!currentReorderProduct) {
        currentReorderImageArray = ['./assets/images/placeholder-image.jpg'];
        currentReorderImageIndex = 0;
        return;
    }

    currentReorderImageArray = currentReorderProduct.images || ['./assets/images/placeholder-image.jpg'];
    currentReorderImageIndex = 0;

    console.log('🖼️ Processed images:', currentReorderImageArray);
}

// Fill reorder modal with product data
function fillReorderModalData() {
    if (!currentReorderProduct) return;

    try {
        const nameEl = document.getElementById('reorderProductName');
        if (nameEl) nameEl.textContent = currentReorderProduct.name;

        const descEl = document.getElementById('reorderProductDescription');
        if (descEl) descEl.textContent = currentReorderProduct.description;

        const materialEl = document.getElementById('reorderMaterial');
        if (materialEl) materialEl.textContent = currentReorderProduct.material;

        updateReorderPricing();
        updateReorderRating();
        updateReorderImages();
        updateReorderColorOptions();
        updateReorderSizeOptions();
        updateReorderStock();
        setupReorderCustomizationBox();
        setupReorderQuantityInput();
        updateReorderSellerInfo();

        if (currentReorderProduct.id) {
            loadReorderProductReviews(currentReorderProduct.id);
        }

        console.log('✅ Modal data filled successfully');

    } catch (error) {
        console.error('❌ Fill modal error:', error);
    }
}

// Update pricing in modal
function updateReorderPricing() {
    if (!currentReorderProduct) return;

    const currentPriceEl = document.getElementById('reorderCurrentPrice');
    const originalPriceEl = document.getElementById('reorderOriginalPrice');

    let finalPrice = currentReorderProduct.price;

    if (currentReorderProduct.sale > 0) {
        finalPrice = currentReorderProduct.price * (1 - currentReorderProduct.sale / 100);
        if (currentPriceEl) currentPriceEl.textContent = `₱${Math.round(finalPrice)}`;
        if (originalPriceEl) {
            originalPriceEl.textContent = `₱${Math.round(currentReorderProduct.price)}`;
            originalPriceEl.style.display = 'inline';
        }
    } else {
        if (currentPriceEl) currentPriceEl.textContent = `₱${Math.round(currentReorderProduct.price)}`;
        if (originalPriceEl) originalPriceEl.style.display = 'none';
    }
}

// Update rating display
function updateReorderRating() {
    if (!currentReorderProduct) return;

    const starsEl = document.getElementById('reorderStars');
    if (starsEl) {
        let starsHTML = '<div class="star">';
        for (let i = 0; i < 5; i++) {
            starsHTML += i < Math.floor(currentReorderProduct.rating) ? '★' : '☆';
        }
        starsHTML += `</div><span class="reorder-rating-value">(${currentReorderProduct.rating.toFixed(1)})</span>`;
        starsEl.innerHTML = starsHTML;
    }

    const ratingTextEl = document.getElementById('reorderRatingText');
    if (ratingTextEl) {
        ratingTextEl.textContent = `${currentReorderProduct.sales} Sold`;
    }
}

// Update stock display
function updateReorderStock() {
    if (!currentReorderProduct) return;

    const stockEl = document.getElementById('reorderStockQuantity');
    if (stockEl) stockEl.textContent = currentReorderProduct.stock;

    const qtyInput = document.getElementById('reorderQuantity');
    if (qtyInput) {
        qtyInput.value = 1;
        qtyInput.max = currentReorderProduct.stock;
        qtyInput.disabled = currentReorderProduct.stock === 0;
    }

    const cartBtn = document.querySelector('.reorder-btn-cart');
    const buyBtn = document.querySelector('.reorder-btn-buy');

    if (currentReorderProduct.stock === 0) {
        if (cartBtn) {
            cartBtn.disabled = true;
            cartBtn.textContent = 'OUT OF STOCK';
            cartBtn.style.backgroundColor = '#cccccc';
            cartBtn.style.color = '#666666';
            cartBtn.style.cursor = 'not-allowed';
            cartBtn.style.border = 'none';
            cartBtn.style.pointerEvents = 'none';
        }

        if (buyBtn) {
            buyBtn.disabled = true;
            buyBtn.textContent = 'OUT OF STOCK';
            buyBtn.style.backgroundColor = '#cccccc';
            buyBtn.style.color = '#666666';
            buyBtn.style.cursor = 'not-allowed';
            buyBtn.style.border = 'none';
            buyBtn.style.pointerEvents = 'none';
        }
    } else {
        if (cartBtn) {
            cartBtn.disabled = false;
            cartBtn.innerHTML = '🛒 ADD TO CART';
            cartBtn.style.backgroundColor = '';
            cartBtn.style.color = '';
            cartBtn.style.cursor = 'pointer';
            cartBtn.style.opacity = '1';
            cartBtn.style.border = '';
            cartBtn.style.pointerEvents = 'auto';
        }

        if (buyBtn) {
            buyBtn.disabled = false;
            buyBtn.textContent = 'BUY NOW';
            buyBtn.style.backgroundColor = '';
            buyBtn.style.color = '';
            buyBtn.style.cursor = 'pointer';
            buyBtn.style.opacity = '1';
            buyBtn.style.border = '';
            buyBtn.style.pointerEvents = 'auto';
        }
    }
}

// Update color options
function updateReorderColorOptions() {
    const container = document.getElementById('reorderColorOptions');
    if (!container) return;

    container.innerHTML = '';

    if (currentReorderProduct.colors && currentReorderProduct.colors.length > 0) {
        currentReorderProduct.colors.forEach(color => {
            const div = document.createElement('div');
            div.className = 'reorder-color-option';
            div.style.backgroundColor = color;
            div.title = `Color: ${color}`;
            div.onclick = () => selectReorderColor(div, color, false);
            container.appendChild(div);
        });
    }

    const customDiv = document.createElement('div');
    customDiv.className = 'reorder-color-option reorder-custom-color-option';
    customDiv.innerHTML = `
        <div style="text-align: center; line-height: 1;">
            <div style="font-size: 12px;">🎨</div>
            <div style="font-size: 6px; margin-top: 2px;">CUSTOM</div>
        </div>
    `;
    customDiv.title = 'Request custom color';
    customDiv.onclick = () => selectReorderColor(customDiv, 'custom', true);

    container.appendChild(customDiv);

    selectedReorderColor = null;
    isReorderCustomColor = false;
}

// Select color option
function selectReorderColor(element, color, isCustom = false) {
    document.querySelectorAll('.reorder-color-option').forEach(el => {
        el.classList.remove('active');
        el.style.transform = '';
        el.style.boxShadow = '';
        el.style.border = '';
    });

    element.classList.add('active');
    selectedReorderColor = color;
    isReorderCustomColor = isCustom;

    if (isCustom) {
        element.style.transform = 'scale(1.15)';
        element.style.border = '4px solid #8B4513';
        element.style.boxShadow = '0 0 0 3px rgba(139, 69, 19, 0.3)';

        const customInput = document.querySelector('.reorder-customization-input');
        if (customInput) {
            customInput.placeholder = 'Describe your preferred custom color...';
            customInput.style.borderColor = '#8B4513';
            customInput.focus();
        }
    } else {
        element.style.transform = 'scale(1.1)';
        element.style.border = '4px solid #654321';
        element.style.boxShadow = '0 0 0 2px rgba(101, 67, 33, 0.3)';

        const customInput = document.querySelector('.reorder-customization-input');
        if (customInput) {
            customInput.placeholder = 'Describe your customization request...';
            customInput.style.borderColor = '#e9ecef';
        }
    }
}

// Update size options
function updateReorderSizeOptions() {
    const container = document.getElementById('reorderSizeOptions');
    if (!container) return;

    container.innerHTML = '';

    if (currentReorderProduct.sizes && currentReorderProduct.sizes.length > 0) {
        currentReorderProduct.sizes.forEach(size => {
            const div = document.createElement('div');
            div.className = 'reorder-size-option';
            div.textContent = size;
            div.onclick = () => selectReorderSize(div, size);
            container.appendChild(div);
        });
    }

    selectedReorderSize = null;
}

// Select size option
function selectReorderSize(element, size) {
    document.querySelectorAll('.reorder-size-option').forEach(el => {
        el.classList.remove('active');
    });

    element.classList.add('active');
    selectedReorderSize = size;
}

// Update product images
function updateReorderImages() {
    if (!currentReorderProduct || !currentReorderImageArray || currentReorderImageArray.length === 0) return;

    const mainImg = document.getElementById('reorderMainProductImage');
    if (mainImg) {
        const imageUrl = currentReorderImageArray[currentReorderImageIndex] || './assets/images/placeholder-image.jpg';
        mainImg.src = imageUrl;
        mainImg.alt = currentReorderProduct.name;
        
        // image clickable for fullscreen view
        mainImg.style.cursor = 'zoom-in';
        mainImg.onclick = function () {
            openReorderImageViewer(currentReorderImageArray, currentReorderImageIndex);
        };
        
        mainImg.onerror = function () {
            console.warn('❌ Image failed to load:', this.src);
            this.src = './assets/images/placeholder-image.jpg';
            this.onerror = null;
        };
    }

    const container = document.querySelector('.reorder-thumbnail-images');
    if (container) {
        container.innerHTML = '';

        currentReorderImageArray.forEach((img, index) => {
            const thumb = document.createElement('div');
            thumb.className = `reorder-thumbnail ${index === currentReorderImageIndex ? 'active' : ''}`;

            const thumbImg = document.createElement('img');
            thumbImg.src = img;
            thumbImg.alt = `Thumbnail ${index + 1}`;
            thumbImg.onerror = function () {
                this.src = './assets/images/placeholder-image.jpg';
                this.onerror = null;
            };

            thumb.appendChild(thumbImg);
            thumb.onclick = () => setActiveReorderImage(index);
            container.appendChild(thumb);
        });
    }
}

// =====================================================
// REORDER PRODUCT IMAGE VIEWER (FULLSCREEN)
// =====================================================

/**
 * Open fullscreen image viewer for reorder product images
 */
function openReorderImageViewer(images, startIndex = 0) {
    if (!images || images.length === 0) {
        showToast('No images available', 'info');
        return;
    }

    // Prevent duplicate modals
    if (document.getElementById('reorderImageViewerModal')) return;

    let currentViewerIndex = startIndex;

    // Create modal backdrop
    const modal = document.createElement('div');
    modal.id = 'reorderImageViewerModal';
    modal.style.cssText = `
        position: fixed; 
        top: 0; 
        left: 0; 
        width: 100vw; 
        height: 100vh;
        background: rgba(0,0,0,0.95); 
        z-index: 100003; 
        display: flex;
        align-items: center; 
        justify-content: center; 
        padding: 20px;
        animation: fadeIn 0.3s ease;
    `;

    function renderReorderImage() {
        const currentImage = images[currentViewerIndex] || './assets/images/placeholder-image.jpg';

        // Navigation buttons (only if multiple images)
        const navButtons = images.length > 1 ? `
            <button onclick="window.changeReorderImageViewer(-1)" 
                    style="position: absolute; left: 20px; top: 50%; transform: translateY(-50%);
                           background: rgba(255,255,255,0.95); border: none; width: 50px; height: 50px;
                           border-radius: 50%; cursor: pointer; font-size: 24px; color: #333;
                           display: ${currentViewerIndex > 0 ? 'flex' : 'none'};
                           align-items: center; justify-content: center;
                           box-shadow: 0 4px 12px rgba(0,0,0,0.3); 
                           transition: all 0.3s;
                           font-weight: bold;"
                    onmouseover="this.style.background='white'; this.style.transform='translateY(-50%) scale(1.1)'"
                    onmouseout="this.style.background='rgba(255,255,255,0.95)'; this.style.transform='translateY(-50%) scale(1)'">
                ‹
            </button>
            <button onclick="window.changeReorderImageViewer(1)" 
                    style="position: absolute; right: 20px; top: 50%; transform: translateY(-50%);
                           background: rgba(255,255,255,0.95); border: none; width: 50px; height: 50px;
                           border-radius: 50%; cursor: pointer; font-size: 24px; color: #333;
                           display: ${currentViewerIndex < images.length - 1 ? 'flex' : 'none'};
                           align-items: center; justify-content: center;
                           box-shadow: 0 4px 12px rgba(0,0,0,0.3); 
                           transition: all 0.3s;
                           font-weight: bold;"
                    onmouseover="this.style.background='white'; this.style.transform='translateY(-50%) scale(1.1)'"
                    onmouseout="this.style.background='rgba(255,255,255,0.95)'; this.style.transform='translateY(-50%) scale(1)'">
                ›
            </button>
            <div style="position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%);
                       color: white; background: rgba(0,0,0,0.7); padding: 8px 16px; 
                       border-radius: 20px; font-size: 14px; font-weight: 500;
                       box-shadow: 0 2px 8px rgba(0,0,0,0.3);">
                ${currentViewerIndex + 1} / ${images.length}
            </div>
        ` : '';

        modal.innerHTML = `
            <button onclick="window.closeReorderImageViewer()" 
                    style="position: absolute; top: 20px; right: 20px; 
                           background: rgba(255,255,255,0.95); border: none; 
                           width: 45px; height: 45px; border-radius: 50%; cursor: pointer;
                           font-size: 24px; color: #333; z-index: 10;
                           box-shadow: 0 4px 12px rgba(0,0,0,0.3); 
                           transition: all 0.3s;
                           display: flex; align-items: center; justify-content: center;
                           font-weight: bold;"
                    onmouseover="this.style.background='white'; this.style.transform='scale(1.1) rotate(90deg)'"
                    onmouseout="this.style.background='rgba(255,255,255,0.95)'; this.style.transform='scale(1) rotate(0deg)'">
                ✕
            </button>
            
            <img src="${currentImage}" 
                 style="max-width: 90vw; max-height: 90vh; object-fit: contain; 
                       border-radius: 8px; box-shadow: 0 8px 32px rgba(0,0,0,0.5);
                       animation: zoomIn 0.3s ease;"
                 alt="${currentReorderProduct?.name || 'Product Image'}"
                 onerror="this.src='./assets/images/placeholder-image.jpg';">
            
            ${navButtons}
        `;
    }

    // Change image function
    window.changeReorderImageViewer = function(direction) {
        currentViewerIndex += direction;
        if (currentViewerIndex < 0) currentViewerIndex = 0;
        if (currentViewerIndex >= images.length) currentViewerIndex = images.length - 1;
        renderReorderImage();
    };

    // Close viewer function
    window.closeReorderImageViewer = function() {
        modal.style.animation = 'fadeOut 0.3s ease';
        setTimeout(() => {
            modal.remove();
            delete window.changeReorderImageViewer;
            delete window.closeReorderImageViewer;
            // Keep reorder modal scroll locked
            document.body.style.overflow = 'hidden';
        }, 300);
    };

    renderReorderImage();
    document.body.appendChild(modal);
    document.body.style.overflow = 'hidden';

    // Close on background click
    modal.addEventListener('click', function(e) {
        if (e.target === modal) window.closeReorderImageViewer();
    });

    // Keyboard controls
    const handleKeyboard = function(e) {
        if (e.key === 'Escape') {
            window.closeReorderImageViewer();
            document.removeEventListener('keydown', handleKeyboard);
        } else if (e.key === 'ArrowLeft' && currentViewerIndex > 0) {
            window.changeReorderImageViewer(-1);
        } else if (e.key === 'ArrowRight' && currentViewerIndex < images.length - 1) {
            window.changeReorderImageViewer(1);
        }
    };
    document.addEventListener('keydown', handleKeyboard);
}

// Export to window
window.openReorderImageViewer = openReorderImageViewer;

// Previous image navigation
window.previousReorderImage = function () {
    if (currentReorderImageIndex > 0) {
        currentReorderImageIndex--;
        updateReorderImages();
    }
};

// Next image navigation
window.nextReorderImage = function () {
    if (currentReorderImageIndex < currentReorderImageArray.length - 1) {
        currentReorderImageIndex++;
        updateReorderImages();
    }
};

// Set active image by index
function setActiveReorderImage(index) {
    currentReorderImageIndex = index;
    updateReorderImages();
}

// Setup quantity input
function setupReorderQuantityInput() {
    const qtyInput = document.getElementById('reorderQuantity');
    if (!qtyInput) return;

    qtyInput.min = '1';
    qtyInput.step = '1';
    qtyInput.value = '1';

    qtyInput.addEventListener('input', function () {
        validateReorderQuantity(this);
    });

    qtyInput.addEventListener('keydown', function (e) {
        const allowedKeys = [8, 9, 27, 13, 46];
        if (allowedKeys.indexOf(e.keyCode) !== -1 ||
            (e.keyCode === 65 && e.ctrlKey === true) ||
            (e.keyCode >= 35 && e.keyCode <= 39)) {
            return;
        }

        if ((e.shiftKey || (e.keyCode < 48 || e.keyCode > 57)) &&
            (e.keyCode < 96 || e.keyCode > 105)) {
            e.preventDefault();
        }
    });
}

// Validate quantity input
function validateReorderQuantity(input) {
    let value = input.value.replace(/[^\d]/g, '');
    let numValue = parseInt(value) || 1;

    if (numValue < 1) numValue = 1;

    const stock = currentReorderProduct ? currentReorderProduct.stock : 1;
    if (numValue > stock) {
        numValue = stock;
    }

    input.value = numValue;
}

// Increase quantity
window.increaseReorderQuantity = function () {
    const input = document.getElementById('reorderQuantity');
    if (!input || !currentReorderProduct) return;

    const current = parseInt(input.value) || 1;
    const stock = currentReorderProduct.stock || 0;

    if (current >= stock) return;

    input.value = current + 1;
};

// Decrease quantity
window.decreaseReorderQuantity = function () {
    const input = document.getElementById('reorderQuantity');
    if (!input) return;

    const current = parseInt(input.value) || 1;
    if (current <= 1) {
        input.value = 1;
        return;
    }

    input.value = current - 1;
};

// Setup customization input
function setupReorderCustomizationBox() {
    const customBox = document.querySelector('.reorder-customization-input');
    if (!customBox) return;

    customBox.placeholder = 'Any special customization requests...';

    customBox.addEventListener('focus', function () {
        this.style.borderColor = '#654321';
        this.style.boxShadow = '0 0 0 3px rgba(101, 67, 33, 0.1)';
    });

    customBox.addEventListener('blur', function () {
        if (!isReorderCustomColor) {
            this.style.borderColor = '#e9ecef';
            this.style.boxShadow = '0 2px 6px rgba(0, 0, 0, 0.05)';
        }
    });
}

// Update seller information
function updateReorderSellerInfo() {
    if (!currentReorderProduct) return;

    const displayName = getReorderSellerDisplayName();
    const sellerNameEl = document.getElementById('reorderSellerName');

    if (sellerNameEl) {
        sellerNameEl.textContent = displayName + "'s Shop";
        sellerNameEl.style.cursor = 'pointer';
        sellerNameEl.style.textDecoration = 'underline';

        sellerNameEl.onclick = function (e) {
            e.preventDefault();
            e.stopPropagation();
            openReorderSellerShop(currentReorderProduct.sellerId, displayName);
        };
    }

    const sellerImg = document.getElementById('reorderSellerImage');
    const sellerInitials = document.getElementById('reorderSellerInitials');

    if (currentReorderProduct.sellerImage && currentReorderProduct.sellerImage.trim() !== '') {
        let imagePath = currentReorderProduct.sellerImage;

        if (imagePath.startsWith('uploads/')) {
            imagePath = '../../' + imagePath;
        }

        if (sellerImg) {
            sellerImg.src = imagePath;
            sellerImg.style.display = 'block';

            sellerImg.onload = function () {
                if (sellerInitials) sellerInitials.style.display = 'none';
            };

            sellerImg.onerror = function () {
                this.style.display = 'none';
                if (sellerInitials) {
                    sellerInitials.style.display = 'flex';
                    sellerInitials.textContent = getReorderSellerInitials(displayName);
                }
            };
        }

        if (sellerInitials) sellerInitials.style.display = 'none';
    } else {
        if (sellerImg) sellerImg.style.display = 'none';
        if (sellerInitials) {
            sellerInitials.style.display = 'flex';
            sellerInitials.textContent = getReorderSellerInitials(displayName);
        }
    }
}

// Get seller display name
function getReorderSellerDisplayName() {
    if (!currentReorderProduct) return 'Unknown Seller';

    if (currentReorderProduct.sellerName && currentReorderProduct.sellerName.trim() !== '') {
        return currentReorderProduct.sellerName.trim();
    }

    const firstName = (currentReorderProduct.sellerFirstname || '').trim();
    const lastName = (currentReorderProduct.sellerLastname || '').trim();
    const fullName = `${firstName} ${lastName}`.trim();

    return fullName && fullName !== '' ? fullName : 'Unknown Seller';
}

// Get seller initials
function getReorderSellerInitials(displayName) {
    if (!displayName || displayName === 'Unknown Seller') return 'S';

    const nameParts = displayName.split(' ').filter(part => part.length > 0);

    if (nameParts.length >= 2) {
        return (nameParts[0].charAt(0) + nameParts[nameParts.length - 1].charAt(0)).toUpperCase();
    } else if (nameParts.length === 1) {
        return nameParts[0].charAt(0).toUpperCase();
    }

    return 'S';
}

// Open seller shop page
function openReorderSellerShop(sellerId, sellerName = null) {
    if (!sellerId) {
        showToast('Unable to open seller shop', 'error');
        return;
    }

    const validSellerId = parseInt(sellerId);
    if (isNaN(validSellerId) || validSellerId <= 0) {
        showToast('Invalid seller ID', 'error');
        return;
    }

    closeReorderProductModal();

    const shopUrl = `./seller-shop.php?seller_id=${validSellerId}`;
    setTimeout(() => {
        window.location.href = shopUrl;
    }, 300);
}

// Message seller (future feature)
window.messageReorderSeller = function () {
    alert('Messaging feature coming soon!');
};

// Go back navigation 
function goBackbutton() {
  closeReceiptModal();
  closeCancelModal();
  closeRatingModal();
  setTimeout(() => openCheckoutModal(currentOrderId), 300);
}

// Pre-fill previous order selections
function prefillReorderSelections(reorderData) {
    console.log('📝 Pre-filling reorder data:', reorderData);

    setTimeout(() => {
        if (reorderData.originalSize) {
            const sizeOptions = document.querySelectorAll('.reorder-size-option');
            sizeOptions.forEach(option => {
                if (option.textContent.trim() === reorderData.originalSize.trim()) {
                    option.click();
                    option.classList.add('pre-selected');
                }
            });
        }

        if (reorderData.isCustomColor) {
            const customColorOption = document.querySelector('.reorder-custom-color-option');
            if (customColorOption) {
                customColorOption.click();

                const customInput = document.querySelector('.reorder-customization-input');
                if (customInput && reorderData.customColorDetails) {
                    customInput.value = reorderData.customColorDetails;
                }
            }
        } else if (reorderData.originalColor) {
            const colorOptions = document.querySelectorAll('.reorder-color-option:not(.reorder-custom-color-option)');
            colorOptions.forEach(option => {
                const optionColor = option.style.backgroundColor.toLowerCase();
                const targetColor = reorderData.originalColor.toLowerCase();

                if (optionColor === targetColor ||
                    option.title?.toLowerCase().includes(targetColor) ||
                    rgbToHex(optionColor) === targetColor) {
                    option.click();
                    option.classList.add('pre-selected');
                }
            });
        }

        if (reorderData.originalQuantity) {
            const qtyInput = document.getElementById('reorderQuantity');
            if (qtyInput) {
                qtyInput.value = reorderData.originalQuantity;
            }
        }

        if (reorderData.originalCustomization && !reorderData.isCustomColor) {
            const customInput = document.querySelector('.reorder-customization-input');
            if (customInput) {
                customInput.value = reorderData.originalCustomization;
            }
        }

    }, 300);
}

// Add product to cart
window.addReorderToCart = function () {
    if (!currentReorderProduct) {
        showToast('Product data not available', 'error');
        return;
    }
    
    if (!validateReorderSize()) return;
    if (!validateReorderColor()) return;

    const customBox = document.querySelector('.reorder-customization-input');
    const customizationText = customBox?.value.trim() || '';
    const qtyInput = document.getElementById('reorderQuantity');
    const quantity = parseInt(qtyInput?.value) || 1;

    if (quantity > currentReorderProduct.stock) {
        showToast(`Only ${currentReorderProduct.stock} items available`, 'warning');
        return;
    }

    let finalPrice = currentReorderProduct.price;
    if (currentReorderProduct.sale > 0) {
        finalPrice = currentReorderProduct.price * (1 - currentReorderProduct.sale / 100);
    }

    const cartRequestData = {
        action: 'add_to_cart',
        shoe_id: currentReorderProduct.id,
        product_name: currentReorderProduct.name,
        product_price: Math.round(finalPrice),
        selected_color: isReorderCustomColor ? 'Custom Color' : selectedReorderColor,
        is_custom_color: isReorderCustomColor ? 1 : 0,
        custom_color_details: isReorderCustomColor ? customizationText : '',
        general_customization: isReorderCustomColor ? '' : customizationText,
        selected_size: selectedReorderSize,
        quantity: quantity
    };

    const cartBtn = document.querySelector('.reorder-btn-cart');
    const originalText = cartBtn?.innerHTML;
    if (cartBtn) {
        cartBtn.disabled = true;
        cartBtn.innerHTML = '🔄 Adding...';
    }

    fetch('./Backend/add-to-cart-process.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams(cartRequestData)
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Added to cart successfully!', 'success');
                setTimeout(() => closeReorderProductModal(), 1000);
            } else {
                throw new Error(data.message || 'Failed to add to cart');
            }
        })
        .catch(error => {
            console.error('Cart error:', error);
            showToast('❌ ' + error.message, 'error');
        })
        .finally(() => {
            if (cartBtn) {
                cartBtn.disabled = false;
                cartBtn.innerHTML = originalText || '🛒 ADD TO CART';
            }
        });
};

async function loadCoupons() {
    try {
        const res = await fetch('./Backend/buyer-coupons.php');
        const data = await res.json();

        const couponSelect = document.getElementById('Coupon');
        couponSelect.innerHTML = '<option value="">Select a coupon...</option>';

        if (data.coupons && data.coupons.length > 0) {
            data.coupons.forEach(c => {
                if (c.usable) {
                    const opt = document.createElement('option');
                    opt.value = c.coupon_id;
                    opt.textContent = `${c.coupon_name} - ${c.discount_value}${c.discount_unit === 'percentage' ? '%' : '₱'}`;
                    couponSelect.appendChild(opt);
                }
            });
        } else {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'No available coupons';
            couponSelect.appendChild(opt);
        }
    } catch (err) {
        console.error('Failed to load coupons:', err);
    }
}

// Apply coupon when selected
// document.getElementById('Coupon').addEventListener('change', async function() {
//     const couponId = this.value;
//     if (!couponId) return;

//     const orderId = window.currentOrderId || 0; // set dynamically from your order data
//     try {
//         const res = await fetch('./Backend/buyer-coupons-apply.php', {
//             method: 'POST',
//             headers: { 'Content-Type': 'application/json' },
//             body: JSON.stringify({ coupon_id: couponId, order_id: orderId })
//         });
//         const data = await res.json();
//         if (data.success) {
//             const subtotal = parseFloat(document.getElementById('checkoutSubtotal').textContent.replace(/[₱,]/g,''));
//             const total = subtotal - parseFloat(data.discount_amount);
//             document.getElementById('checkoutTotal').textContent = `₱${total.toFixed(2)}`;
//             alert(`Coupon applied! Discount: ₱${data.discount_amount}`);
//         } else {
//             alert(data.error);
//         }
//     } catch (err) {
//         console.error(err);
//     }
// });


// Buy now - prepare checkout
window.buyReorderNow = function () {
    console.log('🛒 Buy Now clicked');
    loadCoupons();

    if (!currentReorderProduct) {
        showToast('Product data not available', 'error');
        return;
    }

    if (!validateReorderSize()) return;
    if (!validateReorderColor()) return;

    const customBox = document.querySelector('.reorder-customization-input');
    const customizationText = customBox?.value.trim() || '';
    const qtyInput = document.getElementById('reorderQuantity');
    const quantity = parseInt(qtyInput?.value) || 1;

    if (quantity > currentReorderProduct.stock) {
        showToast(`Only ${currentReorderProduct.stock} items available`, 'warning');
        return;
    }

    const originalPrice = Math.round(currentReorderProduct.price);
    const saleDiscountPercent = Math.round(currentReorderProduct.sale > 0 ? currentReorderProduct.sale : 0);

    let priceAfterSale = originalPrice;
    if (saleDiscountPercent > 0) {
        priceAfterSale = Math.round(originalPrice * (1 - saleDiscountPercent / 100));
    }

    const wholesaleInfo = calculateReorderWholesaleDiscount(quantity, priceAfterSale);
    const finalPrice = wholesaleInfo.finalPrice;
    const wholesaleDiscountPercent = Math.round(wholesaleInfo.discount);

    const buyNowItem = {
        cart_item_id: `reorder_buynow_${Date.now()}`,
        product_id: currentReorderProduct.id,
        shoe_id: currentReorderProduct.id,
        product_name: currentReorderProduct.name,
        product_price: finalPrice,
        original_price: originalPrice,
        price_after_sale: priceAfterSale,
        product_image: currentReorderProduct.images && currentReorderProduct.images.length > 0 ?
            currentReorderProduct.images[0] : './assets/images/placeholder-image.jpg',
        selected_size: selectedReorderSize,
        selected_color: isReorderCustomColor ? 'Custom Color' : selectedReorderColor,
        is_custom_color: isReorderCustomColor ? 1 : 0,
        custom_color_details: isReorderCustomColor ? customizationText : '',
        general_customization: isReorderCustomColor ? '' : customizationText,
        special_request: customizationText,
        quantity: quantity,
        sale_discount: saleDiscountPercent,
        wholesale_discount: wholesaleDiscountPercent,
        item_subtotal: finalPrice * quantity,
        original_subtotal: originalPrice * quantity,

        seller_id: currentReorderProduct.sellerId,
        seller_username: currentReorderProduct.sellerName,
        seller_firstname: currentReorderProduct.sellerFirstname,
        seller_lastname: currentReorderProduct.sellerLastname,
        seller_middleinitial: currentReorderProduct.sellerMiddleinitial,
        seller_address: currentReorderProduct.sellerAddress,
        seller_contact: currentReorderProduct.sellerContact
    };

    reorderCheckoutItems = [buyNowItem];

    console.log('📦 Buy Now Item:', buyNowItem);
    setTimeout(() => {
        closeReorderProductModal();
        setTimeout(() => {
            openReorderCheckoutModal();
        }, 300);
    }, 100);
        showDeliveryNote();
};

// Calculate wholesale discount
function calculateReorderWholesaleDiscount(quantity, basePrice) {
    let discountPercent = 0;

    const wholesaleTiersStr = currentReorderProduct?.wholesale_tiers || '';

    if (wholesaleTiersStr && wholesaleTiersStr !== '') {
        const tiers = [];
        const tierPairs = wholesaleTiersStr.split('|');

        tierPairs.forEach(pair => {
            const [range, discount] = pair.split(':');
            if (range && discount) {
                const [min, max] = range.split('-');
                tiers.push({
                    minQty: parseInt(min),
                    maxQty: parseInt(max),
                    discount: Math.round(parseFloat(discount))
                });
            }
        });

        for (const tier of tiers) {
            if (quantity >= tier.minQty && quantity <= tier.maxQty) {
                discountPercent = tier.discount;
                break;
            }
        }
    }

    const finalPrice = discountPercent > 0 ?
        Math.round(basePrice * (1 - discountPercent / 100)) :
        Math.round(basePrice);

    return {
        discount: discountPercent,
        finalPrice: finalPrice,
        originalPrice: Math.round(basePrice),
        savings: Math.round(basePrice - finalPrice)
    };
}

// Validate size selection
function validateReorderSize() {
    if (currentReorderProduct && currentReorderProduct.sizes &&
        currentReorderProduct.sizes.length > 0 && !selectedReorderSize) {
        showToast('Please select a size first', 'warning');
        return false;
    }
    return true;
}

// Validate color selection
function validateReorderColor() {
    if (currentReorderProduct && currentReorderProduct.colors &&
        currentReorderProduct.colors.length > 0 && !selectedReorderColor) {
        showToast('Please select a color first', 'warning');
        return false;
    }

    if (isReorderCustomColor) {
        const customBox = document.querySelector('.reorder-customization-input');
        if (!customBox || !customBox.value || customBox.value.trim() === '') {
            showToast('Please describe your custom color', 'warning');
            if (customBox) customBox.focus();
            return false;
        }
    }

    return true;
}

// Show reorder product modal
function showReorderProductModal() {
    const modal = document.getElementById('reorderProductModal');
    if (!modal) {
        console.error('❌ Reorder modal not found!');
        return;
    }

    console.log('Showing reorder modal');

    modal.style.display = 'flex';
    modal.style.opacity = '0';

    setTimeout(() => {
        modal.style.opacity = '1';
        modal.classList.add('show');
    }, 10);

    document.body.style.overflow = 'hidden';
}

// Close reorder product modal
window.closeReorderProductModal = function () {
    const modal = document.getElementById('reorderProductModal');
    if (modal) {
        modal.style.opacity = '0';
        modal.classList.remove('show');

        setTimeout(() => {
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }, 300);
    }

    resetReorderModalState();
};

// Reset reorder modal state
function resetReorderModalState() {
    currentReorderProduct = null;
    currentReorderImageIndex = 0;
    currentReorderImageArray = [];
    selectedReorderSize = null;
    selectedReorderColor = null;
    isReorderCustomColor = false;

    if (reorderReviewCarouselInterval) {
        clearInterval(reorderReviewCarouselInterval);
        reorderReviewCarouselInterval = null;
    }

    const qtyInput = document.getElementById('reorderQuantity');
    if (qtyInput) qtyInput.value = 1;

    const customInput = document.querySelector('.reorder-customization-input');
    if (customInput) customInput.value = '';

    document.querySelectorAll('.reorder-color-option, .reorder-size-option').forEach(el => {
        el.classList.remove('active', 'pre-selected');
    });
}


// Open reorder checkout modal
function openReorderCheckoutModal() {
    const modal = document.getElementById('reorderCheckoutModal');
    if (! modal) {
        console.error('❌ Reorder checkout modal not found! ');
        return;
    }

    console.log('🛒 Opening reorder checkout modal');

    modal.style.display = 'flex';
    modal.style.visibility = 'visible';
    modal.style.opacity = '1';
    document.body.style.overflow = 'hidden';

    // ✅ Render items first
    setTimeout(() => renderReorderOrderedItems(), 50);
    
    // ✅ Setup address form
    setTimeout(() => setupReorderAddressForm(), 100);

    // ✅ Load saved address with proper timing
    setTimeout(async () => {
        console.log('🔄 Attempting to load saved address...');
        const savedAddress = await loadReorderSavedAddress();
        if (savedAddress) {
            console.log('✅ Saved address loaded:', savedAddress);
        } else {
            console.log('ℹ️ No saved address to load');
        }
    }, 200);

    showDeliveryNote();
}

// Close reorder checkout modal
window.closeReorderCheckoutModal = function () {
    const modal = document.getElementById('reorderCheckoutModal');
    if (modal) {
        modal.style.display = 'none';
        modal.style.visibility = 'hidden';
        modal.style.opacity = '0';
        document.body.style.overflow = 'auto';
    }

    reorderCheckoutItems = [];
};

function validatePayLaterEligibility(subtotal) {
    const couponSelect = document.getElementById('Coupon');
    if (!couponSelect) return;

    [...couponSelect.options].forEach(opt => {
        // Only for Pay Later coupons
        if (opt.dataset.isPayLater === "1") {
            const originalValue = Number(opt.dataset.value); // always use original value
            if (subtotal > originalValue) {
                opt.disabled = true;
                opt.textContent = `${opt.dataset.name} - ₱${originalValue.toLocaleString()} (Cannot use)`;
            } else {
                opt.disabled = false;
                opt.textContent = `${opt.dataset.name} - ₱${originalValue.toLocaleString()}`;
            }
        }
    });
}

function round2(n) {
    return Math.round(n * 100) / 100;
}

// Render ordered items in checkout
function renderReorderOrderedItems() {
    const container = document.getElementById('reorderOrderedItems');
    if (!container) {
        console.error('Reorder items container not found');
        return;
    }

    if (!reorderCheckoutItems || reorderCheckoutItems.length === 0) {
        container.innerHTML = '<p style="text-align: center; color: #666;">No items to checkout</p>';
        return;
    }

    console.log('📦 Rendering reorder items:', reorderCheckoutItems);

    let html = '';
    let grandSubtotal = 0;
    let totalSaleDiscountAmount = 0;
    let totalBulkDiscountAmount = 0;
    let grandTotal = 0;
    let discountDetails = [];

    reorderCheckoutItems.forEach(function (item) {
        const originalPrice = parseFloat(item.original_price) || parseFloat(item.product_price) || 0;
        const saleDiscount = parseFloat(item.sale_discount) || 0;
        const wholesaleDiscount = parseFloat(item.wholesale_discount) || 0;
        const quantity = parseInt(item.quantity) || 1;

        // Sequential discount calculation
        // Subtotal (original price × quantity)
        const subtotal = originalPrice * quantity;
        grandSubtotal += subtotal;

        // Apply sale discount
        let priceAfterSale = originalPrice;
        let saleDiscountAmount = 0;
        if (saleDiscount > 0) {
            priceAfterSale = originalPrice * (1 - saleDiscount / 100);
            saleDiscountAmount = (originalPrice - priceAfterSale) * quantity;
            totalSaleDiscountAmount += saleDiscountAmount;
        }

        // Apply bulk discount on ALREADY DISCOUNTED price
        let finalPricePerUnit = priceAfterSale;
        let bulkDiscountAmount = 0;
        if (wholesaleDiscount > 0) {
            finalPricePerUnit = priceAfterSale * (1 - wholesaleDiscount / 100);
            bulkDiscountAmount = (priceAfterSale - finalPricePerUnit) * quantity;
            totalBulkDiscountAmount += bulkDiscountAmount;
        }

        // Round to 2 decimal places
        //const itemTotal = Math.round(finalPricePerUnit * quantity * 100) / 100;
        // Round to whole numbers
        const itemTotal = Math.round(finalPricePerUnit * quantity);
        grandTotal += itemTotal;

        if (saleDiscount > 0 || wholesaleDiscount > 0) {
            discountDetails.push({
                productName: item.product_name,
                saleDiscount: Math.round(saleDiscount),
                wholesaleDiscount: Math.round(wholesaleDiscount),
                // saleAmount: Math.round(saleDiscountAmount * 100) / 100,
                // bulkAmount: Math.round(bulkDiscountAmount * 100) / 100
                saleAmount: Math.round(saleDiscountAmount),
                bulkAmount: Math.round(bulkDiscountAmount)
            });
        }

        const displayPrice = Math.round(originalPrice);

        // EXTRACT ONLY COLOR NAME - NO HEX VALUE
        let displayColorName = '';
        if (item.selected_color && item.selected_color.includes('|')) {
            const colorParts = item.selected_color.split('|');
            displayColorName = colorParts[0].trim();
        } else if (item.selected_color === 'Custom Color') {
            displayColorName = '🎨 Custom Color';
        } else {
            displayColorName = item.selected_color || 'No Color';
        }

        const requestText = item.custom_color_details || item.general_customization || '';

        let specialRequest = '';
        if (requestText) {
            const bgColor = item.is_custom_color ? '#f5e6d3' : '#f9f7f4';
            const label = item.is_custom_color ? '🎨 Custom Color' : 'Special Request';
            specialRequest = `
                <div style="font-size: 11px; color: #8B4513; margin-top: 4px; font-style: italic; 
                           background: ${bgColor}; padding: 4px 8px; border-radius: 4px;">
                    ${label}: ${escapeHtml(requestText)}
                </div>
            `;
        }

        html += `
            <div class="reorder-ordered-product-item">
                <img src="${escapeHtml(item.product_image)}" alt="${escapeHtml(item.product_name)}" 
                     class="reorder-ordered-product-img" onerror="this.src='./assets/images/placeholder-image.jpg'">
                <div class="reorder-ordered-product-info">
                    <div class="reorder-ordered-product-name">${escapeHtml(item.product_name)}</div>
                    <div class="reorder-ordered-product-variant">
                        <span style="background: #d4a574; color: white; padding: 2px 8px; 
                                    border-radius: 12px; margin-right: 4px; font-size: 11px;">
                            Size: ${escapeHtml(item.selected_size)}
                        </span>
                        <span style="background: #8B4513; color: white; padding: 2px 8px; 
                                    border-radius: 12px; font-size: 11px;">
                            ${escapeHtml(displayColorName)}
                        </span>
                    </div>
                    ${specialRequest}
                    <div class="reorder-ordered-product-qty">Qty: ${quantity}x</div>
                </div>
                <div class="reorder-ordered-product-price">₱${displayPrice.toLocaleString()}</div>
            </div>
        `;
    });

    container.innerHTML = html;

     // -------------------------------
    // Apply coupons
    // -------------------------------
    let couponDiscounts = [];
    let totalCouponAmount = 0;

    if (window.appliedCoupons?.length) {
        window.appliedCoupons.forEach(coupon => {
            let amount = 0;
            if (coupon.type === 'percent') amount = grandTotal * (coupon.value / 100);
            else amount = coupon.value;

            amount = Math.min(amount, grandTotal);
            totalCouponAmount += amount;

            couponDiscounts.push({
                name: coupon.code,
                unit: coupon.type === 'percent' ? `${coupon.value}%` : `₱${coupon.value}`,
                amount: round2(amount),
                isPayLater: coupon.isPayLater
            });
        });
        grandTotal -= totalCouponAmount;
    }

    // Validate Pay Later eligibility dynamically
    validatePayLaterEligibility(grandSubtotal);

    // Round totals
    grandSubtotal = round2(grandSubtotal);
    totalSaleDiscount = round2(totalSaleDiscountAmount);
    totalBulkDiscount = round2(totalBulkDiscountAmount);
    grandTotal = round2(grandTotal);

    // Update totals UI
    updateReorderCheckoutTotals(grandSubtotal, totalSaleDiscount, totalBulkDiscount, grandTotal, discountDetails, couponDiscounts);
}

// Update checkout totals
function updateReorderCheckoutTotals(grandSubtotal, totalSaleDiscount, totalBulkDiscount, grandTotal, discountDetails = [], couponDiscounts = []) {
    const subtotalEl = document.getElementById('reorderCheckoutSubtotal');
    const totalEl = document.getElementById('reorderCheckoutTotal');
    const discountContainer = document.getElementById('reorderDiscountBreakdown');

    // Round to whole numbers (no decimals)
    const subtotal = Math.round(grandSubtotal);
    const saleDiscountTotal = Math.round(totalSaleDiscount);
    const bulkDiscountTotal = Math.round(totalBulkDiscount);
    const finalTotal = Math.round(grandTotal);
    const totalSavings = Math.round(saleDiscountTotal + bulkDiscountTotal);

    const hasDiscount = totalSavings > 0;

    // Display subtotal with brown theme
    if (subtotalEl) {
        subtotalEl.textContent = `₱${subtotal.toLocaleString()}`;
        subtotalEl.style.color = '#8B4513';
        subtotalEl.style.fontWeight = '700';
        subtotalEl.style.fontSize = '18px';
    }

    // Display discount breakdown with brown theme
    if (hasDiscount && discountContainer) {
        let discountHTML = '';

        // Show sale discount if exists
        if (saleDiscountTotal > 0) {
            const salePercent = discountDetails.find(d => d.saleDiscount > 0)?.saleDiscount || 0;
            discountHTML += `
                <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #e0d0b8;">
                    <span style="color: #6B4423; font-size: 15px; font-weight: 500;">
                        Sale Discount (${salePercent}%):
                    </span>
                    <span style="color: #A0522D; font-size: 15px; font-weight: 600;">
                        - ₱${saleDiscountTotal.toLocaleString()}
                    </span>
                </div>
            `;
        }

        // Show bulk discount if exists
        if (bulkDiscountTotal > 0) {
            const bulkPercent = discountDetails.find(d => d.wholesaleDiscount > 0)?.wholesaleDiscount || 0;
            discountHTML += `
                <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #e0d0b8;">
                    <span style="color: #6B4423; font-size: 15px; font-weight: 500;">
                        Bulk Discount (${bulkPercent}%):
                    </span>
                    <span style="color: #A0522D; font-size: 15px; font-weight: 600;">
                        - ₱${bulkDiscountTotal.toLocaleString()}
                    </span>
                </div>
            `;
        }

        // Show coupon discounts if exist
        if (couponDiscounts && couponDiscounts.length > 0) {
            couponDiscounts.forEach(coupon => {
                const label = coupon.isPayLater ? '💰 Pay Later Discount' : '🎟️ Coupon';
                discountHTML += `
                    <div style="display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid #e0d0b8;">
                        <span style="color: #6B4423; font-size: 15px; font-weight: 500;">
                            ${label} (${coupon.name}):
                        </span>
                        <span style="color: #A0522D; font-size: 15px; font-weight: 600;">
                            - ₱${Math.round(coupon.amount).toLocaleString()}
                        </span>
                    </div>
                `;
            });
        }

        // Calculate total savings including coupons
        const couponTotal = couponDiscounts?.reduce((sum, c) => sum + (c.amount || 0), 0) || 0;
        const allSavings = totalSavings + Math.round(couponTotal);

        // Show total savings with green color for emphasis
        if (allSavings > 0) {
            discountHTML += `
                <div style="display: flex; justify-content: space-between; padding: 10px 0; 
                           background: #f5f0e8; margin: 8px -12px; padding-left: 12px; padding-right: 12px;
                           border-radius: 4px;">
                    <span style="color: #6B4423; font-size: 16px; font-weight: 700;">
                        Total Savings:
                    </span>
                    <span style="color: #2d7a2d; font-size: 16px; font-weight: 700;">
                        - ₱${allSavings.toLocaleString()}
                    </span>
                </div>
            `;
        }

        discountContainer.innerHTML = discountHTML;
        discountContainer.style.display = 'block';
        discountContainer.style.padding = '0';
        discountContainer.style.margin = '12px 0';
    } else if (discountContainer) {
        discountContainer.style.display = 'none';
    }

    // Display final total with prominent brown styling
    if (totalEl) {
        totalEl.textContent = `₱${finalTotal.toLocaleString()}`;
        totalEl.style.color = '#8B4513';
        totalEl.style.fontWeight = 'bold';
        totalEl.style.fontSize = '28px';
    }
}


// SAVE ADDRESS FUNCTIONALITY
function saveReorderAddress() {
    const provinceSelect = document.getElementById('reorderProvince');
    const citySelect = document.getElementById('reorderCity');
    const barangaySelect = document.getElementById('reorderBarangay');

    const addressData = {
        fullName: document.getElementById('reorderFullName')?.value?. trim() || '',
        phoneNumber: document.getElementById('reorderPhoneNumber')?.value?.trim() || '',
        region: {
            code: CENTRAL_VISAYAS_CODE,
            text: 'Central Visayas (Region VII)'
        },
        province: {
            code: provinceSelect?.value || CEBU_PROVINCE_CODE, // ✅ Default to Cebu
            text: provinceSelect?.options[provinceSelect?. selectedIndex]?.text || 'Cebu'
        },
        city: {
            code: citySelect?.value || '',
            text: citySelect?.options[citySelect?.selectedIndex]?. text || ''
        },
        barangay: {
            code: barangaySelect?.value || '',
            text: barangaySelect?.options[barangaySelect?.selectedIndex]?.text || ''
        },
        streetAddress: document.getElementById('reorderStreetAddress')?.value?.trim() || '',
        savedAt: new Date().toISOString()
    };

    // Save to localStorage
    try {
        localStorage.setItem(REORDER_ADDRESS_KEY, JSON.stringify(addressData));
        console.log('💾 Address saved to localStorage:', addressData);
    } catch (error) {
        console.error('❌ Failed to save to localStorage:', error);
    }

    // Backup to cookie (expires in 30 days)
    try {
        const expires = new Date();
        expires. setTime(expires.getTime() + (30 * 24 * 60 * 60 * 1000));
        document.cookie = `${REORDER_ADDRESS_KEY}=${encodeURIComponent(JSON.stringify(addressData))};expires=${expires.toUTCString()};path=/`;
        console.log('🍪 Address saved to cookie');
    } catch (error) {
        console.error('❌ Failed to save to cookie:', error);
    }

    showToast('Address saved successfully!', 'success');
    return addressData;
}

// LOAD SAVED ADDRESS
function loadReorderSavedAddress() {
    let addressData = null;

    // Try loading from localStorage first
    try {
        const savedData = localStorage.getItem(REORDER_ADDRESS_KEY);
        if (savedData) {
            addressData = JSON.parse(savedData);
            console.log('✅ Loaded address from localStorage:', addressData);
        }
    } catch (error) {
        console.error('❌ Failed to load from localStorage:', error);
    }

    // Fallback to cookie if localStorage failed
    if (!addressData) {
        try {
            const cookieAddress = getAddressCookie(REORDER_ADDRESS_KEY);
            if (cookieAddress) {
                addressData = cookieAddress;
                console.log('✅ Loaded address from cookie');
            }
        } catch (error) {
            console.error('❌ Failed to load from cookie:', error);
        }
    }

    // If no saved address found, return null
    if (!addressData) {
        console.log('ℹ️ No saved address found');
        return null;
    }

    // ✅ Fill in the form fields IMMEDIATELY
    if (addressData.fullName) {
        const fullNameField = document.getElementById('reorderFullName');
        if (fullNameField) {
            fullNameField.value = addressData.fullName;
            console.log('✅ Set fullName:', addressData.fullName);
        }
    }

    if (addressData.phoneNumber) {
        const phoneField = document.getElementById('reorderPhoneNumber');
        if (phoneField) {
            phoneField.value = addressData.phoneNumber;
            console. log('✅ Set phoneNumber:', addressData.phoneNumber);
        }
    }

    if (addressData.streetAddress) {
        const streetField = document.getElementById('reorderStreetAddress');
        if (streetField) {
            streetField. value = addressData.streetAddress;
            console.log('✅ Set streetAddress:', addressData. streetAddress);
        }
    }

    // ✅ Load location cascade asynchronously
    loadReorderLocationCascade(addressData);

    console.log('✅ Address form populated');
    return addressData;
}

// LOAD LOCATION CASCADE
async function loadReorderLocationCascade(addressData) {
    try {
        console.log('🔄 Loading location cascade... ', addressData);
        
        // ✅ Wait for Central Visayas to load first
        await fetchReorderRegions();
        await new Promise(resolve => setTimeout(resolve, 100));

        // ✅ Load provinces for Central Visayas
        await fetchReorderProvinces(CENTRAL_VISAYAS_CODE);
        await new Promise(resolve => setTimeout(resolve, 150));

        // ✅ CHANGED: Check if saved province is Cebu, if not use Cebu as default
        const provinceSelect = document.getElementById('reorderProvince');
        if (provinceSelect) {
            // Use saved province if it's within Central Visayas, otherwise use Cebu
            const savedProvinceCode = addressData.province?. code || CEBU_PROVINCE_CODE;
            provinceSelect.value = savedProvinceCode;

            // Load cities for the selected province
            await fetchReorderCities(savedProvinceCode);
            await new Promise(resolve => setTimeout(resolve, 150));

            // ✅ Load saved city if available
            if (addressData.city && addressData.city.code) {
                const citySelect = document.getElementById('reorderCity');
                if (citySelect) {
                    citySelect. value = addressData.city.code;

                    await fetchReorderBarangays(addressData.city.code);
                    await new Promise(resolve => setTimeout(resolve, 150));

                    // ✅ Load saved barangay if available
                    if (addressData.barangay && addressData.barangay.code) {
                        const barangaySelect = document.getElementById('reorderBarangay');
                        if (barangaySelect) {
                            barangaySelect. value = addressData.barangay.code;
                        }
                    }
                }
            }
        }

        console.log('✅ Location cascade loaded (Central Visayas - Cebu)');
    } catch (error) {
        console.error('❌ Error loading location cascade:', error);
        showToast('Some location fields may not have loaded.  Please select manually.', 'warning');
    }
}


const CENTRAL_VISAYAS_CODE = '070000000';
const CEBU_PROVINCE_CODE = '072200000';

// FETCH LOCATION DATA
function fetchReorderRegions() {
    return new Promise((resolve, reject) => {
        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller. abort(), 10000);

        fetch("https://psgc.gitlab.io/api/regions/", {
            signal: controller. signal,
            mode: 'cors',
            headers: { 'Accept': 'application/json' }
        })
        .then(response => {
            clearTimeout(timeoutId);
            if (!response.ok) throw new Error('Failed to fetch regions');
            return response.json();
        })
        .then(data => {
            // ✅ Filter to only show Central Visayas
            const centralVisayas = data.filter(region => region.code === CENTRAL_VISAYAS_CODE);
            
            if (centralVisayas.length === 0) {
                throw new Error('Central Visayas region not found');
            }
            
            // Cache only Central Visayas
            reorderLocationCache.regions = centralVisayas;
            
            const regionSelect = document.getElementById('reorderRegion');
            if (regionSelect) {
                populateReorderSelect(regionSelect, centralVisayas, 'Central Visayas (Region VII)');
                
                // ✅ Auto-select Central Visayas
                regionSelect.value = CENTRAL_VISAYAS_CODE;
                
                // ✅ CHANGED: Load provinces and auto-select Cebu
                fetchReorderProvinces(CENTRAL_VISAYAS_CODE). then(() => {
                    const provinceSelect = document.getElementById('reorderProvince');
                    if (provinceSelect) {
                        provinceSelect.value = CEBU_PROVINCE_CODE;
                        // ✅ Auto-load cities for Cebu
                        fetchReorderCities(CEBU_PROVINCE_CODE);
                    }
                });
            }
            
            console.log('✅ Central Visayas loaded, Cebu auto-selected');
            resolve(centralVisayas);
        })
        .catch(error => {
            clearTimeout(timeoutId);
            console.error('❌ Error fetching regions:', error);
            
            const regionSelect = document.getElementById('reorderRegion');
            if (regionSelect) {
                regionSelect.innerHTML = '<option value="">Unable to load region - Please refresh</option>';
            }
            
            showToast('Unable to load location data. Please refresh the page. ', 'error');
            reject(error);
        });
    });
}

function fetchReorderProvinces(regionCode) {
    return new Promise((resolve, reject) => {
        // Check cache first
        if (reorderLocationCache. provinces[regionCode]) {
            const cachedData = reorderLocationCache.provinces[regionCode];
            // ✅ Filter to Cebu only
            const cebuOnly = cachedData.filter(p => p.code === CEBU_PROVINCE_CODE);
            populateReorderSelect(document.getElementById('reorderProvince'), cebuOnly, 'Cebu Province');
            resolve(cebuOnly);
            return;
        }

        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller. abort(), 10000);

        fetch(`https://psgc.gitlab.io/api/regions/${regionCode}/provinces/`, {
            signal: controller.signal,
            mode: 'cors',
            headers: { 'Accept': 'application/json' }
        })
        .then(response => {
            clearTimeout(timeoutId);
            if (!response.ok) throw new Error('Failed to fetch provinces');
            return response.json();
        })
        .then(data => {
            // ✅ Filter to ONLY Cebu province
            const cebuOnly = data. filter(province => province.code === CEBU_PROVINCE_CODE);
            
            if (cebuOnly.length === 0) {
                throw new Error('Cebu province not found in API response');
            }
            
            // ✅ Cache only Cebu
            reorderLocationCache.provinces[regionCode] = cebuOnly;
            
            // ✅ Populate with Cebu only
            populateReorderSelect(document.getElementById('reorderProvince'), cebuOnly, 'Cebu Province');
            populateReorderSelect(document.getElementById('reorderCity'), null, 'Select City');
            populateReorderSelect(document.getElementById('reorderBarangay'), null, 'Select Barangay');
            
            console.log('✅ Cebu province loaded and locked');
            resolve(cebuOnly);
        })
        .catch(error => {
            clearTimeout(timeoutId);
            console.error('❌ Error fetching provinces:', error);
            
            const provinceSelect = document.getElementById('reorderProvince');
            if (provinceSelect) {
                provinceSelect.innerHTML = '<option value="">Unable to load provinces - Try again</option>';
            }
            
            reject(error);
        });
    });
}

function fetchReorderCities(provinceCode) {
    return new Promise((resolve, reject) => {
        // Check cache first
        if (reorderLocationCache.cities[provinceCode]) {
            populateReorderSelect(document.getElementById('reorderCity'), 
                                 reorderLocationCache.cities[provinceCode], 'Select City');
            resolve(reorderLocationCache.cities[provinceCode]);
            return;
        }

        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 10000);

        fetch(`https://psgc.gitlab.io/api/provinces/${provinceCode}/cities-municipalities/`, {
            signal: controller.signal,
            mode: 'cors',
            headers: { 'Accept': 'application/json' }
        })
        .then(response => {
            clearTimeout(timeoutId);
            if (!response.ok) throw new Error('Failed to fetch cities');
            return response.json();
        })
        .then(data => {
            reorderLocationCache.cities[provinceCode] = data; // Cache
            populateReorderSelect(document.getElementById('reorderCity'), data, 'Select City');
            populateReorderSelect(document.getElementById('reorderBarangay'), null, 'Select Barangay');
            console.log('✅ Cities loaded successfully');
            resolve(data);
        })
        .catch(error => {
            clearTimeout(timeoutId);
            console.error('❌ Error fetching cities:', error);
            
            const citySelect = document.getElementById('reorderCity');
            if (citySelect) {
                citySelect.innerHTML = '<option value="">Unable to load cities - Try again</option>';
            }
            
            reject(error);
        });
    });
}

function fetchReorderBarangays(cityCode) {
    return new Promise((resolve, reject) => {
        // Check cache first
        if (reorderLocationCache.barangays[cityCode]) {
            populateReorderSelect(document.getElementById('reorderBarangay'), 
                                 reorderLocationCache.barangays[cityCode], 'Select Barangay');
            resolve(reorderLocationCache.barangays[cityCode]);
            return;
        }

        const controller = new AbortController();
        const timeoutId = setTimeout(() => controller.abort(), 10000);

        fetch(`https://psgc.gitlab.io/api/cities-municipalities/${cityCode}/barangays/`, {
            signal: controller.signal,
            mode: 'cors',
            headers: { 'Accept': 'application/json' }
        })
        .then(response => {
            clearTimeout(timeoutId);
            if (!response.ok) throw new Error('Failed to fetch barangays');
            return response.json();
        })
        .then(data => {
            reorderLocationCache.barangays[cityCode] = data; // Cache
            populateReorderSelect(document.getElementById('reorderBarangay'), data, 'Select Barangay');
            console.log('✅ Barangays loaded successfully');
            resolve(data);
        })
        .catch(error => {
            clearTimeout(timeoutId);
            console.error('❌ Error fetching barangays:', error);
            
            const barangaySelect = document.getElementById('reorderBarangay');
            if (barangaySelect) {
                barangaySelect.innerHTML = '<option value="">Unable to load barangays - Try again</option>';
            }
            
            reject(error);
        });
    });
}


// POPULATE SELECT DROPDOWN
function populateReorderSelect(selectElement, data, placeholder) {
    if (!selectElement) return;
    
    // ✅ Special handling for Central Visayas - show as selected and disabled
    if (placeholder === 'Central Visayas (Region VII)' && data && data.length > 0) {
        selectElement.innerHTML = '';
        const option = document.createElement('option');
        option.value = data[0].code;
        option.textContent = 'Central Visayas (Region VII)';
        option.selected = true;
        selectElement.appendChild(option);
        
        // ✅ Disable region selection
        selectElement.disabled = true;
        selectElement.style.backgroundColor = '#f5f5f5';
        selectElement.style.cursor = 'not-allowed';
        return;
    }
    
    // ✅ NEW: Special handling for Cebu province (if you want to lock it)
    if (placeholder === 'Cebu Province' && data && data.length > 0) {
        selectElement.innerHTML = '';
        const cebuOption = data.find(item => item.code === CEBU_PROVINCE_CODE);
        if (cebuOption) {
            const option = document.createElement('option');
            option.value = cebuOption.code;
            option.textContent = 'Cebu';
            option.selected = true;
            selectElement.appendChild(option);
            
            // ✅ OPTIONAL: Disable province selection to lock Cebu
            selectElement.disabled = true;
            selectElement. style.backgroundColor = '#f5f5f5';
            selectElement.style.cursor = 'not-allowed';
            return;
        }
    }
    
    // Normal handling for other dropdowns (City, Barangay)
    selectElement.innerHTML = `<option value="">${placeholder}</option>`;
    if (data) {
        data.forEach(item => {
            const option = document.createElement('option');
            option.value = item.code;
            option.textContent = item.name;
            selectElement.appendChild(option);
        });
    }
}

// GET ADDRESS FROM COOKIE
function getAddressCookie(name) {
    const nameEQ = name + "=";
    const ca = document.cookie.split(';');
    for (let i = 0; i < ca.length; i++) {
        let c = ca[i];
        while (c.charAt(0) === ' ') c = c.substring(1);
        if (c.indexOf(nameEQ) === 0) {
            try {
                return JSON.parse(decodeURIComponent(c.substring(nameEQ.length)));
            } catch (e) {
                console.error('Error parsing cookie:', e);
                return null;
            }
        }
    }
    return null;
}


// SETUP ADDRESS FORM
function setupReorderAddressForm() {
    // Setup location dropdowns with event listeners
    setupReorderLocationDropdowns();

    // Setup form submission
    const form = document.getElementById('reorderAddressForm');
    if (form) {
        form.onsubmit = function (e) {
            e.preventDefault();
            saveReorderAddress();
            return false;
        };
    }

    // Setup phone number validation
    const phoneInput = document.getElementById('reorderPhoneNumber');
    if (phoneInput) {
        phoneInput.addEventListener('input', function (e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length > 11) value = value.slice(0, 11);
            e.target.value = value;

            // Visual feedback
            if (value.length > 0 && value.length < 11) {
                e.target.style.borderColor = '#ffc107';
            } else if (value.length === 11 && isValidPhilippineNumber(value)) {
                e.target.style.borderColor = '#28a745';
            } else if (value.length === 11) {
                e.target.style.borderColor = '#dc3545';
            } else {
                e.target.style.borderColor = '#e9ecef';
            }
        });

        phoneInput.setAttribute('maxlength', '11');
        phoneInput.setAttribute('pattern', '[0-9]{11}');
        phoneInput.setAttribute('placeholder', '09XXXXXXXXX');
    }

    // Add "Save Address" button
    addSaveAddressButton();
}


// ADD SAVE ADDRESS BUTTON
function addSaveAddressButton() {
    const addressForm = document.getElementById('reorderAddressForm');
    if (!addressForm) return;

    // Check if button already exists
    if (document.getElementById('btnSaveReorderAddress')) return;

    const saveBtn = document.createElement('button');
    saveBtn.id = 'btnSaveReorderAddress';
    saveBtn.type = 'button';
    saveBtn.className = 'btn-save-address';
    // saveBtn.textContent = '💾 Save Address for Next Time';
    // saveBtn.style.cssText = `
    //     width: 100%;
    //     padding: 12px;
    //     background: #28a745;
    //     color: white;
    //     border: none;
    //     border-radius: 6px;
    //     cursor: pointer;
    //     font-size: 14px;
    //     font-weight: 600;
    //     margin-top: 15px;
    //     transition: background 0.3s ease;
    // `;

    saveBtn.addEventListener('mouseover', function () {
        this.style.background = '#218838';
    });

    saveBtn.addEventListener('mouseout', function () {
        this.style.background = '#28a745';
    });

    saveBtn.onclick = function () {
        if (validateReorderAddress()) {
            saveReorderAddress();
        } else {
            showToast('Please fill in all address fields first', 'warning');
        }
    };

    addressForm.appendChild(saveBtn);
}


// VALIDATE ADDRESS
function validateReorderAddress() {
    const fullName = document.getElementById('reorderFullName')?.value?.trim();
    const phoneNumber = document.getElementById('reorderPhoneNumber')?.value?.trim();
    const region = document.getElementById('reorderRegion')?.value;
    const province = document.getElementById('reorderProvince')?.value;
    const city = document.getElementById('reorderCity')?.value;
    const barangay = document.getElementById('reorderBarangay')?.value;
    const streetAddress = document.getElementById('reorderStreetAddress')?.value?.trim();

    if (!fullName || !phoneNumber || !region || !province || !city || !barangay || !streetAddress) {
        return false;
    }

    if (phoneNumber.length !== 11 || !isValidPhilippineNumber(phoneNumber)) {
        return false;
    }

    return true;
}


// VALIDATE PHILIPPINE PHONE NUMBER
function isValidPhilippineNumber(phoneNumber) {
    const cleaned = phoneNumber.replace(/\D/g, '');
    if (cleaned.length !== 11 || !cleaned.startsWith('09')) return false;

    const validPrefixes = [
        '0813', '0817', '0905', '0906', '0915', '0916', '0917', '0926', '0927', '0935', '0936',
        '0945', '0953', '0954', '0955', '0956', '0965', '0966', '0967', '0975', '0976', '0977',
        '0978', '0979', '0995', '0996', '0997', '0908', '0909', '0910', '0912', '0918', '0919',
        '0920', '0921', '0928', '0929', '0930', '0938', '0939', '0946', '0947', '0948', '0949',
        '0950', '0951', '0961', '0962', '0963', '0964', '0968', '0969', '0970', '0971', '0980',
        '0981', '0989', '0992', '0993', '0994', '0998', '0999', '0922', '0923', '0924', '0925',
        '0931', '0932', '0933', '0934', '0940', '0941', '0942', '0943', '0895', '0896', '0897',
        '0898', '0991'
    ];

    const prefix = cleaned.substring(0, 4);
    return validPrefixes.includes(prefix);
}


// SETUP LOCATION DROPDOWNS
function setupReorderLocationDropdowns() {
    // ✅ Load Central Visayas on page load
    fetchReorderRegions();

    // ✅ Region is now fixed to Central Visayas, no need for region change listener

    // Province change event
    const provinceSelect = document.getElementById('reorderProvince');
    if (provinceSelect) {
        provinceSelect.addEventListener('change', (e) => {
            const code = e.target.value;
            if (code) {
                fetchReorderCities(code);
            } else {
                populateReorderSelect(document.getElementById('reorderCity'), null, 'Select City');
                populateReorderSelect(document. getElementById('reorderBarangay'), null, 'Select Barangay');
            }
        });
    }

    // City change event
    const citySelect = document.getElementById('reorderCity');
    if (citySelect) {
        citySelect.addEventListener('change', (e) => {
            const code = e.target.value;
            if (code) {
                fetchReorderBarangays(code);
            } else {
                populateReorderSelect(document.getElementById('reorderBarangay'), null, 'Select Barangay');
            }
        });
    }
}


// TOGGLE ADDRESS SECTION
window.toggleReorderAddressSection = function () {
    const paymentSelect = document.getElementById('reorderPaymentMethod');
    const addressSection = document.getElementById('reorderAddressForm');

    if (!addressSection || !paymentSelect) return;

    const selectedValue = paymentSelect.value;

    if (selectedValue.includes('delivery')) {
        addressSection.style.display = 'block';
        hideReorderPickupInfo();
    } else if (selectedValue.includes('pickup')) {
        addressSection.style.display = 'none';
        showReorderPickupInfo();
    } else {
        addressSection.style.display = 'none';
        hideReorderPickupInfo();
    }
};


// SHOW PICKUP INFO
function showReorderPickupInfo() {
    hideReorderPickupInfo();

    if (!reorderCheckoutItems || reorderCheckoutItems.length === 0) return;

    const firstItem = reorderCheckoutItems[0];
    const paymentMethodContainer = document.querySelector('#reorderPaymentMethod')?.closest('.reorder-checkout-section');

    if (!paymentMethodContainer) return;

    const pickupInfo = document.createElement('div');
    pickupInfo.id = 'reorderPickupLocationInfo';
    pickupInfo.style.cssText = `
        margin-top: 20px; padding: 20px; background: #fff8f3; 
        border: 2px solid #8B4513; border-radius: 8px; 
        box-shadow: 0 2px 8px rgba(139, 69, 19, 0.1);
    `;

    const shopName = firstItem.seller_username ||
        (currentReorderProduct ? currentReorderProduct.sellerName : 'Seller');
    const sellerAddress = firstItem.seller_address ||
        (currentReorderProduct ? currentReorderProduct.sellerAddress : 'Address not available');
    const sellerContact = firstItem.seller_contact ||
        (currentReorderProduct ? currentReorderProduct.sellerContact : '');

    let sellerFullName = '';

    if (firstItem.seller_firstname || firstItem.seller_lastname) {
        const firstName = (firstItem.seller_firstname || '').trim();
        const lastName = (firstItem.seller_lastname || '').trim();
        const middleInitial = (firstItem.seller_middleinitial || '').trim();

        sellerFullName = firstName;
        if (middleInitial) sellerFullName += ' ' + middleInitial + '.';
        if (lastName) sellerFullName += ' ' + lastName;
        sellerFullName = sellerFullName.trim();
    }
    else if (currentReorderProduct) {
        const firstName = (currentReorderProduct.sellerFirstname || '').trim();
        const lastName = (currentReorderProduct.sellerLastname || '').trim();
        const middleInitial = (currentReorderProduct.sellerMiddleinitial || '').trim();

        sellerFullName = firstName;
        if (middleInitial) sellerFullName += ' ' + middleInitial + '.';
        if (lastName) sellerFullName += ' ' + lastName;
        sellerFullName = sellerFullName.trim();
    }

    let sellerNameHTML = '';
    if (sellerFullName && sellerFullName !== '') {
        sellerNameHTML = `
            <div style="margin-bottom: 12px;">
                <p style="margin: 0 0 4px 0; font-weight: 700; color: #2d1810; font-size: 16px;">
                    ${escapeHtml(shopName)}'s Shop
                </p>
                <p style="margin: 0; font-size: 13px; color: #666; font-style: italic;">
                    Seller Name: ${escapeHtml(sellerFullName)}
                </p>
            </div>
        `;
    } else {
        sellerNameHTML = `
            <p style="margin: 0 0 12px 0; font-weight: 700; color: #2d1810; font-size: 16px;">
                ${escapeHtml(shopName)}'s Shop
            </p>
        `;
    }

    let contactHTML = '';
    if (sellerContact) {
        contactHTML = `
            <p style="margin: 8px 0 0 0; color: #8B4513; font-size: 14px;">
                <strong>Contact:</strong> ${escapeHtml(sellerContact)}
            </p>
        `;
    }

    pickupInfo.innerHTML = `
        <h3 style="color: #8B4513; margin: 0 0 16px 0; font-size: 18px; font-weight: 700;">
            <span style="margin-right: 8px; font-size: 22px;">📍</span> Pickup Location
        </h3>
        <div style="background: white; padding: 18px; border-radius: 8px; border: 1px solid #e8ddd4;">
            ${sellerNameHTML}
            <p style="margin: 0 0 8px 0; color: #5d4037; line-height: 1.6; font-size: 14px;">
                <strong>Address:</strong> ${escapeHtml(sellerAddress)}
            </p>
            ${contactHTML}
        </div>
        <p style="margin: 16px 0 0 0; font-size: 12px; color: #666; font-style: italic;">
            <span style="margin-right: 4px;">ℹ️</span>
            Please coordinate with the seller for pickup schedule and payment details.
        </p>
    `;

    paymentMethodContainer.insertAdjacentElement('afterend', pickupInfo);
}


// HIDE PICKUP INFO
function hideReorderPickupInfo() {
    const pickupInfo = document.getElementById('reorderPickupLocationInfo');
    if (pickupInfo) pickupInfo.remove();
}

// PLACE REORDER ORDER
window.placeReorderOrder = function () {
    console.log('📦 Place Order clicked');

    if (!reorderCheckoutItems || reorderCheckoutItems.length === 0) {
        showToast('No items to checkout', 'error');
        return;
    }

    const paymentSelect = document.getElementById('reorderPaymentMethod');
    const finalPaymentMethod = paymentSelect?.value;

    if (!finalPaymentMethod) {
        showToast('Please select a payment and delivery method', 'warning');
        paymentSelect?.focus();
        return;
    }

    // Get buyer ID
    const buyerId = document.getElementById('reorderBuyerId')?.value ||
        document.querySelector('[data-buyer-id]')?.dataset.buyerId ||
        window.currentBuyerId ||
        window.currentUserId ||
        window.buyerId ||
        sessionStorage.getItem('buyer_id') ||
        localStorage.getItem('buyer_id') ||
        '';

    console.log('🔍 Buyer ID:', buyerId);

    // Validate buyer ID
    if (!buyerId || buyerId === '' || buyerId === 'null' || buyerId === 'undefined') {
        showToast('Unable to identify buyer. Please login again.', 'error');
        console.error('❌ No buyer ID found');
        setTimeout(() => {
            window.location.href = './login.php';
        }, 2000);
        return;
    }

    const isDelivery = finalPaymentMethod.includes('delivery');

    let fullName = '', phoneNumber = '', region = '', province = '';
    let city = '', barangay = '', streetAddress = '';

    if (isDelivery) {
        fullName = document.getElementById('reorderFullName')?.value?.trim();
        phoneNumber = document.getElementById('reorderPhoneNumber')?.value?.trim();

        const regionSelect = document.getElementById('reorderRegion');
        const provinceSelect = document.getElementById('reorderProvince');
        const citySelect = document.getElementById('reorderCity');
        const barangaySelect = document.getElementById('reorderBarangay');

        region = regionSelect?.options[regionSelect.selectedIndex]?.text?.trim();
        province = provinceSelect?.options[provinceSelect.selectedIndex]?.text?.trim();
        city = citySelect?.options[citySelect.selectedIndex]?.text?.trim();
        barangay = barangaySelect?.options[barangaySelect.selectedIndex]?.text?.trim();
        streetAddress = document.getElementById('reorderStreetAddress')?.value?.trim();

        const missingFields = [];
        if (!fullName) missingFields.push('Full Name');
        if (!phoneNumber) missingFields.push('Phone Number');
        if (!region || region === 'Select Region') missingFields.push('Region');
        if (!province || province === 'Select Province') missingFields.push('Province');
        if (!city || city === 'Select City') missingFields.push('City');
        if (!barangay || barangay === 'Select Barangay') missingFields.push('Barangay');
        if (!streetAddress) missingFields.push('Street Address');

        if (missingFields.length > 0) {
            showToast(`Please fill in: ${missingFields.join(', ')}`, 'warning');
            return;
        }

        if (phoneNumber.length !== 11 || !isValidPhilippineNumber(phoneNumber)) {
            showToast('Invalid Philippine phone number', 'error');
            document.getElementById('reorderPhoneNumber')?.focus();
            return;
        }

        // SAVE ADDRESS BEFORE ORDER
        if (typeof saveReorderAddress === 'function') {
            saveReorderAddress();
        }
    }

    // Recalculate subtotal with proper sequential discount
    let subtotal = 0;
    reorderCheckoutItems.forEach(item => {
        const originalPrice = parseFloat(item.original_price) || 0;
        const saleDiscount = parseFloat(item.sale_discount) || 0;
        const wholesaleDiscount = parseFloat(item.wholesale_discount) || 0;
        const quantity = parseInt(item.quantity) || 1;

        // Apply sale discount
        let priceAfterSale = originalPrice;
        if (saleDiscount > 0) {
            priceAfterSale = originalPrice * (1 - saleDiscount / 100);
        }

        // Apply bulk discount on ALREADY DISCOUNTED price
        let finalPricePerUnit = priceAfterSale;
        if (wholesaleDiscount > 0) {
            finalPricePerUnit = priceAfterSale * (1 - wholesaleDiscount / 100);
        }

        // Round to whole numbers and accumulate
        subtotal += Math.round(finalPricePerUnit * quantity);
    });

    // Round final subtotal to whole number
    subtotal = Math.round(subtotal);

    const orderItems = reorderCheckoutItems.map(item => ({
        product_id: parseInt(item.product_id) || 0,
        shoe_id: parseInt(item.shoe_id) || 0,
        product_name: item.product_name || '',
        product_price: parseFloat(item.product_price || 0),
        quantity: parseInt(item.quantity) || 1,
        selected_size: item.selected_size || '',
        selected_color: item.selected_color || '',
        is_custom_color: item.is_custom_color ? 1 : 0,
        custom_color_details: item.custom_color_details || '',
        general_customization: item.general_customization || '',
        item_subtotal: parseFloat(item.item_subtotal || 0),
        cart_item_id: null
    }));

    const orderData = {
        action: 'place_order',
        buyer_id: String(buyerId),
        full_name: isDelivery ? fullName : '',
        phone_number: isDelivery ? phoneNumber : '',
        region: isDelivery ? region : '',
        province: isDelivery ? province : '',
        city: isDelivery ? city : '',
        barangay: isDelivery ? barangay : '',
        street_address: isDelivery ? streetAddress : '',
        payment_method: finalPaymentMethod,
        subtotal: subtotal,
        total: subtotal,
        order_items: orderItems
    };

    console.log('📤 Order data:', orderData);

    const placeOrderBtn = document.getElementById('btnReorderPlaceOrder');
    const originalText = placeOrderBtn?.textContent || 'Place Order';
    if (placeOrderBtn) {
        placeOrderBtn.disabled = true;
        placeOrderBtn.textContent = 'Placing Order...';
    }

    fetch('./Backend/checkout-process.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(orderData)
    })
        .then(response => response.json())
        .then(data => {
            console.log('📥 Place order response:', data);

            if (data.success) {
                const orderId = data.checkout_id || data.order_id;

                // ✅ GCASH PAYMENT: Open Xendit modal after order is created
                if (finalPaymentMethod.includes("gcash")) {
                    console.log('🔄 Opening Xendit payment for checkout_id:', orderId);

                    // Format phone number for Xendit (must start with +63)
                    let formattedPhone = phoneNumber || '';
                    if (formattedPhone && formattedPhone.startsWith('09')) {
                        formattedPhone = '+63' + formattedPhone.substring(1);
                    } else if (formattedPhone && !formattedPhone.startsWith('+')) {
                        formattedPhone = '+63' + formattedPhone;
                    }

                    // Fallback to default if still empty
                    if (!formattedPhone) {
                        formattedPhone = '+639000000000';
                    }

                    if (typeof openPaymentModal === 'function') {
                        openPaymentModal({
                            order_id: orderId,
                            amount: subtotal,
                            buyer_name: fullName || "Guest",
                            buyer_email: document.getElementById("buyerEmail")?.value || "buyer@example.com",
                            phone_number: formattedPhone,
                            items: orderItems.map(item => ({
                                product_id: item.product_id,
                                product_name: item.product_name,
                                quantity: item.quantity,
                                product_price: item.product_price
                            }))
                        });
                    } else {
                        console.warn('⚠️ openPaymentModal function not found');
                    }
                } else {
                    // For non-GCash payments, show success and close modal
                    showToast('Order placed successfully!', 'success');

                    setTimeout(() => {
                        if (typeof closeReorderCheckoutModal === 'function') {
                            closeReorderCheckoutModal();
                        }

                        // Refresh order lists if functions exist
                        if (typeof fetchOrders === 'function') {
                            fetchOrders('pending');
                            fetchOrders('toreceive');
                            fetchOrders('completed');
                        }

                        if (typeof filterOrders === 'function') {
                            filterOrders('pending');
                        }
                    }, 1500);
                }
            } else {
                throw new Error(data.message || 'Failed to place order');
            }
        })
        .catch(error => {
            console.error('❌ Place order error:', error);
            showToast('❌ ' + error.message, 'error');
        })
        .finally(() => {
            if (placeOrderBtn) {
                placeOrderBtn.disabled = false;
                placeOrderBtn.textContent = originalText;
            }
        });
};


// LOAD PRODUCT REVIEWS
function loadReorderProductReviews(productId) {
    const productDetails = document.querySelector('.reorder-product-details');
    if (!productDetails) return;

    let reviewsSection = productDetails.querySelector('.reorder-reviews-section');
    if (!reviewsSection) {
        const reviewsHTML = `
            <div class="reorder-reviews-section" style="margin-top: 30px; padding-top: 20px; 
                                                        border-top: 2px solid #e0d0b8;">
                <h3 style="font-size: 18px; font-weight: bold; color: #5d4037; margin-bottom: 15px;">
                    Customer Reviews
                </h3>
                <div id="reorderReviewsContainer">
                    <p style="text-align: center; color: #999; padding: 20px;">Loading reviews...</p>
                </div>
            </div>
        `;

        productDetails.insertAdjacentHTML('beforeend', reviewsHTML);
    }

    fetch('./Backend/get-product-reviews.php?product_id=' + productId)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showReorderReviews(data.reviews, data.average_rating);
            } else {
                document.getElementById('reorderReviewsContainer').innerHTML =
                    '<p style="text-align: center; color: #dc3545; padding: 20px;">Failed to load reviews</p>';
            }
        })
        .catch(error => {
            console.error('Error loading reviews:', error);
            document.getElementById('reorderReviewsContainer').innerHTML =
                '<p style="text-align: center; color: #dc3545; padding: 20px;">Error loading reviews</p>';
        });
}


// SHOW PRODUCT REVIEWS
// SHOW PRODUCT REVIEWS IN REORDER MODAL
function showReorderReviews(reviews, averageRating) {
    const container = document.getElementById('reorderReviewsContainer');
    if (!container) return;

    if (reviews.length === 0) {
        container.innerHTML = `
            <div style="text-align: center; padding: 40px; background: #fafafa; border-radius: 8px;">
                <p style="font-size: 16px; color: #666; margin-bottom: 5px;">No reviews yet</p>
                <p style="font-size: 13px; color: #999;">Be the first to review this product!</p>
            </div>
        `;
        return;
    }

    let html = '<div style="position: relative; min-height: 200px;">' +
        '<div id="reorderReviewSlides" style="position: relative; overflow: hidden;">';

    reviews.forEach((review, index) => {
        const reviewStars = createReorderStars(review.rating);
        const date = formatReorderDate(review.feedback_date);
        const initials = getReorderInitials(review.buyer_name);

        let profileHTML = '';
        if (review.buyer_profile_image) {
            profileHTML = `
                <img src="${review.buyer_profile_image}" alt="${escapeHtml(review.buyer_name)}" 
                     style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover; 
                            border: 2px solid #8B4513; display: block;"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <div style="width: 40px; height: 40px; border-radius: 50%; background: #8B4513; 
                           color: white; display: none; align-items: center; justify-content: center; 
                           font-weight: bold;">${initials}</div>
            `;
        } else {
            profileHTML = `
                <div style="width: 40px; height: 40px; border-radius: 50%; background: #8B4513; 
                           color: white; display: flex; align-items: center; justify-content: center; 
                           font-weight: bold;">${initials}</div>
            `;
        }

        // ✅ BUILD MEDIA GALLERY FOR REORDER MODAL
        let mediaHTML = '';
        if (review.media && review.media.length > 0) {
            mediaHTML = `
                <div style="margin-top: 12px; display: grid; grid-template-columns: repeat(auto-fill, minmax(80px, 1fr)); 
                           gap: 8px; max-width: 400px;">
            `;

            review.media.forEach((item, mediaIndex) => {
                let mediaPath = item.path;
                if (mediaPath.startsWith('./')) {
                    mediaPath = mediaPath.substring(2);
                }
                const fullMediaPath = './' + mediaPath;

                if (item.type === 'image') {
                    mediaHTML += `
                        <div class="reorder-review-media-item" 
                             style="position: relative; width: 100%; padding-bottom: 100%; 
                                   border-radius: 8px; overflow: hidden; cursor: pointer;
                                   border: 2px solid #e0d0b8; background: #f5f5f5;
                                   transition: transform 0.2s, box-shadow 0.2s;"
                             onclick="window.openReorderMediaViewer(${review.feedback_id}, ${mediaIndex})"
                             onmouseover="this.style.transform='scale(1.05)'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.15)';"
                             onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';">
                            <img src="${fullMediaPath}" 
                                 style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; 
                                       object-fit: cover;"
                                 loading="lazy"
                                 onerror="console.error('Failed to load:', this.src); this.parentElement.innerHTML='<div style=\\'position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; color: #999; font-size: 11px;\\'>Failed to load</div>';">
                            <div style="position: absolute; top: 4px; right: 4px; background: rgba(0,0,0,0.6); 
                                       color: white; padding: 2px 6px; border-radius: 10px; font-size: 10px;">
                                📷
                            </div>
                        </div>
                    `;
                } else if (item.type === 'video') {
                    mediaHTML += `
                        <div class="reorder-review-media-item" 
                             style="position: relative; width: 100%; padding-bottom: 100%; 
                                   border-radius: 8px; overflow: hidden; cursor: pointer;
                                   border: 2px solid #e0d0b8; background: #f5f5f5;
                                   transition: transform 0.2s, box-shadow 0.2s;"
                             onclick="window.openReorderMediaViewer(${review.feedback_id}, ${mediaIndex})"
                             onmouseover="this.style.transform='scale(1.05)'; this.style.boxShadow='0 4px 12px rgba(0,0,0,0.15)';"
                             onmouseout="this.style.transform='scale(1)'; this.style.boxShadow='none';">
                            <video style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; 
                                         object-fit: cover;" muted>
                                <source src="${fullMediaPath}" type="video/mp4">
                            </video>
                            <div style="position: absolute; inset: 0; display: flex; align-items: center; 
                                       justify-content: center; background: rgba(0,0,0,0.3);">
                                <div style="width: 36px; height: 36px; border-radius: 50%; 
                                           background: rgba(255,255,255,0.95); display: flex; 
                                           align-items: center; justify-content: center;
                                           box-shadow: 0 2px 8px rgba(0,0,0,0.2);">
                                    ▶
                                </div>
                            </div>
                            <div style="position: absolute; top: 4px; right: 4px; background: rgba(0,0,0,0.6); 
                                       color: white; padding: 2px 6px; border-radius: 10px; font-size: 10px;">
                                🎥
                            </div>
                        </div>
                    `;
                }
            });

            mediaHTML += '</div>';
        }

        html += `
            <div class="reorder-review-slide" data-slide="${index}" 
                 data-review-id="${review.feedback_id}"
                 style="display: ${index === 0 ? 'block' : 'none'}; padding: 15px 0;">
                <div style="display: flex; gap: 12px;">
                    <div style="flex-shrink: 0;">${profileHTML}</div>
                    <div style="flex: 1;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                            <div style="font-weight: 600; color: #5d4037;">${escapeHtml(review.buyer_name)}</div>
                            <div style="font-size: 12px; color: #999;">${date}</div>
                        </div>
                        <div style="color: #ffd700; font-size: 16px; margin-bottom: 8px;">${reviewStars}</div>
                        ${review.review ? `
                            <p style="color: #5d4037; line-height: 1.6; margin: 0 0 8px 0; font-size: 14px;">
                                ${escapeHtml(review.review)}
                            </p>
                        ` : ''}
                        ${mediaHTML}
                    </div>
                </div>
            </div>
        `;
    });

    html += '</div>';

    if (reviews.length > 1) {
        html += '<div style="display: flex; justify-content: center; gap: 8px; margin-top: 20px;">';

        for (let i = 0; i < reviews.length; i++) {
            html += `
                <div class="reorder-review-dot" data-dot="${i}" 
                     style="width: 8px; height: 8px; border-radius: 50%; 
                            background: ${i === 0 ? '#8B4513' : '#e0d0b8'}; 
                            cursor: pointer; transition: background 0.3s;"></div>
            `;
        }

        html += '</div>';
    }

    html += '</div>';

    container.innerHTML = html;

    // ✅ Store reviews data globally for media viewer
    window.reorderReviewsData = reviews;

    if (reviews.length > 1) {
        initializeReorderReviewCarousel(reviews.length);
    }
}


// ✅ MEDIA VIEWER FOR REORDER MODAL REVIEWS
window.openReorderMediaViewer = function(reviewId, mediaIndex) {
    const review = window.reorderReviewsData?.find(r => r.feedback_id === reviewId);
    if (!review || !review.media || !review.media[mediaIndex]) {
        console.error('Review or media not found:', reviewId, mediaIndex);
        return;
    }

    const media = review.media;
    let currentMediaIndex = mediaIndex;

    const modal = document.createElement('div');
    modal.id = 'reorderMediaViewerModal';
    modal.style.cssText = `
        position: fixed; top: 0; left: 0; width: 100vw; height: 100vh;
        background: rgba(0,0,0,0.95); z-index: 100001; display: flex;
        align-items: center; justify-content: center; padding: 20px;
        animation: fadeIn 0.3s ease;
    `;

    function renderMedia() {
        const currentMedia = media[currentMediaIndex];

        let mediaPath = currentMedia.path;
        if (mediaPath.startsWith('./')) {
            mediaPath = mediaPath.substring(2);
        }
        const fullMediaPath = './' + mediaPath;

        let mediaContent = '';

        if (currentMedia.type === 'image') {
            mediaContent = `
                <img src="${fullMediaPath}" 
                     style="max-width: 90vw; max-height: 90vh; object-fit: contain; 
                           border-radius: 8px; box-shadow: 0 8px 32px rgba(0,0,0,0.5);"
                     onerror="this.src='./assets/images/placeholder-image.jpg'; console.error('Failed to load:', '${fullMediaPath}')">
            `;
        } else if (currentMedia.type === 'video') {
            mediaContent = `
                <video controls autoplay 
                       style="max-width: 90vw; max-height: 90vh; border-radius: 8px;
                             box-shadow: 0 8px 32px rgba(0,0,0,0.5);">
                    <source src="${fullMediaPath}" type="video/mp4">
                    Your browser does not support video playback.
                </video>
            `;
        }

        const navButtons = media.length > 1 ? `
            <button onclick="window.changeReorderMedia(-1)" 
                    style="position: absolute; left: 20px; top: 50%; transform: translateY(-50%);
                           background: rgba(255,255,255,0.95); border: none; width: 48px; height: 48px;
                           border-radius: 50%; cursor: pointer; font-size: 24px; color: #333;
                           display: ${currentMediaIndex > 0 ? 'flex' : 'none'};
                           align-items: center; justify-content: center;
                           box-shadow: 0 4px 12px rgba(0,0,0,0.3); transition: all 0.3s;">
                ‹
            </button>
            <button onclick="window.changeReorderMedia(1)" 
                    style="position: absolute; right: 20px; top: 50%; transform: translateY(-50%);
                           background: rgba(255,255,255,0.95); border: none; width: 48px; height: 48px;
                           border-radius: 50%; cursor: pointer; font-size: 24px; color: #333;
                           display: ${currentMediaIndex < media.length - 1 ? 'flex' : 'none'};
                           align-items: center; justify-content: center;
                           box-shadow: 0 4px 12px rgba(0,0,0,0.3); transition: all 0.3s;">
                ›
            </button>
            <div style="position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%);
                       color: white; background: rgba(0,0,0,0.7); padding: 8px 16px; 
                       border-radius: 20px; font-size: 14px; font-weight: 500;
                       box-shadow: 0 2px 8px rgba(0,0,0,0.3);">
                ${currentMediaIndex + 1} / ${media.length}
            </div>
        ` : '';

        modal.innerHTML = `
            <button onclick="window.closeReorderMediaViewer()" 
                    style="position: absolute; top: 20px; right: 20px; 
                           background: rgba(255,255,255,0.95); border: none; 
                           width: 48px; height: 48px; border-radius: 50%; cursor: pointer;
                           font-size: 24px; color: #333; z-index: 10;
                           box-shadow: 0 4px 12px rgba(0,0,0,0.3); transition: all 0.3s;
                           display: flex; align-items: center; justify-content: center;">
                ✕
            </button>
            ${mediaContent}
            ${navButtons}
        `;
    }

    window.changeReorderMedia = function(direction) {
        currentMediaIndex += direction;
        if (currentMediaIndex < 0) currentMediaIndex = 0;
        if (currentMediaIndex >= media.length) currentMediaIndex = media.length - 1;
        renderMedia();
    };

    window.closeReorderMediaViewer = function() {
        modal.style.animation = 'fadeOut 0.3s ease';
        setTimeout(() => {
            modal.remove();
            delete window.changeReorderMedia;
            delete window.closeReorderMediaViewer;
        }, 300);
    };

    renderMedia();
    document.body.appendChild(modal);

    modal.addEventListener('click', function(e) {
        if (e.target === modal) window.closeReorderMediaViewer();
    });

    const handleEscape = function(e) {
        if (e.key === 'Escape') {
            window.closeReorderMediaViewer();
            document.removeEventListener('keydown', handleEscape);
        }
    };
    document.addEventListener('keydown', handleEscape);

    const handleArrows = function(e) {
        if (e.key === 'ArrowLeft' && currentMediaIndex > 0) {
            window.changeReorderMedia(-1);
        } else if (e.key === 'ArrowRight' && currentMediaIndex < media.length - 1) {
            window.changeReorderMedia(1);
        }
    };
    document.addEventListener('keydown', handleArrows);
};


// INITIALIZE REVIEW CAROUSEL
function initializeReorderReviewCarousel(totalSlides) {
    let currentSlide = 0;
    const slides = document.querySelectorAll('.reorder-review-slide');
    const dots = document.querySelectorAll('.reorder-review-dot');

    function showSlide(index) {
        slides.forEach((slide, i) => {
            slide.style.display = i === index ? 'block' : 'none';
        });
        dots.forEach((dot, i) => {
            dot.style.background = i === index ? '#8B4513' : '#e0d0b8';
        });
        currentSlide = index;
    }

    function nextSlide() {
        const next = (currentSlide + 1) % totalSlides;
        showSlide(next);
    }

    dots.forEach((dot, index) => {
        dot.addEventListener('click', () => {
            showSlide(index);
            clearInterval(reorderReviewCarouselInterval);
            reorderReviewCarouselInterval = setInterval(nextSlide, 5000);
        });
    });

    if (reorderReviewCarouselInterval) {
        clearInterval(reorderReviewCarouselInterval);
    }
    reorderReviewCarouselInterval = setInterval(nextSlide, 5000);
}


// CREATE STAR RATING
function createReorderStars(rating) {
    const fullStars = Math.floor(rating);
    const emptyStars = 5 - fullStars;
    return '★'.repeat(fullStars) + '☆'.repeat(emptyStars);
}


// FORMAT REVIEW DATE
function formatReorderDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' });
}


// GET REVIEWER INITIALS
function getReorderInitials(name) {
    if (!name || name === 'Anonymous') return 'A';
    const parts = name.split(' ');
    if (parts.length >= 2) return parts[0][0] + parts[1][0];
    return name[0];
}


// UTILITY FUNCTIONS
function parseJSON(jsonString, fallback = []) {
    try {
        if (!jsonString || jsonString === 'null' || jsonString === 'undefined') {
            return fallback;
        }
        return JSON.parse(jsonString);
    } catch (error) {
        console.warn('JSON parse error:', error);
        return fallback;
    }
}

function rgbToHex(rgb) {
    if (!rgb || !rgb.includes('rgb')) return rgb;

    const values = rgb.match(/\d+/g);
    if (!values || values.length < 3) return rgb;

    const r = parseInt(values[0]).toString(16).padStart(2, '0');
    const g = parseInt(values[1]).toString(16).padStart(2, '0');
    const b = parseInt(values[2]).toString(16).padStart(2, '0');

    return `#${r}${g}${b}`;
}

function escapeHtml(text) {
    if (!text) return '';
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}


// MODAL CLOSE LISTENERS
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('reorderProductModal');
    if (modal) {
        modal.addEventListener('click', function (event) {
            if (event.target === modal) closeReorderProductModal();
        });
    }

    const checkoutModal = document.getElementById('reorderCheckoutModal');
    if (checkoutModal) {
        checkoutModal.addEventListener('click', function (event) {
            if (event.target === checkoutModal) closeReorderCheckoutModal();
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            const reorderModal = document.getElementById('reorderProductModal');
            if (reorderModal && reorderModal.classList.contains('show')) {
                closeReorderProductModal();
            }

            const checkoutModalEl = document.getElementById('reorderCheckoutModal');
            if (checkoutModalEl && checkoutModalEl.style.display === 'flex') {
                closeReorderCheckoutModal();
            }
        }
    });
});

console.log('Buyer Checkout & Reorder System with Save Address - Complete & Ready');