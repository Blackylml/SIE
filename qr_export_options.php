<?php
require_once 'classes/Auth.php';
require_once 'classes/Equipment.php';

$auth = new Auth();
$auth->requireLogin();

$user = $auth->getCurrentUser();
$equipment = new Equipment();

// Get filter parameters
$filters = [
    'tipo_equipo' => $_GET['tipo_equipo'] ?? '',
    'marca' => $_GET['marca'] ?? '',
    'estado' => $_GET['estado'] ?? '',
    'search' => $_GET['search'] ?? ''
];

$equipmentList = $equipment->getAll($filters);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exportar Códigos QR - Sistema de Inventario</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#dc2626',
                        'primary-dark': '#b91c1c',
                        'primary-light': '#fef2f2',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-50 min-h-screen">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg border-b-4 border-primary">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <h1 class="text-2xl font-bold text-primary">S.I.E</h1>
                    </div>
                    <div class="hidden md:ml-6 md:flex md:space-x-8">
                        <a href="index.php" class="text-gray-500 hover:text-primary border-b-2 border-transparent px-1 pt-1 pb-4 text-sm font-medium transition duration-200">
                            ← Volver a Equipos
                        </a>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <span class="text-gray-700">Bienvenido, <?php echo htmlspecialchars($user['nombre']); ?></span>
                    <a href="logout.php" class="bg-primary hover:bg-primary-dark text-white px-4 py-2 rounded-md text-sm font-medium transition duration-200">
                        Cerrar Sesión
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="md:flex md:items-center md:justify-between mb-6">
            <div class="flex-1 min-w-0">
                <h2 class="text-2xl font-bold leading-7 text-gray-900 sm:text-3xl sm:truncate">
                    Exportar Códigos QR
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Genera e imprime códigos QR para tus equipos
                </p>
            </div>
        </div>

        <!-- Filters and Options -->
        <div class="bg-white rounded-lg shadow mb-6 p-6">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Filtros de Exportación</h3>

            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tipo de Equipo</label>
                    <select name="tipo_equipo" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                        <option value="">Todos</option>
                        <option value="tablet" <?php echo $filters['tipo_equipo'] === 'tablet' ? 'selected' : ''; ?>>Tablet</option>
                        <option value="laptop" <?php echo $filters['tipo_equipo'] === 'laptop' ? 'selected' : ''; ?>>Laptop</option>
                        <option value="cpu" <?php echo $filters['tipo_equipo'] === 'cpu' ? 'selected' : ''; ?>>CPU</option>
                        <option value="impresora" <?php echo $filters['tipo_equipo'] === 'impresora' ? 'selected' : ''; ?>>Impresora</option>
                        <option value="monitor" <?php echo $filters['tipo_equipo'] === 'monitor' ? 'selected' : ''; ?>>Monitor</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Marca</label>
                    <input type="text" name="marca" value="<?php echo htmlspecialchars($filters['marca']); ?>" placeholder="Filtrar por marca" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Estado</label>
                    <select name="estado" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                        <option value="">Todos</option>
                        <option value="activo" <?php echo $filters['estado'] === 'activo' ? 'selected' : ''; ?>>Activo</option>
                        <option value="mantenimiento" <?php echo $filters['estado'] === 'mantenimiento' ? 'selected' : ''; ?>>Mantenimiento</option>
                        <option value="dado_de_baja" <?php echo $filters['estado'] === 'dado_de_baja' ? 'selected' : ''; ?>>Dado de Baja</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full bg-gray-600 hover:bg-gray-700 text-white px-4 py-2 rounded-md transition duration-200">
                        Aplicar Filtros
                    </button>
                </div>
            </form>
        </div>

        <!-- Equipment Count and Export Options -->
        <div class="bg-white rounded-lg shadow mb-6 p-6">
            <div class="flex justify-between items-center">
                <div>
                    <h3 class="text-lg font-medium text-gray-900">Equipos Seleccionados</h3>
                    <p class="text-sm text-gray-500">
                        <?php echo count($equipmentList); ?> equipos serán incluidos en la exportación
                    </p>
                </div>
                <div class="flex space-x-3">
                    <button onclick="exportToPrint()" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary hover:bg-primary-dark transition duration-200">
                        <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path>
                        </svg>
                        Imprimir QRs
                    </button>
                </div>
            </div>
        </div>

        <!-- Equipment Preview -->
        <?php if (!empty($equipmentList)): ?>
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="text-lg font-medium text-gray-900 mb-4">Vista Previa</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
                <?php foreach (array_slice($equipmentList, 0, 12) as $item): ?>
                <div class="border rounded-lg p-3 text-center bg-gray-50">
                    <div class="text-sm font-medium text-primary mb-2">
                        <?php echo htmlspecialchars($item['id']); ?>
                    </div>
                    <div class="mb-2">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=80x80&data=<?php echo urlencode($item['qr_code']); ?>"
                             alt="QR Code" class="mx-auto border border-gray-300 rounded">
                    </div>
                    <div class="text-xs text-gray-600">
                        <?php echo htmlspecialchars($item['marca'] . ' ' . $item['modelo']); ?>
                    </div>
                </div>
                <?php endforeach; ?>

                <?php if (count($equipmentList) > 12): ?>
                <div class="border rounded-lg p-3 text-center bg-gray-100 flex items-center justify-center">
                    <div class="text-gray-500">
                        <div class="text-2xl mb-1">+</div>
                        <div class="text-sm"><?php echo count($equipmentList) - 12; ?> más</div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php else: ?>
        <div class="bg-white rounded-lg shadow p-6 text-center">
            <div class="text-gray-400 mb-4">
                <svg class="w-16 h-16 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
            </div>
            <h3 class="text-lg font-medium text-gray-900 mb-2">No hay equipos para exportar</h3>
            <p class="text-gray-500">Modifica los filtros o agrega equipos al sistema.</p>
        </div>
        <?php endif; ?>
    </div>

    <script>
        function exportToPrint() {
            const params = new URLSearchParams(window.location.search);
            const exportUrl = 'export_qr_codes.php?' + params.toString();
            window.open(exportUrl, '_blank');
        }
    </script>
</body>
</html>