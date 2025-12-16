// Variables globales
let datosReporte = null;
let tabActual = 'con';

// Inicializar fechas por defecto (mes actual)
document.addEventListener('DOMContentLoaded', function() {
    const hoy = new Date();
    const primerDia = new Date(hoy.getFullYear(), hoy.getMonth(), 1);
    const ultimoDia = new Date(hoy.getFullYear(), hoy.getMonth() + 1, 0);

    document.getElementById('fechaInicio').valueAsDate = primerDia;
    document.getElementById('fechaFin').valueAsDate = ultimoDia;
});

// Buscar mantenimientos
function buscarMantenimientos() {
    const fechaInicio = document.getElementById('fechaInicio').value;
    const fechaFin = document.getElementById('fechaFin').value;

    if (!fechaInicio || !fechaFin) {
        alert('Por favor seleccione ambas fechas');
        return;
    }

    if (fechaInicio > fechaFin) {
        alert('La fecha de inicio no puede ser mayor a la fecha fin');
        return;
    }

    // Mostrar loading
    document.getElementById('emptyState').innerHTML = `
        <div class="flex justify-center items-center py-12">
            <svg class="animate-spin h-8 w-8 text-primary" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <span class="ml-3 text-gray-600">Generando reporte...</span>
        </div>
    `;

    fetch(`api/reporte_mantenimientos.php?action=consultar&fecha_inicio=${fechaInicio}&fecha_fin=${fechaFin}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                datosReporte = data.data;
                mostrarReporte();
            } else {
                alert('Error: ' + data.message);
                document.getElementById('emptyState').innerHTML = `
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <h3 class="mt-2 text-sm font-medium text-gray-900">Error al cargar datos</h3>
                    <p class="mt-1 text-sm text-gray-500">${data.message}</p>
                `;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error al consultar el reporte');
            document.getElementById('emptyState').innerHTML = `
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <h3 class="mt-2 text-sm font-medium text-gray-900">Error de conexión</h3>
                <p class="mt-1 text-sm text-gray-500">No se pudo conectar con el servidor</p>
            `;
        });
}

// Mostrar reporte
function mostrarReporte() {
    if (!datosReporte) return;

    // Ocultar empty state
    document.getElementById('emptyState').classList.add('hidden');

    // Mostrar secciones
    document.getElementById('statsSection').classList.remove('hidden');
    document.getElementById('tabsSection').classList.remove('hidden');
    document.getElementById('resultsSection').classList.remove('hidden');

    // Actualizar estadísticas
    document.getElementById('statConMantenimiento').textContent = datosReporte.stats.con_mantenimiento;
    document.getElementById('statSinMantenimiento').textContent = datosReporte.stats.sin_mantenimiento;
    document.getElementById('statTotal').textContent = datosReporte.stats.total;

    // Cargar tablas
    cargarTablaConMantenimiento();
    cargarTablaSinMantenimiento();

    // Mostrar tab actual
    cambiarTab(tabActual);
}

// Cargar tabla con mantenimiento
function cargarTablaConMantenimiento() {
    const tbody = document.getElementById('tablaConMantenimiento');
    tbody.innerHTML = '';

    if (datosReporte.con_mantenimiento.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                    No hay equipos con mantenimiento en este período
                </td>
            </tr>
        `;
        return;
    }

    datosReporte.con_mantenimiento.forEach(equipo => {
        const tr = document.createElement('tr');
        tr.className = 'hover:bg-gray-50';
        tr.innerHTML = `
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                ${escapeHtml(equipo.id)}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                <span class="px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-800">
                    ${escapeHtml(equipo.tipo_equipo)}
                </span>
            </td>
            <td class="px-6 py-4 text-sm text-gray-900">
                <div class="font-medium">${escapeHtml(equipo.marca)}</div>
                <div class="text-gray-500">${escapeHtml(equipo.modelo)}</div>
            </td>
            <td class="px-6 py-4 text-sm text-gray-500">
                ${escapeHtml(equipo.ubicacion || 'N/A')}
            </td>
            <td class="px-6 py-4 text-sm text-gray-500">
                ${escapeHtml(equipo.persona_responsable || 'N/A')}
            </td>
            <td class="px-6 py-4 text-sm text-gray-900">
                <div class="flex items-center">
                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                        ${equipo.total_mantenimientos}
                    </span>
                    <button onclick="mostrarDetallesMantenimiento('${escapeHtml(equipo.id)}', '${escapeHtml(equipo.detalles_mantenimientos)}')"
                            class="ml-2 text-primary hover:text-primary-dark">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </button>
                </div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                ${formatearFecha(equipo.ultimo_mantenimiento)}
            </td>
        `;
        tbody.appendChild(tr);
    });
}

