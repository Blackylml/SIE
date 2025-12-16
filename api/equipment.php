<?php
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../classes/Equipment.php';
    require_once __DIR__ . '/../classes/Auth.php';

    $method = $_SERVER['REQUEST_METHOD'];
    $equipment = new Equipment();

    switch ($method) {
        case 'GET':
            if (isset($_GET['action']) && $_GET['action'] === 'getNextId') {
                $nextId = $equipment->getNextId();
                echo json_encode(['success' => true, 'next_id' => $nextId]);
            } elseif (isset($_GET['action']) && $_GET['action'] === 'getResponsivas') {
                $auth = new Auth();
                if (!$auth->isLoggedIn()) {
                    echo json_encode(['success' => false, 'message' => 'No autorizado']);
                    exit();
                }
                if (!isset($_GET['equipo_id'])) {
                    echo json_encode(['success' => false, 'message' => 'ID de equipo requerido']);
                    exit();
                }
                $responsivas = $equipment->getResponsivas($_GET['equipo_id']);
                echo json_encode(['success' => true, 'data' => $responsivas]);
            } elseif (isset($_GET['id'])) {
                $auth = new Auth();
                if (!$auth->isLoggedIn()) {
                    echo json_encode(['success' => false, 'message' => 'No autorizado']);
                    exit();
                }
                $result = $equipment->getById($_GET['id']);
                if ($result) {
                    echo json_encode(['success' => true, 'data' => $result]);
                } else {
                    echo json_encode(['success' => false, 'message' => 'Equipo no encontrado']);
                }
            } else {
                $auth = new Auth();
                if (!$auth->isLoggedIn()) {
                    echo json_encode(['success' => false, 'message' => 'No autorizado']);
                    exit();
                }
                $filters = [
                    'tipo_equipo' => $_GET['tipo_equipo'] ?? '',
                    'marca' => $_GET['marca'] ?? '',
                    'estado' => $_GET['estado'] ?? '',
                    'persona_responsable' => $_GET['persona_responsable'] ?? '',
                    'search' => $_GET['search'] ?? ''
                ];
                $result = $equipment->getAll($filters);
                echo json_encode(['success' => true, 'data' => $result]);
            }
            break;

    case 'POST':
        $auth = new Auth();
        if (!$auth->isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'No autorizado']);
            exit();
        }

        // Verificar si es subida de responsiva
        if (isset($_GET['action']) && $_GET['action'] === 'uploadResponsiva') {
            if (!isset($_GET['equipo_id'])) {
                echo json_encode(['success' => false, 'message' => 'ID de equipo requerido']);
                exit();
            }

            if (!isset($_FILES['responsiva'])) {
                echo json_encode(['success' => false, 'message' => 'Archivo no proporcionado']);
                exit();
            }

            $user = $auth->getCurrentUser();
            $result = $equipment->uploadResponsiva(
                $_FILES['responsiva'],
                $_GET['equipo_id'],
                $user['id'] ?? null,
                $_POST['descripcion'] ?? null
            );
            echo json_encode($result);
            exit();
        }

        $data = [];
        $photoPath = null;

        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = $equipment->uploadPhoto($_FILES['foto'], $_POST['id']);
            if ($uploadResult['success']) {
                $photoPath = $uploadResult['filename'];
            } else {
                echo json_encode($uploadResult);
                exit();
            }
        }

        $data = [
            'id' => $_POST['id'] ?? '',
            'tipo_equipo' => $_POST['tipo_equipo'] ?? '',
            'marca' => $_POST['marca'] ?? '',
            'modelo' => $_POST['modelo'] ?? '',
            'ubicacion' => $_POST['ubicacion'] ?? '',
            'persona_responsable' => $_POST['persona_responsable'] ?? '',
            'foto' => $photoPath
        ];

        $result = $equipment->create($data);
        echo json_encode($result);
        break;

    case 'PUT':
        $auth = new Auth();
        if (!$auth->isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'No autorizado']);
            exit();
        }
        parse_str(file_get_contents("php://input"), $putData);

        if (isset($_GET['id'])) {
            $result = $equipment->update($_GET['id'], $putData);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'ID requerido']);
        }
        break;

    case 'DELETE':
        $auth = new Auth();
        if (!$auth->isLoggedIn()) {
            echo json_encode(['success' => false, 'message' => 'No autorizado']);
            exit();
        }

        // Eliminar responsiva
        if (isset($_GET['action']) && $_GET['action'] === 'deleteResponsiva') {
            if (!isset($_GET['responsiva_id'])) {
                echo json_encode(['success' => false, 'message' => 'ID de responsiva requerido']);
                exit();
            }
            $result = $equipment->deleteResponsiva($_GET['responsiva_id']);
            echo json_encode($result);
            exit();
        }

        // Eliminar todas las responsivas de un equipo
        if (isset($_GET['action']) && $_GET['action'] === 'deleteAllResponsivas') {
            if (!isset($_GET['equipo_id'])) {
                echo json_encode(['success' => false, 'message' => 'ID de equipo requerido']);
                exit();
            }
            $result = $equipment->deleteAllResponsivas($_GET['equipo_id']);
            echo json_encode($result);
            exit();
        }

        // Eliminar todas las responsivas globalmente
        if (isset($_GET['action']) && $_GET['action'] === 'deleteAllResponsivasGlobal') {
            $result = $equipment->deleteAllResponsivasGlobal();
            echo json_encode($result);
            exit();
        }

        // Eliminar equipo
        if (isset($_GET['id'])) {
            $result = $equipment->delete($_GET['id']);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'ID requerido']);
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