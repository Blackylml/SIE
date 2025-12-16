// Responsivas Management Functions

// Load responsivas for an equipment
function loadResponsivas(equipmentId) {
    fetch(`api/equipment.php?action=getResponsivas&equipo_id=${equipmentId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayResponsivas(data.data, equipmentId);
            } else {
                showAlert('Error al cargar responsivas', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('Error al cargar responsivas', 'error');
        });
}

// Display responsivas list
function displayResponsivas(responsivas, equipmentId) {
    const container = document.getElementById('responsivas-list');

    if (!container) return;

    container.innerHTML = '';

    if (responsivas.length === 0) {
        container.innerHTML = '<p class="text-gray-500 text-sm">Sin responsivas cargadas</p>';
        return;
    }

    const list = document.createElement('div');
    list.className = 'space-y-2';

    responsivas.forEach(responsiva => {
        const item = document.createElement('div');
        item.className = 'flex items-center justify-between p-3 bg-gray-50 rounded-md border border-gray-200';

        const fileName = responsiva.archivo_nombre;
        const fileSize = (responsiva.tamaño_bytes / 1024).toFixed(2);
        const uploadDate = new Date(responsiva.fecha_subida).toLocaleDateString('es-ES');

        item.innerHTML = `
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-900 truncate">${fileName}</p>
                <p class="text-xs text-gray-500">${fileSize} KB - ${uploadDate}</p>
                ${responsiva.descripcion ? `<p class="text-xs text-gray-600 mt-1">${responsiva.descripcion}</p>` : ''}
            </div>
            <div class="flex gap-2 ml-4">
                <a href="view_pdf.php?type=responsiva&file=${responsiva.archivo_ruta}"
                   target="_blank"
                   class="text-primary hover:text-primary-dark text-sm font-medium"
                   title="Ver en línea">
                    👁️
                </a>
                <a href="uploads/responsivas/${responsiva.archivo_ruta}"
                   download class="text-primary hover:text-primary-dark text-sm font-medium"
                   title="Descargar">
                    📥
                </a>
                <button onclick="deleteResponsiva(${responsiva.id}, '${equipmentId}')"
                        class="text-red-600 hover:text-red-800 text-sm font-medium"
                        title="Eliminar">
                    🗑️
                </button>
            </div>
        `;

        list.appendChild(item);
    });

    container.appendChild(list);
}

// Open responsivas modal
function openResponsivasModal(equipmentId, equipmentInfo) {
    // Create modal
    const modalId = 'responsivas-modal';
    let modal = document.getElementById(modalId);

    if (modal) {
        modal.remove();
    }

    modal = document.createElement('div');
    modal.id = modalId;
    modal.className = 'fixed inset-0 bg-gray-600 bg-opacity-50 z-50';
    modal.onclick = (e) => closeModalOnOutsideClick(e, modalId);

    modal.innerHTML = `
        <div class="flex items-center justify-center min-h-screen p-4" onclick="event.stopPropagation()">
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-screen overflow-y-auto" onclick="event.stopPropagation()">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">Responsivas</h3>
                            <p class="text-sm text-gray-500">Equipo ${equipmentInfo.id} - ${equipmentInfo.tipo_equipo}</p>
                        </div>
                        <button onclick="document.getElementById('${modalId}').remove()" class="text-gray-400 hover:text-gray-600">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>

                    <!-- Upload form -->
                    <div class="mb-6 pb-6 border-b border-gray-200">
                        <h4 class="text-sm font-medium text-gray-900 mb-3">Subir Nueva Responsiva</h4>
                        <form id="upload-responsiva-form" enctype="multipart/form-data" class="space-y-3">
                            <input type="hidden" name="equipo_id" value="${equipmentId}">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Archivo</label>
                                <input type="file" name="responsiva"
                                       accept=".pdf,.doc,.docx,.xls,.xlsx,.txt"
                                       required
                                       class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary">
                                <p class="text-xs text-gray-500 mt-1">PDF, Word, Excel o TXT (máximo 10MB)</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Descripción (Opcional)</label>
                                <input type="text" name="descripcion"
                                       placeholder="ej: Facturas de compra, Garantía, etc..."
                                       class="w-full border border-gray-300 rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary">
                            </div>
                            <button type="submit" class="w-full bg-primary hover:bg-primary-dark text-white px-3 py-2 rounded-md text-sm font-medium transition duration-200">
                                Subir Archivo
                            </button>
                        </form>
                    </div>

                    <!-- Responsivas list -->
                    <div>
                        <div class="flex justify-between items-center mb-3">
                            <h4 class="text-sm font-medium text-gray-900">Responsivas Cargadas</h4>
                            <button onclick="deleteAllResponsivas('${equipmentId}')"
                                    class="text-xs bg-red-100 hover:bg-red-200 text-red-700 px-3 py-1 rounded transition duration-200"
                                    title="Eliminar todas las responsivas">
                                🗑️ Eliminar Todas
                            </button>
                        </div>
                        <div id="responsivas-list">
                            <p class="text-gray-500 text-sm">Cargando...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;

    document.body.appendChild(modal);

    // Load responsivas
    loadResponsivas(equipmentId);

    // Handle form submission
    document.getElementById('upload-responsiva-form').addEventListener('submit', (e) => {
        e.preventDefault();
        uploadResponsiva(equipmentId);
    });
}

// Upload responsiva
function uploadResponsiva(equipmentId) {
    const form = document.getElementById('upload-responsiva-form');
    const formData = new FormData(form);

    const fileInput = form.querySelector('input[name="responsiva"]');
    if (!fileInput.files.length) {
        showAlert('Selecciona un archivo', 'error');
        return;
    }

    // Validate file size
    if (fileInput.files[0].size > 10 * 1024 * 1024) {
        showAlert('El archivo es muy grande (máximo 10MB)', 'error');
        return;
    }

    fetch(`api/equipment.php?action=uploadResponsiva&equipo_id=${equipmentId}`, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Responsiva subida exitosamente', 'success');
            form.reset();
            loadResponsivas(equipmentId);
        } else {
            showAlert(data.message || 'Error al subir responsiva', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Error al subir responsiva', 'error');
    });
}

// Delete responsiva
function deleteResponsiva(responsiva_id, equipmentId) {
    if (!confirm('¿Estás seguro de que deseas eliminar esta responsiva?')) {
        return;
    }

    fetch(`api/equipment.php?action=deleteResponsiva&responsiva_id=${responsiva_id}`, {
        method: 'DELETE'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('Responsiva eliminada', 'success');
            loadResponsivas(equipmentId);
        } else {
            showAlert(data.message || 'Error al eliminar responsiva', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showAlert('Error al eliminar responsiva', 'error');
    });
}

// Delete all responsivas for equipment
function deleteAllResponsivas(equipmentId) {
    if (!confirm('⚠️ ¿Eliminar TODAS las responsivas de este equipo? Esta acción no se puede deshacer.')) {
        return;
    }

    if (!confirm('Esto eliminará TODOS los archivos. ¿Estás realmente seguro?')) {
        return;
    }

    // Show loading state
    const btn = event.target;
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '⏳ Eliminando...';

    fetch(`api/equipment.php?action=deleteAllResponsivas&equipo_id=${equipmentId}`, {
        method: 'DELETE'
    })
    .then(response => response.json())
    .then(data => {
        btn.disabled = false;
        btn.innerHTML = originalText;

        if (data.success) {
            showAlert('Todas las responsivas han sido eliminadas', 'success');
            loadResponsivas(equipmentId);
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
