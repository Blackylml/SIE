<?php
require_once __DIR__ . '/../config/database.php';

class Accessory {
    private $conn;

    public function __construct() {
        $this->conn = getDBConnection();
    }

    public function create($data) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO accesorios (equipo_id, tipo_accesorio, marca, modelo, descripcion, numero_serie, estado)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $result = $stmt->execute([
                $data['equipo_id'] ?? null,
                $data['tipo_accesorio'],
                $data['marca'] ?? null,
                $data['modelo'] ?? null,
                $data['descripcion'] ?? null,
                $data['numero_serie'] ?? null,
                $data['estado'] ?? 'asignado'
            ]);

            if ($result) {
                return ['success' => true, 'message' => 'Accesorio creado exitosamente'];
            }
            return ['success' => false, 'message' => 'Error al crear accesorio'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function getAll($filters = []) {
        try {
            $sql = "SELECT a.*, e.marca as equipo_marca, e.modelo as equipo_modelo
                    FROM accesorios a
                    LEFT JOIN equipos e ON a.equipo_id = e.id
                    WHERE 1=1";
            $params = [];

            if (!empty($filters['equipo_id'])) {
                $sql .= " AND a.equipo_id = ?";
                $params[] = $filters['equipo_id'];
            }

            if (!empty($filters['tipo_accesorio'])) {
                $sql .= " AND a.tipo_accesorio = ?";
                $params[] = $filters['tipo_accesorio'];
            }

            if (!empty($filters['marca'])) {
                $sql .= " AND a.marca LIKE ?";
                $params[] = '%' . $filters['marca'] . '%';
            }

            if (!empty($filters['estado'])) {
                $sql .= " AND a.estado = ?";
                $params[] = $filters['estado'];
            }

            if (!empty($filters['search'])) {
                $sql .= " AND (a.marca LIKE ? OR a.modelo LIKE ? OR a.descripcion LIKE ? OR a.numero_serie LIKE ?)";
                $searchTerm = '%' . $filters['search'] . '%';
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
                $params[] = $searchTerm;
            }

            // If no equipo_id filter is specified, show all accessories
            // (Don't filter by equipo_id IS NULL by default)

            $sql .= " ORDER BY a.fecha_registro DESC";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);

            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    public function getByEquipment($equipmentId) {
        try {
            $sql = "SELECT * FROM accesorios WHERE equipo_id = ? ORDER BY fecha_registro DESC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([$equipmentId]);
            return $stmt->fetchAll();
        } catch (Exception $e) {
            return [];
        }
    }

    public function getById($id) {
        try {
            $stmt = $this->conn->prepare("SELECT * FROM accesorios WHERE id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (Exception $e) {
            return null;
        }
    }

    public function update($id, $data) {
        try {
            // Get current accessory data first
            $current = $this->getById($id);
            if (!$current) {
                return ['success' => false, 'message' => 'Accesorio no encontrado'];
            }

            $stmt = $this->conn->prepare("
                UPDATE accesorios
                SET equipo_id = ?, tipo_accesorio = ?, marca = ?, modelo = ?, descripcion = ?, numero_serie = ?, estado = ?
                WHERE id = ?
            ");

            $result = $stmt->execute([
                array_key_exists('equipo_id', $data) ? $data['equipo_id'] : $current['equipo_id'],
                $data['tipo_accesorio'] ?? $current['tipo_accesorio'],
                $data['marca'] ?? $current['marca'],
                $data['modelo'] ?? $current['modelo'],
                $data['descripcion'] ?? $current['descripcion'],
                $data['numero_serie'] ?? $current['numero_serie'],
                $data['estado'] ?? $current['estado'],
                $id
            ]);

            return ['success' => $result, 'message' => $result ? 'Accesorio actualizado exitosamente' : 'Error al actualizar accesorio'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function delete($id) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM accesorios WHERE id = ?");
            $result = $stmt->execute([$id]);

            return ['success' => $result, 'message' => $result ? 'Accesorio eliminado exitosamente' : 'Error al eliminar accesorio'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }

    public function getStats() {
        try {
            $stats = [];

            // Total accessories
            $stmt = $this->conn->query("SELECT COUNT(*) as total FROM accesorios");
            $totalStats = $stmt->fetch();
            $stats['total'] = $totalStats['total'];

            // By status
            $stmt = $this->conn->query("
                SELECT estado, COUNT(*) as count
                FROM accesorios
                GROUP BY estado
            ");
            $statusStats = $stmt->fetchAll();
            $stats['by_status'] = [];
            foreach ($statusStats as $stat) {
                $stats['by_status'][$stat['estado']] = $stat['count'];
            }

            // By type
            $stmt = $this->conn->query("
                SELECT tipo_accesorio, COUNT(*) as count
                FROM accesorios
                GROUP BY tipo_accesorio
            ");
            $typeStats = $stmt->fetchAll();
            $stats['by_type'] = [];
            foreach ($typeStats as $stat) {
                $stats['by_type'][$stat['tipo_accesorio']] = $stat['count'];
            }

            return $stats;
        } catch (Exception $e) {
            return [
                'total' => 0,
                'by_status' => [],
                'by_type' => []
            ];
        }
    }

}
?>