<?php
// ============================
// Backend/badge-helpers.php 
// ============================
?>
<?php
/**
 * Badge Helper Functions
 * Shared across all buyer interfaces
 */

/**
 * Determine if product qualifies for fire badge
 * Only top 10-15% of best-selling products get the badge
 * 
 * @param int $totalSalesQuantity - Total items sold
 * @param array $allProductSales - Array of all product sales for comparison
 * @return bool
 */

function shouldShowFireBadge($totalSalesQuantity, $allProductSales = []) {
    $salesQty = (int)$totalSalesQuantity;
    
    // Fallback threshold
    if (empty($allProductSales)) {
        return $salesQty >= 50;
    }
    
    // Remove zero/negative sales
    $activeSales = array_filter($allProductSales, function($sales) {
        return $sales > 0;
    });
    
    if (empty($activeSales)) {
        return false;
    }
    
    // Sort descending
    rsort($activeSales);
    
    // Calculate statistics
    $totalProducts = count($activeSales);
    $avgSales = array_sum($activeSales) / $totalProducts;
    $maxSales = max($activeSales);
    
    // METHOD 1: Top 15% threshold (FIXED)
    $top15Count = max(1, (int)ceil($totalProducts * 0.15));
    $top15Threshold = $activeSales[$top15Count - 1] ?? $maxSales;
    
    // METHOD 2: 2x average with minimum 20
    $relativeThreshold = max(20, $avgSales * 2);
    
    // Qualifies if meets EITHER criteria
    return ($salesQty >= $top15Threshold && $salesQty >= 20) 
           || ($salesQty >= $relativeThreshold && $salesQty >= 20);
}
?>