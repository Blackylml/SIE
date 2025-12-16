<?php
require_once __DIR__ . '/../config/database.php';

class PDFProcessor {
    private $conn;
    private $uploadDir = __DIR__ . '/../uploads/';
    private $tempDir = __DIR__ . '/../uploads/responsivas_temp/';
    private $processedDir = __DIR__ . '/../uploads/responsivas_procesadas/';

    public function __construct() {
        $this->conn = getDBConnection();
        $this->ensureDirectories();
        $this->addTesseractToPath();
    }

    /**
     * Add Tesseract to PATH automatically
     */
    private function addTesseractToPath() {
        $tesseractPaths = [
            'C:\Program Files\Tesseract-OCR',
            'C:\Program Files (x86)\Tesseract-OCR',
            'C:\Tesseract-OCR',
        ];

        foreach ($tesseractPaths as $path) {
            if (is_dir($path)) {
                $currentPath = getenv('PATH');
                if (strpos($currentPath, $path) === false) {
                    putenv('PATH=' . $path . ';' . $currentPath);
                }
                // Also set TESSDATA_PREFIX for language data files
                putenv('TESSDATA_PREFIX="' . $path . '\tessdata"');
                break;
            }
        }
    }

    private function ensureDirectories() {
        if (!is_dir($this->tempDir)) {
            mkdir($this->tempDir, 0755, true);
        }
        if (!is_dir($this->processedDir)) {
            mkdir($this->processedDir, 0755, true);
        }
    }

