<?php
echo "<h2>Instalador de datos de Tesseract</h2>";
echo "<pre>";

$tessDataPath = 'C:\Program Files\Tesseract-OCR\tessdata';

if (!is_dir($tessDataPath)) {
    echo "❌ Directorio tessdata no encontrado en: $tessDataPath\n";
    exit;
}

// Archivos que necesitamos descargar
$requiredFiles = [
    'spa.traineddata',
    'eng.traineddata',  // Inglés por si lo necesitamos
];

$baseUrl = 'https://github.com/UB-Mannheim/tesseract/raw/main/tessdata/';

echo "Verificando archivos de idioma...\n\n";

foreach ($requiredFiles as $file) {
    $filePath = $tessDataPath . '\\' . $file;

    if (file_exists($filePath)) {
        $size = round(filesize($filePath) / 1024 / 1024, 2);
        echo "✓ $file ($size MB) - Ya existe\n";
    } else {
        echo "❌ $file - NO EXISTE (necesario descargar)\n";

        // Try to download
        $url = $baseUrl . $file;
        echo "   Descargando de: $url\n";

        $downloadedData = @file_get_contents($url);

        if ($downloadedData === false) {
            echo "   ❌ Error: No se pudo descargar\n";
        } else {
            $bytesWritten = file_put_contents($filePath, $downloadedData);

            if ($bytesWritten > 0) {
                $size = round($bytesWritten / 1024 / 1024, 2);
                echo "   ✓ Descargado exitosamente ($size MB)\n";
            } else {
                echo "   ❌ Error: No se pudo escribir el archivo\n";
            }
        }
    }
}

echo "\n";
echo "Para descargar manualmente, visita:\n";
echo "https://github.com/UB-Mannheim/tesseract/tree/main/tessdata\n";
echo "\nDescarga los archivos .traineddata y colócalos en:\n";
echo "$tessDataPath\n";

?>
</pre>
