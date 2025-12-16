<?php
require_once __DIR__ . '/../config/database.php';

class Maintenance {
    private $conn;

    public function __construct() {
        $this->conn = getDBConnection();
    }

    public function create($data) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO mantenimientos (equipo_id, tipo_mantenimiento, descripcion, tecnico_responsable, fecha_inicio, fecha_fin, observaciones, carta_conformidad)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $result = $stmt->execute([
                $data['equipo_id'],
                $data['tipo_mantenimiento'],
                $data['descripcion'],
                $data['tecnico_responsable'],
                $data['fecha_inicio'],
                $data['fecha_fin'] ?? null,
                $data['observaciones'] ?? null,
                $data['carta_conformidad'] ?? null
            ]);

            if ($result) {
                // Update equipment status to maintenance if it's a corrective maintenance
                if ($data['tipo_mantenimiento'] === 'correctivo') {
                    $this->updateEquipmentStatus($data['equipo_id'], 'mantenimiento');
                }

                return ['success' => true, 'message' => 'Mantenimiento registrado exitosamente'];
            }
            return ['success' => false, 'message' => 'Error al registrar mantenimiento'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function getByEquipment($equipmentId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT *, DATE_FORMAT(fecha_inicio, '%d/%m/%Y') as fecha_inicio_formatted,
                       DATE_FORMAT(fecha_fin, '%d/%m/%Y') as fecha_fin_formatted
                FROM mantenimientos
                WHERE equipo_id = ?
                ORDER BY fecha_registro DESC
            ");
            $stmt->execute([$equipmentId]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    public function getById($id) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM mantenimientos WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (Exception $e) {
            return null;
        }
    }

    public function update($id, $data) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE mantenimientos
                SET tipo_mantenimiento = ?, descripcion = ?, tecnico_responsable = ?,
                    fecha_inicio = ?, fecha_fin = ?, estado = ?, observaciones = ?, carta_conformidad = ?
                WHERE id = ?
            ");

            $result = $stmt->execute([
                $data['tipo_mantenimiento'],
                $data['descripcion'],
                $data['tecnico_responsable'],
                $data['fecha_inicio'],
                $data['fecha_fin'] ?? null,
                $data['estado'] ?? 'programado',
                $data['observaciones'] ?? null,
                $data['carta_conformidad'] ?? null,
                $id
            ]);

            if ($result && isset($data['estado']) && $data['estado'] === 'completado') {
                // If maintenance is completed, update equipment status back to active
                $maintenance = $this->getById($id);
                if ($maintenance) {
                    $this->updateEquipmentStatus($maintenance['equipo_id'], 'activo');
                }
            }

            return ['success' => $result, 'message' => $result ? 'Mantenimiento actualizado exitosamente' : 'Error al actualizar mantenimiento'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function delete($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM mantenimientos WHERE id = ?");
            $result = $stmt->execute([$id]);

            return ['success' => $result, 'message' => $result ? 'Mantenimiento eliminado exitosamente' : 'Error al eliminar mantenimiento'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function uploadConformityLetter($file, $maintenanceId) {
        try {
            if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
                $errorMessage = 'Error en la subida del archivo';
                if (isset($file['error'])) {
                    switch($file['error']) {
                        case UPLOAD_ERR_INI_SIZE:
                            $errorMessage = 'El archivo es muy grande (límite del servidor)';
                            break;
                        case UPLOAD_ERR_FORM_SIZE:
                            $errorMessage = 'El archivo excede el tamaño máximo permitido';
                            break;
                        case UPLOAD_ERR_PARTIAL:
                            $errorMessage = 'El archivo se subió parcialmente';
                            break;
                        case UPLOAD_ERR_NO_FILE:
                            $errorMessage = 'No se seleccionó ningún archivo';
                            break;
                        case UPLOAD_ERR_NO_TMP_DIR:
                            $errorMessage = 'Directorio temporal no encontrado';
                            break;
                        case UPLOAD_ERR_CANT_WRITE:
                            $errorMessage = 'Error de permisos al escribir archivo';
                            break;
                    }
                }
                error_log("Upload error for maintenance $maintenanceId: " . $errorMessage);
                return ['success' => false, 'message' => $errorMessage];
            }

            $allowedTypes = ['application/pdf', 'image/jpeg', 'image/png', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
            if (!in_array($file['type'], $allowedTypes)) {
                return ['success' => false, 'message' => 'Tipo de archivo no permitido. Solo PDF, Word o imágenes.'];
            }

            if ($file['size'] > 10 * 1024 * 1024) { // 10MB max
                return ['success' => false, 'message' => 'El archivo es muy grande (máximo 10MB)'];
            }

            $uploadsDir = __DIR__ . '/../uploads/mantenimientos/';
            if (!is_dir($uploadsDir)) {
                mkdir($uploadsDir, 0755, true);
            }

            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $fileName = 'carta_' . $maintenanceId . '_' . time() . '.' . $extension;
            $filePath = $uploadsDir . $fileName;

            if (move_uploaded_file($file['tmp_name'], $filePath)) {
                error_log("File uploaded successfully for maintenance $maintenanceId: $fileName");
                return ['success' => true, 'filename' => $fileName, 'path' => $filePath];
            }

            error_log("Failed to move uploaded file for maintenance $maintenanceId from {$file['tmp_name']} to $filePath");
            return ['success' => false, 'message' => 'Error al guardar el archivo'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    private function updateEquipmentStatus($equipmentId, $status) {
        try {
            $stmt = $this->conn->prepare("UPDATE equipos SET estado = ? WHERE id = ?");
            $stmt->execute([$status, $equipmentId]);
        } catch (Exception $e) {
            // Log error but don't fail the main operation
        }
    }

    public function getUpcomingMaintenance($days = 30) {
        try {
            $stmt = $this->conn->prepare("
                SELECT m.*, e.marca, e.modelo, e.tipo_equipo
                FROM mantenimientos m
                JOIN equipos e ON m.equipo_id = e.id
                WHERE m.estado = 'programado'
                AND m.fecha_inicio <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
                ORDER BY m.fecha_inicio ASC
            ");
            $stmt->execute([$days]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    public function getMaintenanceStats() {
        try {
            $stats = [];

            // Total maintenances
            $stmt = $this->conn->query("SELECT COUNT(*) as total FROM mantenimientos");
            $stats['total'] = $stmt->fetch()['total'];

            // By status
            $stmt = $this->conn->query("
                SELECT estado, COUNT(*) as count
                FROM mantenimientos
                GROUP BY estado
            ");
            $statusStats = $stmt->fetchAll();
            $stats['by_status'] = [];
            foreach ($statusStats as $stat) {
                $stats['by_status'][$stat['estado']] = $stat['count'];
            }

            // By type
            $stmt = $this->conn->query("
                SELECT tipo_mantenimiento, COUNT(*) as count
                FROM mantenimientos
                GROUP BY tipo_mantenimiento
            ");
            $typeStats = $stmt->fetchAll();
            $stats['by_type'] = [];
            foreach ($typeStats as $stat) {
                $stats['by_type'][$stat['tipo_mantenimiento']] = $stat['count'];
            }

            return $stats;
        } catch (Exception $e) {
            return ['total' => 0, 'by_status' => [], 'by_type' => []];
        }
    }
}
?>