    /**
     * Upload PDF file to temporary directory
     */
    public function uploadPDF($file) {
        try {
            if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
                return ['success' => false, 'message' => 'Error en la subida del archivo'];
            }

            if ($file['type'] !== 'application/pdf') {
                return ['success' => false, 'message' => 'Solo se aceptan archivos PDF'];
            }

            if ($file['size'] > 50 * 1024 * 1024) { // 50MB max
                return ['success' => false, 'message' => 'El PDF es muy grande (máximo 50MB)'];
            }

            $fileName = 'pdf_' . time() . '_' . basename($file['name']);
            $filePath = $this->tempDir . $fileName;

            if (move_uploaded_file($file['tmp_name'], $filePath)) {
                return ['success' => true, 'filename' => $fileName, 'path' => $filePath];
            }

            return ['success' => false, 'message' => 'Error al guardar el archivo'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Get number of pages in PDF using GhostScript or ImageMagick
     */
    public function getPageCount($pdfPath) {
        try {
            // Try using identify (ImageMagick)
            @exec('identify ' . escapeshellarg($pdfPath), $output, $returnCode);

            if ($returnCode === 0 && !empty($output)) {
                return count($output);
            }

            // Fallback: try using pdfinfo if available
            @exec('pdfinfo ' . escapeshellarg($pdfPath) . ' | grep Pages', $output, $returnCode);

            if ($returnCode === 0 && !empty($output)) {
                preg_match('/(\d+)/', $output[0], $matches);
                return isset($matches[1]) ? (int)$matches[1] : 0;
            }

            // If no command works, estimate by checking PDF structure
            return $this->estimatePageCount($pdfPath);
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Estimate page count by parsing PDF structure
     */
    private function estimatePageCount($pdfPath) {
        try {
            $content = file_get_contents($pdfPath);
            preg_match_all('/\/Type\s*\/Page[^s]/', $content, $matches);
            return count($matches[0]);
        } catch (Exception $e) {
            return 0;
        }
    }

    /**
     * Convert specific PDF page to image using ImageMagick
     */
    public function convertPageToImage($pdfPath, $pageNumber) {
        try {
            $outputFile = $this->tempDir . 'page_' . $pageNumber . '_' . time() . '.png';

            // Use ImageMagick to convert specific page
            $command = 'convert -density 300 ' .
                      escapeshellarg($pdfPath . '[' . ($pageNumber - 1) . ']') .
                      ' -colorspace Gray ' .
                      escapeshellarg($outputFile);

            @exec($command, $output, $returnCode);

            if ($returnCode === 0 && file_exists($outputFile)) {
                return ['success' => true, 'path' => $outputFile];
            }

            // Fallback: use GhostScript
            return $this->convertPageToImageGhostScript($pdfPath, $pageNumber);
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Alternative: Convert using GhostScript
     */
    private function convertPageToImageGhostScript($pdfPath, $pageNumber) {
        try {
            $outputFile = $this->tempDir . 'page_' . $pageNumber . '_' . time() . '.png';

            // Find GhostScript executable
            $gsPaths = [
                'C:\Program Files\gs\gs10.06.0\bin\gswin64c.exe',
                'C:\Program Files\gs\gs10.06.0\bin\gswin32c.exe',
                'C:\Program Files\gs\bin\gswin64c.exe',
                'C:\Program Files\gs\bin\gswin32c.exe',
                'C:\gs\gs10.06.0\bin\gswin64c.exe',
                'C:\gs\bin\gswin64c.exe',
            ];

            $gsPath = null;
            foreach ($gsPaths as $path) {
                if (file_exists($path)) {
                    $gsPath = $path;
                    break;
                }
            }

            if (!$gsPath) {
                return ['success' => false, 'message' => 'GhostScript no encontrado'];
            }

            $command = '"' . $gsPath . '" -q -dNOPAUSE -dBATCH -dSAFER ' .
                      '-sDEVICE=png16m -r300 ' .
                      '-dFirstPage=' . $pageNumber . ' -dLastPage=' . $pageNumber . ' ' .
                      '-sOutputFile="' . $outputFile . '" ' .
                      '"' . $pdfPath . '"';

            $output = [];
            $returnCode = 0;
            exec($command, $output, $returnCode);

            if ($returnCode === 0 && file_exists($outputFile)) {
                return ['success' => true, 'path' => $outputFile];
            }

            return ['success' => false, 'message' => 'GhostScript error: ' . implode(' ', $output)];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Extract name region from page image
     * Region is the bottom portion where name is written (last 15% of page height)
     */
    public function extractNameRegion($imagePath) {
        try {
            if (!file_exists($imagePath)) {
                return ['success' => false, 'message' => 'Imagen no encontrada'];
            }

            $outputFile = $this->tempDir . 'name_region_' . time() . '.png';

            // Find ImageMagick convert executable
            $convertPath = $this->findImageMagickPath();

            if (!$convertPath) {
                // Fallback: just return the original image
                $this->enhanceImageForOCR($imagePath);
                return ['success' => true, 'path' => $imagePath];
            }

            // Get image dimensions to calculate proper crop region
            $identify = shell_exec('"' . $convertPath . '" "' . $imagePath . '" -format "%wx%h" info:');
            if (empty($identify)) {
                // If identify fails, try a different approach
                $this->enhanceImageForOCR($imagePath);
                return ['success' => true, 'path' => $imagePath];
            }

            $dimensions = trim($identify);
            if (preg_match('/(\d+)x(\d+)/', $dimensions, $matches)) {
                $width = $matches[1];
                $height = $matches[2];

                // Extract bottom 15% of the image (where name usually is)
                $cropHeight = (int)($height * 0.15);
                $offsetY = $height - $cropHeight;

                // Use ImageMagick with geometry notation for proper crop
                $command = '"' . $convertPath . '" "' . $imagePath . '" ' .
                          '-crop ' . $width . 'x' . $cropHeight . '+0+' . $offsetY . ' ' .
                          '+repage ' .
                          '"' . $outputFile . '"';

                $output = [];
                $returnCode = 0;
                exec($command, $output, $returnCode);

                if ($returnCode === 0 && file_exists($outputFile)) {
                    // Enhance contrast for better OCR
                    $this->enhanceImageForOCR($outputFile);
                    return ['success' => true, 'path' => $outputFile];
                }
            }

            // If cropping failed, enhance and return original
            $this->enhanceImageForOCR($imagePath);
            return ['success' => true, 'path' => $imagePath];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Find ImageMagick convert executable
     */
    private function findImageMagickPath() {
        $convertPaths = [
            'C:\Program Files\ImageMagick-7.1.2-Q16-HDRI\convert.exe',
            'C:\Program Files\ImageMagick-7.1.1-Q16-HDRI\convert.exe',
            'C:\Program Files\ImageMagick-7.1.0-Q16-HDRI\convert.exe',
            'C:\Program Files\ImageMagick\convert.exe',
            'C:\Program Files (x86)\ImageMagick\convert.exe',
        ];

        foreach ($convertPaths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Enhance image for better OCR results using ImageMagick
     */
    private function enhanceImageForOCR($imagePath) {
        try {
            // Find ImageMagick convert executable
            $convertPath = $this->findImageMagickPath();

            if (!$convertPath) {
                return; // ImageMagick not found, continue anyway
            }

            $command = '"' . $convertPath . '" "' . $imagePath . '" ' .
                      '-colorspace Gray ' .
                      '-contrast-stretch 0 ' .
                      '-sharpen 0x1 ' .
                      '"' . $imagePath . '"';

            @exec($command);
        } catch (Exception $e) {
            // Continue anyway
        }
    }

    /**
     * Perform OCR using Tesseract
     */
    public function performOCR($imagePath) {
        try {
            if (!file_exists($imagePath)) {
                return ['success' => false, 'text' => '', 'confidence' => 0, 'message' => 'Imagen no encontrada'];
            }

            // Configure Tesseract path
            $tesseractPath = $this->findTesseractPath();

            if (empty($tesseractPath)) {
                return ['success' => false, 'text' => '', 'confidence' => 0, 'message' => 'Tesseract no encontrado en el sistema'];
            }

            $outputFile = $this->tempDir . 'ocr_' . time();

            // Verify image exists and is readable
            if (!is_readable($imagePath)) {
                return ['success' => false, 'text' => '', 'confidence' => 0, 'message' => 'Imagen no es legible'];
            }

            // Execute Tesseract with proper error handling
            // Using -l spa for Spanish language
            // Using --psm 6 for block of text (mejor que psm 7 para nombres)
            // Use full path with quotes to handle spaces in Windows paths
            $tessDataPath = 'C:\Program Files\Tesseract-OCR\tessdata';
            $command = 'set TESSDATA_PREFIX="' . $tessDataPath . '" && "' . $tesseractPath . '" "' . $imagePath . '" "' . $outputFile . '" -l spa --psm 6 --dpi 300 2>&1';

            // Use proc_open for better Windows compatibility
            $descriptorspec = array(
                0 => array("pipe", "r"),
                1 => array("pipe", "w"),
                2 => array("pipe", "w")
            );

            $process = proc_open($command, $descriptorspec, $pipes);
            $output = [];
            $returnCode = 0;

            if (is_resource($process)) {
                fclose($pipes[0]);
                $stdout = stream_get_contents($pipes[1]);
                $stderr = stream_get_contents($pipes[2]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                $returnCode = proc_close($process);

                if (!empty($stderr)) {
                    $output = array_merge($output, explode("\n", $stderr));
                }
                if (!empty($stdout)) {
                    $output = array_merge($output, explode("\n", $stdout));
                }
            } else {
                // Fallback to exec
                exec($command, $output, $returnCode);
            }

            // Read the output text
            $textFile = $outputFile . '.txt';
            if (file_exists($textFile)) {
                $text = trim(file_get_contents($textFile));
                @unlink($textFile);

                if (!empty($text)) {
                    // Estimate confidence based on text length and quality
                    $confidence = $this->estimateConfidence($text);
                    return ['success' => true, 'text' => $text, 'confidence' => $confidence];
                }
            }

            // Si no hay salida, verificar si Tesseract se ejecutó
            if ($returnCode !== 0) {
                return ['success' => false, 'text' => '', 'confidence' => 0, 'message' => 'Tesseract error code: ' . $returnCode . ' - ' . implode(' ', $output)];
            }

            return ['success' => false, 'text' => '', 'confidence' => 0, 'message' => 'Tesseract no extrajo texto'];
        } catch (Exception $e) {
            return ['success' => false, 'text' => '', 'confidence' => 0, 'message' => $e->getMessage()];
        }
    }

    /**
     * Find Tesseract executable path
     */
    private function findTesseractPath() {
        // Try to find Tesseract in common Windows locations
        $commonPaths = [
            'C:\Program Files\Tesseract-OCR\tesseract.exe',
            'C:\Program Files (x86)\Tesseract-OCR\tesseract.exe',
            'C:\Tesseract-OCR\tesseract.exe',
        ];

        foreach ($commonPaths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        // Try system PATH
        $which = shell_exec('where tesseract 2>nul');
        if (!empty($which)) {
            return trim($which);
        }

        return null;
    }

    /**
     * Estimate OCR confidence
     */
    private function estimateConfidence($text) {
        $score = 50; // Base score

        // Check for common characteristics of valid names
        if (preg_match('/^[a-záéíóúñA-ZÁÉÍÓÚÑ\s]+$/', $text)) {
            $score += 20; // Contains only letters and spaces
        }

        $wordCount = count(array_filter(explode(' ', trim($text))));
        if ($wordCount >= 2) {
            $score += 15; // At least 2 words (typical name pattern)
        }

        if (strlen($text) >= 5 && strlen($text) <= 100) {
            $score += 15; // Reasonable length for a name
        }

        return min(100, $score);
    }

    /**
     * Clean and validate extracted name
     * Extracts the actual name from text that may contain other content
     */
    public function cleanAndValidateName($rawText) {
        try {
            // First, try to extract just the name line
            // Look for text between "Nombre y firma del Usuario" and "Depto. IT" or end of text
            $extracted = $this->extractNameFromText($rawText);

            if (empty($extracted)) {
                $extracted = $rawText;
            }

            // Remove extra whitespace
            $cleaned = trim(preg_replace('/\s+/', ' ', $extracted));

            // Remove special characters and numbers, keeping only letters, spaces, and some accents
            // More aggressive cleaning to remove OCR artifacts
            $cleaned = preg_replace('/[^a-záéíóúñA-ZÁÉÍÓÚÑ\s\-\.]/u', '', $cleaned);

            // Remove leading/trailing numbers and special chars
            $cleaned = trim(preg_replace('/^[\d\s\-\.]+|[\d\s\-\.]+$/', '', $cleaned));

            // Check if it's a valid name
            if (empty($cleaned)) {
                return ['valid' => false, 'name' => '', 'message' => 'No se pudo extraer texto válido'];
            }

            // Split and clean each word
            $words = array_filter(array_map('trim', explode(' ', $cleaned)), function($word) {
                return strlen($word) > 1; // Only keep words with 2+ characters
            });

            if (count($words) < 2) {
                return ['valid' => false, 'name' => implode(' ', $words), 'message' => 'Nombre incompleto (menos de 2 palabras)'];
            }

            $cleaned = implode(' ', $words);

            if (strlen($cleaned) > 120) {
                return ['valid' => false, 'name' => substr($cleaned, 0, 100), 'message' => 'Nombre muy largo'];
            }

            return ['valid' => true, 'name' => $cleaned, 'message' => 'Nombre válido'];
        } catch (Exception $e) {
            return ['valid' => false, 'name' => '', 'message' => 'Error al validar: ' . $e->getMessage()];
        }
    }

    /**
     * Extract just the name line from full text
     * Looks for the signature line which typically comes after "ACEPTACIÓN" or before "Depto. IT"
     */
    private function extractNameFromText($text) {
        // Strategy 1: Look for text after "ACEPTACIÓN" and before "Nombre y firma"
        // This captures the signature line which contains the actual name
        if (preg_match('/ACEPTACIÓN[^\r\n]*[\r\n]+([^\r\n]+)[\r\n]+(?:Nombre.*?Usuario|Depto)/i', $text, $matches)) {
            $line = trim($matches[1]);
            // Filter out very short or empty lines
            if (!empty($line) && strlen($line) > 5) {
                return $line;
            }
        }

        // Strategy 2: Find the last significant line before "Nombre y firma del Usuario" or "Depto"
        // Split by Nombre y firma
        if (preg_match('/^(.*?)Nombre\s+y\s+firma\s+del\s+Usuario/is', $text, $matches)) {
            $beforeSignature = $matches[1];
            // Get the last non-empty line
            $lines = array_filter(array_map('trim', explode("\n", $beforeSignature)), 'strlen');
            if (!empty($lines)) {
                $lastLine = end($lines);
                // Check if it looks like a name (has letters and spaces, not too long)
                if (preg_match('/[a-záéíóúñA-ZÁÉÍÓÚÑ]{3,}/u', $lastLine) && strlen($lastLine) < 150) {
                    return $lastLine;
                }
            }
        }

        // Strategy 3: Look for lines with typical name patterns (capital letter followed by lowercase)
        $lines = explode("\n", $text);
        // Reverse to search from bottom up (names appear near end)
        $lines = array_reverse($lines);

        foreach ($lines as $line) {
            $trimmed = trim($line);
            // Skip empty lines and common headers/footers
            if (empty($trimmed) || strlen($trimmed) > 150 || strlen($trimmed) < 5) {
                continue;
            }
            // Skip lines that are clearly not names (all caps, numbers, etc)
            if (preg_match('/^[A-Z\s\d\-\.]+$/', $trimmed)) {
                continue;
            }
            // Check if line has at least 2 words with letters
            if (preg_match('/[A-Z][a-záéíóúñ]+ [A-Z]/iu', $trimmed)) {
                return $trimmed;
            }
        }

        // If nothing found, return empty string
        return '';
    }

    /**
     * Process a single page
     */
    public function processPage($pdfPath, $pageNumber) {
        try {
            // Convert PDF page to image
            $imageResult = $this->convertPageToImage($pdfPath, $pageNumber);
            if (!$imageResult['success']) {
                return [
                    'success' => false,
                    'page' => $pageNumber,
                    'name' => 'Pendiente_Revision_Pag' . $pageNumber,
                    'confidence' => 0,
                    'message' => 'No se pudo convertir página a imagen'
                ];
            }

            $imagePath = $imageResult['path'];

            // Extract name region from page
            $regionResult = $this->extractNameRegion($imagePath);
            if (!$regionResult['success']) {
                @unlink($imagePath);
                return [
                    'success' => false,
                    'page' => $pageNumber,
                    'name' => 'Pendiente_Revision_Pag' . $pageNumber,
                    'confidence' => 0,
                    'message' => 'No se pudo extraer región de nombre'
                ];
            }

            $regionPath = $regionResult['path'];

            // Perform OCR on region
            $ocrResult = $this->performOCR($regionPath);

            // Clean up temp images
            @unlink($imagePath);
            @unlink($regionPath);

            if (!$ocrResult['success']) {
                return [
                    'success' => false,
                    'page' => $pageNumber,
                    'name' => 'Pendiente_Revision_Pag' . $pageNumber,
                    'confidence' => 0,
                    'message' => 'OCR falló: ' . $ocrResult['message']
                ];
            }

            // Validate and clean extracted name
            $validationResult = $this->cleanAndValidateName($ocrResult['text']);

            $finalName = $validationResult['valid'] ?
                        $validationResult['name'] :
                        'Pendiente_Revision_Pag' . $pageNumber . '_' . time();

            return [
                'success' => true,
                'page' => $pageNumber,
                'name' => $finalName,
                'confidence' => $ocrResult['confidence'],
                'rawText' => $ocrResult['text'],
                'validated' => $validationResult['valid'],
                'message' => $validationResult['message']
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'page' => $pageNumber,
                'name' => 'Pendiente_Revision_Pag' . $pageNumber,
                'confidence' => 0,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Process entire PDF
     */
    public function processPDF($pdfPath) {
        try {
            $pageCount = $this->getPageCount($pdfPath);

            if ($pageCount <= 0) {
                return ['success' => false, 'message' => 'No se pudo determinar el número de páginas'];
            }

            $results = [];
            for ($i = 1; $i <= $pageCount; $i++) {
                $results[] = $this->processPage($pdfPath, $i);
            }

            return ['success' => true, 'total_pages' => $pageCount, 'results' => $results];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Save processed results to database
     */
    public function saveProcessingResults($pdfFileName, $results, $userFinalNames) {
        try {
            foreach ($results as $index => $result) {
                if (isset($userFinalNames[$index])) {
                    $finalName = $userFinalNames[$index];
                } else {
                    $finalName = $result['name'];
                }

                $stmt = $this->conn->prepare("
                    INSERT INTO pdf_procesamiento
                    (pdf_original, pagina_numero, nombre_detectado, nombre_final, confianza_ocr, ruta_archivo, estado)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $pdfFileName,
                    $result['page'],
                    $result['rawText'] ?? '',
                    $finalName,
                    $result['confidence'] ?? 0,
                    $finalName . '.pdf',
                    ($result['confidence'] ?? 0) >= 60 ? 'aprobado' : 'pendiente'
                ]);
            }

            return ['success' => true, 'message' => 'Resultados guardados'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Clean up temporary files
     */
    public function cleanupTempFiles($pdfFileName) {
        try {
            $pdfPath = $this->tempDir . $pdfFileName;
            if (file_exists($pdfPath)) {
                @unlink($pdfPath);
            }

            // Clean old temporary files (older than 1 hour)
            $oneHourAgo = time() - 3600;
            $files = glob($this->tempDir . '*');
            foreach ($files as $file) {
                if (filemtime($file) < $oneHourAgo) {
                    @unlink($file);
                }
            }

            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Split PDF into individual page files
     * Returns array of PDF file paths, one for each page
     */
    public function splitPDFPages($pdfPath) {
        try {
            if (!file_exists($pdfPath)) {
                return ['success' => false, 'message' => 'PDF no encontrado', 'pages' => []];
            }

            $pageCount = $this->getPageCount($pdfPath);
            if ($pageCount <= 0) {
                return ['success' => false, 'message' => 'No se pudo determinar el número de páginas', 'pages' => []];
            }

            $pages = [];
            $timestamp = time();

            // Use TCPDF to split PDF if available
            if ($this->useTCPDFToSplit($pdfPath, $pageCount, $pages, $timestamp)) {
                return ['success' => true, 'total_pages' => $pageCount, 'pages' => $pages];
            }

            // Fallback: use GhostScript to split
            return $this->useGhostScriptToSplit($pdfPath, $pageCount, $timestamp);

        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage(), 'pages' => []];
        }
    }

    /**
     * Use FPDI library to split PDF if available
     */
    private function useTCPDFToSplit($pdfPath, $pageCount, &$pages, $timestamp) {
        // Check if FPDI is available
        if (!file_exists(__DIR__ . '/../vendor/autoload.php')) {
            return false;
        }

        try {
            require_once __DIR__ . '/../vendor/autoload.php';

            // Check if FPDI class exists
            if (!class_exists('setasign\Fpdi\Fpdi')) {
                return false;
            }

            // Read original PDF
            $fpdi = new \setasign\Fpdi\Fpdi();
            $pageCount = $fpdi->setSourceFile($pdfPath);

            for ($pageNum = 1; $pageNum <= $pageCount; $pageNum++) {
                $newPdf = new \setasign\Fpdi\Fpdi();
                $newPdf->AddPage();
                $tpl = $newPdf->importPage($pageNum);
                $newPdf->useTemplate($tpl);

                $outputPath = $this->tempDir . 'page_' . $timestamp . '_' . $pageNum . '.pdf';
                $newPdf->Output($outputPath, 'F');

                if (file_exists($outputPath)) {
                    $pages[] = [
                        'page_number' => $pageNum,
                        'file_path' => $outputPath,
                        'file_name' => basename($outputPath),
                        'file_size' => filesize($outputPath)
                    ];
                }
            }

            return count($pages) === $pageCount;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Use GhostScript to split PDF
     */
    private function useGhostScriptToSplit($pdfPath, $pageCount, $timestamp) {
        try {
            $gsPath = $this->findGhostScriptPath();
            if (!$gsPath) {
                return ['success' => false, 'message' => 'GhostScript no encontrado', 'pages' => []];
            }

            $pages = [];
            $outputPattern = $this->tempDir . 'page_' . $timestamp . '_%d.pdf';

            // GhostScript command to split PDF
            $command = '"' . $gsPath . '" ' .
                      '-q -dNOPAUSE -dBATCH -dSAFER ' .
                      '-sDEVICE=pdfwrite ' .
                      '-dFirstPage=1 -dLastPage=' . $pageCount . ' ' .
                      '-sOutputFile="' . str_replace('%d', '%d', $outputPattern) . '" ' .
                      '"' . $pdfPath . '" 2>&1';

            // For Windows, we need to split page by page
            for ($pageNum = 1; $pageNum <= $pageCount; $pageNum++) {
                $outputFile = $this->tempDir . 'page_' . $timestamp . '_' . $pageNum . '.pdf';

                $cmd = '"' . $gsPath . '" ' .
                       '-q -dNOPAUSE -dBATCH -dSAFER ' .
                       '-sDEVICE=pdfwrite ' .
                       '-dFirstPage=' . $pageNum . ' -dLastPage=' . $pageNum . ' ' .
                       '-sOutputFile="' . $outputFile . '" ' .
                       '"' . $pdfPath . '" 2>&1';

                $output = [];
                $returnCode = 0;
                exec($cmd, $output, $returnCode);

                if ($returnCode === 0 && file_exists($outputFile)) {
                    $pages[] = [
                        'page_number' => $pageNum,
                        'file_path' => $outputFile,
                        'file_name' => basename($outputFile),
                        'file_size' => filesize($outputFile)
                    ];
                }
            }

            if (count($pages) === 0) {
                return ['success' => false, 'message' => 'No se pudieron dividir las páginas', 'pages' => []];
            }

            return ['success' => true, 'total_pages' => count($pages), 'pages' => $pages];

        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage(), 'pages' => []];
        }
    }

    /**
     * Find GhostScript executable path
     */
    private function findGhostScriptPath() {
        $commonPaths = [
            'C:\Program Files\gs\gs10.06.0\bin\gswin64c.exe',
            'C:\Program Files\gs\gs10.05.0\bin\gswin64c.exe',
            'C:\Program Files\gs\gs10.04.0\bin\gswin64c.exe',
            'C:\Program Files\gs\bin\gswin64c.exe',
            'C:\Program Files (x86)\gs\gs10.06.0\bin\gswin32c.exe',
            'C:\Program Files (x86)\gs\bin\gswin32c.exe',
        ];

        foreach ($commonPaths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        return null;
    }
}
?>
