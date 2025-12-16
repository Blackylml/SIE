let currentMaintenanceEquipmentId = null;

// Open maintenance modal for specific equipment
async function openMaintenanceModal(equipmentId) {
    currentMaintenanceEquipmentId = equipmentId;
    openModal('maintenanceModal');
    await loadMaintenanceList(equipmentId);
}

// Load maintenance list for equipment
async function loadMaintenanceList(equipmentId) {
    try {
        const response = await fetch(`api/maintenance.php?equipment_id=${equipmentId}`);
        const data = await response.json();

        if (data.success) {
            displayMaintenanceList(data.data);
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al cargar mantenimientos: ' + error.message, 'error');
    }
}

function displayMaintenanceList(maintenances) {
    const container = document.getElementById('maintenanceList');

    if (maintenances.length === 0) {
        container.innerHTML = `
            <div class="text-center py-8">
                <div class="text-gray-400 text-4xl mb-4">🔧</div>
                <h3 class="text-lg font-medium text-gray-900 mb-2">Sin mantenimientos</h3>
                <p class="text-gray-500">Este equipo no tiene mantenimientos registrados.</p>
            </div>
        `;
        return;
    }

    container.innerHTML = maintenances.map(maintenance => `
        <div class="bg-gray-50 rounded-lg p-4 hover:bg-gray-100 transition duration-200">
            <div class="flex justify-between items-start mb-3">
                <div>
                    <h4 class="font-medium text-gray-900">${maintenance.tipo_mantenimiento.charAt(0).toUpperCase() + maintenance.tipo_mantenimiento.slice(1)}</h4>
                    <p class="text-sm text-gray-600">Técnico: ${maintenance.tecnico_responsable}</p>
                </div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${getMaintenanceStatusBadge(maintenance.estado)}">
                    ${maintenance.estado.replace('_', ' ').toUpperCase()}
                </span>
            </div>

            <p class="text-sm text-gray-700 mb-3">${maintenance.descripcion}</p>

            <div class="grid grid-cols-2 gap-4 text-sm text-gray-600 mb-3">
                <div>
                    <strong>Fecha Inicio:</strong> ${maintenance.fecha_inicio_formatted}
                </div>
                ${maintenance.fecha_fin_formatted ? `
                    <div>
                        <strong>Fecha Fin:</strong> ${maintenance.fecha_fin_formatted}
                    </div>
                ` : ''}
            </div>

            ${maintenance.observaciones ? `
                <div class="text-sm text-gray-600 mb-3">
                    <strong>Observaciones:</strong> ${maintenance.observaciones}
                </div>
            ` : ''}

            <div class="flex justify-between items-center">
                ${maintenance.carta_conformidad ? `
                    <div class="flex gap-2">
                        <a href="view_pdf.php?type=mantenimiento&file=${maintenance.carta_conformidad}" target="_blank"
                           class="text-primary hover:text-primary-dark text-sm font-medium flex items-center" title="Ver en línea">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                            </svg>
                            Ver
                        </a>
                        <a href="uploads/mantenimientos/${maintenance.carta_conformidad}" target="_blank" download
                           class="text-primary hover:text-primary-dark text-sm font-medium flex items-center" title="Descargar">
                            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                            </svg>
                            Descargar
                        </a>
                    </div>
                ` : '<span class="text-gray-400 text-sm">Sin carta de conformidad</span>'}

                <div class="flex space-x-2">
                    ${maintenance.estado !== 'completado' ? `
                        <button onclick="completeMaintenance(${maintenance.id})"
                                class="text-green-600 hover:text-green-800 text-sm font-medium">
                            Completar
                        </button>
                    ` : ''}
                    <button onclick="deleteMaintenance(${maintenance.id})"
                            class="text-red-600 hover:text-red-800 text-sm font-medium">
                        Eliminar
                    </button>
                </div>
            </div>
        </div>
    `).join('');
}

function getMaintenanceStatusBadge(status) {
    const badges = {
        'programado': 'bg-blue-100 text-blue-800',
        'en_proceso': 'bg-yellow-100 text-yellow-800',
        'completado': 'bg-green-100 text-green-800',
        'cancelado': 'bg-red-100 text-red-800'
    };
    return badges[status] || 'bg-gray-100 text-gray-800';
}

// Open add maintenance modal
function openAddMaintenanceModal() {
    document.getElementById('maintenanceEquipmentId').value = currentMaintenanceEquipmentId;
    openModal('addMaintenanceModal');
}

// Add new maintenance
async function addMaintenance(formData) {
    try {
        const response = await fetch('api/maintenance.php', {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showAlert(data.message);
            closeModal('addMaintenanceModal');
            await loadMaintenanceList(currentMaintenanceEquipmentId);
            // Reload equipment list to update status if needed
            loadEquipment();
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al registrar mantenimiento: ' + error.message, 'error');
    }
}

// Complete maintenance
async function completeMaintenance(maintenanceId) {
    // Create modal for completing maintenance with file upload
    const modal = document.createElement('div');
    modal.id = 'completeMaintenanceModal';
    modal.className = 'fixed inset-0 bg-gray-600 bg-opacity-50 z-50';
    modal.onclick = function(event) { if (typeof closeModalOnOutsideClick === 'function') closeModalOnOutsideClick(event, 'completeMaintenanceModal'); };
    modal.innerHTML = `
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg shadow-xl max-w-md w-full max-h-screen overflow-y-auto" onclick="event.stopPropagation()">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Completar Mantenimiento</h3>
                    <form id="completeMaintenanceForm" enctype="multipart/form-data">
                        <input type="hidden" name="maintenance_id" value="${maintenanceId}">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Observaciones Finales</label>
                                <textarea name="observaciones_finales" rows="3" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary" placeholder="Observaciones del trabajo realizado..."></textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-2">Carta de Conformidad (Opcional)</label>
                                <input type="file" name="carta_conformidad" accept=".pdf,.doc,.docx,.jpg,.png" class="w-full border border-gray-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-primary">
                                <p class="text-xs text-gray-500 mt-1">PDF, Word o imagen (máx. 10MB)</p>
                            </div>
                        </div>
                        <div class="mt-6 flex justify-end space-x-3">
                            <button type="button" onclick="closeCompleteMaintenanceModal()" class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 transition duration-200">
                                Cancelar
                            </button>
                            <button type="submit" class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700 transition duration-200">
                                Completar Mantenimiento
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    `;

    document.body.appendChild(modal);

    // Add form submit handler
    document.getElementById('completeMaintenanceForm').addEventListener('submit', function(e) {
        e.preventDefault();
        submitCompleteMaintenance(new FormData(this));
    });
}

// Submit complete maintenance
async function submitCompleteMaintenance(formData) {
    try {
        const maintenanceId = formData.get('maintenance_id');
        formData.delete('maintenance_id'); // Remove from form data


        const response = await fetch(`api/maintenance.php?id=${maintenanceId}&action=complete`, {
            method: 'POST',
            body: formData
        });

        const data = await response.json();

        if (data.success) {
            showAlert(data.message);
            closeCompleteMaintenanceModal();
            // Force reload maintenance list to show updated data
            setTimeout(async () => {
                await loadMaintenanceList(currentMaintenanceEquipmentId);
                // Reload equipment list to update status
                loadEquipment();
            }, 500);
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al completar mantenimiento: ' + error.message, 'error');
    }
}

// Close complete maintenance modal
function closeCompleteMaintenanceModal() {
    const modal = document.getElementById('completeMaintenanceModal');
    if (modal) {
        modal.remove();
    }
}

// Delete maintenance
async function deleteMaintenance(maintenanceId) {
    if (!confirm('¿Estás seguro de que deseas eliminar este mantenimiento?')) {
        return;
    }

    try {
        const response = await fetch(`api/maintenance.php?id=${maintenanceId}`, {
            method: 'DELETE'
        });

        const data = await response.json();

        if (data.success) {
            showAlert(data.message);
            await loadMaintenanceList(currentMaintenanceEquipmentId);
        } else {
            showAlert(data.message, 'error');
        }
    } catch (error) {
        showAlert('Error al eliminar mantenimiento: ' + error.message, 'error');
    }
}

// Event listeners
document.addEventListener('DOMContentLoaded', function() {
    // Add maintenance form submission
    document.getElementById('addMaintenanceForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        addMaintenance(formData);
    });

    // Close modals when clicking outside
    document.getElementById('maintenanceModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal('maintenanceModal');
        }
    });

    document.getElementById('addMaintenanceModal').addEventListener('click', function(e) {
        if (e.target === this) {
            closeModal('addMaintenanceModal');
        }
    });
});

// Update the equipment.js openMaintenanceModal function to use this one
if (typeof window !== 'undefined') {
    window.openMaintenanceModal = openMaintenanceModal;
}