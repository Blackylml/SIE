<?php
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../classes/PDFProcessor.php';
    require_once __DIR__ . '/../classes/Auth.php';

    $auth = new Auth();
    if (!$auth->isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        exit();
    }

    $method = $_SERVER['REQUEST_METHOD'];
    $processor = new PDFProcessor();

    switch ($method) {
        case 'POST':
            if (isset($_GET['action']) && $_GET['action'] === 'uploadPDF') {
                // Upload PDF file
                if (!isset($_FILES['pdf'])) {
                    echo json_encode(['success' => false, 'message' => 'Archivo PDF requerido']);
                    exit();
                }

                $result = $processor->uploadPDF($_FILES['pdf']);
                echo json_encode($result);

            } elseif (isset($_GET['action']) && $_GET['action'] === 'processPDF') {
                // Process uploaded PDF
                if (!isset($_POST['filename'])) {
                    echo json_encode(['success' => false, 'message' => 'Nombre de archivo requerido']);
                    exit();
                }

                $uploadDir = __DIR__ . '/../uploads/responsivas_temp/';
                $pdfPath = $uploadDir . $_POST['filename'];

                if (!file_exists($pdfPath)) {
                    echo json_encode(['success' => false, 'message' => 'Archivo PDF no encontrado']);
                    exit();
                }

                $result = $processor->processPDF($pdfPath);
                echo json_encode($result);

            } elseif (isset($_GET['action']) && $_GET['action'] === 'saveResults') {
                // Save processing results
                if (!isset($_POST['filename']) || !isset($_POST['results'])) {
                    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
                    exit();
                }

                $results = json_decode($_POST['results'], true);
                $userFinalNames = isset($_POST['finalNames']) ? json_decode($_POST['finalNames'], true) : [];

                $result = $processor->saveProcessingResults(
                    $_POST['filename'],
                    $results,
                    $userFinalNames
                );

                // Cleanup temp files
                $processor->cleanupTempFiles($_POST['filename']);

                echo json_encode($result);

            } elseif (isset($_GET['action']) && $_GET['action'] === 'dividePDF') {
                // Divide PDF into pages
                if (!isset($_POST['filename'])) {
                    echo json_encode(['success' => false, 'message' => 'Nombre de archivo requerido']);
                    exit();
                }

                $uploadDir = __DIR__ . '/../uploads/responsivas_temp/';
                $pdfPath = $uploadDir . $_POST['filename'];

                if (!file_exists($pdfPath)) {
                    echo json_encode(['success' => false, 'message' => 'Archivo PDF no encontrado']);
                    exit();
                }

                $result = $processor->splitPDFPages($pdfPath);
                echo json_encode($result);

            } elseif (isset($_GET['action']) && $_GET['action'] === 'assignPages') {
                // Assign divided pages to equipment responsivas
                require_once __DIR__ . '/../classes/Equipment.php';

                $input = json_decode(file_get_contents('php://input'), true);

                if (!isset($input['assignments']) || empty($input['assignments'])) {
                    echo json_encode(['success' => false, 'message' => 'Asignaciones vacías']);
                    exit();
                }

                $equipment = new Equipment();
                $successCount = 0;

                foreach ($input['assignments'] as $assignment) {
                    $filePath = $assignment['file_path'];
                    $fileName = $assignment['file_name'];
                    $equipmentId = $assignment['equipment_id'];

                    if (!file_exists($filePath)) {
                        continue;
                    }

                    // Save responsiva from file
                    $uploadResult = $equipment->saveResponsivaFromFile(
                        $filePath,
                        $equipmentId,
                        $auth->getCurrentUser()['id'] ?? null,
                        'Responsiva dividida - Página ' . $assignment['page_number'],
                        $fileName
                    );

                    if ($uploadResult['success']) {
                        $successCount++;
                    }
                }

                // Cleanup temp files
                if (isset($input['pdf_filename'])) {
                    $processor->cleanupTempFiles($input['pdf_filename']);
                }

                echo json_encode([
                    'success' => true,
                    'message' => "$successCount página(s) asignada(s) correctamente"
                ]);

            } else {
                echo json_encode(['success' => false, 'message' => 'Acción no especificada']);
            }
            break;

        case 'GET':
            if (isset($_GET['action']) && $_GET['action'] === 'status') {
                // Check if PDF file exists
                if (!isset($_GET['filename'])) {
                    echo json_encode(['success' => false, 'message' => 'Filename requerido']);
                    exit();
                }

                $uploadDir = __DIR__ . '/../uploads/responsivas_temp/';
                $pdfPath = $uploadDir . $_GET['filename'];

                $exists = file_exists($pdfPath);
                echo json_encode(['success' => true, 'exists' => $exists]);

            } else {
                echo json_encode(['success' => false, 'message' => 'Acción no especificada']);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
