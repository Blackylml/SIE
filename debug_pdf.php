<?php
require_once __DIR__ . '/classes/PDFProcessor.php';

echo "<h1>Debug: Procesamiento de PDF</h1>";
echo "<pre style='background: #f5f5f5; padding: 20px; font-size: 12px;'>";

// Use the example PDF
$pdfPath = __DIR__ . '/DOC (003).pdf';

if (!file_exists($pdfPath)) {
    echo "❌ PDF no encontrado en: $pdfPath\n";
    exit;
}

echo "✓ PDF encontrado: " . basename($pdfPath) . "\n";
echo "  Tamaño: " . (filesize($pdfPath) / 1024 / 1024) . " MB\n\n";

$processor = new PDFProcessor();

// Step 1: Get page count
echo "=== PASO 1: Contar páginas ===\n";
$pageCount = $processor->getPageCount($pdfPath);
echo "Páginas detectadas: $pageCount\n\n";

if ($pageCount === 0) {
    echo "❌ No se pudieron detectar páginas\n";
    exit;
}

// Process first 3 pages as example
$pagesToTest = min(3, $pageCount);
echo "Procesando primeras $pagesToTest páginas...\n\n";

for ($page = 1; $page <= $pagesToTest; $page++) {
    echo "--- PÁGINA $page ---\n";

    // Step 2: Convert page to image
    echo "Convirtiendo página a imagen...\n";
    $imageResult = $processor->convertPageToImage($pdfPath, $page);

    if (!$imageResult['success']) {
        echo "❌ Error: " . $imageResult['message'] . "\n\n";
        continue;
    }

    $imagePath = $imageResult['path'];
    echo "✓ Imagen creada: " . basename($imagePath) . "\n";
    echo "  Tamaño: " . (filesize($imagePath) / 1024) . " KB\n";

    // Step 3: Extract name region
    echo "Extrayendo región del nombre...\n";
    $regionResult = $processor->extractNameRegion($imagePath);

    if (!$regionResult['success']) {
        echo "❌ Error: " . $regionResult['message'] . "\n\n";
        @unlink($imagePath);
        continue;
    }

    $regionPath = $regionResult['path'];
    echo "✓ Región extraída: " . basename($regionPath) . "\n";
    echo "  Tamaño: " . (filesize($regionPath) / 1024) . " KB\n";

    // Step 4: Perform OCR
    echo "Ejecutando OCR (Tesseract)...\n";
    $ocrResult = $processor->performOCR($regionPath);

    if (!$ocrResult['success']) {
        echo "❌ Error OCR: " . $ocrResult['message'] . "\n";
        echo "  Confianza: " . $ocrResult['confidence'] . "%\n";
        echo "  Texto extraído: '" . $ocrResult['text'] . "'\n\n";
        @unlink($imagePath);
        @unlink($regionPath);
        continue;
    }

    echo "✓ OCR completado\n";
    echo "  Texto crudo: '" . $ocrResult['text'] . "'\n";
    echo "  Confianza: " . $ocrResult['confidence'] . "%\n";

    // Step 5: Validate name
    echo "Validando nombre...\n";
    $validationResult = $processor->cleanAndValidateName($ocrResult['text']);

    echo "  Válido: " . ($validationResult['valid'] ? 'SÍ' : 'NO') . "\n";
    echo "  Nombre final: '" . $validationResult['name'] . "'\n";
    echo "  Mensaje: " . $validationResult['message'] . "\n\n";

    // Cleanup
    @unlink($imagePath);
    @unlink($regionPath);
}

echo "=== FIN DEL DEBUG ===\n";
echo "\nRECOMENDACIONES:\n";
echo "1. Si el OCR no extrae texto: Tesseract puede no estar encontrando el texto\n";
echo "2. Si extrae basura: Puede ser necesario mejorar el preprocesamiento\n";
echo "3. Si dice 'Tesseract no encontrado': Verificar ruta de instalación\n";

?>
</pre>
