<?php
require_once __DIR__ . '/../../includes/reports.php';
require_once __DIR__ . '/../../includes/report_excel.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../vendor/autoload.php';

require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/admin/reports/index.php');
}

csrf_verify();

$type = $_POST['type'] ?? '';
if (!in_array($type, ['pdf', 'excel', 'print'], true)) {
    flash_set('danger', 'Unknown report type.');
    redirect('/admin/reports/index.php');
}

$ctx = report_context();
$N   = $ctx['stats']['respondents'];

if ($N === 0) {
    flash_set('danger', 'No complete questionnaires yet. There is nothing to report.');
    redirect('/admin/reports/index.php');
}

log_report($type, (int) $_SESSION['admin_id'], $N);

$stamp = date('Ymd-His');

if ($type === 'pdf') {
    $dompdf = new \Dompdf\Dompdf([
        'isRemoteEnabled' => false,
        'defaultFont'     => 'DejaVu Sans',
    ]);
    $dompdf->loadHtml(report_html($ctx, 'pdf'), 'UTF-8');
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();
    $dompdf->stream("matiao-report-$stamp.pdf", ['Attachment' => true]);
    exit;
}

if ($type === 'excel') {
    excel_report($ctx, "matiao-report-$stamp.xlsx");
    exit;
}

// Printable view
header('Content-Type: text/html; charset=utf-8');
echo report_html($ctx, 'print');
exit;