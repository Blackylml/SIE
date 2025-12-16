let html5QrCode = null;
let isScanning = false;

// Utility functions
function showAlert(message, type = 'success') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `fixed top-4 right-4 z-50 px-4 py-3 rounded-md shadow-lg transform transition-all duration-300 translate-x-full`;

    if (type === 'success') {
        alertDiv.className += ' bg-green-100 border border-green-400 text-green-700';
    } else if (type === 'error') {
        alertDiv.className += ' bg-red-100 border border-red-400 text-red-700';
    } else {
        alertDiv.className += ' bg-blue-100 border border-blue-400 text-blue-700';
    }

    alertDiv.innerHTML = `
        <div class="flex">
            <div class="flex-1">${message}</div>
            <button onclick="this.parentElement.parentElement.remove()" class="ml-2 font-bold">×</button>
        </div>
    `;

    document.body.appendChild(alertDiv);

    setTimeout(() => {
        alertDiv.classList.remove('translate-x-full');
    }, 100);

    setTimeout(() => {
        alertDiv.classList.add('translate-x-full');
        setTimeout(() => alertDiv.remove(), 300);
    }, 3000);
}

function getTypeIcon(type) {
    const icons = {
        'tablet': '<svg class="w-8 h-8 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a1 1 0 001-1V4a1 1 0 00-1-1H8a1 1 0 00-1 1v16a1 1 0 001 1z"></path></svg>',
        'laptop': '<svg class="w-8 h-8 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>',
        'cpu': '<svg class="w-8 h-8 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"></path></svg>',
        'impresora': '<svg class="w-8 h-8 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"></path></svg>',
        'monitor': '<svg class="w-8 h-8 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>'
    };
    return icons[type] || icons['laptop'];
}

function getStatusBadge(status) {
    const badges = {
        'activo': 'bg-green-100 text-green-800',
        'mantenimiento': 'bg-yellow-100 text-yellow-800',
        'dado_de_baja': 'bg-red-100 text-red-800'
    };
    return badges[status] || 'bg-gray-100 text-gray-800';
}

