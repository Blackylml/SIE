<?php
require_once 'classes/Auth.php';
require_once 'classes/Equipment.php';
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
    <title>Procesar PDFs - Sistema de Inventario</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- PDF.js for rendering PDFs -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script>pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';</script>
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
                    <?php echo Navigation::generateNav('procesar_pdfs'); ?>
                </div>

                <div class="hidden md:flex items-center space-x-4">
                    <span class="text-gray-700 text-sm">Bienvenido, <?php echo htmlspecialchars($user['nombre']); ?></span>
                    <a href="logout.php" class="bg-primary hover:bg-primary-dark text-white px-4 py-2 rounded-md text-sm font-medium transition duration-200 transform hover:scale-105">Cerrar Sesión</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="max-w-7xl mx-auto py-4 px-4 sm:py-6 sm:px-6 lg:px-8">
        <div class="mb-6">
            <h2 class="text-2xl md:text-3xl font-bold text-gray-900 mb-2">Dividir y Asignar PDFs</h2>
            <p class="text-gray-600">Carga un PDF, el sistema lo divide en páginas, revisa cada una y asigna a usuarios</p>
        </div>

        <!-- Step 1: Upload -->
        <div id="step1" class="bg-white rounded-lg shadow p-6 mb-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Paso 1: Subir PDF</h3>

            <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center cursor-pointer hover:border-primary transition duration-200" id="dropZone">
                <svg class="mx-auto h-12 w-12 text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                </svg>
                <p class="text-gray-700 font-medium mb-2">Arrastra un PDF aquí o haz clic para seleccionar</p>
                <p class="text-sm text-gray-500">Máximo 50MB</p>
                <input type="file" id="pdfInput" accept=".pdf" class="hidden">
            </div>

            <div id="fileInfo" class="mt-4 hidden">
                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                    <p class="text-sm text-gray-700">
                        <strong>Archivo:</strong> <span id="fileName"></span>
                    </p>
                    <div class="mt-2 bg-gray-200 rounded-full h-2">
                        <div id="uploadProgress" class="bg-primary h-2 rounded-full" style="width: 0%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Step 2: Review and Assign Pages -->
        <div id="step2" class="hidden">
            <!-- Page Navigation -->
            <div class="bg-white rounded-lg shadow p-4 mb-6">
                <div class="flex items-center justify-between">
                    <button onclick="previousPage()" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-md text-sm font-medium transition duration-200">← Anterior</button>
                    <span class="text-sm font-medium text-gray-600">Página <span id="currentPage">1</span> de <span id="totalPages">1</span></span>
                    <button onclick="nextPage()" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-md text-sm font-medium transition duration-200">Siguiente →</button>
                </div>
            </div>

            <!-- PDF Preview -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
                <!-- PDF Viewer -->
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-lg shadow p-4">
                        <div id="pdfViewer" class="bg-gray-100 rounded flex items-center justify-center min-h-96">
                            <div class="text-center text-gray-500">
                                <div class="animate-spin rounded-full h-12 w-12 border-4 border-gray-300 border-t-primary mx-auto mb-4"></div>
                                <p>Cargando PDF...</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Assignment Panel -->
                <div class="bg-white rounded-lg shadow p-6">
                    <h4 class="font-semibold text-gray-900 mb-4">Asignar esta página</h4>

                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Buscar usuario/equipo</label>
                        <input type="text" id="searchEquipment" placeholder="Busca..." class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                    </div>

                    <div id="equipmentList" class="space-y-2 max-h-96 overflow-y-auto mb-4 border rounded-lg p-2">
                        <!-- Equipment will be populated here -->
                    </div>

                    <div class="bg-gray-50 rounded p-3 mb-4">
                        <p class="text-sm text-gray-600"><strong>Seleccionado:</strong></p>
                        <p id="selectedEquipmentText" class="text-sm font-medium text-gray-900">Ninguno</p>
                    </div>

                    <div class="flex gap-2">
                        <button onclick="unassignCurrentPage()" class="flex-1 px-3 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-md text-sm font-medium transition duration-200">Limpiar</button>
                        <button onclick="assignCurrentPage()" id="assignBtn" disabled class="flex-1 px-3 py-2 bg-primary hover:bg-primary-dark text-white rounded-md text-sm font-medium transition duration-200 disabled:opacity-50 disabled:cursor-not-allowed">Asignar</button>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="bg-white rounded-lg shadow p-4 flex justify-between">
                <button onclick="resetForm()" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 transition duration-200">Cancelar</button>
                <button onclick="finishProcessing()" class="px-4 py-2 bg-primary hover:bg-primary-dark text-white rounded-md text-sm font-medium transition duration-200">Finalizar Asignación</button>
            </div>
        </div>
    </div>

    <script src="js/pdf_divider.js"></script>
</body>
</html>
