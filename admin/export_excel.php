<?php
require_once '../config/config.php';

// Auth Check
require_admin(true);

$type = $_GET['type'] ?? '';
$filename = "export_" . $type . "_" . date('Ymd_His') . ".xls"; // Changed extension to .xls

// Initialize Data & Headers variables
$data = [];
$headers = [];
$title = "Export Data";

if ($type === 'events') {
    // ... Logic Query Events (Sama) ...
    $filter_month = $_GET['month'] ?? '';
    $filter_year = $_GET['year'] ?? '';
    $filter_status = $_GET['status'] ?? '';

    $query = "SELECT * FROM events WHERE 1=1";
    $params = [];
    if ($filter_month && $filter_year) {
        $query .= " AND MONTH(event_date) = ? AND YEAR(event_date) = ?";
        $params[] = $filter_month;
        $params[] = $filter_year;
    } elseif ($filter_year) {
        $query .= " AND YEAR(event_date) = ?";
        $params[] = $filter_year;
    }
    if ($filter_status) {
        $query .= " AND status = ?";
        $params[] = $filter_status;
    }
    $query .= " ORDER BY event_date DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $events = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $headers = ['ID', 'Nomor Event', 'Judul Event', 'Tanggal', 'Lokasi', 'Status', 'Dibuat Pada'];
    foreach ($events as $row) {
        $data[] = [
            $row['id'],
            $row['event_number'] ?? '-',
            htmlspecialchars($row['title']),
            $row['event_date'],
            htmlspecialchars($row['location']),
            $row['status'],
            $row['created_at']
        ];
    }
    $title = "Data Event";

} elseif ($type === 'attendance') {
    $event_id = $_GET['event_id'] ?? '';
    if (!$event_id) die("Event ID required");

    $filter_date_from = $_GET['date_from'] ?? '';
    $filter_date_to = $_GET['date_to'] ?? '';
    $filter_institution = $_GET['institution'] ?? '';

    $query = "
        SELECT a.id, a.created_at, u.fullname, u.email, u.institution, u.birth_date
        FROM attendance a
        LEFT JOIN users u ON a.user_id = u.id
        WHERE a.event_id = ?
    ";
    $params = [$event_id];
    if ($filter_date_from) { $query .= " AND DATE(a.created_at) >= ?"; $params[] = $filter_date_from; }
    if ($filter_date_to) { $query .= " AND DATE(a.created_at) <= ?"; $params[] = $filter_date_to; }
    if ($filter_institution) { $query .= " AND u.institution LIKE ?"; $params[] = "%$filter_institution%"; }
    $query .= " ORDER BY a.created_at DESC";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $headers = ['ID', 'Nama Peserta', 'Instansi', 'Tanggal Lahir', 'Email (Akun)', 'Waktu Hadir'];
    foreach ($rows as $row) {
        $data[] = [
            $row['id'],
            htmlspecialchars($row['fullname'] ?: 'Guest'),
            htmlspecialchars($row['institution'] ?: '-'),
            $row['birth_date'] ?: '-',
            htmlspecialchars($row['email'] ?: '-'),
            $row['created_at']
        ];
    }
    $title = "Data Kehadiran";

} elseif ($type === 'participants') {
    $event_id = $_GET['event_id'] ?? '';
    if (!$event_id) die("Event ID required");

    $search = $_GET['search'] ?? '';
    $filter_date_from = $_GET['date_from'] ?? '';
    $filter_date_to = $_GET['date_to'] ?? '';
    $filter_gender = $_GET['gender'] ?? '';
    $filter_institution = $_GET['institution'] ?? '';
    
    $sql = "
        SELECT p.*, u.fullname, u.username, u.email, u.institution, u.gender, u.birth_date 
        FROM participants p 
        JOIN users u ON p.user_id = u.id 
        WHERE p.event_id = :eid
    ";
    $params = [':eid' => $event_id];
    
    if ($search) {
        $sql .= " AND (u.username LIKE :search OR u.fullname LIKE :search OR u.email LIKE :search OR u.institution LIKE :search)";
        $params[':search'] = "%$search%";
    }
    if ($filter_date_from) { $sql .= " AND DATE(p.registered_at) >= :fdf"; $params[':fdf'] = $filter_date_from; }
    if ($filter_date_to) { $sql .= " AND DATE(p.registered_at) <= :fdt"; $params[':fdt'] = $filter_date_to; }
    if ($filter_gender) { $sql .= " AND u.gender = :gender"; $params[':gender'] = $filter_gender; }
    if ($filter_institution) { $sql .= " AND u.institution LIKE :inst"; $params[':inst'] = "%$filter_institution%"; }

    $sql .= " ORDER BY p.registered_at DESC";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $headers = ['ID', 'Nama Lengkap', 'Username', 'Instansi', 'Jenis Kelamin', 'Tanggal Lahir', 'Email', 'Kode Sertifikat', 'Tanggal Daftar'];
    
    foreach ($rows as $row) {
        $data[] = [
            $row['id'],
            htmlspecialchars($row['fullname']),
            htmlspecialchars($row['username']),
            htmlspecialchars($row['institution']),
            htmlspecialchars($row['gender']),
            $row['birth_date'] ?: '-',
            htmlspecialchars($row['email']),
            htmlspecialchars($row['certificate_code']),
            $row['registered_at']
        ];
    }
    $title = "Data Partisipan";

} else {
    die("Invalid Export Type");
}

// Clean Output Buffer
if (ob_get_level()) ob_end_clean();

// Set Headers for Excel (HTML format)
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $filename . '";');
header('Pragma: no-cache');
header('Expires: 0');

// Output HTML Table
echo "<!DOCTYPE html>";
echo "<html>";
echo "<head>";
echo "<meta charset='UTF-8'>"; // Ensure UTF-8
echo "<style>";
echo "body { font-family: Arial, sans-serif; }";
echo "table { border-collapse: collapse; width: 100%; }";
echo "th, td { border: 1px solid #000000; padding: 8px; vertical-align: middle; }"; // Border hitam solid
echo "th { background-color: #f2f2f2; font-weight: bold; text-align: center; }"; // Header rata tengah, bg abu
echo "td { text-align: left; }";
echo ".center { text-align: center; }";
echo "</style>";
echo "</head>";
echo "<body>";

echo "<h3>" . $title . "</h3>";
echo "<table>";
echo "<thead>";
echo "<tr>";
foreach ($headers as $h) {
    echo "<th>" . $h . "</th>";
}
echo "</tr>";
echo "</thead>";
echo "<tbody>";

foreach ($data as $row) {
    echo "<tr>";
    foreach ($row as $cell) {
        // Simple check for numbers to center them? default left is fine for data.
        echo "<td>" . $cell . "</td>";
    }
    echo "</tr>";
}

echo "</tbody>";
echo "</table>";
echo "</body>";
echo "</html>";
exit;