// QR Scanner functions
async function startScanner() {
    if (isScanning) return;

    // Debug info (show on screen for mobile)
    console.log('=== Scanner Debug Info ===');
    console.log('User Agent:', navigator.userAgent);
    console.log('Protocol:', location.protocol);
    console.log('Hostname:', location.hostname);
    console.log('Html5Qrcode available:', typeof Html5Qrcode !== 'undefined');

    // Show debug info on screen for mobile devices
    if (/Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)) {
        showAlert(`Debug: Navegador=${navigator.userAgent.split(')')[0]}), Protocolo=${location.protocol}, Html5Qrcode=${typeof Html5Qrcode !== 'undefined' ? 'OK' : 'ERROR'}`, 'info');
    }

    // Check if Html5Qrcode is available
    if (typeof Html5Qrcode === 'undefined') {
        showAlert('Error: Librería de scanner QR no cargada.', 'error');
        return;
    }

    // Check for HTTPS requirement on mobile (allow local development)
    if (/Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)) {
        const isLocal = location.hostname === 'localhost' ||
                       location.hostname === '127.0.0.1' ||
                       location.hostname.startsWith('192.168.') ||
                       location.hostname.startsWith('10.') ||
                       location.hostname.startsWith('172.') ||
                       location.hostname.includes('.local');

        if (location.protocol !== 'https:' && !isLocal) {
            showAlert('En dispositivos móviles, el scanner QR requiere HTTPS. Usa entrada manual o accede desde HTTPS.', 'error');
            return;
        }
    }

    // Check for camera availability
    try {
        const devices = await Html5Qrcode.getCameras();
        if (devices && devices.length === 0) {
            showAlert('No se detectó ninguna cámara en el dispositivo. Usa la entrada manual.', 'error');
            return;
        }
    } catch (err) {
        console.warn('Could not enumerate cameras:', err);
    }

    // Try to request camera permissions, but don't fail if this step fails
    let permissionGranted = false;
    try {
        const stream = await navigator.mediaDevices.getUserMedia({ video: true });
        permissionGranted = true;
        // Stop the stream immediately since we just wanted to check permissions
        stream.getTracks().forEach(track => track.stop());

        // Show success on mobile
        if (/Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)) {
            showAlert('Permisos de cámara OK. Iniciando scanner...', 'info');
        }
    } catch (err) {
        console.warn('Permission check failed, will try direct scanner start:', err);

        // Show permission issue on mobile
        if (/Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)) {
            showAlert(`Verificación de permisos falló: ${err.name || err.message}. Intentando directamente...`, 'error');
        }

        // Don't return here - let the scanner try to start anyway
        // Some Android browsers have quirky permission handling
    }

    const config = {
        fps: 10,
        qrbox: { width: 250, height: 250 },
        aspectRatio: 1.0
    };

    // Add scan type if available
    if (typeof Html5QrcodeScanType !== 'undefined') {
        config.supportedScanTypes = [Html5QrcodeScanType.SCAN_TYPE_CAMERA];
    }

    try {
        html5QrCode = new Html5Qrcode("qr-reader");

        // Simplified approach for Android - just use facingMode
        const cameraConfig = { facingMode: "environment" };

        // Show what we're trying on mobile
        if (/Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)) {
            showAlert('Intentando iniciar con cámara trasera...', 'info');
        }

        await html5QrCode.start(
            cameraConfig,
            config,
            (decodedText, decodedResult) => {
                // QR Code detected
                onQrCodeScanned(decodedText);
            },
            (errorMessage) => {
                // QR Code scanning error (can be ignored in most cases)
            }
        );

        isScanning = true;
        document.getElementById('start-scanner').style.display = 'none';
        document.getElementById('stop-scanner').style.display = 'block';
        showAlert('Scanner iniciado. Apunta la cámara al código QR.', 'info');

    } catch (error) {
        console.error('Error starting scanner:', error);

        // Try fallback with any available camera on mobile
        if (/Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)) {
            showAlert('Fallo con cámara trasera. Intentando con cualquier cámara...', 'info');

            try {
                // Try with any available camera
                await html5QrCode.start(
                    { facingMode: "user" }, // Try front camera
                    config,
                    (decodedText, decodedResult) => {
                        onQrCodeScanned(decodedText);
                    },
                    (errorMessage) => {
                        // Ignore scanning errors
                    }
                );

                isScanning = true;
                document.getElementById('start-scanner').style.display = 'none';
                document.getElementById('stop-scanner').style.display = 'block';
                showAlert('Scanner iniciado con cámara frontal. Apunta al código QR.', 'info');
                return; // Exit successfully

            } catch (fallbackError) {
                showAlert(`Fallback también falló: ${fallbackError.name || 'Unknown'} - ${fallbackError.message || 'Sin mensaje'}`, 'error');
            }
        }

        // Show detailed error info on mobile
        if (/Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i.test(navigator.userAgent)) {
            showAlert(`ERROR DETALLADO: Tipo=${error.name || 'Unknown'}, Mensaje=${error.message || 'Sin mensaje'}, Stack=${error.stack ? error.stack.substring(0, 100) : 'No stack'}`, 'error');
        }

        let message = 'Error al iniciar el scanner. ';

        // More specific error handling
        if (error.name === 'TypeError') {
            message = 'Error técnico del scanner. ';
            if (error.message && error.message.includes('Html5Qrcode')) {
                message += 'Problema con la librería QR. Recarga la página.';
            } else if (error.message && error.message.includes('camera')) {
                message += 'Problema accediendo a la cámara. Verifica permisos.';
            } else {
                message += `TypeError: ${error.message || 'Error interno'}. Usa entrada manual.`;
            }
        } else if (error.name === 'NotAllowedError' || (error.message && error.message.toLowerCase().includes('permission'))) {
            message = 'Permisos de cámara denegados. ';
            if (/Android/i.test(navigator.userAgent)) {
                message += 'En Android: Ve a Configuración > Aplicaciones > Navegador > Permisos > Cámara y actívala. Luego recarga la página.';
            } else {
                message += 'Da permisos de cámara y recarga la página.';
            }
        } else if (error.name === 'NotFoundError' || (error.message && error.message.toLowerCase().includes('no camera'))) {
            message = 'No se encontró ninguna cámara en el dispositivo. Usa la entrada manual abajo.';
        } else if (error.name === 'NotReadableError' || (error.message && error.message.toLowerCase().includes('in use'))) {
            message = 'La cámara está siendo usada por otra aplicación. Cierra otras apps que usen la cámara.';
        } else if (error.name === 'OverconstrainedError') {
            message = 'La cámara no cumple con los requisitos. Intenta con otro navegador.';
        } else if (error.name === 'NotSupportedError') {
            message = 'El navegador no soporta acceso a la cámara en este dispositivo.';
        } else {
            message += error.message || 'Error desconocido. Intenta usar la entrada manual.';
        }

        showAlert(message, 'error');
    }
}

