<?php
require_once __DIR__ . '/../app/security.php';
dcss_session_start();
if(empty($_SESSION['adminID']))
{
    die ("<script>alert('Invalid Access. Please login.'); 
    window.location.href = '../auth/logout.php';
    </script>");
}
require_once('tcpdf/tcpdf.php');
include("../app/connection.php");

// Retrieve additional details for the report
$customize_sql = "SELECT webtitle, garage_location, garage_email, garage_phone FROM customize";
$customize_execute = mysqli_query($conn, $customize_sql);
$customize = mysqli_fetch_array($customize_execute);

class MYPDF extends TCPDF {
    private $webTitle;
    private $location;
    private $email;
    private $phone;

    // Constructor to set the properties
    public function __construct($webTitle, $location, $email, $phone) {
        parent::__construct();
        $this->webTitle = $webTitle;
        $this->location = $location;
        $this->email = $email;
        $this->phone = $phone;
    }

    // Custom header
    public function Header() {
        // Title, location, email, and phone information
        
        $this->SetFont('helvetica', 'B', 16);
        $this->Cell(0, 10, $this->webTitle, 0, 1, 'C', 0, '', 0, false, 'M', 'M');
        
        $this->SetFont('helvetica', '', 10);
        $this->Cell(0, 10, "Location: " . $this->location, 0, 1, 'C', 0, '', 0, false, 'M', 'M');
        $this->Cell(0, 10, "Email: " . $this->email . " | Phone: " . $this->phone, 0, 1, 'C', 0, '', 0, false, 'M', 'M');

        // Add a gap of 10 units
        $this->Ln(10); // Adjust this value to increase/decrease the gap

        $this->SetFont('helvetica', 'B', 14);
        $this->Cell(0, 10, 'Booking Report', 0, 1, 'C', 0, '', 0, false, 'M', 'M');
    }
    
    // Custom footer
    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', '', 10);
        $this->Cell(0, 10, 'Powered by DCSS - DIY Car Services System', 0, 1, 'C', 0, '', 0, false, 'M', 'M');

        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 10, 'Page '.$this->getAliasNumPage().' of '.$this->getAliasNbPages(), 0, 0, 'C');
    }
}

// Create PDF object with additional information from database
$pdf = new MYPDF($customize['webtitle'], $customize['garage_location'], $customize['garage_email'], $customize['garage_phone']);

// Document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetTitle('Booking Report');
$pdf->SetMargins(15, 40, 15);
$pdf->SetHeaderMargin(10);
$pdf->SetFooterMargin(15);

// Add a page
$pdf->AddPage();

// Retrieve date range
// Only real Y-m-d strings are used, and they are bound, never concatenated.
$rawFrom = (string) ($_GET['date1'] ?? '');
$rawTo   = (string) ($_GET['date2'] ?? '');
$isDate  = static fn($d): bool => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1;
$fromDate = $isDate($rawFrom) ? $rawFrom : '';
$toDate   = $isDate($rawTo) ? $rawTo : '';

// Header info
$html = "
    <div style='text-align:center; margin-top:10px;'>
        <p style='font-size:12px;'>Date Range: <strong>$fromDate</strong> to <strong>$toDate</strong></p>
    </div>
    <br>
    <table border='1' cellpadding='6' cellspacing='0' style='width:100%; font-size:11px;'>
        <thead>
            <tr style='background-color:#d3d3d3;'>
                <th style='width:5%; text-align:center;'>No.</th>
                <th style='width:15%; text-align:center;'>Plate Number</th>
                <th style='width:25%; text-align:center;'>Brand & Model</th>
                <th style='width:20%; text-align:center;'>Service</th>
                <th style='width:15%; text-align:center;'>Time</th>
                <th style='width:20%; text-align:center;'>Date</th>
            </tr>
        </thead>
        <tbody>";

$sql = "
    SELECT 
        booking.bookingID,
        Vehicle.model,
        Vehicle.brand,
        Vehicle.mac_year,
        Vehicle.plate_number,
        (SELECT GROUP_CONCAT(s.service_name ORDER BY bs.servicesID SEPARATOR ', ')
           FROM booking_service bs
           INNER JOIN services s ON s.servicesID = bs.servicesID
          WHERE bs.bookingID = booking.bookingID) AS service_name,
        booking.booking_time,
        booking.booking_date,
        booking.status
    FROM booking
    INNER JOIN Vehicle ON booking.vehicleID = Vehicle.vehicleID
    WHERE booking.status = 'Available for Pickup'";
    
$stmt = null;
if ($fromDate !== '' && $toDate !== '') {
    $sql .= " AND booking.booking_date BETWEEN ? AND ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('ss', $fromDate, $toDate);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query($sql);
}
$count = 1;
$totalBookings = $result->num_rows;

if ($totalBookings > 0) {
    while ($row = $result->fetch_array()) {
        $html .= "<tr>
                    <td style='text-align:center;'>" . $count++ . "</td>
                    <td style='text-align:center;'>" . $row['plate_number'] . "</td>
                    <td style='text-align:left;'>" . $row['brand'] . " " . $row['model'] . " (" . $row['mac_year'] . ")</td>
                    <td style='text-align:left;'>" . $row['service_name'] . "</td>
                    <td style='text-align:center;'>" . $row['booking_time'] . "</td>
                    <td style='text-align:center;'>" . $row['booking_date'] . "</td>
                  </tr>";
    }
} else {
    $html .= "<tr><td colspan='6' style='text-align:center;'>No data available</td></tr>";
}

$html .= "
        </tbody>
    </table>
    <br>
    <div style='text-align:center; font-size:12px; margin-top:10px;'>
        <strong>Total Bookings:</strong> $totalBookings
    </div>";

$pdf->writeHTML($html, true, false, true, false, '');

// Close database connection
if ($stmt !== null) {
    $stmt->close();
}
$conn->close();

// Output PDF document
$pdf->Output('Booking_Report.pdf', 'I');
?>
