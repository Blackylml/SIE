<?php
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    http_response_code(403);
    exit('No autorizado');
}

// Get the PDF file to display
if (!isset($_GET['type']) || !isset($_GET['file'])) {
    http_response_code(400);
    exit('Parámetros incompletos');
}

$type = $_GET['type']; // 'responsiva' or 'mantenimiento'
$file = basename($_GET['file']); // Prevent directory traversal

// Determine the directory based on type
if ($type === 'responsiva') {
    $dirPath = __DIR__ . '/../uploads/responsivas/';
} elseif ($type === 'mantenimiento') {
    $dirPath = __DIR__ . '/../uploads/mantenimientos/';
} else {
    http_response_code(400);
    exit('Tipo de archivo inválido');
}

$filePath = $dirPath . $file;

// Security check
if (!file_exists($filePath) || strpos(realpath($filePath), realpath($dirPath)) !== 0) {
    http_response_code(404);
    exit('Archivo no encontrado');
}

// Serve the PDF
header('Content-Type: application/pdf');
header('Content-Length: ' . filesize($filePath));
header('Content-Disposition: inline; filename="' . basename($filePath) . '"');
header('Cache-Control: public, max-age=3600');
readfile($filePath);
exit;
?>