function stopScanner() {
    if (!isScanning || !html5QrCode) return;

    html5QrCode.stop().then(() => {
        html5QrCode.clear();
        isScanning = false;
        document.getElementById('start-scanner').style.display = 'block';
        document.getElementById('stop-scanner').style.display = 'none';
        showAlert('Scanner detenido.');
    }).catch(err => {
        console.error('Error stopping scanner:', err);
    });
}

function onQrCodeScanned(qrCode) {
    stopScanner();
    searchEquipmentByQR(qrCode);
}

// Equipment search functions
async function searchEquipmentByQR(qrCode) {
    try {
        const response = await fetch(`api/equipment_scanner.php?qr_code=${encodeURIComponent(qrCode)}`);
        const data = await response.json();

        if (data.success && data.data) {
            displayEquipmentInfo(data.data);
            showQuickMaintenanceForm(data.data.id);
            showAlert('Equipo encontrado correctamente.');
        } else {
            showEquipmentNotFound();
            showAlert('No se encontró ningún equipo con ese código QR.', 'error');
        }
    } catch (error) {
        console.error('Error searching equipment:', error);
        showAlert('Error al buscar el equipo: ' + error.message, 'error');
    }
}

function displayEquipmentInfo(equipment) {
    const infoDiv = document.getElementById('equipment-info');
    const detailsDiv = document.getElementById('equipment-details');

    infoDiv.style.display = 'none';
    detailsDiv.style.display = 'block';

    detailsDiv.innerHTML = `
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center">
                    <div class="mr-4">${getTypeIcon(equipment.tipo_equipo)}</div>
                    <div>
                        <h4 class="text-xl font-semibold text-gray-900">${equipment.marca} ${equipment.modelo}</h4>
                        <p class="text-gray-600">ID: ${equipment.id}</p>
                    </div>
                </div>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium ${getStatusBadge(equipment.estado)}">
                    ${equipment.estado.replace('_', ' ').toUpperCase()}
                </span>
            </div>

            ${equipment.foto ? `
                <div class="text-center">
                    <img src="uploads/equipos/${equipment.foto}" alt="Foto del equipo" class="max-w-full h-48 object-cover rounded-lg mx-auto">
                </div>
            ` : ''}

            <div class="grid grid-cols-1 gap-3 text-sm">
                <div class="flex justify-between">
                    <span class="font-medium text-gray-700">Tipo:</span>
                    <span class="text-gray-900">${equipment.tipo_equipo.charAt(0).toUpperCase() + equipment.tipo_equipo.slice(1)}</span>
                </div>
                ${equipment.ubicacion ? `
                    <div class="flex justify-between">
                        <span class="font-medium text-gray-700">Ubicación:</span>
                        <span class="text-gray-900">${equipment.ubicacion}</span>
                    </div>
                ` : ''}
                ${equipment.persona_responsable ? `
                    <div class="flex justify-between">
                        <span class="font-medium text-gray-700">Responsable:</span>
                        <span class="text-gray-900">${equipment.persona_responsable}</span>
                    </div>
                ` : ''}
                <div class="flex justify-between">
                    <span class="font-medium text-gray-700">Fecha de Registro:</span>
                    <span class="text-gray-900">${new Date(equipment.fecha_registro).toLocaleDateString()}</span>
                </div>
                <div class="flex justify-between">
                    <span class="font-medium text-gray-700">Código QR:</span>
                    <span class="text-gray-900 font-mono text-xs">${equipment.qr_code}</span>
                </div>
            </div>

            <div class="pt-4 border-t border-gray-200">
                <button onclick="showQuickMaintenanceForm('${equipment.id}')"
                        class="w-full bg-primary hover:bg-primary-dark text-white font-bold py-2 px-4 rounded-md transition duration-200 transform hover:scale-105">
                    Registrar Mantenimiento
                </button>
            </div>
        </div>
    `;
}

