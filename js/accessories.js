// Utility functions
function openModal(modalId) {
    document.getElementById(modalId).classList.remove('hidden');
}

function closeModal(modalId) {
    document.getElementById(modalId).classList.add('hidden');
    if (modalId === 'addAccessoryModal') {
        document.getElementById('addAccessoryForm').reset();
    } else if (modalId === 'editAccessoryModal') {
        document.getElementById('editAccessoryForm').reset();
    }
}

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

function getStatusBadge(status) {
    const badges = {
        'disponible': 'bg-green-100 text-green-800',
        'asignado': 'bg-blue-100 text-blue-800',
        'dañado': 'bg-red-100 text-red-800'
    };
    return badges[status] || 'bg-gray-100 text-gray-800';
}

function getTypeIcon(type) {
    const icons = {
        'mouse': '<svg class="w-8 h-8 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7z"></path><path d="m12 9.5 0 .01"></path></svg>',
        'teclado': '<svg class="w-8 h-8 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17H7A2 2 0 0 1 5 15V7A2 2 0 0 1 7 5H17A2 2 0 0 1 19 7V15A2 2 0 0 1 17 17H15M9 17V21H15V17M9 17H15M7 8H9M7 11H9M11 8H13M11 11H13M15 8H17M15 11H17"></path></svg>',
        'usb': '<svg class="w-8 h-8 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>',
        'adaptador': '<svg class="w-8 h-8 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"></path></svg>',
        'cable_ethernet': '<svg class="w-8 h-8 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg>',
        'otro': '<svg class="w-8 h-8 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>'
    };
    return icons[type] || icons['otro'];
}

// Load stats
async function loadStats() {
    try {
        const response = await fetch('api/accessories.php?stats=1');
        const data = await response.json();

        if (data.success) {
            displayStats(data.data);
        }
    } catch (error) {
        console.error('Error loading stats:', error);
    }
}

function displayStats(stats) {
    const container = document.getElementById('statsCards');

    const totalDisponible = stats.by_status?.disponible || 0;
    const totalAsignado = stats.by_status?.asignado || 0;
    const totalDañado = stats.by_status?.dañado || 0;

    container.innerHTML = `
        <div class="bg-white p-6 rounded-lg shadow hover:shadow-md transition-shadow duration-200">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-blue-500 rounded-md flex items-center justify-center">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                        </svg>
                    </div>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Total</h3>
                    <p class="text-2xl font-bold text-blue-600">${stats.total || 0}</p>
                    <p class="text-sm text-gray-500">accesorios registrados</p>
                </div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow hover:shadow-md transition-shadow duration-200">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-green-500 rounded-md flex items-center justify-center">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    </div>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Disponibles</h3>
                    <p class="text-2xl font-bold text-green-600">${totalDisponible}</p>
                    <p class="text-sm text-gray-500">Listos para usar</p>
                </div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow hover:shadow-md transition-shadow duration-200">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-blue-500 rounded-md flex items-center justify-center">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                        </svg>
                    </div>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Asignados</h3>
                    <p class="text-2xl font-bold text-blue-600">${totalAsignado}</p>
                    <p class="text-sm text-gray-500">Actualmente asignados</p>
                </div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-lg shadow hover:shadow-md transition-shadow duration-200">
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    <div class="w-8 h-8 bg-red-500 rounded-md flex items-center justify-center">
                        <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </div>
                </div>
                <div class="ml-4">
                    <h3 class="text-lg font-semibold text-gray-900">Dañados</h3>
                    <p class="text-2xl font-bold text-red-600">${totalDañado}</p>
                    <p class="text-sm text-gray-500">Requieren reparación</p>
                </div>
            </div>
        </div>
    `;
}

