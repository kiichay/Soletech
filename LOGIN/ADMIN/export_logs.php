<?php
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: /LOGIN/login.php");
    exit;
}

$fpdf_path = __DIR__ . '/fpdf/fpdf.php';
if (!file_exists($fpdf_path)) $fpdf_path = __DIR__ . '/../fpdf/fpdf.php';
if (!file_exists($fpdf_path)) {
    header('Content-Type: text/plain');
    echo "FPDF library not found.";
    exit;
}

require_once $fpdf_path;

$servername = "localhost";
$username = "root";
$password = "1234";
$dbname = "capstone";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get filter parameters
$filterAction = isset($_GET['action']) ? $_GET['action'] : '';
$filterUserType = isset($_GET['user_type']) ? $_GET['user_type'] : '';
$filterUser = isset($_GET['user']) ? $_GET['user'] : '';
$searchQuery = isset($_GET['search']) ? $_GET['search'] : '';
$dateFrom = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$dateTo = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Build WHERE clause
$whereConditions = [];
if (!empty($filterAction)) {
    $whereConditions[] = "action = '" . $conn->real_escape_string($filterAction) . "'";
}
if (!empty($filterUserType)) {
    $whereConditions[] = "user_type = '" . $conn->real_escape_string($filterUserType) . "'";
}
if (!empty($filterUser)) {
    $whereConditions[] = "username = '" . $conn->real_escape_string($filterUser) . "'";
}
if (!empty($searchQuery)) {
    $whereConditions[] = "(description LIKE '%" . $conn->real_escape_string($searchQuery) . "%' OR username LIKE '%" . $conn->real_escape_string($searchQuery) . "%')";
}
if (!empty($dateFrom)) {
    $whereConditions[] = "DATE(timestamp) >= '" . $conn->real_escape_string($dateFrom) . "'";
}
if (!empty($dateTo)) {
    $whereConditions[] = "DATE(timestamp) <= '" . $conn->real_escape_string($dateTo) . "'";
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(" AND ", $whereConditions) : "";

// Get logs
$logsSQL = "SELECT * FROM activity_logs $whereClause ORDER BY timestamp DESC LIMIT 10000";
$logsResult = $conn->query($logsSQL);
$logs = [];
while ($row = $logsResult->fetch_assoc()) {
    $logs[] = $row;
}

// Create PDF with custom class for multi-cell table
class PDF extends FPDF
{
    function Header()
    {
        $this->SetFont('Arial', 'B', 14);
        $this->Cell(0, 10, 'Activity Logs Report', 0, 1, 'C');
        $this->SetFont('Arial', '', 9);
        $this->Cell(0, 5, 'Generated: ' . date('Y-m-d H:i:s'), 0, 1, 'L');
        $this->Ln(3);
    }

    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Page ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }

    // Better MultiCell for tables
    function Row($data, $col_widths, $height = 6)
    {
        // Calculate the height required for the row
        $nb = 0;
        for ($i = 0; $i < count($data); $i++) {
            $nb = max($nb, $this->NbLines($col_widths[$i], $data[$i]));
        }
        $h = $height * $nb;

        // Issue a page break first if needed
        $this->CheckPageBreak($h);

        // Draw the cells
        for ($i = 0; $i < count($data); $i++) {
            $w = $col_widths[$i];
            $x = $this->GetX();
            $y = $this->GetY();

            // Draw border
            $this->Rect($x, $y, $w, $h);

            // Print text
            $this->MultiCell($w, $height, $data[$i], 0, 'L');

            // Put position to the right of the cell
            $this->SetXY($x + $w, $y);
        }

        // Go to next line
        $this->Ln($h);
    }

    function CheckPageBreak($h)
    {
        if ($this->GetY() + $h > $this->PageBreakTrigger) {
            $this->AddPage($this->CurOrientation);
            $this->TableHeader();
        }
    }

    function NbLines($w, $txt)
    {
        $cw = &$this->CurrentFont['cw'];
        if ($w == 0) $w = $this->w - $this->rMargin - $this->x;
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $s = str_replace("\r", '', $txt);
        $nb = strlen($s);
        if ($nb > 0 && $s[$nb - 1] == "\n") $nb--;
        $sep = -1;
        $i = 0;
        $j = 0;
        $l = 0;
        $nl = 1;
        while ($i < $nb) {
            $c = $s[$i];
            if ($c == "\n") {
                $i++;
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
                continue;
            }
            if ($c == ' ') $sep = $i;
            $l += $cw[$c];
            if ($l > $wmax) {
                if ($sep == -1) {
                    if ($i == $j) $i++;
                } else {
                    $i = $sep + 1;
                }
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
            } else {
                $i++;
            }
        }
        return $nl;
    }

    function TableHeader()
    {
        $this->SetFont('Arial', 'B', 8);
        $this->SetFillColor(52, 152, 219);
        $this->SetTextColor(255, 255, 255);

        $col_widths = array(12, 15, 25, 18, 25, 60, 30, 28, 15, 35);
        $headers = array('ID', 'User ID', 'Username', 'Type', 'Action', 'Description', 'Page', 'IP Address', 'Status', 'Timestamp');

        for ($i = 0; $i < count($headers); $i++) {
            $this->Cell($col_widths[$i], 8, $headers[$i], 1, 0, 'C', true);
        }
        $this->Ln();
        $this->SetTextColor(0, 0, 0);
    }
}

