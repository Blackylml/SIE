// Responsivas Report Functions

let currentTab = 'con';

function generarReporte() {
    // Show loading state
    const btn = event.target;
    const originalText = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '⏳ Cargando...';

    // Get report data
    fetch('api/responsivas_report.php?action=getReportData')
        .then(response => response.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = originalText;

            if (data.success) {
                procesarDatos(data);
            } else {
                alert('Error al cargar datos: ' + (data.message || 'Error desconocido'));
            }
        })
        .catch(error => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            console.error('Error:', error);
            alert('Error al generar reporte');
        });
}

function procesarDatos(data) {
    const conResponsivas = data.con_responsivas || [];
    const sinResponsivas = data.sin_responsivas || [];
    const total = data.total || 0;

    // Update stats
    document.getElementById('statConResponsivas').textContent = conResponsivas.length;
    document.getElementById('statSinResponsivas').textContent = sinResponsivas.length;
    document.getElementById('statTotal').textContent = total;

    // Show sections
    document.getElementById('statsSection').classList.remove('hidden');
    document.getElementById('tabsSection').classList.remove('hidden');
    document.getElementById('resultsSection').classList.remove('hidden');
    document.getElementById('emptyState').classList.add('hidden');

    // Display data
    mostrarConResponsivas(conResponsivas);
    mostrarSinResponsivas(sinResponsivas);

    // Show first tab - SIN RESPONSIVAS por defecto
    cambiarTab('sin');
}

function mostrarConResponsivas(datos) {
    const tabla = document.getElementById('tablaConResponsivas');
    tabla.innerHTML = '';

    if (datos.length === 0) {
        tabla.innerHTML = '<tr><td colspan="7" class="px-6 py-4 text-center text-gray-500">No hay equipos con responsivas</td></tr>';
        return;
    }

    datos.forEach(equipo => {
        const ultimaFecha = equipo.ultima_responsiva
            ? new Date(equipo.ultima_responsiva).toLocaleDateString('es-ES')
            : '-';

        const row = document.createElement('tr');
        row.innerHTML = `
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${equipo.id}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${equipo.tipo_equipo}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${equipo.marca} ${equipo.modelo}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${equipo.ubicacion || '-'}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${equipo.persona_responsable || '-'}</td>
            <td class="px-6 py-4 whitespace-nowrap">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                    ${equipo.responsivas_count} responsiva${equipo.responsivas_count !== 1 ? 's' : ''}
                </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${ultimaFecha}</td>
        `;
        tabla.appendChild(row);
    });
}

function mostrarSinResponsivas(datos) {
    const tabla = document.getElementById('tablaSinResponsivas');
    tabla.innerHTML = '';

    if (datos.length === 0) {
        tabla.innerHTML = '<tr><td colspan="7" class="px-6 py-4 text-center text-gray-500">¡Excelente! Todos los equipos tienen responsivas cargadas</td></tr>';
        return;
    }

    datos.forEach(equipo => {
        const estadoColor = equipo.estado === 'activo' ? 'green' : equipo.estado === 'mantenimiento' ? 'yellow' : 'red';

        const row = document.createElement('tr');
        row.innerHTML = `
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${equipo.id}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${equipo.tipo_equipo}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${equipo.marca} ${equipo.modelo}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${equipo.ubicacion || '-'}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">${equipo.persona_responsable || '-'}</td>
            <td class="px-6 py-4 whitespace-nowrap">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-${estadoColor}-100 text-${estadoColor}-800">
                    ${equipo.estado || 'activo'}
                </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                <a href="index.php" class="text-primary hover:text-primary-dark">Ir a equipo →</a>
            </td>
        `;
        tabla.appendChild(row);
    });
}

function cambiarTab(tab) {
    currentTab = tab;

    // Update button styles
    if (tab === 'con') {
        document.getElementById('tabConResponsivas').classList.add('border-b-2', 'border-primary', 'text-primary');
        document.getElementById('tabConResponsivas').classList.remove('border-transparent', 'text-gray-500', 'hover:text-gray-700', 'hover:border-gray-300');

        document.getElementById('tabSinResponsivas').classList.remove('border-b-2', 'border-primary', 'text-primary');
        document.getElementById('tabSinResponsivas').classList.add('border-transparent', 'text-gray-500', 'hover:text-gray-700', 'hover:border-gray-300');

        document.getElementById('conResponsivasSection').classList.remove('hidden');
        document.getElementById('sinResponsivasSection').classList.add('hidden');
    } else {
        document.getElementById('tabSinResponsivas').classList.add('border-b-2', 'border-primary', 'text-primary');
        document.getElementById('tabSinResponsivas').classList.remove('border-transparent', 'text-gray-500', 'hover:text-gray-700', 'hover:border-gray-300');

        document.getElementById('tabConResponsivas').classList.remove('border-b-2', 'border-primary', 'text-primary');
        document.getElementById('tabConResponsivas').classList.add('border-transparent', 'text-gray-500', 'hover:text-gray-700', 'hover:border-gray-300');

        document.getElementById('sinResponsivasSection').classList.remove('hidden');
        document.getElementById('conResponsivasSection').classList.add('hidden');
    }
}
