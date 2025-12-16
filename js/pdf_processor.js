let currentPdfFile = null;
let processingResults = [];
let editingPageIndex = null;

// Utility function: Show alert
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

// Utility function: Add log message
function addLog(message, type = 'info') {
    const logDiv = document.getElementById('processingLog');
    const timestamp = new Date().toLocaleTimeString();
    let colorClass = 'text-gray-700';
    if (type === 'error') colorClass = 'text-red-700';
    if (type === 'warning') colorClass = 'text-yellow-700';
    if (type === 'success') colorClass = 'text-green-700';

    logDiv.innerHTML += `<div class="${colorClass}">[${timestamp}] ${message}</div>`;
    logDiv.parentElement.scrollTop = logDiv.parentElement.scrollHeight;
}

// Setup drag and drop
document.addEventListener('DOMContentLoaded', function () {
    const dropZone = document.getElementById('dropZone');
    const pdfInput = document.getElementById('pdfInput');

    dropZone.addEventListener('click', () => pdfInput.click());

    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('border-primary', 'bg-primary-light');
    });

    dropZone.addEventListener('dragleave', () => {
        dropZone.classList.remove('border-primary', 'bg-primary-light');
    });

    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('border-primary', 'bg-primary-light');

        if (e.dataTransfer.files.length) {
            handleFileSelect(e.dataTransfer.files[0]);
        }
    });

    pdfInput.addEventListener('change', (e) => {
        if (e.target.files.length) {
            handleFileSelect(e.target.files[0]);
        }
    });
});

// Handle file selection
function handleFileSelect(file) {
    if (file.type !== 'application/pdf') {
        showAlert('Por favor selecciona un archivo PDF', 'error');
        return;
    }

    if (file.size > 50 * 1024 * 1024) {
        showAlert('El archivo es muy grande (máximo 50MB)', 'error');
        return;
    }

    currentPdfFile = file;
    document.getElementById('fileName').textContent = file.name;
    document.getElementById('fileInfo').classList.remove('hidden');

    uploadPdf(file);
}

// Upload PDF to server
function uploadPdf(file) {
    const formData = new FormData();
    formData.append('pdf', file);

    const xhr = new XMLHttpRequest();

    xhr.upload.addEventListener('progress', (e) => {
        if (e.lengthComputable) {
            const percentComplete = (e.loaded / e.total) * 100;
            document.getElementById('uploadProgress').style.width = percentComplete + '%';
        }
    });

    xhr.addEventListener('load', () => {
        if (xhr.status === 200) {
            const response = JSON.parse(xhr.responseText);
            if (response.success) {
                showAlert('PDF subido exitosamente', 'success');
                processPdf(response.filename);
            } else {
                showAlert('Error: ' + response.message, 'error');
            }
        } else {
            showAlert('Error al subir PDF', 'error');
        }
    });

    xhr.addEventListener('error', () => {
        showAlert('Error de conexión', 'error');
    });

    xhr.open('POST', 'api/pdf_processor.php?action=uploadPDF');
    xhr.send(formData);
}

// Process uploaded PDF
function processPdf(filename) {
    document.getElementById('processingSection').classList.remove('hidden');
    addLog('Iniciando procesamiento de PDF...', 'info');
    addLog('Nombre de archivo: ' + filename, 'info');

    const formData = new FormData();
    formData.append('filename', filename);

    const xhr = new XMLHttpRequest();

    xhr.addEventListener('load', () => {
        if (xhr.status === 200) {
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.success) {
                    addLog(`PDF procesado: ${response.total_pages} páginas encontradas`, 'success');
                    processingResults = response.results;

                    // Show details for each page
                    response.results.forEach((result, index) => {
                        const status = result.validated ? 'válido' : 'requiere revisión';
                        const confidenceStr = result.confidence ? result.confidence + '%' : 'sin datos';
                        addLog(`Página ${result.page}: "${result.name}" (Confianza: ${confidenceStr}) - ${status}`, result.validated ? 'success' : 'warning');
                    });

                    displayResults(response.results);
                } else {
                    showAlert('Error: ' + response.message, 'error');
                    addLog('Error: ' + response.message, 'error');
                }
            } catch (e) {
                showAlert('Error al procesar respuesta: ' + e.message, 'error');
                addLog('Error al procesar respuesta: ' + e.message, 'error');
            }
        } else {
            showAlert('Error al procesar PDF (HTTP ' + xhr.status + ')', 'error');
            addLog('Error HTTP: ' + xhr.status, 'error');
        }
    });

    xhr.addEventListener('error', () => {
        showAlert('Error de conexión', 'error');
        addLog('Error de conexión', 'error');
    });

    xhr.addEventListener('abort', () => {
        showAlert('Procesamiento cancelado', 'error');
        addLog('Procesamiento cancelado', 'error');
    });

    xhr.timeout = 300000; // 5 minutos timeout
    xhr.ontimeout = () => {
        showAlert('Tiempo de espera agotado', 'error');
        addLog('Tiempo de espera agotado (5 minutos)', 'error');
    };

    xhr.open('POST', 'api/pdf_processor.php?action=processPDF');
    xhr.send(formData);
}

