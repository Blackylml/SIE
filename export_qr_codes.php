<?php
require_once 'classes/Auth.php';
require_once 'classes/Equipment.php';
require_once 'vendor/autoload.php';

$auth = new Auth();
$auth->requireLogin();

$equipment = new Equipment();
$filters = [
    'tipo_equipo' => $_GET['tipo_equipo'] ?? '',
    'marca'       => $_GET['marca'] ?? '',
    'estado'      => $_GET['estado'] ?? '',
    'search'      => $_GET['search'] ?? ''
];
$equipmentList = $equipment->getAll($filters);

// Verificar si hay equipos
if (empty($equipmentList)) {
    die("No hay equipos para exportar");
}

// Crear instancia TCPDF
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);
$pdf->SetCreator('Sistema de Inventario');
$pdf->SetTitle('Códigos QR - Equipos');
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(false); // Desactivar salto automático para control manual

// Configuración de layout
$pageWidth = 210; // A4 width
$pageHeight = 297; // A4 height
$margin = 10;
$qrSize = 22; // mm
$cellWidth = 28; // mm (QR + espacio)
$cellHeight = 30; // mm (QR + texto + espacio)
$cols = 6; // columnas por página
$rows = 7; // filas por página
$itemsPerPage = $cols * $rows;

$currentPage = 0;
$itemCount = 0;

foreach ($equipmentList as $index => $item) {
    // Nueva página si es necesario
    if ($itemCount % $itemsPerPage == 0) {
        if ($currentPage > 0) {
            $pdf->AddPage();
        } else {
            $pdf->AddPage();
        }
        $currentPage++;
    }

    // Calcular posición en la grilla
    $posInPage = $itemCount % $itemsPerPage;
    $row = floor($posInPage / $cols);
    $col = $posInPage % $cols;

    $x = $margin + ($col * $cellWidth);
    $y = $margin + ($row * $cellHeight);

    // Generar QR usando API externa
    $qrData = urlencode($item['qr_code']);
    $qrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=200x200&format=png&data={$qrData}";

    // Descargar imagen QR temporalmente
    $qrImageData = file_get_contents($qrUrl);
    if ($qrImageData === false) {
        continue; // Saltar si no se puede generar el QR
    }

    $tempFile = tempnam(sys_get_temp_dir(), 'qr_') . '.png';
    file_put_contents($tempFile, $qrImageData);

    // Insertar imagen QR (centrado en la celda)
    $pdf->Image($tempFile, $x + 3, $y + 2, $qrSize, $qrSize, 'PNG');

    // Dibujar guías de recorte (esquinas)
    $pdf->SetLineWidth(0.3);
    $pdf->SetDrawColor(100, 100, 100); // Gris

    $guideLength = 3; // mm
    $offset = 1; // mm desde el borde del QR

    // Coordenadas del área de recorte (ajustadas al contenido real)
    $cutX1 = $x + 1;
    $cutY1 = $y + 1;
    $cutX2 = $x + $cellWidth - 1;
    $cutY2 = $y + $cellHeight - 2;

    // Esquina superior izquierda
    $pdf->Line($cutX1, $cutY1, $cutX1 + $guideLength, $cutY1);
    $pdf->Line($cutX1, $cutY1, $cutX1, $cutY1 + $guideLength);

    // Esquina superior derecha
    $pdf->Line($cutX2, $cutY1, $cutX2 - $guideLength, $cutY1);
    $pdf->Line($cutX2, $cutY1, $cutX2, $cutY1 + $guideLength);

    // Esquina inferior izquierda
    $pdf->Line($cutX1, $cutY2, $cutX1 + $guideLength, $cutY2);
    $pdf->Line($cutX1, $cutY2, $cutX1, $cutY2 - $guideLength);

    // Esquina inferior derecha
    $pdf->Line($cutX2, $cutY2, $cutX2 - $guideLength, $cutY2);
    $pdf->Line($cutX2, $cutY2, $cutX2, $cutY2 - $guideLength);

    // Dibujar línea punteada alrededor del área de recorte
    $pdf->SetLineStyle(array('width' => 0.2, 'dash' => '2,1'));
    $pdf->SetDrawColor(150, 150, 150); // Gris claro
    $pdf->Rect($cutX1, $cutY1, $cutX2 - $cutX1, $cutY2 - $cutY1);

    // Restaurar estilo de línea normal
    $pdf->SetLineStyle(array('width' => 0.2));

    // Agregar texto - ID del dispositivo (si existe, dentro del área de recorte)
    if (!empty($item['id'])) {
        $pdf->SetFont('helvetica', 'B', 6);
        $pdf->SetTextColor(0, 0, 0);
        $pdf->SetXY($x + 2, $y + $qrSize + 3);

        // Mostrar ID del dispositivo
        $idText = 'ID: ' . $item['id'];
        if (strlen($idText) > 22) {
            $idText = substr($idText, 0, 19) . '...';
        }

        $pdf->Cell($cellWidth - 4, 3, $idText, 0, 0, 'C');
    }

    // Limpiar archivo temporal
    unlink($tempFile);

    $itemCount++;
}

// Generar PDF
$filename = 'QR_Codes_' . date('Y-m-d_H-i-s') . '.pdf';
$pdf->Output($filename, 'I'); // 'I' para mostrar en navegador, 'D' para descargar
?>