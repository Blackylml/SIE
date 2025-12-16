<?php
require_once 'classes/Auth.php';
require_once 'classes/Navigation.php';

$auth = new Auth();
$auth->requireLogin();

$user = $auth->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Inventario - Dashboard</title>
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
                        <h1 class="text-xl sm:text-2xl font-bold text-primary">S.I.E</h1>
                    </div>
                    <!-- Desktop Navigation -->
                    <div class="hidden md:ml-6 md:flex md:space-x-8">
                        <?php echo Navigation::generateNav('index'); ?>
                        <button onclick="openClearAllResponsivasDialog()" class="text-gray-500 hover:text-red-600 border-b-2 border-transparent px-1 pt-1 pb-4 text-sm font-medium transition duration-200 hover:border-red-300">
                            🗑️ Limpiar
                        </button>
                    </div>
                </div>

                <!-- Desktop User Menu -->
                <div class="hidden md:flex items-center space-x-4">
                    <span class="text-gray-700 text-sm">Bienvenido, <?php echo htmlspecialchars($user['nombre']); ?></span>
                    <a href="logout.php" class="bg-primary hover:bg-primary-dark text-white px-4 py-2 rounded-md text-sm font-medium transition duration-200 transform hover:scale-105">
                        Cerrar Sesión
                    </a>
                </div>

                <!-- Mobile menu button -->
                <div class="md:hidden flex items-center">
                    <button
                        id="mobile-menu-button"
                        type="button"
                        class="inline-flex items-center justify-center p-2 rounded-md text-gray-500 hover:text-primary hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary transition duration-200"
                        aria-controls="mobile-menu"
                        aria-expanded="false"
                    >
                        <span class="sr-only">Abrir menú principal</span>
                        <!-- Hamburger icon -->
                        <svg id="hamburger-icon" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <!-- Close icon -->
                        <svg id="close-icon" class="h-6 w-6 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile menu -->
        <div id="mobile-menu" class="md:hidden hidden">
            <div class="px-2 pt-2 pb-3 space-y-1 bg-gray-50 border-t border-gray-200">
                <a href="index.php" class="bg-primary text-white block px-3 py-2 rounded-md text-base font-medium">
                    📱 Equipos
                </a>
                <a href="accesorios.php" class="text-gray-600 hover:text-primary hover:bg-white block px-3 py-2 rounded-md text-base font-medium transition duration-200">
                    🔧 Accesorios
                </a>
                <a href="scanner.php" class="text-gray-600 hover:text-primary hover:bg-white block px-3 py-2 rounded-md text-base font-medium transition duration-200">
                    📷 Scanner QR
                </a>
                <a href="procesar_pdfs.php" class="text-gray-600 hover:text-primary hover:bg-white block px-3 py-2 rounded-md text-base font-medium transition duration-200">
                    📄 Procesar PDFs
                </a>
                <a href="reporte_mantenimientos.php" class="text-gray-600 hover:text-primary hover:bg-white block px-3 py-2 rounded-md text-base font-medium transition duration-200">
                    📊 Reporte
                </a>
                <div class="border-t border-gray-300 pt-3 mt-3">
                    <div class="px-3 py-2">
                        <p class="text-sm text-gray-600">Bienvenido</p>
                        <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($user['nombre']); ?></p>
                    </div>
                    <a href="logout.php" class="text-red-600 hover:text-red-800 hover:bg-red-50 block px-3 py-2 rounded-md text-base font-medium transition duration-200">
                        🚪 Cerrar Sesión
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto py-4 px-4 sm:py-6 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="md:flex md:items-center md:justify-between">
            <div class="flex-1 min-w-0">
                <h2 class="text-xl font-bold leading-7 text-gray-900 sm:text-2xl md:text-3xl sm:truncate">
                    Gestión de Equipos
                </h2>
            </div>
            <div class="mt-4 flex flex-wrap gap-2 md:mt-0 md:ml-4 md:space-x-3 md:gap-0">
                <!-- Toggle View Mode -->
                <div class="flex items-center bg-white border border-gray-300 rounded-md p-1 order-1 md:order-none">
                    <button
                        id="cardViewBtn"
                        onclick="toggleView('card')"
                        class="inline-flex items-center px-2 py-1 rounded text-xs font-medium transition duration-200 text-gray-500 hover:text-gray-700"
                    >
                        <svg class="mr-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                        </svg>
                        <span class="hidden sm:inline">Tarjetas</span>
                    </button>
                    <button
                        id="tableViewBtn"
                        onclick="toggleView('table')"
                        class="inline-flex items-center px-2 py-1 rounded text-xs font-medium transition duration-200 bg-primary text-white"
                    >
                        <svg class="mr-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M3 14h18m-9-4v8m-7 0V8a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"></path>
                        </svg>
                        <span class="hidden sm:inline">Detalles</span>
                    </button>
                </div>

                <button
                    onclick="exportQRCodes()"
                    class="inline-flex items-center px-3 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition duration-200"
                >
                    <svg class="mr-1 sm:mr-2 h-4 w-4 sm:h-5 sm:w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <span class="hidden sm:inline">Exportar QRs</span>
                    <span class="sm:hidden">QRs</span>
                </button>
                <button
                    onclick="openModal('addEquipmentModal')"
                    class="inline-flex items-center px-3 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary hover:bg-primary-dark transition duration-200 transform hover:scale-105"
                >
                    <svg class="mr-1 sm:mr-2 h-4 w-4 sm:h-5 sm:w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    <span class="hidden sm:inline">Agregar Equipo</span>
                    <span class="sm:hidden">Agregar</span>
                </button>
            </div>
        </div>

        <!-- Filters -->
        <div class="mt-6 bg-white rounded-lg shadow p-6">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Tipo de Equipo</label>
                    <select id="filterTipo" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                        <option value="">Todos</option>
                        <option value="tablet">Tablet</option>
                        <option value="laptop">Laptop</option>
                        <option value="cpu">CPU</option>
                        <option value="impresora">Impresora</option>
                        <option value="monitor">Monitor</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Marca</label>
                    <input type="text" id="filterMarca" placeholder="Filtrar por marca" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Estado</label>
                    <select id="filterEstado" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                        <option value="">Todos</option>
                        <option value="activo">Activo</option>
                        <option value="mantenimiento">Mantenimiento</option>
                        <option value="dado_de_baja">Dado de Baja</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Encargado</label>
                    <input type="text" id="filterEncargado" placeholder="Filtrar por encargado" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Buscar</label>
                    <input type="text" id="searchBox" placeholder="Buscar equipo..." class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                </div>
            </div>
        </div>

        <!-- Equipment List -->
        <div class="mt-6">
            <!-- Card View -->
            <div id="equipmentList" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 hidden">
                <!-- Equipment cards will be loaded here -->
            </div>

            <!-- Table View -->
            <div id="equipmentTable" class="">
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Imagen</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID/Tipo</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Marca/Modelo</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ubicación</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Responsable</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="equipmentTableBody" class="bg-white divide-y divide-gray-200">
                            <!-- Table rows will be loaded here -->
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Equipment Modal -->
    <div id="addEquipmentModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50" onclick="closeModalOnOutsideClick(event, 'addEquipmentModal')">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full max-h-screen overflow-y-auto" onclick="event.stopPropagation()">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Agregar Nuevo Equipo</h3>
                    <form id="addEquipmentForm" enctype="multipart/form-data">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    ID del Equipo
                                    <span class="text-xs text-gray-500 font-normal">(Generado automáticamente)</span>
                                </label>
                                <input type="text" name="id" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary" placeholder="Cargando...">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Tipo de Equipo</label>
                                <select name="tipo_equipo" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                    <option value="">Seleccionar...</option>
                                    <option value="tablet">Tablet</option>
                                    <option value="laptop">Laptop</option>
                                    <option value="cpu">CPU</option>
                                    <option value="impresora">Impresora</option>
                                    <option value="monitor">Monitor</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Marca</label>
                                <input type="text" name="marca" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Modelo</label>
                                <input type="text" name="modelo" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Ubicación</label>
                                <input type="text" name="ubicacion" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Persona Responsable</label>
                                <input type="text" name="persona_responsable" placeholder="Nombre del encargado/usuario" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Foto (Opcional)</label>
                                <input type="file" name="foto" accept="image/*" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                            </div>
                        </div>
                        <div class="mt-6 flex justify-end space-x-3">
                            <button type="button" onclick="closeModal('addEquipmentModal')" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 transition duration-200">
                                Cancelar
                            </button>
                            <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary hover:bg-primary-dark transition duration-200">
                                Guardar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Maintenance Modal -->
    <div id="maintenanceModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50" onclick="closeModalOnOutsideClick(event, 'maintenanceModal')">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-screen overflow-y-auto" onclick="event.stopPropagation()">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900">Mantenimientos</h3>
                        <button onclick="closeModal('maintenanceModal')" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <div class="mb-4">
                        <button
                            onclick="openAddMaintenanceModal()"
                            class="bg-primary hover:bg-primary-dark text-white px-4 py-2 rounded-md text-sm font-medium transition duration-200"
                        >
                            Nuevo Mantenimiento
                        </button>
                    </div>

                    <div id="maintenanceList" class="space-y-4">
                        <!-- Maintenance items will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Maintenance Modal -->
    <div id="addMaintenanceModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 hidden z-50" onclick="closeModalOnOutsideClick(event, 'addMaintenanceModal')">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full max-h-screen overflow-y-auto" onclick="event.stopPropagation()">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Registrar Mantenimiento</h3>
                    <form id="addMaintenanceForm" enctype="multipart/form-data">
                        <input type="hidden" id="maintenanceEquipmentId" name="equipo_id">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Tipo de Mantenimiento</label>
                                <select name="tipo_mantenimiento" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                    <option value="">Seleccionar...</option>
                                    <option value="preventivo">Preventivo</option>
                                    <option value="correctivo">Correctivo</option>
                                    <option value="predictivo">Predictivo</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Técnico Responsable</label>
                                <input type="text" name="tecnico_responsable" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Descripción</label>
                                <textarea name="descripcion" required rows="3" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                            </div>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Fecha Inicio</label>
                                    <input type="date" name="fecha_inicio" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Fecha Fin</label>
                                    <input type="date" name="fecha_fin" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Observaciones</label>
                                <textarea name="observaciones" rows="3" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary" placeholder="Descripción detallada del mantenimiento a realizar..."></textarea>
                            </div>
                        </div>
                        <div class="mt-6 flex justify-end space-x-3">
                            <button type="button" onclick="closeModal('addMaintenanceModal')" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 transition duration-200">
                                Cancelar
                            </button>
                            <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary hover:bg-primary-dark transition duration-200">
                                Registrar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Image Modal -->
    <div id="imageModal" class="fixed inset-0 bg-black bg-opacity-75 hidden z-50" onclick="closeImageModal()">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="relative max-w-4xl max-h-full">
                <button
                    onclick="closeImageModal()"
                    class="absolute top-4 right-4 text-white bg-black bg-opacity-50 rounded-full p-2 hover:bg-opacity-75 transition duration-200 z-10"
                >
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
                <img
                    id="modalImage"
                    src=""
                    alt="Imagen del equipo"
                    class="max-w-full max-h-screen object-contain rounded-lg shadow-2xl"
                    onclick="event.stopPropagation()"
                >
                <div class="absolute bottom-4 left-4 right-4 text-center">
                    <div id="imageInfo" class="bg-black bg-opacity-75 text-white px-4 py-2 rounded-lg inline-block">
                        <!-- Equipment info will be shown here -->
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="js/equipment.js"></script>
    <script src="js/maintenance.js"></script>
    <script src="js/responsivas.js"></script>

    <script>
        // Current view mode - default to table view
        let currentView = 'table';

        // Toggle between card and table view
        function toggleView(viewType) {
            currentView = viewType;

            const cardView = document.getElementById('equipmentList');
            const tableView = document.getElementById('equipmentTable');
            const cardBtn = document.getElementById('cardViewBtn');
            const tableBtn = document.getElementById('tableViewBtn');

            if (viewType === 'card') {
                cardView.classList.remove('hidden');
                tableView.classList.add('hidden');
                cardBtn.className = 'inline-flex items-center px-3 py-1 rounded text-xs font-medium transition duration-200 bg-primary text-white';
                tableBtn.className = 'inline-flex items-center px-3 py-1 rounded text-xs font-medium transition duration-200 text-gray-500 hover:text-gray-700';

                // Reload data in card format
                if (typeof loadEquipment === 'function') {
                    loadEquipment();
                }
            } else {
                cardView.classList.add('hidden');
                tableView.classList.remove('hidden');
                cardBtn.className = 'inline-flex items-center px-3 py-1 rounded text-xs font-medium transition duration-200 text-gray-500 hover:text-gray-700';
                tableBtn.className = 'inline-flex items-center px-3 py-1 rounded text-xs font-medium transition duration-200 bg-primary text-white';

                // Reload data in table format
                if (typeof loadEquipment === 'function') {
                    loadEquipment();
                }
            }
        }

        // Show image in modal
        function showImageModal(imageSrc, equipmentInfo) {
            const modal = document.getElementById('imageModal');
            const modalImage = document.getElementById('modalImage');
            const imageInfo = document.getElementById('imageInfo');

            if (imageSrc && imageSrc !== 'uploads/') {
                modalImage.src = imageSrc;
                imageInfo.innerHTML = `
                    <strong>${equipmentInfo.id}</strong> - ${equipmentInfo.tipo_equipo}<br>
                    ${equipmentInfo.marca} ${equipmentInfo.modelo}
                `;
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
        }

        // Close image modal
        function closeImageModal() {
            const modal = document.getElementById('imageModal');
            modal.classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        // Close modal on outside click
        function closeModalOnOutsideClick(event, modalId) {
            if (event.target === event.currentTarget) {
                closeModal(modalId);
                if (modalId === 'imageModal') {
                    closeImageModal();
                }
            }
        }

        // Close modals with ESC key
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                // Close image modal first if open
                const imageModal = document.getElementById('imageModal');
                if (imageModal && !imageModal.classList.contains('hidden')) {
                    closeImageModal();
                    return;
                }

                // Close other modals
                const modals = [
                    'addEquipmentModal',
                    'maintenanceModal',
                    'addMaintenanceModal',
                    'editEquipmentModal',
                    'accessoriesModal',
                    'addAccessoryModal',
                    'editAccessoryModal',
                    'completeMaintenanceModal'
                ];

                modals.forEach(modalId => {
                    const modal = document.getElementById(modalId);
                    if (modal && !modal.classList.contains('hidden')) {
                        closeModal(modalId);
                        // For dynamic modals, remove them
                        if (['editEquipmentModal', 'accessoriesModal', 'addAccessoryModal', 'editAccessoryModal', 'completeMaintenanceModal'].includes(modalId)) {
                            modal.remove();
                        }
                    }
                });
            }
        });

        // Mobile menu toggle
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuButton = document.getElementById('mobile-menu-button');
            const mobileMenu = document.getElementById('mobile-menu');
            const hamburgerIcon = document.getElementById('hamburger-icon');
            const closeIcon = document.getElementById('close-icon');

            if (mobileMenuButton && mobileMenu) {
                mobileMenuButton.addEventListener('click', function() {
                    const isHidden = mobileMenu.classList.contains('hidden');

                    if (isHidden) {
                        // Show menu
                        mobileMenu.classList.remove('hidden');
                        hamburgerIcon.classList.add('hidden');
                        closeIcon.classList.remove('hidden');
                        mobileMenuButton.setAttribute('aria-expanded', 'true');
                    } else {
                        // Hide menu
                        mobileMenu.classList.add('hidden');
                        hamburgerIcon.classList.remove('hidden');
                        closeIcon.classList.add('hidden');
                        mobileMenuButton.setAttribute('aria-expanded', 'false');
                    }
                });

                // Close mobile menu when clicking outside
                document.addEventListener('click', function(event) {
                    if (!mobileMenuButton.contains(event.target) && !mobileMenu.contains(event.target)) {
                        mobileMenu.classList.add('hidden');
                        hamburgerIcon.classList.remove('hidden');
                        closeIcon.classList.add('hidden');
                        mobileMenuButton.setAttribute('aria-expanded', 'false');
                    }
                });
            }
        });

        // Fallback function in case equipment.js doesn't load properly
        if (typeof window.exportQRCodes === 'undefined') {
            window.exportQRCodes = function() {
                alert('Cargando función de exportación...');
                setTimeout(function() {
                    window.open('qr_export_options.php', '_blank');
                }, 100);
            };
        }

        // Global delete all responsivas function
        function openClearAllResponsivasDialog() {
            if (!confirm('⚠️ ¿ELIMINAR TODAS las responsivas de TODOS los equipos? Esta acción no se puede deshacer.')) {
                return;
            }

            if (!confirm('Esto eliminará TODOS los archivos permanentemente. ¿Estás realmente seguro?')) {
                return;
            }

            // Show loading state
            const btn = event.target;
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '⏳ Eliminando...';

            fetch('api/equipment.php?action=deleteAllResponsivasGlobal', {
                method: 'DELETE'
            })
            .then(response => response.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = originalText;

                if (data.success) {
                    showAlert(`Se eliminaron ${data.deleted_count} responsiva(s) en total`, 'success');
                    // Reload page to refresh equipment list
                    setTimeout(() => {
                        location.reload();
                    }, 1000);
                } else {
                    showAlert(data.message || 'Error al eliminar responsivas', 'error');
                }
            })
            .catch(error => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                console.error('Error:', error);
                showAlert('Error al eliminar responsivas', 'error');
            });
        }
    </script>
</body>
</html>