function showEquipmentNotFound() {
    const infoDiv = document.getElementById('equipment-info');
    const detailsDiv = document.getElementById('equipment-details');

    detailsDiv.style.display = 'none';
    infoDiv.style.display = 'block';

    infoDiv.innerHTML = `
        <div class="text-center">
            <div class="text-red-400 mb-4">
                <svg class="w-16 h-16 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.664-.833-2.464 0L4.35 16.5c-.77.833.192 2.5 1.732 2.5z"></path>
                </svg>
            </div>
            <h3 class="text-lg font-medium text-gray-900 mb-2">Equipo no encontrado</h3>
            <p class="text-gray-500">No se encontró ningún equipo con el código QR escaneado.</p>
            <button onclick="startScanner()" class="mt-4 bg-primary hover:bg-primary-dark text-white px-4 py-2 rounded-md transition duration-200">
                Escanear Nuevamente
            </button>
        </div>
    `;

    hideQuickMaintenanceForm();
}

// Quick maintenance form functions
function showQuickMaintenanceForm(equipmentId) {
    document.getElementById('quick-equipment-id').value = equipmentId;
    document.getElementById('quick-maintenance-section').style.display = 'block';

    // Set today's date as default
    const today = new Date().toISOString().split('T')[0];
    document.querySelector('#quick-maintenance-form input[name="fecha_inicio"]').value = today;

    // Scroll to the form
    document.getElementById('quick-maintenance-section').scrollIntoView({ behavior: 'smooth' });
}

function hideQuickMaintenanceForm() {
    document.getElementById('quick-maintenance-section').style.display = 'none';
    document.getElementById('quick-maintenance-form').reset();
}

// Submit quick maintenance
async function submitQuickMaintenance(formData) {
    try {
        const response = await fetch('api/maintenance.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showAlert('Mantenimiento registrado exitosamente.');
            hideQuickMaintenanceForm();

            // Reset equipment info to scan again
            document.getElementById('equipment-info').innerHTML = `
                <div class="text-center py-8">
                    <div class="text-green-400 mb-4">
                        <svg class="w-16 h-16 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <p class="text-gray-500">Mantenimiento registrado. Puedes escanear otro equipo.</p>
                    <button onclick="startScanner()" class="mt-4 bg-primary hover:bg-primary-dark text-white px-4 py-2 rounded-md transition duration-200">
                        Escanear Nuevo Equipo
                    </button>
                </div>
            `;
            document.getElementById('equipment-details').style.display = 'none';
            document.getElementById('equipment-info').style.display = 'block';
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al registrar mantenimiento: ' + error.message, 'error');
    }
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Scanner buttons
    document.getElementById('start-scanner').addEventListener('click', startScanner);
    document.getElementById('stop-scanner').addEventListener('click', stopScanner);

    // Manual input
    document.getElementById('manual-submit').addEventListener('click', function() {
        const qrCode = document.getElementById('manual-qr-input').value.trim();
        if (qrCode) {
            searchEquipmentByQR(qrCode);
        } else {
            showAlert('Ingresa un código QR válido.', 'error');
        }
    });

    document.getElementById('manual-qr-input').addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            document.getElementById('manual-submit').click();
        }
    });

    // Quick maintenance form
    document.getElementById('quick-maintenance-form').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        submitQuickMaintenance(formData);
    });

    // Clean up scanner when leaving page
    window.addEventListener('beforeunload', function() {
        if (isScanning && html5QrCode) {
            html5QrCode.stop();
        }
    });
});