<?php
require_once __DIR__ . '/../config/database.php';

class Equipment {
    private $conn;

    public function __construct() {
        $this->conn = getDBConnection();
    }

    public function generateQR($id) {
        return "QR_" . $id . "_" . time();
    }

    public function getNextId() {
        try {
            $stmt = $this->conn->prepare("SELECT MAX(CAST(id AS UNSIGNED)) as max_id FROM equipos WHERE id REGEXP '^[0-9]+$'");
            $stmt->execute();
            $result = $stmt->fetch();

            $nextId = $result && $result['max_id'] ? $result['max_id'] + 1 : 1;
            return (string)$nextId;
        } catch (Exception $e) {
            return '1';
        }
    }

    public function create($data) {
        try {
            // Si no se proporciona un ID o está vacío, generar uno automáticamente
            $equipmentId = !empty($data['id']) ? $data['id'] : $this->getNextId();

            $qr_code = $this->generateQR($equipmentId);

            $stmt = $this->conn->prepare("
                INSERT INTO equipos (id, tipo_equipo, marca, modelo, qr_code, foto, ubicacion, persona_responsable)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $result = $stmt->execute([
                $equipmentId,
                $data['tipo_equipo'],
                $data['marca'],
                $data['modelo'],
                $qr_code,
                $data['foto'] ?? null,
                $data['ubicacion'] ?? null,
                $data['persona_responsable'] ?? null
            ]);

            if ($result) {
                return ['success' => true, 'id' => $equipmentId, 'qr_code' => $qr_code, 'message' => 'Equipo creado exitosamente'];
            }
            return ['success' => false, 'message' => 'Error al crear equipo'];
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                return ['success' => false, 'message' => 'El ID del equipo ya existe'];
            }
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function getAll($filters = []) {
        try {
            $sql = "SELECT * FROM equipos WHERE 1=1";
            $params = [];

            if (!empty($filters['tipo_equipo'])) {
                $sql .= " AND tipo_equipo = ?";
                $params[] = $filters['tipo_equipo'];
            }

            if (!empty($filters['marca'])) {
                $sql .= " AND marca LIKE ?";
                $params[] = '%' . $filters['marca'] . '%';
            }

            if (!empty($filters['estado'])) {
                $sql .= " AND estado = ?";
                $params[] = $filters['estado'];
            }

            if (!empty($filters['persona_responsable'])) {
                $sql .= " AND persona_responsable LIKE ?";
                $params[] = '%' . $filters['persona_responsable'] . '%';
            }

            if (!empty($filters['search'])) {
                $sql .= " AND (id LIKE ? OR marca LIKE ? OR modelo LIKE ?)";
                $searchTerm = '%' . $filters['search'] . '%';
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }

            $sql .= " ORDER BY fecha_registro DESC";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    public function getById($id) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM equipos WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (Exception $e) {
            return null;
        }
    }

    public function getByQR($qr_code) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM equipos WHERE qr_code = ?");
            $stmt->execute([$qr_code]);
            return $stmt->fetch();
        } catch (Exception $e) {
            return null;
        }
    }

    public function update($id, $data) {
        try {
            $stmt = $this->conn->prepare("
                UPDATE equipos
                SET tipo_equipo = ?, marca = ?, modelo = ?, foto = ?, ubicacion = ?, persona_responsable = ?, estado = ?
                WHERE id = ?
            ");

            $result = $stmt->execute([
                $data['tipo_equipo'],
                $data['marca'],
                $data['modelo'],
                $data['foto'] ?? null,
                $data['ubicacion'] ?? null,
                $data['persona_responsable'] ?? null,
                $data['estado'] ?? 'activo',
                $id
            ]);

            return ['success' => $result, 'message' => $result ? 'Equipo actualizado exitosamente' : 'Error al actualizar equipo'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function delete($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM equipos WHERE id = ?");
            $result = $stmt->execute([$id]);

            return ['success' => $result, 'message' => $result ? 'Equipo eliminado exitosamente' : 'Error al eliminar equipo'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function uploadPhoto($file, $equipmentId) {
        try {
            if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
                return ['success' => false, 'message' => 'Error en la subida del archivo'];
            }

            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
            if (!in_array($file['type'], $allowedTypes)) {
                return ['success' => false, 'message' => 'Tipo de archivo no permitido'];
            }

            if ($file['size'] > 5 * 1024 * 1024) { // 5MB max
                return ['success' => false, 'message' => 'El archivo es muy grande (máximo 5MB)'];
            }

            $uploadsDir = __DIR__ . '/../uploads/equipos/';
            if (!is_dir($uploadsDir)) {
                mkdir($uploadsDir, 0755, true);
            }

            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $fileName = $equipmentId . '_' . time() . '.' . $extension;
            $filePath = $uploadsDir . $fileName;

            if (move_uploaded_file($file['tmp_name'], $filePath)) {
                return ['success' => true, 'filename' => $fileName, 'path' => $filePath];
            }

            return ['success' => false, 'message' => 'Error al guardar el archivo'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function uploadResponsiva($file, $equipmentId, $userId = null, $descripcion = null) {
        try {
            if (!isset($file['tmp_name']) || $file['error'] !== UPLOAD_ERR_OK) {
                return ['success' => false, 'message' => 'Error en la subida del archivo'];
            }

            $allowedTypes = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'text/plain'];
            if (!in_array($file['type'], $allowedTypes)) {
                return ['success' => false, 'message' => 'Tipo de archivo no permitido. Solo PDF, Word, Excel y TXT.'];
            }

            if ($file['size'] > 10 * 1024 * 1024) { // 10MB max
                return ['success' => false, 'message' => 'El archivo es muy grande (máximo 10MB)'];
            }

            $uploadsDir = __DIR__ . '/../uploads/responsivas/';
            if (!is_dir($uploadsDir)) {
                mkdir($uploadsDir, 0755, true);
            }

            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $fileName = $equipmentId . '_' . time() . '.' . $extension;
            $filePath = $uploadsDir . $fileName;

            if (move_uploaded_file($file['tmp_name'], $filePath)) {
                // Guardar registro en BD
                $stmt = $this->conn->prepare("
                    INSERT INTO responsivas (equipo_id, archivo_nombre, archivo_ruta, tipo_archivo, tamaño_bytes, usuario_id, descripcion)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");

                $result = $stmt->execute([
                    $equipmentId,
                    $file['name'],
                    $fileName,
                    $file['type'],
                    $file['size'],
                    $userId,
                    $descripcion
                ]);

                if ($result) {
                    return ['success' => true, 'filename' => $fileName, 'path' => $filePath, 'message' => 'Responsiva subida exitosamente'];
                }

                return ['success' => false, 'message' => 'Error al registrar el archivo en BD'];
            }

            return ['success' => false, 'message' => 'Error al guardar el archivo'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Save a responsiva from an existing file path (for PDF splitting)
     */
    public function saveResponsivaFromFile($filePath, $equipmentId, $userId = null, $descripcion = null, $originalFileName = null) {
        try {
            if (!file_exists($filePath)) {
                return ['success' => false, 'message' => 'Archivo origen no encontrado'];
            }

            $uploadsDir = __DIR__ . '/../uploads/responsivas/';
            if (!is_dir($uploadsDir)) {
                mkdir($uploadsDir, 0755, true);
            }

            // Get file extension and original name
            $extension = pathinfo($filePath, PATHINFO_EXTENSION);
            $originalName = $originalFileName ?? basename($filePath);
            $fileName = $equipmentId . '_' . time() . '_' . uniqid() . '.' . $extension;
            $destPath = $uploadsDir . $fileName;

            // Copy the file
            if (copy($filePath, $destPath)) {
                // Get file size
                $fileSize = filesize($destPath);
                $fileType = mime_content_type($destPath) ?: 'application/octet-stream';

                // Save to database
                $stmt = $this->conn->prepare("
                    INSERT INTO responsivas (equipo_id, archivo_nombre, archivo_ruta, tipo_archivo, tamaño_bytes, usuario_id, descripcion)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");

                $result = $stmt->execute([
                    $equipmentId,
                    $originalName,
                    $fileName,
                    $fileType,
                    $fileSize,
                    $userId,
                    $descripcion
                ]);

                if ($result) {
                    return ['success' => true, 'filename' => $fileName, 'path' => $destPath, 'message' => 'Responsiva guardada exitosamente'];
                }

                return ['success' => false, 'message' => 'Error al registrar en BD'];
            }

            return ['success' => false, 'message' => 'Error al copiar archivo'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function getResponsivas($equipmentId) {
        try {
            $stmt = $this->conn->prepare("
                SELECT r.id, r.archivo_nombre, r.archivo_ruta, r.tipo_archivo, r.tamaño_bytes, r.fecha_subida, r.descripcion, u.nombre as usuario_nombre
                FROM responsivas r
                LEFT JOIN usuarios u ON r.usuario_id = u.id
                WHERE r.equipo_id = ?
                ORDER BY r.fecha_subida DESC
            ");
            $stmt->execute([$equipmentId]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    public function deleteResponsiva($responsiva_id) {
        try {
            // Obtener la ruta del archivo
            $stmt = $this->conn->prepare("SELECT archivo_ruta FROM responsivas WHERE id = ?");
            $stmt->execute([$responsiva_id]);
            $responsiva = $stmt->fetch();

            if ($responsiva) {
                $filePath = __DIR__ . '/../uploads/responsivas/' . $responsiva['archivo_ruta'];
                if (file_exists($filePath)) {
                    unlink($filePath);
                }

                // Eliminar de BD
                $stmt = $this->conn->prepare("DELETE FROM responsivas WHERE id = ?");
                $result = $stmt->execute([$responsiva_id]);
                return ['success' => $result, 'message' => $result ? 'Responsiva eliminada' : 'Error al eliminar'];
            }

            return ['success' => false, 'message' => 'Responsiva no encontrada'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Delete all responsivas for an equipment
     */
    public function deleteAllResponsivas($equipmentId) {
        try {
            // Get all responsivas for this equipment
            $stmt = $this->conn->prepare("SELECT id, archivo_ruta FROM responsivas WHERE equipo_id = ?");
            $stmt->execute([$equipmentId]);
            $responsivas = $stmt->fetchAll();

            $deletedCount = 0;
            $uploadsDir = __DIR__ . '/../uploads/responsivas/';

            foreach ($responsivas as $responsiva) {
                // Delete file
                $filePath = $uploadsDir . $responsiva['archivo_ruta'];
                if (file_exists($filePath)) {
                    @unlink($filePath);
                }

                // Delete from database
                $stmt = $this->conn->prepare("DELETE FROM responsivas WHERE id = ?");
                if ($stmt->execute([$responsiva['id']])) {
                    $deletedCount++;
                }
            }

            return [
                'success' => true,
                'message' => "$deletedCount responsiva(s) eliminada(s)",
                'deleted_count' => $deletedCount
            ];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    /**
     * Delete all responsivas globally across all equipment
     */
    public function deleteAllResponsivasGlobal() {
        try {
            // Get all responsivas
            $stmt = $this->conn->prepare("SELECT id, archivo_ruta FROM responsivas");
            $stmt->execute();
            $responsivas = $stmt->fetchAll();

            $deletedCount = 0;
            $uploadsDir = __DIR__ . '/../uploads/responsivas/';

            foreach ($responsivas as $responsiva) {
                // Delete file
                $filePath = $uploadsDir . $responsiva['archivo_ruta'];
                if (file_exists($filePath)) {
                    @unlink($filePath);
                }

                // Delete from database
                $stmt = $this->conn->prepare("DELETE FROM responsivas WHERE id = ?");
                if ($stmt->execute([$responsiva['id']])) {
                    $deletedCount++;
                }
            }

            return [
                'success' => true,
                'message' => "$deletedCount responsiva(s) eliminada(s) en total",
                'deleted_count' => $deletedCount
            ];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }
}
?>