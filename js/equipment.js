let currentEquipment = null;

// Utility functions
function openModal(modalId) {
    document.getElementById(modalId).classList.remove('hidden');

    // If opening the add equipment modal, auto-populate the ID field
    if (modalId === 'addEquipmentModal') {
        autoFillNextId();
    }
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.add('hidden');
    if (modalId === 'addEquipmentModal') {
        document.getElementById('addEquipmentForm').reset();
        // Reset ID field properties
        const idField = document.querySelector('#addEquipmentForm input[name="id"]');
        if (idField) {
            idField.readOnly = false;
            idField.style.backgroundColor = '';
            idField.title = '';
            idField.placeholder = 'Cargando...';
        }
    }
}

// Global function for closing modals on outside click (needed for dynamic modals)
window.closeModalOnOutsideClick = function(event, modalId) {
    if (event.target === event.currentTarget) {
        // Dynamic modals that should be removed completely
        const dynamicModals = [
            'editEquipmentModal',
            'accessoriesModal',
            'addAccessoryModal',
            'editAccessoryModal',
            'completeMaintenanceModal'
        ];

        if (dynamicModals.includes(modalId)) {
            // For dynamic modals, remove them completely
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.remove();
            }
        } else {
            // For static modals, just hide them
            closeModal(modalId);
        }
    }
};

