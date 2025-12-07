<!-- XENDIT PAYMENT MODAL -->
<style>
  .payment-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: rgba(0, 0, 0, 0.7);
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 9999;
    animation: fadeIn 0.3s ease-in;
  }

  @keyframes fadeIn {
    from {
      opacity: 0;
    }

    to {
      opacity: 1;
    }
  }

  .payment-modal-container {
    background: white;
    border-radius: 12px;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
    max-width: 500px;
    width: 90%;
    padding: 30px;
    position: relative;
    animation: slideUp 0.3s ease-out;
  }

  @keyframes slideUp {
    from {
      transform: translateY(30px);
      opacity: 0;
    }

    to {
      transform: translateY(0);
      opacity: 1;
    }
  }

  .payment-modal-close {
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

  .payment-modal-close:hover {
    color: #333;
  }

  .payment-modal-header {
    text-align: center;
    margin-bottom: 20px;
  }

  .payment-modal-header h2 {
    margin: 0;
    font-size: 24px;
    color: #333;
    margin-bottom: 5px;
  }

  .payment-method-icon {
    width: 80px;
    height: 50px;
    margin: 15px auto;
    background: linear-gradient(135deg, #3b82f6, #1e40af);
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    color: white;
    font-size: 18px;
  }

  .payment-details {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 20px;
    margin: 20px 0;
    border-left: 4px solid #3b82f6;
  }

  .payment-details-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 12px;
    font-size: 14px;
  }

  .payment-details-row:last-child {
    margin-bottom: 0;
    padding-top: 12px;
    border-top: 1px solid #ddd;
    font-weight: bold;
    font-size: 16px;
  }

  .payment-details-label {
    color: #666;
  }

  .payment-details-value {
    color: #333;
    font-weight: 500;
  }

  .payment-buttons {
    display: flex;
    gap: 10px;
    margin-top: 25px;
  }

  .btn-payment {
    flex: 1;
    padding: 12px 20px;
    border: none;
    border-radius: 6px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
  }

  .btn-proceed {
    background: linear-gradient(135deg, #3b82f6, #1e40af);
    color: white;
  }

  .btn-proceed:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(59, 130, 246, 0.4);
  }

  .btn-proceed:disabled {
    background: #ccc;
    cursor: not-allowed;
    transform: none;
  }

  .btn-cancel {
    background: #f0f0f0;
    color: #333;
    border: 1px solid #ddd;
  }

  .btn-cancel:hover {
    background: #e8e8e8;
  }

  .payment-status {
    text-align: center;
    margin: 20px 0;
    padding: 15px;
    border-radius: 6px;
    font-weight: 500;
  }

  .payment-status.loading {
    background: #e3f2fd;
    color: #1976d2;
  }

  .payment-status.success {
    background: #e8f5e9;
    color: #388e3c;
  }

  .payment-status.error {
    background: #ffebee;
    color: #c62828;
  }

  .spinner {
    display: inline-block;
    width: 16px;
    height: 16px;
    border: 2px solid rgba(0, 0, 0, 0.1);
    border-radius: 50%;
    border-top-color: #3b82f6;
    animation: spin 0.6s linear infinite;
    margin-right: 8px;
  }

  @keyframes spin {
    to {
      transform: rotate(360deg);
    }
  }

  .payment-info {
    background: #fef3cd;
    border-left: 4px solid #ffc107;
    padding: 12px;
    border-radius: 4px;
    font-size: 13px;
    color: #856404;
    margin-top: 15px;
  }
</style>

<div id="paymentModal" class="payment-modal-overlay" style="display: none;">
  <div class="payment-modal-container">
    <button class="payment-modal-close" onclick="closePaymentModal()">&times;</button>

    <div class="payment-modal-header">
      <h2>Payment</h2>
      <div class="payment-method-icon">GCASH</div>
    </div>

    <div class="payment-details">
      <div class="payment-details-row">
        <span class="payment-details-label">Order ID:</span>
        <span class="payment-details-value" id="paymentOrderId">-</span>
      </div>
      <div class="payment-details-row">
        <span class="payment-details-label">Amount:</span>
        <span class="payment-details-value" id="paymentAmount">₱0.00</span>
      </div>
      <div class="payment-details-row">
        <span class="payment-details-label">Payment Method:</span>
        <span class="payment-details-value">GCash</span>
      </div>
      <div class="payment-details-row">
        <span class="payment-details-label">Total Amount:</span>
        <span class="payment-details-value" id="paymentTotal">₱0.00</span>
      </div>
    </div>

    <div id="paymentStatusMessage"></div>

    <div class="payment-info">
      <strong>📱 Instructions:</strong> You will be redirected to GCash to complete your payment securely.
    </div>

    <div class="payment-buttons">
      <button class="btn-payment btn-cancel" onclick="closePaymentModal()">Cancel</button>
      <button class="btn-payment btn-proceed" id="btnProceedPayment" onclick="proceedToXenditPayment()">
        Proceed to Payment
      </button>
    </div>
  </div>
</div>


<script>
  // ============================================
  // XENDIT PAYMENT HANDLER
  // ============================================

  let currentPaymentData = null

  // Declare showToast function
  function showToast(message, type) {
    console.log(`Toast: ${message} (${type})`)
    // Implement toast logic here
  }

  // Open Payment Modal
  function openPaymentModal(orderData) {
    currentPaymentData = orderData

    document.getElementById("paymentOrderId").textContent = orderData.order_id || "-"
    document.getElementById("paymentAmount").textContent = `₱${Number.parseFloat(orderData.amount || orderData.total).toFixed(2)}`
    document.getElementById("paymentTotal").textContent = `₱${Number.parseFloat(orderData.amount || orderData.total).toFixed(2)}`

    document.getElementById("paymentStatusMessage").innerHTML = ""
    document.getElementById("btnProceedPayment").disabled = false
    document.getElementById("btnProceedPayment").textContent = "Proceed to Payment"

    document.getElementById("paymentModal").style.display = "flex"
  }

  // Close Payment Modal - REFACTORED
  function closePaymentModal() {
    // Hide the modal
    document.getElementById("paymentModal").style.display = "none"

    // Show success message
    showToast("Order placed successfully!", "success")

    // Clear payment data
    currentPaymentData = null
    setTimeout(() => {
      location.reload();
    }, 1500);
  }

  // ESC key handler for closing modal
  document.addEventListener("keydown", function(event) {
    if (event.key === "Escape") {
      const modal = document.getElementById("paymentModal")
      if (modal && modal.style.display === "flex") {
        closePaymentModal()
      }
    }
  })

  // Click outside modal to close
  document.getElementById("paymentModal")?.addEventListener("click", function(event) {
    if (event.target === this) {
      closePaymentModal()
    }
  })

  // Proceed to Xendit Payment
  async function proceedToXenditPayment() {
    if (!currentPaymentData) {
      showToast("Payment data missing", "error")
      return
    }

    const button = document.getElementById("btnProceedPayment")
    button.disabled = true
    button.innerHTML = '<span class="spinner"></span>Processing...'

    try {
      // Prepare payment data
      const paymentData = {
        order_id: currentPaymentData.order_id,
        amount: currentPaymentData.amount || currentPaymentData.total,
        buyer_email: currentPaymentData.buyer_email || "buyer@example.com",
        buyer_name: currentPaymentData.buyer_name || "Guest",
        phone_number: currentPaymentData.phone_number || "+639000000000"
      }

      // Include items if available
      if (currentPaymentData.items && Array.isArray(currentPaymentData.items)) {
        paymentData.items = currentPaymentData.items
      }

      console.log("[Xendit] Creating invoice with data:", paymentData)

      // Step 1: Create Xendit Invoice
      const createInvoiceResponse = await fetch("./Backend/xendit_payment.php?action=create_invoice", {
        method: "POST",
        headers: {
          "Content-Type": "application/json"
        },
        body: JSON.stringify(paymentData),
      })

      const invoiceData = await createInvoiceResponse.json()

      if (!invoiceData.success) {
        throw new Error(invoiceData.message || "Failed to create invoice")
      }

      console.log("[Xendit] Invoice Created:", invoiceData)

      // Show success message
      const statusDiv = document.getElementById("paymentStatusMessage")
      statusDiv.innerHTML = `
      <div class="payment-status success">
        ✓ Invoice created successfully! Redirecting to payment page...
      </div>
    `

      // Store invoice ID and checkout ID for later verification
      sessionStorage.setItem("xendit_invoice_id", invoiceData.invoice_id)
      sessionStorage.setItem("xendit_external_id", invoiceData.external_id)
      sessionStorage.setItem("xendit_checkout_id", invoiceData.checkout_id)

      // Step 2: Redirect to Xendit Payment URL
      setTimeout(() => {
        window.location.href = invoiceData.invoice_url
      }, 1500)
    } catch (error) {
      console.error("[Xendit] Payment Error:", error)

      const statusDiv = document.getElementById("paymentStatusMessage")
      statusDiv.innerHTML = `
      <div class="payment-status error">
        ✗ Payment Error: ${error.message}
      </div>
    `

      button.disabled = false
      button.textContent = "Proceed to Payment"

      showToast(error.message, "error")
    }
  }

  // Check Payment Status (for verification after redirect)
  async function checkPaymentStatus(invoiceId) {
    try {
      const response = await fetch(`./Backend/xendit_payment.php?action=get_invoice_status&invoice_id=${invoiceId}`)
      const data = await response.json()

      console.log("[Xendit] Payment Status:", data)

      if (data.success && data.status === "PAID") {
        showToast("Payment successful! Processing order...", "success")
        // Reload or redirect after successful payment
        setTimeout(() => window.location.reload(), 2000)
      } else if (data.success && data.status === "EXPIRED") {
        showToast("Payment expired. Please try again.", "warning")
      } else if (data.success && data.status === "PENDING") {
        showToast("Payment is still pending. Please complete the payment.", "info")
      }

      return data
    } catch (error) {
      console.error("[Xendit] Error checking payment status:", error)
      return null
    }
  }

  // Verify Payment on Page Load (if returning from Xendit)
  function verifyXenditPayment() {
    const invoiceId = sessionStorage.getItem("xendit_invoice_id")

    if (invoiceId) {
      console.log("[Xendit] Verifying payment with invoice ID:", invoiceId)

      // Show loading indicator
      showToast("Verifying payment status...", "info")

      checkPaymentStatus(invoiceId).then((result) => {
        // Clear session after verification
        sessionStorage.removeItem("xendit_invoice_id")
        sessionStorage.removeItem("xendit_external_id")
        sessionStorage.removeItem("xendit_checkout_id")
      })
    }
  }

  // Run verification when page loads
  document.addEventListener("DOMContentLoaded", verifyXenditPayment)
</script>