<!-- PAY LATER PAYMENT MODAL -->

<?php 
session_start();
require_once $_SERVER['DOCUMENT_ROOT'] . '/API/log_activity.php';

logActivity(
    $_SESSION['buyer_id'] ?? null,
    'buyer',
    $_SESSION['username'] ?? 'Unknown',
    'Modal Opened',
    'Accessed PayLater payment',
    'PayLater Payment',
    'info'
);
?>
<style>
    .paylater-payment-modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: rgba(0, 0, 0, 0.7);
        display: flex;
        align-items: center;
        justify-content: center;
        z-index: 2000;
        animation: fadeIn 0.3s ease-in;
    }

    .paylater-payment-modal-container {
        background: white;
        border-radius: 12px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        max-width: 500px;
        width: 90%;
        padding: 30px;
        position: relative;
        animation: slideUp 0.3s ease-out;
    }

    .paylater-payment-modal-close {
        position: absolute;
        top: 15px;
        right: 15px;
        font-size: 28px;
        font-weight: bold;
        color: #999;
        cursor: pointer;
        border: none;
        background: none;
        transition: color 0.2s;
    }

    .paylater-payment-modal-close:hover {
        color: #333;
    }

    .paylater-payment-modal-header {
        text-align: center;
        margin-bottom: 20px;
    }

    .paylater-payment-modal-header h2 {
        margin: 0;
        font-size: 24px;
        color: #333;
        margin-bottom: 5px;
    }

    .paylater-payment-icon {
        width: 80px;
        height: 50px;
        margin: 15px auto;
        background: linear-gradient(135deg, #10b981, #059669);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        color: white;
        font-size: 18px;
    }

    .paylater-payment-details {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 20px;
        margin: 20px 0;
        border-left: 4px solid #10b981;
    }

    .paylater-payment-details-row {
        display: flex;
        justify-content: space-between;
        margin-bottom: 12px;
        font-size: 14px;
    }

    .paylater-payment-details-row:last-child {
        margin-bottom: 0;
        padding-top: 12px;
        border-top: 1px solid #ddd;
        font-weight: bold;
        font-size: 16px;
    }

    .paylater-payment-details-label {
        color: #666;
    }

    .paylater-payment-details-value {
        color: #333;
        font-weight: 500;
    }

    .paylater-seller-info {
        background: #fef3c7;
        border-left: 4px solid #fbbf24;
        padding: 12px;
        border-radius: 4px;
        margin: 15px 0;
        font-size: 13px;
    }

    .paylater-seller-info strong {
        color: #92400e;
    }

    .paylater-payment-buttons {
        display: flex;
        gap: 10px;
        margin-top: 25px;
    }

    .btn-paylater-payment {
        flex: 1;
        padding: 12px 20px;
        border: none;
        border-radius: 6px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .btn-paylater-proceed {
        background: linear-gradient(135deg, #10b981, #059669);
        color: white;
    }

    .btn-paylater-proceed:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(16, 185, 129, 0.4);
    }

    .btn-paylater-proceed:disabled {
        background: #ccc;
        cursor: not-allowed;
        transform: none;
    }

    .btn-paylater-cancel {
        background: #f0f0f0;
        color: #333;
        border: 1px solid #ddd;
    }

    .btn-paylater-cancel:hover {
        background: #e8e8e8;
    }

    .paylater-payment-info {
        background: #dbeafe;
        border-left: 4px solid #3b82f6;
        padding: 12px;
        border-radius: 4px;
        font-size: 13px;
        color: #1e40af;
        margin-top: 15px;
    }
</style>

<div id="payLaterPaymentModal" class="paylater-payment-modal-overlay" style="display: none;">
    <div class="paylater-payment-modal-container">
        <button class="paylater-payment-modal-close" id="closePayLaterPaymentModal">&times;</button>

        <div class="paylater-payment-modal-header">
            <h2>Pay Later Order</h2>
            <div class="paylater-payment-icon">GCASH</div>
        </div>

        <div class="paylater-seller-info">
            <strong>🏪 Seller:</strong> <span id="payLaterSellerName">-</span>
        </div>

        <div class="paylater-payment-details">
            <div class="paylater-payment-details-row">
                <span class="paylater-payment-details-label">Order ID:</span>
                <span class="paylater-payment-details-value" id="payLaterPaymentOrderId">-</span>
            </div>
            <div class="paylater-payment-details-row">
                <span class="paylater-payment-details-label">Amount Due:</span>
                <span class="paylater-payment-details-value" id="payLaterPaymentAmount">₱0.00</span>
            </div>
            <div class="paylater-payment-details-row">
                <span class="paylater-payment-details-label">Due Date:</span>
                <span class="paylater-payment-details-value" id="payLaterDueDate">-</span>
            </div>
            <div class="paylater-payment-details-row">
                <span class="paylater-payment-details-label">Payment Method:</span>
                <span class="paylater-payment-details-value">GCash</span>
            </div>
            <div class="paylater-payment-details-row">
                <span class="paylater-payment-details-label">Total Amount:</span>
                <span class="paylater-payment-details-value" id="payLaterPaymentTotal">₱0.00</span>
            </div>
        </div>

        <div id="payLaterPaymentStatusMessage"></div>

        <div class="paylater-payment-info">
            <strong>📱 Instructions:</strong> You will be redirected to GCash to complete your payment securely.
        </div>

        <div class="paylater-payment-buttons">
            <button class="btn-paylater-payment btn-paylater-cancel" onclick="closePayLaterPaymentModal()">Cancel</button>
            <button class="btn-paylater-payment btn-paylater-proceed" id="btnProceedPayLaterPayment" data-checkout-id="">
                Proceed to Payment
            </button>
        </div>
    </div>
</div>

<script>
    // ============================================
// PAY LATER PAYMENT HANDLER
// ============================================

// Pay Later Payment Modal Functions
function openPayLaterPaymentModal(checkoutId, orderData) {
  document.getElementById("payLaterPaymentOrderId").textContent = checkoutId || "-"
  document.getElementById("payLaterPaymentAmount").textContent = `₱${parseFloat(orderData.total_due || 0).toFixed(2)}`
  document.getElementById("payLaterPaymentTotal").textContent = `₱${parseFloat(orderData.total_due || 0).toFixed(2)}`
  document.getElementById("payLaterSellerName").textContent = orderData.seller_name || "Unknown Seller"
  document.getElementById("payLaterDueDate").textContent = formatDate(orderData.due_date)

  // Store checkout ID for payment processing
  document.getElementById("btnProceedPayLaterPayment").dataset.checkoutId = checkoutId

  // Reset status message
  document.getElementById("payLaterPaymentStatusMessage").innerHTML = ""
  document.getElementById("btnProceedPayLaterPayment").disabled = false
  document.getElementById("btnProceedPayLaterPayment").textContent = "Proceed to Payment"

  // Show modal
  document.getElementById("payLaterPaymentModal").style.display = "flex"
}

function closePayLaterPaymentModal() {
  document.getElementById("payLaterPaymentModal").style.display = "none"
}

// Initialize payment for pay later order
async function initiatePayment(checkoutId) {
  // First, fetch the order details
  try {
    const response = await fetch('./Backend/get_my_paylater_orders.php')
    const data = await response.json()

    if (data.success) {
      const order = data.orders.find(o => o.checkout_id === checkoutId)
      
      if (order) {
        openPayLaterPaymentModal(checkoutId, order)
      } else {
        showToast('Order not found', 'error')
      }
    }
  } catch (error) {
    console.error('Error fetching order:', error)
    showToast('Failed to load order details', 'error')
  }
}

// Process Pay Later Payment via Xendit
async function proceedToPayLaterPayment() {
  const button = document.getElementById("btnProceedPayLaterPayment")
  const checkoutId = button.dataset.checkoutId

  if (!checkoutId) {
    showToast("Payment data missing", "error")
    return
  }

  button.disabled = true
  button.innerHTML = '<span class="spinner"></span>Processing...'

  try {
    // Create Xendit invoice for pay later order
    const response = await fetch("./Backend/process_paylater_payment.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        action: "create_paylater_invoice",
        checkout_id: parseInt(checkoutId)
      })
    })

    const invoiceData = await response.json()

    if (!invoiceData.success) {
      throw new Error(invoiceData.message || "Failed to create invoice")
    }

    console.log("[Pay Later] Xendit Invoice Created:", invoiceData)

    // Show success message
    const statusDiv = document.getElementById("payLaterPaymentStatusMessage")
    statusDiv.innerHTML = `
      <div class="payment-status success">
        ✓ Invoice created successfully! Redirecting to payment...
      </div>
    `

    // Store invoice details for verification
    sessionStorage.setItem("paylater_invoice_id", invoiceData.invoice_id)
    sessionStorage.setItem("paylater_checkout_id", checkoutId)

    // Redirect to Xendit payment page
    setTimeout(() => {
      window.location.href = invoiceData.invoice_url
    }, 1500)

  } catch (error) {
    console.error("[Pay Later] Payment Error:", error)

    const statusDiv = document.getElementById("payLaterPaymentStatusMessage")
    statusDiv.innerHTML = `
      <div class="payment-status error">
        ✗ Payment Error: ${error.message}
      </div>
    `

    button.disabled = false
    button.textContent = "Proceed to Payment"
  }
}

