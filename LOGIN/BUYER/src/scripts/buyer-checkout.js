// buyer-checkout.js that

let currentOrderId = null;
let currentRating = 0;
let currentOrderData = {};
let ordersData = {};
let selectedCancelReason = '';

// Fetch order data from the server when page loads
document.addEventListener('DOMContentLoaded', function() {
    fetchOrders('pending');
    filterOrders('pending');
});

// Function to fetch orders based on status
function fetchOrders(status) {
    const container = document.getElementById(status + '-orders');
    if (container) {
        container.innerHTML = '<div class="loading">Loading orders...</div>';
    }
    
    // Use AJAX to fetch data from the server
    fetch('./Backend/fetch-checkoutOrders.php?status=' + status, {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
        }
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        console.log('Fetch response for', status, ':', data); // Debug log
        
        if (data.success) {
            ordersData = {...ordersData, ...data.orders};
            
            // Render the orders
            renderOrders(status, data.orders);
        } else {
            if (container) {
                container.innerHTML = 
                    `<div class="error-message">${data.message || 'Failed to load orders'}</div>`;
            }
        }
    })
    .catch(error => {
        console.error('Error fetching orders:', error);
        if (container) {
            container.innerHTML = 
                '<div class="error-message">Error loading orders. Please try again later.</div>';
        }
    });
}