// Load accessories list
async function loadAccessories() {
    try {
        const filters = {
            tipo_accesorio: document.getElementById('filterTipo').value,
            marca: document.getElementById('filterMarca').value,
            estado: document.getElementById('filterEstado').value,
            search: document.getElementById('searchBox').value
        };

        const queryParams = new URLSearchParams();
        Object.entries(filters).forEach(([key, value]) => {
            if (value) queryParams.append(key, value);
        });

        const response = await fetch(`api/accessories.php?${queryParams}`);
        const data = await response.json();

        if (data.success) {
            displayAccessories(data.data);
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al cargar accesorios: ' + error.message, 'error');
    }
}

function displayAccessories(accessories) {
    const container = document.getElementById('accessoriesList');

    if (accessories.length === 0) {
        container.innerHTML = `
            <div class="col-span-full text-center py-12">
                <div class="text-gray-400 mb-4">
                    <svg class="w-16 h-16 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                    </svg>
                </div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">No hay accesorios</h3>
                <p class="text-gray-500">Comienza agregando tu primer accesorio al inventario.</p>
            </div>
        `;
        return;
    }

    container.innerHTML = accessories.map(item => `
        <div class="bg-white rounded-lg shadow-md hover:shadow-lg transition-all duration-200 transform hover:-translate-y-1">
            <div class="p-6">
                <div class="flex items-start justify-between mb-4">
                    <div class="flex items-center">
                        <div class="mr-3">${getTypeIcon(item.tipo_accesorio)}</div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">${item.marca || 'Sin marca'} ${item.modelo || ''}</h3>
                            <p class="text-sm text-gray-500">${item.tipo_accesorio.charAt(0).toUpperCase() + item.tipo_accesorio.slice(1).replace('_', ' ')}</p>
                        </div>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${getStatusBadge(item.estado)}">
                        ${item.estado.replace('_', ' ').toUpperCase()}
                    </span>
                </div>

                ${item.descripcion ? `
                    <div class="mb-4">
                        <p class="text-sm text-gray-600">${item.descripcion}</p>
                    </div>
                ` : ''}

                <div class="mb-4">
                    ${item.numero_serie ? `
                        <div class="mb-2">
                            <span class="text-sm font-medium text-gray-700">Número de Serie:</span>
                            <span class="text-sm text-gray-600 ml-2">${item.numero_serie}</span>
                        </div>
                    ` : ''}
                    ${item.equipo_marca && item.equipo_modelo ? `
                        <div class="mb-2">
                            <span class="text-sm font-medium text-gray-700">Asignado a:</span>
                            <span class="text-sm text-blue-600 ml-2">${item.equipo_marca} ${item.equipo_modelo}</span>
                        </div>
                    ` : ''}
                    <p class="text-xs text-gray-500">Registrado: ${new Date(item.fecha_registro).toLocaleDateString()}</p>
                </div>

                <div class="flex space-x-2">
                    <button
                        onclick="editAccessory(${item.id})"
                        class="flex-1 bg-yellow-600 hover:bg-yellow-700 text-white px-3 py-2 rounded-md text-sm font-medium transition duration-200 transform hover:scale-105"
                    >
                        Editar
                    </button>
                    <button
                        onclick="deleteAccessory(${item.id})"
                        class="flex-1 bg-red-600 hover:bg-red-700 text-white px-3 py-2 rounded-md text-sm font-medium transition duration-200 transform hover:scale-105"
                    >
                        Eliminar
                    </button>
                </div>
            </div>
        </div>
    `).join('');
}

// Add accessory
async function addAccessory(formData) {
    try {
        const response = await fetch('api/accessories.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showAlert(data.message);
            closeModal('addAccessoryModal');
            loadAccessories();
            loadStats();
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al agregar accesorio: ' + error.message, 'error');
    }
}

// Edit accessory
async function editAccessory(id) {
    try {
        const response = await fetch(`api/accessories.php?id=${id}`);
        const data = await response.json();

        if (data.success) {
            const accessory = data.data;

            // Populate edit form
            document.getElementById('editAccessoryId').value = accessory.id;
            document.getElementById('editTipoAccesorio').value = accessory.tipo_accesorio;
            document.getElementById('editMarca').value = accessory.marca || '';
            document.getElementById('editModelo').value = accessory.modelo || '';
            document.getElementById('editDescripcion').value = accessory.descripcion || '';
            document.getElementById('editEstado').value = accessory.estado;

            openModal('editAccessoryModal');
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al cargar accesorio: ' + error.message, 'error');
    }
}

// Update accessory
async function updateAccessory(id, data) {
    try {
        const response = await fetch(`api/accessories.php?id=${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            showAlert(result.message);
            closeModal('editAccessoryModal');
            loadAccessories();
            loadStats();
        } else {
            showAlert(result.message, 'error');
        }
    } catch (error) {
        showAlert('Error al actualizar accesorio: ' + error.message, 'error');
    }
}


// Delete accessory
async function deleteAccessory(id) {
    if (!confirm('¿Estás seguro de que deseas eliminar este accesorio?')) {
        return;
    }

    try {
        const response = await fetch(`api/accessories.php?id=${id}`, {
            method: 'DELETE'
        });

        const data = await response.json();

        if (data.success) {
            showAlert(data.message);
            loadAccessories();
            loadStats();
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al eliminar accesorio: ' + error.message, 'error');
    }
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    loadAccessories();
    loadStats();

    // Filter event listeners
    document.getElementById('filterTipo').addEventListener('change', loadAccessories);
    document.getElementById('filterMarca').addEventListener('input', debounce(loadAccessories, 500));
    document.getElementById('filterEstado').addEventListener('change', loadAccessories);
    document.getElementById('searchBox').addEventListener('input', debounce(loadAccessories, 500));

    // Form submissions
    document.getElementById('addAccessoryForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        addAccessory(formData);
    });

    document.getElementById('editAccessoryForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const id = document.getElementById('editAccessoryId').value;
        const formData = new FormData(this);
        const data = Object.fromEntries(formData.entries());
        delete data.id; // Remove id from data object
        updateAccessory(id, data);
    });
});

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