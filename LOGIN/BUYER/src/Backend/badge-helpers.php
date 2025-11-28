<?php
// ============================================================
// FILE 1: Backend/badge-helpers.php (CREATE THIS NEW FILE)
// ============================================================
?>
<?php
/**
 * Badge Helper Functions
 * Shared across all buyer interfaces
 */

/**
 * Determine if product qualifies for fire badge
 * Uses percentile-based approach like Shopee/Lazada
 * Only top 10-15% of best-selling products get the badge
 * 
 * @param int $totalSalesQuantity - Total items sold
 * @param array $allProductSales - Array of all product sales for comparison
 * @return bool
 */
function shouldShowFireBadge($totalSalesQuantity, $allProductSales = []) {
    $salesQty = (int)$totalSalesQuantity;
    
    // If no context provided, use fixed threshold (fallback)
    if (empty($allProductSales)) {
        return $salesQty >= 50;
    }
    
    // Remove zero sales products
    $activeSales = array_filter($allProductSales, function($sales) {
        return $sales > 0;
    });
    
    if (empty($activeSales)) {
        return false;
    }
    
    // Calculate statistics
    $avgSales = array_sum($activeSales) / count($activeSales);
    $maxSales = max($activeSales);
    
    // Sort to get percentile
    rsort($activeSales);
    
    // METHOD 1: Top 15% of products (like Shopee)
    $top15PercentIndex = (int)(count($activeSales) * 0.15);
    $top15Threshold = $activeSales[$top15PercentIndex] ?? $maxSales;
    
    // METHOD 2: At least 2x average AND minimum 20 sales
    $relativeThreshold = max(20, $avgSales * 2);
    
    // Product qualifies if it meets EITHER criteria
    return ($salesQty >= $top15Threshold && $salesQty >= 20) 
           || ($salesQty >= $relativeThreshold && $salesQty >= 20);
}
?>
