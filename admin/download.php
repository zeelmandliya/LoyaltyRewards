<?php require __DIR__ . '/../includes/bootstrap.php'; require_admin();
$d = $_SESSION['download'] ?? null;
if (!$d) { flash('Nothing to download. Codes are only available right after generation.', 'err'); redirect('/admin/batches.php'); }
unset($_SESSION['download']); // one-time
header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="batch-' . (int)$d['batch'] . '-codes.csv"');
echo "code\n" . implode("\n", $d['codes']) . "\n";