// Function to render orders
function renderOrders(status, orders) {
    const container = document.getElementById(status + '-orders');
    
    if (!container) {
        console.error('Container not found for status:', status);
        return;
    }
    
    // Clear container
    container.innerHTML = '';
    
    // Check if we have any orders
    if (Object.keys(orders).length === 0) {
        container.innerHTML = `<div class="no-orders">No ${status} orders found</div>`;
        return;
    }
    
    // Loop through orders and create cards
    for (const orderId in orders) {
        const order = orders[orderId];
        
        // Create a div for the product card
        const orderCard = document.createElement('div');
        orderCard.className = 'product-card';
        orderCard.onclick = function() {
            openCheckoutModal(orderId);
        };
        
        // Create product images div
        const imagesDiv = document.createElement('div');
        imagesDiv.className = 'product-images';
        
        // Add images for up to 3 items
        const maxImagesToShow = Math.min(3, order.items.length);
        for (let i = 0; i < maxImagesToShow; i++) {
            const img = document.createElement('img');
            // Ensure proper image path
            const imageSrc = order.items[i].image;
            img.src = imageSrc && imageSrc !== 'placeholder-image.jpg' ? imageSrc : 'assets/images/placeholder-image.jpg';
            img.alt = order.items[i].product_name;
            img.className = 'product-image';
            
            img.onerror = function() {
                this.src = 'assets/images/placeholder-image.jpg';
            };
            
            imagesDiv.appendChild(img);
        }
        
        // Add count badge if more than 1 item
        if (order.items.length > 1) {
            const countBadge = document.createElement('div');
            countBadge.className = 'items-count-badge';
            countBadge.textContent = order.items.length;
            imagesDiv.appendChild(countBadge);
        }
        
        // Create product info div
        const infoDiv = document.createElement('div');
        infoDiv.className = 'product-info';
        
        // Create order summary title
        const summary = document.createElement('h3');
        summary.className = 'order-summary';
        summary.textContent = `Order #${order.checkout_id}`;
        
        // Create product details paragraph
        const details = document.createElement('p');
        details.className = 'product-details';
        
        if (order.items.length > 1) {
            details.textContent = `Multiple Items - ${order.items.length} Products`;
        } else {
            details.textContent = order.items[0].product_name;
        }
        
        // Create total amount paragraph
        const total = document.createElement('p');
        total.className = 'total-items';
        total.textContent = `Total: ₱${parseFloat(order.total).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
        
        // Append elements to info div
        infoDiv.appendChild(summary);
        infoDiv.appendChild(details);
        infoDiv.appendChild(total);
        
        // Create status badge
        const statusBadge = document.createElement('div');
        statusBadge.className = `status-badge status-${status.toLowerCase()}`;
        
        // Set proper status text
        const statusTexts = {
            'pending': 'Pending',
            'toreceive': 'To Receive',
            'completed': 'Completed',
            'completed-order': 'Completed-order',
            'cancelled': 'Cancelled'
        };
        statusBadge.textContent = statusTexts[status] || status.charAt(0).toUpperCase() + status.slice(1);
        
        // Append all elements to card
        orderCard.appendChild(imagesDiv);
        orderCard.appendChild(infoDiv);
        orderCard.appendChild(statusBadge);
        
        // Add card to container
        container.appendChild(orderCard);
    }
}

// Tab filtering function
function filterOrders(status) {
    console.log('Filtering orders for status:', status); // Debug log
    
    // Hide all order sections
    document.querySelectorAll('.order-section').forEach(section => {
        section.classList.remove('active');
    });
    
    // Show selected order section
    const targetContainer = document.getElementById(status + '-orders');
    if (targetContainer) {
        targetContainer.classList.add('active');
    }
    
    // Update tab active state
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    const targetTab = document.getElementById(status + '-tab');
    if (targetTab) {
        targetTab.classList.add('active');
    }
    
    // Fetch orders for this tab if we haven't already or if container is empty
    const container = document.getElementById(status + '-orders');
    if (container && (!container.innerHTML || container.innerHTML.includes('Loading'))) {
        fetchOrders(status);
    }
}

// Helper function to format pickup date range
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

// Open order details modal
// function openCheckoutModal(orderId) {
//     currentOrderId = orderId;
//     const orderData = ordersData[orderId];
    
//     if (!orderData) {
//         console.error('Order not found:', orderId);
//         return;
//     }

//     const modalTitle = document.getElementById('modal-title');
//     const modalDetails = document.getElementById('modal-product-details');
//     const modalActions = document.getElementById('modal-actions');
    
//     modalTitle.textContent = `Order #${orderData.checkout_id}`;
    
//     let modalContent = '';
    
//     // Always show individual products
//     modalContent = '<div class="products-list">';
//     orderData.items.forEach(item => {
//         const imageSrc = item.image && item.image !== 'placeholder-image.jpg' ? item.image : 'assets/images/placeholder-image.jpg';
//         modalContent += `
//             <div class="product-item">
//                 <img src="${imageSrc}" alt="${item.product_name}" class="product-item-image" onerror="this.src='assets/images/placeholder-image.jpg'" />
//                 <div class="product-item-info">
//                     <div class="product-item-name">${item.product_name}</div>
//                     ${item.product_brand ? `<div class="product-item-details">${item.product_brand}</div>` : ''}
//                     <div class="product-item-details">
//                         ${item.selected_size ? `Size: ${item.selected_size}` : ''} 
//                         ${item.selected_color ? `Color: ${item.selected_color}` : ''}
//                     </div>
                  
//                     ${item.general_customization ? `<div class="product-item-details">Customization: ${item.general_customization}</div>` : ''}
//                     <div class="product-item-quantity">Qty: ${item.quantity}x</div>
//                 </div>
//                 <div class="product-item-price">₱${parseFloat(item.product_price).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</div>
//             </div>
//         `;
//     });
//     modalContent += '</div>';
    
//     // Add order summary
//     modalContent += `
//         <div class="order-summary-section">
//             <div class="product-detail-item">
//                 <span class="detail-label">Order ID:</span>
//                 <span class="detail-value">#${orderData.checkout_id}</span>
//             </div>
//             <div class="product-detail-item">
//                 <span class="detail-label">Order Date:</span>
//                 <span class="detail-value">${new Date(orderData.created_at).toLocaleDateString()}</span>
//             </div>
//             ${orderData.payMethod_date ? `
//                 <div class="product-detail-item payMethod-info">
//                     <span class="detail-label">Get by:</span>
//                     <span class="detail-value payMethod-date">${formatPayMethodDate(orderData.payMethod_date)}</span>
//                 </div>
//             ` : ''}
//             <div class="product-detail-item">
//                 <span class="detail-label">Payment Method:</span>
//                 <span class="detail-value">${orderData.payment_method.toUpperCase()}</span>
//             </div>
//             ${(orderData.payment_method.toLowerCase() === 'gcash-pickup' || orderData.payment_method.toLowerCase() === 'cash-pickup') ? `
//             <div class="product-detail-item">
//                 <span class="detail-label">Seller Infos:</span>
//                 <span class="detail-value">${orderData.pickup_location || 'N/A'}</span>
//             </div>
//             ` : ''}
//             <div class="product-detail-item">
//                 <span class="detail-label">Total Payment:</span>
//                 <span class="detail-value">₱${parseFloat(orderData.total).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
//             </div>
//     `;

//     // Add decline reason for cancelled orders
//     if (orderData.status.toLowerCase() === 'cancelled' && orderData.decline_reason) {
//         modalContent += `
//             <div class="product-detail-item decline-reason">
//                 <span class="detail-label">Decline Reason:</span>
//                 <span class="detail-value decline-reason-text">${orderData.decline_reason}</span>
//             </div>
//         `;
//     }
//     // Add cancel reason for cancelled orders
//     if (orderData.status.toLowerCase() === 'cancelled' && orderData.cancel_reason) {
//        modalContent += `
//            <div class="product-detail-item cancel-reason">
//                <span class="detail-label">Cancel Reason:</span>
//                <span class="detail-value cancel-reason-text">${orderData.cancel_reason}</span>
//            </div>
//        `;
//    }

//     modalContent += '</div>';

//     modalDetails.innerHTML = modalContent;
    
//     // Set action buttons based on status
//     const status = orderData.status.toLowerCase();
//     if (status === 'pending') {
//         modalActions.innerHTML = '<button class="btn btn-cancel" onclick="cancelOrder()">Cancel Order</button>';
//     } else if (status === 'completed') {
//         modalActions.innerHTML = `
//             <button class="btn btn-received" onclick="markAsReceived()">Received</button>
//         `;
//     } else if (status === 'cancelled') {
//         modalActions.innerHTML = '<button class="btn btn-reorder" onclick="reorderProduct()">Reorder</button>';
//     } else if (status === 'completed-order') {
//         modalActions.innerHTML = `
//             <button class="btn btn-rate" onclick="openRatingModal()">Rate</button>
//             <button class="btn btn-reorder" onclick="reorderProduct()">Reorder</button>
//         `;
//     } else if (status === 'to receive') {
//         modalActions.innerHTML = '<button class="btn btn-received" onclick="markAsReceived()">Received</button>';
//     }
    
//     document.getElementById('orderModal').classList.add('show');
//     document.body.style.overflow = 'hidden';
// }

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
    
    modalTitle.textContent = `Order #${orderData.checkout_id}`;
    
    let modalContent = '';
    
    // Always show individual products
    modalContent = '<div class="products-list">';
    orderData.items.forEach(item => {
        const imageSrc = item.image && item.image !== 'placeholder-image.jpg' ? item.image : 'assets/images/placeholder-image.jpg';
        modalContent += `
            <div class="product-item">
                <img src="${imageSrc}" alt="${item.product_name}" class="product-item-image" onerror="this.src='assets/images/placeholder-image.jpg'" />
                <div class="product-item-info">
                    <div class="product-item-name">${item.product_name}</div>
                    ${item.product_brand ? `<div class="product-item-details">${item.product_brand}</div>` : ''}
                    <div class="product-item-details">
                        ${item.selected_size ? `Size: ${item.selected_size}` : ''} 
                        ${item.selected_color ? `Color: ${item.selected_color}` : ''}
                    </div>
                  
                    ${item.general_customization ? `<div class="product-item-details">Customization: ${item.general_customization}</div>` : ''}
                    <div class="product-item-quantity">Qty: ${item.quantity}x</div>
                </div>
                <div class="product-item-price">₱${parseFloat(item.product_price).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</div>
            </div>
        `;
    });
    modalContent += '</div>';
    
    // Add order summary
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
            ${(orderData.payment_method.toLowerCase() === 'gcash-pickup' || orderData.payment_method.toLowerCase() === 'cash-pickup') ? `
            <div class="product-detail-item">
                <span class="detail-label">Seller Infos:</span>
                <span class="detail-value">${orderData.pickup_location || 'N/A'}</span>
            </div>
            ` : ''}
            <div class="product-detail-item">
                <span class="detail-label">Total Payment:</span>
                <span class="detail-value">₱${parseFloat(orderData.total).toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}</span>
            </div>
    `;

    // Add decline reason for cancelled orders
    if (orderData.status.toLowerCase() === 'cancelled' && orderData.decline_reason) {
        modalContent += `
            <div class="product-detail-item decline-reason">
                <span class="detail-label">Decline Reason:</span>
                <span class="detail-value decline-reason-text">${orderData.decline_reason}</span>
            </div>
        `;
    }
    // Add cancel reason for cancelled orders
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
    
    // Set action buttons based on status
    const status = orderData.status.toLowerCase();
    console.log('Order status:', status, 'Original:', orderData.status); // Debug log

    if (status === 'pending') {
        modalActions.innerHTML = '<button class="btn btn-cancel" onclick="cancelOrder()">Cancel Order</button>';
    } else if (status === 'completed' || status === 'to receive') {
        // Show "Received" button for both "Completed" and "To Receive" status
        modalActions.innerHTML = '<button class="btn btn-received" onclick="markAsReceived()">Received</button>';
    } else if (status === 'completed-order') {
        // Show Rate and Reorder buttons for orders that have been marked as received
        modalActions.innerHTML = `
            <button class="btn btn-rate" onclick="openRatingModal()">Rate</button>
            <button class="btn btn-reorder" onclick="reorderProduct()">Reorder</button>
        `;
    } else if (status === 'cancelled') {
        modalActions.innerHTML = '<button class="btn btn-reorder" onclick="reorderProduct()">Reorder</button>';
    } else {
        // Default case - no action buttons
        modalActions.innerHTML = '';
        console.warn('Unknown status:', orderData.status);
    }
    
    document.getElementById('orderModal').classList.add('show');
    document.body.style.overflow = 'hidden';
}

// Close order details modal
function closeCheckoutModal() {
    document.getElementById('orderModal').classList.remove('show');
    document.body.style.overflow = 'auto';
}

// CANCEL MODAL
function openCancelModal() {
    closeCheckoutModal(); // Close order details modal
    document.getElementById('cancelModal').classList.add('show');
    document.body.style.overflow = 'hidden';
    
    // Reset form
    document.getElementById('cancelReasonForm').reset();
    selectedCancelReason = '';
    document.getElementById('confirmCancelBtn').disabled = true;
    
    // Remove selected class from all options
    document.querySelectorAll('.cancel-reason-option').forEach(option => {
        option.classList.remove('selected');
    });
}

// Close cancel modal
function closeCancelModal() {
    document.getElementById('cancelModal').classList.remove('show');
    document.body.style.overflow = 'auto';
}

// Handle cancel reason selection
document.addEventListener('DOMContentLoaded', function() {
    const cancelReasons = document.querySelectorAll('input[name="cancel_reason"]');
    const confirmBtn = document.getElementById('confirmCancelBtn');
    
    cancelReasons.forEach(radio => {
        radio.addEventListener('change', function() {
            selectedCancelReason = this.value;
            confirmBtn.disabled = false;
            
            // Update visual selection
            document.querySelectorAll('.cancel-reason-option').forEach(option => {
                option.classList.remove('selected');
            });
            this.closest('.cancel-reason-option').classList.add('selected');
        });
    });
});

// Confirm cancel order with reason
function confirmCancelOrder() {
    if (!selectedCancelReason) {
        alert('Please select a reason for cancellation');
        return;
    }
    
    // Send cancellation request to backend with reason
    fetch('./Backend/cancel-orders.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            checkout_id: currentOrderId,
            cancel_reason: selectedCancelReason
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // alert('Order has been cancelled successfully');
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

function cancelOrder() {
    openCancelModal();
}

// NEW FUNCTION: Mark order as received
// function markAsReceived() {
//     if (!currentOrderId) {
//         alert('No order selected');
//         return;
//     }
    
//     // Send request to backend to mark order as completed
//     fetch('./Backend/mark-as-received.php', {
//         method: 'POST',
//         headers: {
//             'Content-Type': 'application/json',
//         },
//         body: JSON.stringify({
//             checkout_id: currentOrderId
//         })
//     })
//     .then(response => response.json())
//     .then(data => {
//         if (data.success) {
//             // alert('Order marked as received successfully!');
//             closeCheckoutModal();
            
//             // Refresh both To Receive and Completed tabs
//             fetchOrders('toreceive');
//             fetchOrders('completed');
            
//             // Switch to completed tab to show the updated order
//             filterOrders('completed');
//         } else {
//             alert('Failed to mark order as received: ' + data.message);
//         }
//     })
//     .catch(error => {
//         console.error('Error marking order as received:', error);
//         alert('Error updating order status. Please try again later.');
//     });
// }

// NEW FUNCTION: Mark order as received
function markAsReceived() {
    if (!currentOrderId) {
        alert('No order selected');
        return;
    }
    
    // Send request to backend to mark order as completed
    fetch('./Backend/mark-as-received.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            checkout_id: currentOrderId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Order marked as received successfully!', 'success');
            closeCheckoutModal();
            
            // Clear the orders data cache for affected tabs
            delete ordersData[currentOrderId];
            
            // Refresh both To Receive and Completed tabs
            fetchOrders('toreceive');
            fetchOrders('completed');
            
            // Switch to completed tab to show the updated order
            setTimeout(() => {
                filterOrders('completed');
            }, 500); // Small delay to ensure data is fetched
        } else {
            showToast('Failed to mark order as received: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error marking order as received:', error);
        showToast('Error updating order status. Please try again later.', 'error');
    });
}

// Open rating modal
function openRatingModal() {
    closeCheckoutModal();
    document.getElementById('ratingModal').classList.add('show');
    
    // Reset rating
    currentRating = 0;
    document.querySelectorAll('.star').forEach(star => {
        star.classList.remove('active');
    });
    document.getElementById('rating-comment').value = '';
}

// Close rating modal
function closeRatingModal() {
    document.getElementById('ratingModal').classList.remove('show');
    document.body.style.overflow = 'auto';
}

// Handle star rating
document.querySelectorAll('.star').forEach(star => {
    star.addEventListener('click', function() {
        currentRating = parseInt(this.dataset.rating);
        
        // Update star display
        document.querySelectorAll('.star').forEach((s, index) => {
            if (index < currentRating) {
                s.classList.add('active');
            } else {
                s.classList.remove('active');
            }
        });
    });
});

// Reorder function
function reorderProduct() {
    // Get the order data
    const orderData = ordersData[currentOrderId];
    
    // Add items to cart
    fetch('./Backend/reorder-items.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            items: orderData.items
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // alert('Products added to cart!');
            closeCheckoutModal();
        } else {
            alert('Failed to add products to cart: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error reordering products:', error);
        alert('Error adding products to cart. Please try again later.');
    });
}

// Close modal when clicking outside
document.querySelectorAll('.modal').forEach(modal => {
    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.remove('show');
            document.body.style.overflow = 'auto';
        }
    });
});


// feedback functions
// star rating handlers
document.addEventListener('DOMContentLoaded', function() {
    // Star rating click handler
    const stars = document.querySelectorAll('.star');
    
    stars.forEach((star) => {
        star.addEventListener('click', function() {
            currentRating = parseInt(this.dataset.rating);
            updateStarDisplay(currentRating);
        });
        
        // Hover effect
        star.addEventListener('mouseenter', function() {
            const hoverRating = parseInt(this.dataset.rating);
            updateStarDisplay(hoverRating);
        });
    });
    
    // Reset to current rating on mouse leave
    const starsContainer = document.getElementById('rating-stars');
    if (starsContainer) {
        starsContainer.addEventListener('mouseleave', function() {
            updateStarDisplay(currentRating);
        });
    }
});

// Helper function to update star display
function updateStarDisplay(rating) {
    document.querySelectorAll('.star').forEach((star, index) => {
        if (index < rating) {
            star.classList.add('active');
        } else {
            star.classList.remove('active');
        }
    });
}

// Function to show toast notification
function showToast(message, type = 'success') {

    const existingToast = document.querySelector('.toast-notification');
    if (existingToast) {
        existingToast.remove();
    }
    

    const toast = document.createElement('div');
    toast.className = 'toast-notification';
    
    // Set colors based on type
    const colors = {
        success: { bg: '#28a745', icon: '✓' },
        error: { bg: '#dc3545', icon: '✕' },
        warning: { bg: '#ffc107', icon: '⚠' }
    };
    
    const color = colors[type] || colors.success;
    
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
        z-index: 10000;
        animation: slideIn 0.3s ease-out;
        font-size: 14px;
        font-weight: 500;
        max-width: 350px;
    `;
    
    toast.innerHTML = `
        <span style="font-size: 18px; font-weight: bold;">${color.icon}</span>
        <span>${message}</span>
    `;
    
    // CSS animation
    if (!document.querySelector('#toast-styles')) {
        const style = document.createElement('style');
        style.id = 'toast-styles';
        style.textContent = `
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
        document.head.appendChild(style);
    }
    
    document.body.appendChild(toast);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        toast.style.animation = 'slideOut 0.3s ease-out';
        setTimeout(() => toast.remove(), 400);
    }, 4000);
}

// UPDATED Submit rating function
function submitRating() {
    const comment = document.getElementById('rating-comment').value;
    
    if (currentRating === 0) {
        showToast('Please select a rating', 'warning');
        return;
    }
    
    console.log('Submitting rating:', {
        checkout_id: currentOrderId,
        rating: currentRating,
        comment: comment
    });
    
    // Send rating to backend
    fetch('./Backend/submit-rating.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            checkout_id: currentOrderId,
            rating: currentRating,
            comment: comment
        })
    })
    .then(response => {
        console.log('Response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('Response data:', data);
        if (data.success) {
            showToast('Thank you for your feedback!', 'success');
            closeRatingModal();
            // Optionally refresh the completed orders
            fetchOrders('completed');
        } else {
            showToast('Failed to submit rating: ' + data.message, 'error');
        }
    })
    .catch(error => {
        console.error('Error submitting rating:', error);
        showToast('Error submitting rating. Please try again later.', 'error');
    });
}

// Make showToast available globally
window.showToast = showToast;