$pdf = new PDF('L', 'mm', 'A4');
$pdf->AliasNbPages('{nb}');
$pdf->AddPage();
$pdf->SetAutoPageBreak(true, 15);

// Report info
$pdf->SetFont('Arial', '', 9);
$pdf->Cell(0, 5, 'Total Records: ' . count($logs), 0, 1, 'L');

// Display applied filters
$pdf->SetFont('Arial', 'B', 8);
$pdf->Cell(0, 5, 'Applied Filters:', 0, 1, 'L');
$pdf->SetFont('Arial', '', 7.5);

$filterInfo = [];
if (!empty($filterAction)) {
    $filterInfo[] = 'Action: ' . $filterAction;
}
if (!empty($filterUserType)) {
    $filterInfo[] = 'User Type: ' . ucfirst($filterUserType);
}
if (!empty($filterUser)) {
    $filterInfo[] = 'Username: ' . $filterUser;
}
if (!empty($searchQuery)) {
    $filterInfo[] = 'Search: ' . $searchQuery;
}
if (!empty($dateFrom)) {
    $filterInfo[] = 'Date From: ' . $dateFrom;
}
if (!empty($dateTo)) {
    $filterInfo[] = 'Date To: ' . $dateTo;
}

if (empty($filterInfo)) {
    $pdf->Cell(0, 4, 'No filters applied - showing all logs', 0, 1, 'L');
} else {
    $filterText = implode(' | ', $filterInfo);
    $pdf->MultiCell(0, 4, $filterText);
}

$pdf->Ln(2);

// Table header
$pdf->TableHeader();

// Column widths - adjusted for better spacing
$col_widths = array(
    12,  // Log ID
    15,  // User ID
    25,  // Username
    18,  // User Type
    25,  // Action
    60,  // Description (wider for more content)
    30,  // Page Accessed
    28,  // IP Address
    15,  // Status
    35   // Timestamp
);

// Table data
$pdf->SetFont('Arial', '', 7.5);
$alternate = false;

foreach ($logs as $log) {
    // Alternate row colors
    if ($alternate) {
        $pdf->SetFillColor(240, 240, 240);
    } else {
        $pdf->SetFillColor(255, 255, 255);
    }

    $data = array(
        $log['log_id'],
        $log['user_id'] ?? '-',
        $log['username'],
        ucfirst($log['user_type']),
        $log['action'],
        $log['description'],
        $log['page_accessed'],
        $log['ip_address'],
        ucfirst($log['status']),
        date('Y-m-d H:i:s', strtotime($log['timestamp']))
    );

    $pdf->Row($data, $col_widths, 5);
    $alternate = !$alternate;
}

// Output PDF
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="activity_logs_' . date('Y-m-d_H-i-s') . '.pdf"');
$pdf->Output('D', 'activity_logs_' . date('Y-m-d_H-i-s') . '.pdf');
exit;
