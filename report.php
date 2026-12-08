<?php
require 'vendor/autoload.php';
use Dompdf\Dompdf;

include 'DBconnect.php';
session_start();
if (($_SESSION['role'] ?? '') === 'partner') { header('Location: partner.php'); exit(); }

if (!isset($_SESSION['user_id'])) {
    echo "<div class='error'>Login required.</div>";
    exit();
}

$uid = $_SESSION['user_id'];

// Fetch symptom data
$res = $conn->query("SELECT sl.date, s.symptom_name, sl.severity_level, sl.notes
                     FROM symptom_log sl
                     JOIN symptoms s ON sl.symptom_id = s.symptom_id
                     WHERE sl.patient_id = $uid
                     ORDER BY sl.date DESC");

$data = [];
while ($row = $res->fetch_assoc()) {
    $data[$row['date']][] = [
        'symptom_name' => $row['symptom_name'],
        'severity_level' => $row['severity_level'],
        'notes' => $row['notes']
    ];
}

// Handle PDF download
if (isset($_POST['download_pdf'])) {
    $dompdf = new Dompdf();

    ob_start();
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="utf-8">
        <title>Symptom Report PDF</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 2rem; }
            h2 { text-align: center; color: #6b46c1; }
            table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
            th, td { border: 1px solid #ccc; padding: 8px; text-align: left; font-size: 12px; }
            th { background-color: #f0e6ff; font-weight: bold; }
            tr:nth-child(even) { background-color: #f9f9f9; }
            .date-cell { font-weight: bold; color: #6b46c1; width: 12%; }
            .page-break { page-break-after: always; }
        </style>
    </head>
    <body>
        <h2>Symptom Report</h2>
        <table>
            <tr><th>Date</th><th>Symptom</th><th>Severity</th><th>Notes</th></tr>
            <?php
            $rowCount = 0;
            foreach ($data as $date => $symptoms) {
                echo "<tr>";
                echo "<td class='date-cell'>{$date}</td>";
                echo "<td>";
                foreach ($symptoms as $s) echo htmlspecialchars($s['symptom_name'])."<br>";
                echo "</td>";
                echo "<td>";
                foreach ($symptoms as $s) echo htmlspecialchars($s['severity_level'])."<br>";
                echo "</td>";
                echo "<td>";
                foreach ($symptoms as $s) echo htmlspecialchars($s['notes'])."<br>";
                echo "</td>";
                echo "</tr>";

                $rowCount++;
                if ($rowCount % 25 === 0) {
                    echo "</table><div class='page-break'></div><table>";
                    echo "<tr><th>Date</th><th>Symptom</th><th>Severity</th><th>Notes</th></tr>";
                }
            }
            ?>
        </table>
    </body>
    </html>
    <?php
    $html = ob_get_clean();

    // PDF generation
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'portrait');
    $dompdf->render();
    $dompdf->stream("symptom_report.pdf", ["Attachment" => true]); // automatic download
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Symptom Report</title>
<link rel="stylesheet" href="assets/style.css">
<style> form { display:inline; } </style>
</head>
<body>

<?php include 'partials/nav.php'; ?>

<div class="container">
<h2>Symptom History</h2>
<p class="page-intro">Your full symptom log in one place — download it as a clean PDF to share with your doctor at your next appointment. 📄</p>

<div class="panel" style="display:flex; align-items:center; justify-content:space-between; gap:1rem; flex-wrap:wrap;">
  <div><strong>Doctor-ready report</strong><br><span class="muted" style="font-size:0.9rem;">A tidy PDF of every symptom, its severity and your notes.</span></div>
  <form method="post"><button name="download_pdf">⬇ Download PDF</button></form>
</div>

<div class="table-filter"><input type="text" placeholder="Filter by date, symptom or note…" data-filter="#report-table" aria-label="Filter symptoms"></div>
<table id="report-table">
<tr><th>Date</th><th>Symptom</th><th>Severity</th><th>Notes</th></tr>
<?php
foreach ($data as $date => $symptoms) {
    echo "<tr>";
    echo "<td>{$date}</td>";
    echo "<td>";
    foreach ($symptoms as $s) echo htmlspecialchars($s['symptom_name'])."<br>";
    echo "</td>";
    echo "<td>";
    foreach ($symptoms as $s) echo htmlspecialchars($s['severity_level'])."<br>";
    echo "</td>";
    echo "<td>";
    foreach ($symptoms as $s) echo htmlspecialchars($s['notes'])."<br>";
    echo "</td>";
    echo "</tr>";
}
?>
</table>

</div>
<script src="assets/app.js"></script>
</body>
</html>