function showAlert(message, type = 'success') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `fixed top-4 right-4 z-50 px-4 py-3 rounded-md shadow-lg transform transition-all duration-300 translate-x-full`;

    if (type === 'success') {
        alertDiv.className += ' bg-green-100 border border-green-400 text-green-700';
    } else {
        alertDiv.className += ' bg-red-100 border border-red-400 text-red-700';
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

function generateQRCode(text, size = 150) {
    return `https://api.qrserver.com/v1/create-qr-code/?size=${size}x${size}&data=${encodeURIComponent(text)}`;
}

function getStatusBadge(status) {
    const badges = {
        'activo': 'bg-green-100 text-green-800',
        'mantenimiento': 'bg-yellow-100 text-yellow-800',
        'dado_de_baja': 'bg-red-100 text-red-800'
    };
    return badges[status] || 'bg-gray-100 text-gray-800';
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

// Auto-fill next available ID
async function autoFillNextId() {
    try {
        const response = await fetch('api/equipment.php?action=getNextId');
        const data = await response.json();

        if (data.success) {
            const idField = document.querySelector('#addEquipmentForm input[name="id"]');
            if (idField) {
                idField.value = data.next_id;
                idField.readOnly = true;
                idField.style.backgroundColor = '#f3f4f6';
                idField.title = 'ID generado automáticamente';
            }
        }
    } catch (error) {
        console.error('Error al obtener siguiente ID:', error);
    }
}

// Load equipment list
async function loadEquipment() {
    try {
        const filters = {
            tipo_equipo: document.getElementById('filterTipo').value,
            marca: document.getElementById('filterMarca').value,
            estado: document.getElementById('filterEstado').value,
            persona_responsable: document.getElementById('filterEncargado').value,
            search: document.getElementById('searchBox').value
        };

        const queryParams = new URLSearchParams();
        Object.entries(filters).forEach(([key, value]) => {
            if (value) queryParams.append(key, value);
        });

        const response = await fetch(`api/equipment.php?${queryParams}`);
        const data = await response.json();

        if (data.success) {
            displayEquipment(data.data);
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al cargar equipos: ' + error.message, 'error');
    }
}

function displayEquipment(equipment) {
    // Check current view mode
    if (typeof currentView !== 'undefined' && currentView === 'table') {
        displayEquipmentTable(equipment);
        return;
    }

    const container = document.getElementById('equipmentList');

    if (equipment.length === 0) {
        container.innerHTML = `
            <div class="col-span-full text-center py-12">
                <div class="text-gray-400 mb-4">
                    <svg class="w-16 h-16 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No hay equipos</h3>
                <p class="text-gray-500">Comienza agregando tu primer equipo al inventario.</p>
            </div>
        `;
        return;
    }

    container.innerHTML = equipment.map(item => `
        <div class="bg-white rounded-lg shadow-md hover:shadow-lg transition-all duration-200 transform hover:-translate-y-1">
            <div class="p-6">
                <div class="flex items-start justify-between mb-4">
                    <div class="flex items-center">
                        <div class="mr-3">${getTypeIcon(item.tipo_equipo)}</div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">${item.marca} ${item.modelo}</h3>
                            <p class="text-sm text-gray-500">ID: ${item.id}</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${getStatusBadge(item.estado)}">
                        ${item.estado.replace('_', ' ').toUpperCase()}
                    </span>
                </div>

                ${item.foto ? `
                    <div class="mb-4">
                        <img
                            src="uploads/equipos/${item.foto}"
                            alt="Foto del equipo"
                            class="w-full h-32 object-cover rounded-md cursor-pointer hover:opacity-90 transition-opacity"
                            onclick="showImageModal('uploads/equipos/${item.foto}', {id: '${item.id}', tipo_equipo: '${item.tipo_equipo}', marca: '${item.marca}', modelo: '${item.modelo}'})"
                        >
                    </div>
                ` : ''}

                <div class="mb-4">
                    <p class="text-sm text-gray-600"><strong>Tipo:</strong> ${item.tipo_equipo.charAt(0).toUpperCase() + item.tipo_equipo.slice(1)}</p>
                    ${item.ubicacion ? `<p class="text-sm text-gray-600"><strong>Ubicación:</strong> ${item.ubicacion}</p>` : ''}
                    ${item.persona_responsable ? `<p class="text-sm text-gray-600"><strong>Responsable:</strong> ${item.persona_responsable}</p>` : ''}
                    <p class="text-sm text-gray-600"><strong>Registro:</strong> ${new Date(item.fecha_registro).toLocaleDateString()}</p>
                </div>

                <div class="flex justify-center mb-4">
                    <img src="${generateQRCode(item.qr_code, 100)}" alt="QR Code" class="border rounded">
                </div>

                <div class="flex flex-col gap-2">
                    <div class="flex space-x-1">
                        <button
                            onclick="openMaintenanceModal('${item.id}')"
                            class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-2 py-2 rounded-md text-xs font-medium transition duration-200 transform hover:scale-105"
                        >
                            Mantenimientos
                        </button>
                        <button
                            onclick="openAccessoriesModal('${item.id}')"
                            class="flex-1 bg-green-600 hover:bg-green-700 text-white px-2 py-2 rounded-md text-xs font-medium transition duration-200 transform hover:scale-105"
                        >
                            Accesorios
                        </button>
                    </div>
                    <div class="flex space-x-1">
                        <button
                            onclick="openResponsivasModal('${item.id}', {id: '${item.id}', tipo_equipo: '${item.tipo_equipo}'})"
                            class="flex-1 bg-purple-600 hover:bg-purple-700 text-white px-2 py-2 rounded-md text-xs font-medium transition duration-200 transform hover:scale-105"
                        >
                            Responsivas
                        </button>
                        <button
                            onclick="editEquipment('${item.id}')"
                            class="flex-1 bg-yellow-600 hover:bg-yellow-700 text-white px-2 py-2 rounded-md text-xs font-medium transition duration-200 transform hover:scale-105"
                        >
                            Editar
                        </button>
                        <button
                            onclick="deleteEquipment('${item.id}')"
                            class="flex-1 bg-red-600 hover:bg-red-700 text-white px-2 py-2 rounded-md text-xs font-medium transition duration-200 transform hover:scale-105"
                        >
                            Eliminar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    `).join('');
}

// Add equipment
async function addEquipment(formData) {
    try {
        const response = await fetch('api/equipment.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showAlert(data.message);
            closeModal('addEquipmentModal');
            loadEquipment();
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al agregar equipo: ' + error.message, 'error');
    }
}

// Edit equipment
async function editEquipment(id) {
    try {
        const response = await fetch(`api/equipment.php?id=${id}`);
        const data = await response.json();

        if (data.success) {
            const equipment = data.data;

            // Create edit modal
            const editModal = document.createElement('div');
            editModal.id = 'editEquipmentModal';
            editModal.className = 'fixed inset-0 bg-gray-600 bg-opacity-50 z-50';
            editModal.onclick = function(event) { closeModalOnOutsideClick(event, 'editEquipmentModal'); };
            editModal.innerHTML = `
                <div class="flex items-center justify-center min-h-screen p-4">
                    <div class="bg-white rounded-lg shadow-xl max-w-md w-full max-h-screen overflow-y-auto" onclick="event.stopPropagation()">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Editar Equipo</h3>
                            <form id="editEquipmentForm" enctype="multipart/form-data">
                                <input type="hidden" name="equipment_id" value="${equipment.id}">
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Tipo de Equipo</label>
                                        <select name="tipo_equipo" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                            <option value="tablet" ${equipment.tipo_equipo === 'tablet' ? 'selected' : ''}>Tablet</option>
                                            <option value="laptop" ${equipment.tipo_equipo === 'laptop' ? 'selected' : ''}>Laptop</option>
                                            <option value="cpu" ${equipment.tipo_equipo === 'cpu' ? 'selected' : ''}>CPU</option>
                                            <option value="impresora" ${equipment.tipo_equipo === 'impresora' ? 'selected' : ''}>Impresora</option>
                                            <option value="monitor" ${equipment.tipo_equipo === 'monitor' ? 'selected' : ''}>Monitor</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Marca</label>
                                        <input type="text" name="marca" value="${equipment.marca}" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Modelo</label>
                                        <input type="text" name="modelo" value="${equipment.modelo}" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Ubicación</label>
                                        <input type="text" name="ubicacion" value="${equipment.ubicacion || ''}" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Persona Responsable</label>
                                        <input type="text" name="persona_responsable" value="${(equipment.persona_responsable || '').replace(/"/g, '&quot;')}" placeholder="Nombre del encargado/usuario" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Estado</label>
                                        <select name="estado" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                            <option value="activo" ${equipment.estado === 'activo' ? 'selected' : ''}>Activo</option>
                                            <option value="mantenimiento" ${equipment.estado === 'mantenimiento' ? 'selected' : ''}>Mantenimiento</option>
                                            <option value="dado_de_baja" ${equipment.estado === 'dado_de_baja' ? 'selected' : ''}>Dado de Baja</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Nueva Foto (Opcional)</label>
                                        <input type="file" name="foto" accept="image/*" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                        ${equipment.foto ? `<p class="text-xs text-gray-500 mt-1">Foto actual: ${equipment.foto}</p>` : ''}
                                    </div>
                                </div>
                                <div class="mt-6 flex justify-end space-x-3">
                                    <button type="button" onclick="closeEditModal()" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 transition duration-200">
                                        Cancelar
                                    </button>
                                    <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary hover:bg-primary-dark transition duration-200">
                                        Actualizar
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            `;

            document.body.appendChild(editModal);

            // Add form submit handler
            document.getElementById('editEquipmentForm').addEventListener('submit', function(e) {
                e.preventDefault();
                updateEquipment(id, new FormData(this));
            });

        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al cargar equipo: ' + error.message, 'error');
    }
}

// Update equipment
async function updateEquipment(id, formData) {
    try {
        const response = await fetch(`api/equipment_update.php?id=${id}`, {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showAlert(data.message);
            closeEditModal();
            loadEquipment();
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al actualizar equipo: ' + error.message, 'error');
    }
}

// Close edit modal
function closeEditModal() {
    const modal = document.getElementById('editEquipmentModal');
    if (modal) {
        modal.remove();
    }
}

// Delete equipment
async function deleteEquipment(id) {
    if (!confirm('¿Estás seguro de que deseas eliminar este equipo?')) {
        return;
    }

    try {
        const response = await fetch(`api/equipment.php?id=${id}`, {
            method: 'DELETE'
        });

        const data = await response.json();

        if (data.success) {
            showAlert(data.message);
            loadEquipment();
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al eliminar equipo: ' + error.message, 'error');
    }
}

// Open accessories modal
async function openAccessoriesModal(equipmentId) {
    try {
        // Get equipment info
        const equipmentResponse = await fetch(`api/equipment.php?id=${equipmentId}`);
        const equipmentData = await equipmentResponse.json();

        if (!equipmentData.success) {
            showAlert('Error al cargar información del equipo', 'error');
            return;
        }

        const equipment = equipmentData.data;

        // Create accessories modal
        const modal = document.createElement('div');
        modal.id = 'accessoriesModal';
        modal.className = 'fixed inset-0 bg-gray-600 bg-opacity-50 z-50';
        modal.onclick = function(event) { closeModalOnOutsideClick(event, 'accessoriesModal'); };
        modal.innerHTML = `
            <div class="flex items-center justify-center min-h-screen p-4">
                <div class="bg-white rounded-lg shadow-xl max-w-4xl w-full max-h-screen overflow-y-auto" onclick="event.stopPropagation()">
                    <div class="p-6">
                        <div class="flex justify-between items-center mb-4">
                            <h3 class="text-lg font-medium text-gray-900">
                                Accesorios - ${equipment.marca} ${equipment.modelo} (${equipment.id})
                            </h3>
                            <button onclick="closeAccessoriesModal()" class="text-gray-400 hover:text-gray-600">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                            </button>
                        </div>

                        <div class="mb-4">
                            <button
                                onclick="openAddAccessoryModal('${equipmentId}')"
                                class="bg-primary hover:bg-primary-dark text-white px-4 py-2 rounded-md text-sm font-medium transition duration-200"
                            >
                                Agregar Accesorio
                            </button>
                        </div>

                        <div id="accessoriesList" class="space-y-4">
                            <div class="text-center py-8">
                                <div class="text-gray-400">Cargando accesorios...</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        `;

        document.body.appendChild(modal);
        loadEquipmentAccessories(equipmentId);

    } catch (error) {
        showAlert('Error al abrir modal de accesorios: ' + error.message, 'error');
    }
}

// Load accessories for specific equipment
async function loadEquipmentAccessories(equipmentId) {
    try {
        const response = await fetch(`api/accessories.php?equipment_id=${equipmentId}`);
        const data = await response.json();

        if (data.success) {
            displayEquipmentAccessories(data.data);
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al cargar accesorios: ' + error.message, 'error');
    }
}

// Display accessories for equipment
function displayEquipmentAccessories(accessories) {
    const container = document.getElementById('accessoriesList');

    if (accessories.length === 0) {
        container.innerHTML = `
            <div class="text-center py-8">
                <div class="text-gray-400 mb-4">
                    <svg class="w-16 h-16 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">Sin accesorios</h3>
                <p class="text-gray-500">Este equipo no tiene accesorios asignados.</p>
            </div>
        `;
        return;
    }

    container.innerHTML = accessories.map(accessory => `
        <div class="bg-gray-50 rounded-lg p-4 hover:bg-gray-100 transition duration-200">
            <div class="flex justify-between items-start mb-3">
                <div>
                    <h4 class="font-medium text-gray-900">${accessory.tipo_accesorio.charAt(0).toUpperCase() + accessory.tipo_accesorio.slice(1).replace('_', ' ')}</h4>
                    <p class="text-sm text-gray-600">${accessory.marca || 'Sin marca'} ${accessory.modelo || ''}</p>
                    ${accessory.numero_serie ? `<p class="text-xs text-gray-500">S/N: ${accessory.numero_serie}</p>` : ''}
                </div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${getAccessoryStatusBadge(accessory.estado)}">
                    ${accessory.estado.replace('_', ' ').toUpperCase()}
                </span>
            </div>

            ${accessory.descripcion ? `
                <p class="text-sm text-gray-700 mb-3">${accessory.descripcion}</p>
            ` : ''}

            <div class="flex justify-between items-center">
                <span class="text-xs text-gray-500">
                    Asignado: ${new Date(accessory.fecha_asignacion).toLocaleDateString()}
                </span>
                <div class="flex space-x-2">
                    <button onclick="editAccessory(${accessory.id})"
                            class="text-yellow-600 hover:text-yellow-800 text-sm font-medium">
                        Editar
                    </button>
                    <button onclick="removeAccessory(${accessory.id})"
                            class="text-red-600 hover:text-red-800 text-sm font-medium">
                        Remover
                    </button>
                </div>
            </div>
        </div>
    `).join('');
}

// Helper function for accessory status badges
function getAccessoryStatusBadge(status) {
    const badges = {
        'asignado': 'bg-green-100 text-green-800',
        'disponible': 'bg-blue-100 text-blue-800',
        'dañado': 'bg-red-100 text-red-800'
    };
    return badges[status] || 'bg-gray-100 text-gray-800';
}

// Close accessories modal
function closeAccessoriesModal() {
    const modal = document.getElementById('accessoriesModal');
    if (modal) {
        modal.remove();
    }
}

// Global variable to store selected accessory
let selectedAccessoryId = null;

// Switch tabs function
function switchTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.add('hidden');
    });

    // Remove active styles from all tab buttons
    document.querySelectorAll('[id^="tab-"]').forEach(btn => {
        btn.className = 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm';
    });

    // Show selected tab
    document.getElementById('tab-content-' + tabName).classList.remove('hidden');

    // Set active styles for selected tab
    document.getElementById('tab-' + tabName).className = 'border-primary text-primary whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm';
}

// Open add accessory modal
function openAddAccessoryModal(equipmentId) {
    const modal = document.createElement('div');
    modal.id = 'addAccessoryModal';
    modal.className = 'fixed inset-0 bg-gray-600 bg-opacity-50 z-50';
    modal.onclick = function(event) { closeModalOnOutsideClick(event, 'addAccessoryModal'); };
    modal.innerHTML = `
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-screen overflow-y-auto" onclick="event.stopPropagation()">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Agregar Accesorio al Equipo</h3>

                    <!-- Tab Navigation -->
                    <div class="mb-6">
                        <nav class="flex space-x-8" aria-label="Tabs">
                            <button id="tab-existing" onclick="switchTab('existing')" class="border-primary text-primary whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                                Usar Existente
                            </button>
                            <button id="tab-new" onclick="switchTab('new')" class="border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 whitespace-nowrap py-2 px-1 border-b-2 font-medium text-sm">
                                Crear Nuevo
                            </button>
                        </nav>
                    </div>

                    <!-- Existing Accessories Tab -->
                    <div id="tab-content-existing" class="tab-content">
                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Accesorios Disponibles</label>
                            <div id="availableAccessoriesList" class="max-h-60 overflow-y-auto border border-gray-300 rounded-md">
                                <div class="p-4 text-center text-gray-500">Cargando accesorios disponibles...</div>
                            </div>
                        </div>
                        <div class="flex justify-end space-x-3">
                            <button type="button" onclick="closeAddAccessoryModal()" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 transition duration-200">
                                Cancelar
                            </button>
                            <button id="assignExistingBtn" disabled onclick="assignExistingAccessory(${equipmentId})" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary hover:bg-primary-dark transition duration-200 disabled:bg-gray-300 disabled:cursor-not-allowed">
                                Asignar Seleccionado
                            </button>
                        </div>
                    </div>

                    <!-- New Accessory Tab -->
                    <div id="tab-content-new" class="tab-content hidden">
                        <form id="addAccessoryToEquipmentForm">
                            <input type="hidden" name="equipo_id" value="${equipmentId}">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Tipo de Accesorio</label>
                                    <select name="tipo_accesorio" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                        <option value="">Seleccionar...</option>
                                        <option value="mouse">Mouse</option>
                                        <option value="teclado">Teclado</option>
                                        <option value="usb">USB</option>
                                        <option value="adaptador">Adaptador</option>
                                        <option value="cable_ethernet">Cable Ethernet</option>
                                        <option value="otro">Otro</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Marca</label>
                                    <input type="text" name="marca" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Modelo</label>
                                    <input type="text" name="modelo" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Número de Serie</label>
                                    <input type="text" name="numero_serie" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Descripción</label>
                                    <textarea name="descripcion" rows="3" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary"></textarea>
                                </div>
                                <div>
                                    <input type="hidden" name="estado" value="asignado">
                                </div>
                            </div>
                            <div class="mt-6 flex justify-end space-x-3">
                                <button type="button" onclick="closeAddAccessoryModal()" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 transition duration-200">
                                    Cancelar
                                </button>
                                <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary hover:bg-primary-dark transition duration-200">
                                    Crear y Asignar
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    `;

    document.body.appendChild(modal);

    // Load available accessories
    loadAvailableAccessories();

    // Add form submit handler
    document.getElementById('addAccessoryToEquipmentForm').addEventListener('submit', function(e) {
        e.preventDefault();
        addAccessoryToEquipment(new FormData(this), equipmentId);
    });
}

// Add accessory to equipment
async function addAccessoryToEquipment(formData, equipmentId) {
    try {
        const response = await fetch('api/accessories.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showAlert(data.message);
            closeAddAccessoryModal();
            loadEquipmentAccessories(equipmentId);
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al agregar accesorio: ' + error.message, 'error');
    }
}

// Close add accessory modal
function closeAddAccessoryModal() {
    const modal = document.getElementById('addAccessoryModal');
    if (modal) {
        modal.remove();
    }
}

// Edit accessory
async function editAccessory(accessoryId) {
    try {
        const response = await fetch(`api/accessories.php?id=${accessoryId}`);
        const data = await response.json();

        if (data.success) {
            const accessory = data.data;

            const modal = document.createElement('div');
            modal.id = 'editAccessoryModal';
            modal.className = 'fixed inset-0 bg-gray-600 bg-opacity-50 z-50';
            modal.onclick = function(event) { closeModalOnOutsideClick(event, 'editAccessoryModal'); };
            modal.innerHTML = `
                <div class="flex items-center justify-center min-h-screen p-4">
                    <div class="bg-white rounded-lg shadow-xl max-w-md w-full max-h-screen overflow-y-auto" onclick="event.stopPropagation()">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 mb-4">Editar Accesorio</h3>
                            <form id="editAccessoryForm">
                                <input type="hidden" name="accessory_id" value="${accessory.id}">
                                <input type="hidden" name="equipo_id" value="${accessory.equipo_id}">
                                <div class="space-y-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Tipo de Accesorio</label>
                                        <select name="tipo_accesorio" required class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                            <option value="mouse" ${accessory.tipo_accesorio === 'mouse' ? 'selected' : ''}>Mouse</option>
                                            <option value="teclado" ${accessory.tipo_accesorio === 'teclado' ? 'selected' : ''}>Teclado</option>
                                            <option value="usb" ${accessory.tipo_accesorio === 'usb' ? 'selected' : ''}>USB</option>
                                            <option value="adaptador" ${accessory.tipo_accesorio === 'adaptador' ? 'selected' : ''}>Adaptador</option>
                                            <option value="cable_ethernet" ${accessory.tipo_accesorio === 'cable_ethernet' ? 'selected' : ''}>Cable Ethernet</option>
                                            <option value="otro" ${accessory.tipo_accesorio === 'otro' ? 'selected' : ''}>Otro</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Marca</label>
                                        <input type="text" name="marca" value="${accessory.marca || ''}" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Modelo</label>
                                        <input type="text" name="modelo" value="${accessory.modelo || ''}" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Número de Serie</label>
                                        <input type="text" name="numero_serie" value="${accessory.numero_serie || ''}" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Descripción</label>
                                        <textarea name="descripcion" rows="3" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">${accessory.descripcion || ''}</textarea>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">Estado</label>
                                        <select name="estado" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                            <option value="asignado" ${accessory.estado === 'asignado' ? 'selected' : ''}>Asignado</option>
                                            <option value="disponible" ${accessory.estado === 'disponible' ? 'selected' : ''}>Disponible</option>
                                            <option value="dañado" ${accessory.estado === 'dañado' ? 'selected' : ''}>Dañado</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="mt-6 flex justify-end space-x-3">
                                    <button type="button" onclick="closeEditAccessoryModal()" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 transition duration-200">
                                        Cancelar
                                    </button>
                                    <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-primary hover:bg-primary-dark transition duration-200">
                                        Actualizar
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            `;

            document.body.appendChild(modal);

            // Add form submit handler
            document.getElementById('editAccessoryForm').addEventListener('submit', function(e) {
                e.preventDefault();
                updateAccessory(accessoryId, new FormData(this));
            });

        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al cargar accesorio: ' + error.message, 'error');
    }
}

// Update accessory
async function updateAccessory(accessoryId, formData) {
    try {
        const equipmentId = formData.get('equipo_id');
        const data = Object.fromEntries(formData.entries());
        delete data.accessory_id; // Remove from data object

        const response = await fetch(`api/accessories.php?id=${accessoryId}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            showAlert(result.message);
            closeEditAccessoryModal();
            loadEquipmentAccessories(equipmentId);
        } else {
            showAlert(result.message, 'error');
        }
    } catch (error) {
        showAlert('Error al actualizar accesorio: ' + error.message, 'error');
    }
}

// Close edit accessory modal
function closeEditAccessoryModal() {
    const modal = document.getElementById('editAccessoryModal');
    if (modal) {
        modal.remove();
    }
}

// Remove accessory from equipment
async function removeAccessory(accessoryId) {
    if (!confirm('¿Estás seguro de que deseas eliminar este accesorio?')) {
        return;
    }

    try {
        const response = await fetch(`api/accessories.php?id=${accessoryId}`, {
            method: 'DELETE'
        });

        const data = await response.json();

        if (data.success) {
            showAlert(data.message);
            // Reload accessories list - get equipment ID from current modal
            const modal = document.getElementById('accessoriesModal');
            if (modal) {
                const equipmentId = modal.querySelector('input[name="equipo_id"]')?.value;
                if (equipmentId) {
                    loadEquipmentAccessories(equipmentId);
                } else {
                    // Extract from title if no hidden input
                    const title = modal.querySelector('h3').textContent;
                    const match = title.match(/\(([^)]+)\)/);
                    if (match) {
                        loadEquipmentAccessories(match[1]);
                    }
                }
            }
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al eliminar accesorio: ' + error.message, 'error');
    }
}

// Note: openMaintenanceModal is now defined in maintenance.js

// Export QR codes - Global function
window.exportQRCodes = function() {
    // Get current filters to apply them to export
    const filters = {
        tipo_equipo: document.getElementById('filterTipo')?.value || '',
        marca: document.getElementById('filterMarca')?.value || '',
        estado: document.getElementById('filterEstado')?.value || '',
        persona_responsable: document.getElementById('filterEncargado')?.value || '',
        search: document.getElementById('searchBox')?.value || ''
    };

    // Build query parameters
    const queryParams = new URLSearchParams();
    Object.entries(filters).forEach(([key, value]) => {
        if (value) queryParams.append(key, value);
    });

    // Open export options page
    const exportUrl = 'qr_export_options.php' + (queryParams.toString() ? '?' + queryParams.toString() : '');
    window.open(exportUrl, '_blank');
};

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    loadEquipment();

    // Filter event listeners
    document.getElementById('filterTipo').addEventListener('change', loadEquipment);
    document.getElementById('filterMarca').addEventListener('input', debounce(loadEquipment, 500));
    document.getElementById('filterEstado').addEventListener('change', loadEquipment);
    document.getElementById('filterEncargado').addEventListener('input', debounce(loadEquipment, 500));
    document.getElementById('searchBox').addEventListener('input', debounce(loadEquipment, 500));

    // Form submission
    document.getElementById('addEquipmentForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        addEquipment(formData);
    });
});

// Display equipment in table format
function displayEquipmentTable(equipment) {
    const container = document.getElementById('equipmentTableBody');

    if (equipment.length === 0) {
        container.innerHTML = `
            <tr>
                <td colspan="7" class="px-6 py-12 text-center">
                    <div class="text-gray-400 mb-4">
                        <svg class="w-16 h-16 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-medium text-gray-900 mb-2">No hay equipos</h3>
                    <p class="text-gray-500">Comienza agregando tu primer equipo al inventario.</p>
                </td>
            </tr>
        `;
        return;
    }

    container.innerHTML = equipment.map(item => `
        <tr class="hover:bg-gray-50">
            <td class="px-6 py-4 whitespace-nowrap">
                ${item.foto ? `
                    <img
                        src="uploads/equipos/${item.foto}"
                        alt="Foto del equipo"
                        class="h-16 w-16 object-cover rounded-lg cursor-pointer hover:opacity-90 transition-opacity shadow-sm"
                        onclick="showImageModal('uploads/equipos/${item.foto}', {id: '${item.id}', tipo_equipo: '${item.tipo_equipo}', marca: '${item.marca}', modelo: '${item.modelo}'})"
                    >
                ` : `
                    <div class="h-16 w-16 bg-gray-200 rounded-lg flex items-center justify-center">
                        ${getTypeIcon(item.tipo_equipo)}
                    </div>
                `}
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm font-medium text-gray-900">${item.id}</div>
                <div class="text-sm text-gray-500">${item.tipo_equipo.charAt(0).toUpperCase() + item.tipo_equipo.slice(1)}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm font-medium text-gray-900">${item.marca}</div>
                <div class="text-sm text-gray-500">${item.modelo}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                ${item.ubicacion || '-'}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                ${item.persona_responsable || '-'}
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${getStatusBadge(item.estado)}">
                    ${item.estado.replace('_', ' ').toUpperCase()}
                </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                <div class="flex space-x-2">
                    <button
                        onclick="openMaintenanceModal('${item.id}')"
                        class="text-blue-600 hover:text-blue-900 transition duration-200"
                        title="Mantenimientos"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                    </button>
                    <button
                        onclick="openResponsivasModal('${item.id}', {id: '${item.id}', tipo_equipo: '${item.tipo_equipo}'})"
                        class="text-purple-600 hover:text-purple-900 transition duration-200"
                        title="Responsivas"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </button>
                    <button
                        onclick="editEquipment('${item.id}')"
                        class="text-indigo-600 hover:text-indigo-900 transition duration-200"
                        title="Editar"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                        </svg>
                    </button>
                    <button
                        onclick="deleteEquipment('${item.id}')"
                        class="text-red-600 hover:text-red-900 transition duration-200"
                        title="Eliminar"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                        </svg>
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
}

// Load available accessories
async function loadAvailableAccessories() {
    try {
        const response = await fetch('api/accessories.php?estado=disponible');
        const data = await response.json();

        if (data.success) {
            displayAvailableAccessories(data.data);
        } else {
            document.getElementById('availableAccessoriesList').innerHTML = `
                <div class="p-4 text-center text-red-500">Error al cargar accesorios</div>
            `;
        }
    } catch (error) {
        document.getElementById('availableAccessoriesList').innerHTML = `
            <div class="p-4 text-center text-red-500">Error: ${error.message}</div>
        `;
    }
}

// Display available accessories
function displayAvailableAccessories(accessories) {
    const container = document.getElementById('availableAccessoriesList');

    if (accessories.length === 0) {
        container.innerHTML = `
            <div class="p-4 text-center text-gray-500">
                No hay accesorios disponibles para asignar
            </div>
        `;
        return;
    }

    container.innerHTML = accessories.map(accessory => `
        <div class="p-3 border-b border-gray-200 hover:bg-gray-50 cursor-pointer accessory-item"
             data-accessory-id="${accessory.id}"
             onclick="selectAccessory(${accessory.id})">
            <div class="flex items-center justify-between">
                <div class="flex-1">
                    <div class="flex items-center">
                        <div class="mr-3">
                            ${getAccessoryTypeIcon(accessory.tipo_accesorio)}
                        </div>
                        <div>
                            <h4 class="text-sm font-medium text-gray-900">
                                ${accessory.marca || 'Sin marca'} ${accessory.modelo || ''}
                            </h4>
                            <p class="text-xs text-gray-500">${accessory.tipo_accesorio.replace('_', ' ').toUpperCase()}</p>
                            ${accessory.numero_serie ? `<p class="text-xs text-gray-600">S/N: ${accessory.numero_serie}</p>` : ''}
                        </div>
                    </div>
                </div>
                <div class="flex items-center">
                    <input type="radio" name="selected_accessory" value="${accessory.id}" class="h-4 w-4 text-primary focus:ring-primary border-gray-300">
                </div>
            </div>
        </div>
    `).join('');
}

// Select accessory
function selectAccessory(accessoryId) {
    selectedAccessoryId = accessoryId;

    // Update radio button
    const radioButton = document.querySelector(`input[value="${accessoryId}"]`);
    if (radioButton) {
        radioButton.checked = true;
    }

    // Remove previous selection styling
    document.querySelectorAll('.accessory-item').forEach(item => {
        item.classList.remove('bg-blue-50', 'border-blue-200');
    });

    // Add selection styling
    const selectedItem = document.querySelector(`[data-accessory-id="${accessoryId}"]`);
    if (selectedItem) {
        selectedItem.classList.add('bg-blue-50', 'border-blue-200');
    }

    // Enable assign button
    const assignBtn = document.getElementById('assignExistingBtn');
    if (assignBtn) {
        assignBtn.disabled = false;
    }
}

// Assign existing accessory to equipment
async function assignExistingAccessory(equipmentId) {
    if (!selectedAccessoryId) {
        showAlert('Por favor selecciona un accesorio', 'error');
        return;
    }

    try {
        console.log('Asignando accesorio:', selectedAccessoryId, 'a equipo:', equipmentId);

        const response = await fetch(`api/accessories.php?id=${selectedAccessoryId}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                equipo_id: parseInt(equipmentId),
                estado: 'asignado'
            })
        });

        console.log('Response status:', response.status);
        const responseText = await response.text();
        console.log('Response text:', responseText);

        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error('Error parsing JSON:', parseError);
            showAlert('Error del servidor: respuesta no válida', 'error');
            return;
        }

        if (data.success) {
            showAlert('Accesorio asignado exitosamente');
            closeAddAccessoryModal();
            loadEquipmentAccessories(equipmentId);
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        console.error('Error completo:', error);
        showAlert('Error al asignar accesorio: ' + error.message, 'error');
    }
}

// Get accessory type icon
function getAccessoryTypeIcon(type) {
    const icons = {
        'mouse': '<svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"></path></svg>',
        'teclado': '<svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17H7A2 2 0 0 1 5 15V7A2 2 0 0 1 7 5H17A2 2 0 0 1 19 7V15A2 2 0 0 1 17 17H15M9 17V21H15V17M9 17H15"></path></svg>',
        'usb': '<svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>',
        'adaptador': '<svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4"></path></svg>',
        'cable_ethernet': '<svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101"></path></svg>',
        'otro': '<svg class="w-6 h-6 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>'
    };
    return icons[type] || icons['otro'];
}

// Make accessory available (remove from equipment)
async function makeAccessoryAvailable(accessoryId, equipmentId) {
    if (!confirm('¿Estás seguro de que quieres hacer este accesorio disponible? Se desasignará del equipo actual.')) {
        return;
    }

    try {
        console.log('Haciendo disponible accesorio:', accessoryId);

        const response = await fetch(`api/accessories.php?id=${accessoryId}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                equipo_id: null,
                estado: 'disponible'
            })
        });

        const responseText = await response.text();
        console.log('Response text:', responseText);

        let data;
        try {
            data = JSON.parse(responseText);
        } catch (parseError) {
            console.error('Error parsing JSON:', parseError);
            showAlert('Error del servidor: respuesta no válida', 'error');
            return;
        }

        if (data.success) {
            showAlert('Accesorio ahora está disponible');
            loadEquipmentAccessories(equipmentId);
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        console.error('Error completo:', error);
        showAlert('Error al hacer disponible el accesorio: ' + error.message, 'error');
    }
}

// Debounce function for search input
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}