// Display processing results
function displayResults(results) {
    document.getElementById('processingSection').classList.add('hidden');
    document.getElementById('resultsSection').classList.remove('hidden');

    const tableBody = document.getElementById('resultsTable');
    tableBody.innerHTML = '';

    results.forEach((result, index) => {
        const row = document.createElement('tr');
        const confidencePercent = result.confidence || 0;
        const confidenceColor = confidencePercent >= 60 ? 'text-green-700' : 'text-yellow-700';
        const statusColor = result.validated ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800';

        row.innerHTML = `
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">${result.page}</td>
            <td class="px-6 py-4 text-sm text-gray-900">
                <div class="font-medium" id="name-${index}">${result.name}</div>
                <div class="text-xs text-gray-500" id="rawtext-${index}">${result.rawText || ''}</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
                <div class="text-sm ${confidenceColor} font-medium">${confidencePercent}%</div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ${statusColor}">
                    ${result.validated ? 'Válido' : 'Revisar'}
                </span>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                <button onclick="editName(${index})" class="text-primary hover:text-primary-dark transition duration-200">
                    ✏️ Editar
                </button>
            </td>
        `;

        tableBody.appendChild(row);
    });
}

// Edit name modal
function editName(pageIndex) {
    editingPageIndex = pageIndex;
    const result = processingResults[pageIndex];
    document.getElementById('editNameInput').value = result.name;
    document.getElementById('editModal').classList.remove('hidden');
}

function closeEditModal(event) {
    if (event && event.target !== event.currentTarget) {
        return;
    }
    document.getElementById('editModal').classList.add('hidden');
    editingPageIndex = null;
}

document.getElementById('editForm')?.addEventListener('submit', (e) => {
    e.preventDefault();
    const newName = document.getElementById('editNameInput').value.trim();

    if (!newName) {
        showAlert('El nombre no puede estar vacío', 'error');
        return;
    }

    if (editingPageIndex !== null) {
        processingResults[editingPageIndex].name = newName;
        document.getElementById(`name-${editingPageIndex}`).textContent = newName;
        showAlert('Nombre actualizado', 'success');
        closeEditModal();
    }
});

// Save final results
function saveFinalResults() {
    if (!currentPdfFile || processingResults.length === 0) {
        showAlert('No hay resultados para guardar', 'error');
        return;
    }

    const finalNames = processingResults.map(r => r.name);
    const formData = new FormData();
    formData.append('filename', currentPdfFile.name);
    formData.append('results', JSON.stringify(processingResults));
    formData.append('finalNames', JSON.stringify(finalNames));

    const xhr = new XMLHttpRequest();

    xhr.addEventListener('load', () => {
        if (xhr.status === 200) {
            const response = JSON.parse(xhr.responseText);
            if (response.success) {
                showAlert('Resultados guardados exitosamente', 'success');
                setTimeout(() => resetForm(), 1500);
            } else {
                showAlert('Error: ' + response.message, 'error');
            }
        } else {
            showAlert('Error al guardar resultados', 'error');
        }
    });

    xhr.addEventListener('error', () => {
        showAlert('Error de conexión', 'error');
    });

    xhr.open('POST', 'api/pdf_processor.php?action=saveResults');
    xhr.send(formData);
}

// Reset form
function resetForm() {
    currentPdfFile = null;
    processingResults = [];
    editingPageIndex = null;

    document.getElementById('pdfInput').value = '';
    document.getElementById('fileInfo').classList.add('hidden');
    document.getElementById('processingSection').classList.add('hidden');
    document.getElementById('resultsSection').classList.add('hidden');
    document.getElementById('processingLog').innerHTML = '';
    document.getElementById('resultsTable').innerHTML = '';
}