// Cargar tabla sin mantenimiento
function cargarTablaSinMantenimiento() {
    const tbody = document.getElementById('tablaSinMantenimiento');
    tbody.innerHTML = '';

    if (datosReporte.sin_mantenimiento.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                    ¡Excelente! Todos los equipos tienen mantenimiento registrado en este período
                </td>
            </tr>
        `;
        return;
    }

    datosReporte.sin_mantenimiento.forEach(equipo => {
        const tr = document.createElement('tr');
        tr.className = 'hover:bg-gray-50';
        tr.innerHTML = `
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                ${escapeHtml(equipo.id)}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                <span class="px-2 py-1 text-xs font-medium rounded-full bg-blue-100 text-blue-800">
                    ${escapeHtml(equipo.tipo_equipo)}
                </span>
            </td>
            <td class="px-6 py-4 text-sm text-gray-900">
                <div class="font-medium">${escapeHtml(equipo.marca)}</div>
                <div class="text-gray-500">${escapeHtml(equipo.modelo)}</div>
            </td>
            <td class="px-6 py-4 text-sm text-gray-500">
                ${escapeHtml(equipo.ubicacion || 'N/A')}
            </td>
            <td class="px-6 py-4 text-sm text-gray-500">
                ${escapeHtml(equipo.persona_responsable || 'N/A')}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm">
                ${getEstadoBadge(equipo.estado)}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm">
                <button onclick="programarMantenimiento('${escapeHtml(equipo.id)}')"
                        class="text-primary hover:text-primary-dark font-medium">
                    Programar
                </button>
                ${equipo.ultimo_mantenimiento_general ?
                    `<div class="text-xs text-gray-500 mt-1">Último: ${formatearFecha(equipo.ultimo_mantenimiento_general)}</div>` :
                    '<div class="text-xs text-yellow-600 mt-1">Sin historial</div>'}
            </td>
        `;
        tbody.appendChild(tr);
    });
}

// Cambiar tab
function cambiarTab(tipo) {
    tabActual = tipo;

    const tabCon = document.getElementById('tabConMantenimiento');
    const tabSin = document.getElementById('tabSinMantenimiento');
    const seccionCon = document.getElementById('conMantenimientoSection');
    const seccionSin = document.getElementById('sinMantenimientoSection');

    if (tipo === 'con') {
        tabCon.className = 'border-b-2 border-primary text-primary py-4 px-1 text-sm font-medium';
        tabSin.className = 'border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 py-4 px-1 text-sm font-medium';
        seccionCon.classList.remove('hidden');
        seccionSin.classList.add('hidden');
    } else {
        tabCon.className = 'border-b-2 border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300 py-4 px-1 text-sm font-medium';
        tabSin.className = 'border-b-2 border-primary text-primary py-4 px-1 text-sm font-medium';
        seccionCon.classList.add('hidden');
        seccionSin.classList.remove('hidden');
    }
}

// Mostrar detalles de mantenimiento
function mostrarDetallesMantenimiento(equipoId, detalles) {
    const detallesArray = detalles.split(' | ');
    const listaHtml = detallesArray.map(detalle => `<li class="py-2 border-b border-gray-200">${escapeHtml(detalle)}</li>`).join('');

    alert(`Mantenimientos del equipo ${equipoId}:\n\n${detallesArray.join('\n')}`);
}

// Programar mantenimiento
function programarMantenimiento(equipoId) {
    if (confirm(`¿Desea programar un mantenimiento para el equipo ${equipoId}?`)) {
        window.location.href = `index.php?equipo=${equipoId}`;
    }
}

// Funciones auxiliares
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatearFecha(fecha) {
    if (!fecha) return 'N/A';
    const date = new Date(fecha);
    return date.toLocaleDateString('es-MX', { year: 'numeric', month: '2-digit', day: '2-digit' });
}

function getEstadoBadge(estado) {
    const badges = {
        'activo': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Activo</span>',
        'mantenimiento': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Mantenimiento</span>',
        'dado_de_baja': '<span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Dado de Baja</span>'
    };
    return badges[estado] || estado;
}
