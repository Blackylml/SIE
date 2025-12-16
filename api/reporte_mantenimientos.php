<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

try {
    $conn = getDBConnection();
    $action = $_GET['action'] ?? '';

    switch ($action) {
        case 'consultar':
            consultarReporte($conn);
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Acción no válida']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión: ' . $e->getMessage()]);
}

function consultarReporte($conn) {
    $fechaInicio = $_GET['fecha_inicio'] ?? '';
    $fechaFin = $_GET['fecha_fin'] ?? '';

    if (empty($fechaInicio) || empty($fechaFin)) {
        echo json_encode(['success' => false, 'message' => 'Debe proporcionar fecha de inicio y fin']);
        return;
    }

    try {
        // Obtener equipos CON mantenimiento en el período
        $sqlCon = "
            SELECT
                e.id,
                e.tipo_equipo,
                e.marca,
                e.modelo,
                e.ubicacion,
                e.persona_responsable,
                e.estado,
                COUNT(m.id) as total_mantenimientos,
                MAX(m.fecha_inicio) as ultimo_mantenimiento,
                GROUP_CONCAT(
                    CONCAT(
                        m.tipo_mantenimiento,
                        ' - ',
                        DATE_FORMAT(m.fecha_inicio, '%d/%m/%Y'),
                        ' (', m.estado, ')'
                    )
                    ORDER BY m.fecha_inicio DESC
                    SEPARATOR ' | '
                ) as detalles_mantenimientos
            FROM equipos e
            INNER JOIN mantenimientos m ON e.id = m.equipo_id
            WHERE m.fecha_inicio BETWEEN ? AND ?
            GROUP BY e.id
            ORDER BY e.id
        ";

        $stmtCon = $conn->prepare($sqlCon);
        $stmtCon->execute([$fechaInicio, $fechaFin]);
        $equiposConMantenimiento = $stmtCon->fetchAll();

        // Obtener equipos SIN mantenimiento en el período
        $sqlSin = "
            SELECT
                e.id,
                e.tipo_equipo,
                e.marca,
                e.modelo,
                e.ubicacion,
                e.persona_responsable,
                e.estado,
                (
                    SELECT MAX(m2.fecha_inicio)
                    FROM mantenimientos m2
                    WHERE m2.equipo_id = e.id
                ) as ultimo_mantenimiento_general
            FROM equipos e
            WHERE e.id NOT IN (
                SELECT DISTINCT equipo_id
                FROM mantenimientos
                WHERE fecha_inicio BETWEEN ? AND ?
            )
            AND e.estado != 'dado_de_baja'
            ORDER BY e.id
        ";

        $stmtSin = $conn->prepare($sqlSin);
        $stmtSin->execute([$fechaInicio, $fechaFin]);
        $equiposSinMantenimiento = $stmtSin->fetchAll();

        // Estadísticas
        $stats = [
            'con_mantenimiento' => count($equiposConMantenimiento),
            'sin_mantenimiento' => count($equiposSinMantenimiento),
            'total' => count($equiposConMantenimiento) + count($equiposSinMantenimiento)
        ];

        echo json_encode([
            'success' => true,
            'data' => [
                'con_mantenimiento' => $equiposConMantenimiento,
                'sin_mantenimiento' => $equiposSinMantenimiento,
                'stats' => $stats,
                'periodo' => [
                    'inicio' => $fechaInicio,
                    'fin' => $fechaFin
                ]
            ]
        ]);

    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Error al consultar el reporte: ' . $e->getMessage()
        ]);
    }
}