// Verify payment status after returning from Xendit
async function verifyPayLaterPayment() {
  const checkoutId = sessionStorage.getItem("paylater_checkout_id")

  if (!checkoutId) return

  console.log("[Pay Later] Verifying payment for checkout ID:", checkoutId)

  try {
    const response = await fetch("./Backend/process_paylater_payment.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({
        action: "verify_payment",
        checkout_id: parseInt(checkoutId)
      })
    })

    const data = await response.json()

    if (data.success && data.is_paid) {
      showToast("Payment successful! Your order has been paid.", "success")
      
      // Clear session storage
      sessionStorage.removeItem("paylater_invoice_id")
      sessionStorage.removeItem("paylater_checkout_id")

      // Reload pay later modal to reflect changes
      setTimeout(() => {
        if (typeof loadPayLaterOrders === 'function') {
          loadPayLaterOrders()
        }
      }, 2000)
    } else if (data.success) {
      console.log("[Pay Later] Payment status:", data.status)
    }

  } catch (error) {
    console.error("[Pay Later] Error verifying payment:", error)
  }
}

// Helper function to format dates
function formatDate(dateString) {
  if (!dateString) return 'N/A'
  const date = new Date(dateString)
  return date.toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })
}

// Helper function to show toast messages
function showToast(message, type) {
  const toast = document.createElement('div')
  toast.className = `toast toast-${type}`
  toast.textContent = message
  
  const container = document.getElementById('toastContainer') || document.body
  container.appendChild(toast)
  
  setTimeout(() => toast.classList.add('show'), 100)
  setTimeout(() => {
    toast.classList.remove('show')
    setTimeout(() => toast.remove(), 300)
  }, 3000)
}

// Event listeners
document.addEventListener("DOMContentLoaded", () => {
  // Attach event listeners to buttons
  const closeButton = document.getElementById("closePayLaterPaymentModal")
  if (closeButton) {
    closeButton.addEventListener("click", closePayLaterPaymentModal)
  }

  const proceedButton = document.getElementById("btnProceedPayLaterPayment")
  if (proceedButton) {
    proceedButton.addEventListener("click", proceedToPayLaterPayment)
  }

  // Close modal when clicking outside
  const modal = document.getElementById("payLaterPaymentModal")
  if (modal) {
    modal.addEventListener("click", function(e) {
      if (e.target === this) {
        closePayLaterPaymentModal()
      }
    })
  }

  // Verify payment if returning from Xendit
  verifyPayLaterPayment()
})
</script>