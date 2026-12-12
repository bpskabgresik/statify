<?php
require_once '../config/config.php';

require_admin(true);

$id = $_GET['id'] ?? null;
if (!$id) die("Invalid ID");

// Fetch participant details
$sql = "
    SELECT f.field_label, pd.field_value
    FROM participant_details pd
    JOIN form_fields f ON pd.form_field_id = f.id
    WHERE pd.participant_id = ?
    ORDER BY f.order_position ASC
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$id]);
$details = $stmt->fetchAll();

if (empty($details)) {
    echo "<p>Tidak ada data detail formulir.</p>";
} else {
    foreach ($details as $d) {
        echo '<div class="detail-row">';
        echo '<span class="detail-label">' . htmlspecialchars($d['field_label']) . '</span>';
        echo '<span class="detail-value">' . nl2br(htmlspecialchars($d['field_value'])) . '</span>';
        echo '</div>';
    }
}
?>
