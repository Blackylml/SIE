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
    <title>Scanner QR - Sistema de Inventario</title>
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
                    <?php echo Navigation::generateNav('scanner'); ?>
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
                <a href="index.php" class="text-gray-600 hover:text-primary hover:bg-white block px-3 py-2 rounded-md text-base font-medium transition duration-200">
                    📱 Equipos
                </a>
                <a href="accesorios.php" class="text-gray-600 hover:text-primary hover:bg-white block px-3 py-2 rounded-md text-base font-medium transition duration-200">
                    🔧 Accesorios
                </a>
                <a href="scanner.php" class="bg-primary text-white block px-3 py-2 rounded-md text-base font-medium">
                    📷 Scanner QR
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
    <div class="max-w-4xl mx-auto py-4 px-4 sm:py-6 sm:px-6 lg:px-8">
        <!-- Header -->
        <div class="text-center mb-6">
            <h2 class="text-2xl sm:text-3xl font-bold text-gray-900 mb-2">📷 Scanner QR</h2>
            <p class="text-sm sm:text-base text-gray-600 px-4">Escanea el código QR de un equipo para registrar mantenimiento rápidamente</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 lg:gap-8">
            <!-- Scanner Section -->
            <div class="bg-white rounded-lg shadow-lg p-4 sm:p-6">
                <h3 class="text-lg sm:text-xl font-semibold text-gray-900 mb-4">📱 Cámara Scanner</h3>

                <div class="mb-4">
                    <div id="qr-reader" class="w-full h-48 sm:h-64 bg-gray-100 border-2 border-dashed border-gray-300 rounded-lg flex items-center justify-center">
                        <div class="text-center px-4">
                            <div class="text-gray-400 text-3xl sm:text-4xl mb-2">
                                <svg class="w-12 h-12 sm:w-16 sm:h-16 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                            </div>
                            <p class="text-gray-500 text-sm">Toca "Iniciar Scanner" para comenzar</p>
                        </div>
                    </div>
                </div>

                <!-- Mobile optimized help -->
                <div class="mb-4 p-3 sm:p-4 bg-blue-50 border border-blue-200 rounded-lg">
                    <h4 class="text-sm font-medium text-blue-900 mb-2">📱 Para Android:</h4>
                    <ul class="text-xs sm:text-sm text-blue-800 space-y-1">
                        <li>• Permite acceso a la cámara cuando aparezca</li>
                        <li>• Si falla: Menú > Configuración > Permisos del sitio</li>
                        <li>• Usa entrada manual si persisten problemas</li>
                        <li>• Mantén estable el código QR al escanear</li>
                    </ul>
                </div>

                <div class="flex flex-col sm:flex-row gap-3 sm:gap-4">
                    <button
                        id="start-scanner"
                        class="flex-1 bg-primary hover:bg-primary-dark text-white font-bold py-3 px-4 rounded-md transition duration-200 text-sm sm:text-base"
                    >
                        📷 Iniciar Scanner
                    </button>
                    <button
                        id="stop-scanner"
                        class="flex-1 bg-gray-600 hover:bg-gray-700 text-white font-bold py-3 px-4 rounded-md transition duration-200 text-sm sm:text-base"
                        style="display: none;"
                    >
                        ⏹ Detener Scanner
                    </button>
                </div>

                <!-- Manual Input -->
                <div class="mt-6 pt-6 border-t border-gray-200">
                    <h4 class="text-base sm:text-lg font-medium text-gray-900 mb-3">✏️ Entrada Manual</h4>
                    <div class="flex flex-col sm:flex-row gap-2">
                        <input
                            type="text"
                            id="manual-qr-input"
                            placeholder="Código QR del equipo"
                            class="flex-1 border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary text-sm sm:text-base"
                        >
                        <button
                            id="manual-submit"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md transition duration-200 text-sm sm:text-base whitespace-nowrap"
                        >
                            🔍 Buscar
                        </button>
                    </div>
                </div>
            </div>

            <!-- Equipment Info Section -->
            <div class="bg-white rounded-lg shadow-lg p-4 sm:p-6">
                <h3 class="text-lg sm:text-xl font-semibold text-gray-900 mb-4">📋 Información del Equipo</h3>

                <div id="equipment-info" class="text-center py-6 sm:py-8">
                    <div class="text-gray-400 text-3xl sm:text-4xl mb-4">🔍</div>
                    <p class="text-gray-500 text-sm sm:text-base px-2">Escanea o ingresa un código QR para ver la información del equipo</p>
                </div>

                <div id="equipment-details" style="display: none;">
                    <!-- Equipment details will be loaded here -->
                </div>
            </div>
        </div>

        <!-- Quick Maintenance Registration -->
        <div id="quick-maintenance-section" class="mt-8 bg-white rounded-lg shadow-lg p-6" style="display: none;">
            <h3 class="text-xl font-semibold text-gray-900 mb-4">Registro Rápido de Mantenimiento</h3>

            <form id="quick-maintenance-form" class="space-y-4">
                <input type="hidden" id="quick-equipment-id" name="equipo_id">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Descripción</label>
                    <textarea name="descripcion" required rows="3" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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
                    <textarea name="observaciones" rows="3" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary" placeholder="Descripción del mantenimiento realizado..."></textarea>
                </div>

                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="hideQuickMaintenanceForm()" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 transition duration-200">
                        Cancelar
                    </button>
                    <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary hover:bg-primary-dark transition duration-200">
                        Registrar Mantenimiento
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Include QR Scanner Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
    <script src="js/scanner.js"></script>

    <script>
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
    </script>
</body>
</html>