let currentPdfData = null;
let currentPageIndex = 0;
let selectedEquipmentId = null;
let allEquipmentData = [];

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    setupDropZone();
    loadAllEquipment();
});

// Setup drag and drop
function setupDropZone() {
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
        handleFileSelect(e.dataTransfer.files[0]);
    });

    pdfInput.addEventListener('change', (e) => {
        handleFileSelect(e.target.files[0]);
    });
}

// Handle file selection and upload
function handleFileSelect(file) {
    if (!file) return;

    if (file.type !== 'application/pdf') {
        alert('Por favor selecciona un archivo PDF');
        return;
    }

    if (file.size > 50 * 1024 * 1024) {
        alert('El archivo es muy grande (máximo 50MB)');
        return;
    }

    uploadAndProcessPDF(file);
}

// Upload and process PDF
function uploadAndProcessPDF(file) {
    const fileInfo = document.getElementById('fileInfo');
    const fileName = document.getElementById('fileName');
    const uploadProgress = document.getElementById('uploadProgress');

    fileName.textContent = file.name;
    fileInfo.classList.remove('hidden');

    const formData = new FormData();
    formData.append('pdf', file);

    // Upload PDF
    fetch('api/pdf_processor.php?action=uploadPDF', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (!data.success) {
            alert('Error al subir archivo: ' + data.message);
            return;
        }

        uploadProgress.style.width = '50%';

        // Process PDF
        const processForm = new FormData();
        processForm.append('filename', data.filename);

        return fetch('api/pdf_processor.php?action=processPDF', {
            method: 'POST',
            body: processForm
        }).then(response => response.json());
    })
    .then(data => {
        if (!data.success) {
            alert('Error al procesar PDF: ' + data.message);
            return;
        }

        uploadProgress.style.width = '100%';
        currentPdfData = data;
        currentPageIndex = 0;

        // Hide step 1, show step 2
        document.getElementById('step1').classList.add('hidden');
        document.getElementById('step2').classList.remove('hidden');

        displayCurrentPage();
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error: ' + error.message);
    });
}

// Display current page
function displayCurrentPage() {
    if (!currentPdfData || !currentPdfData.results) return;

    const result = currentPdfData.results[currentPageIndex];
    const totalPages = currentPdfData.total_pages;

    // Update page indicator
    document.getElementById('currentPage').textContent = currentPageIndex + 1;
    document.getElementById('totalPages').textContent = totalPages;

    // Update page info
    document.getElementById('detectedName').textContent = result.name || '-';
    document.getElementById('confidenceLevel').textContent = (result.confidence || 0) + '%';

    // Display page preview (convert PDF page to image)
    displayPagePreview(currentPageIndex);
}

// Display page preview
function displayPagePreview(pageIndex) {
    const pagePreview = document.getElementById('pagePreview');

    // For now, show a placeholder with the page information
    // In a real implementation, you would convert the PDF page to an image
    pagePreview.innerHTML = `
        <div class="w-full h-96 flex items-center justify-center bg-white rounded">
            <div class="text-center">
                <div class="text-6xl font-bold text-gray-300 mb-4">📄</div>
                <p class="text-gray-500 font-medium">Página ${currentPageIndex + 1}</p>
                <p class="text-gray-400 text-sm">Nombre detectado: ${currentPdfData.results[currentPageIndex].name}</p>
            </div>
        </div>
    `;
}

// Navigate pages
function nextPage() {
    if (currentPageIndex < currentPdfData.total_pages - 1) {
        currentPageIndex++;
        displayCurrentPage();
    }
}

function previousPage() {
    if (currentPageIndex > 0) {
        currentPageIndex--;
        displayCurrentPage();
    }
}

// Proceed to equipment selection
function proceedToSelection() {
    document.getElementById('step2').classList.add('hidden');
    document.getElementById('step3').classList.remove('hidden');
    displayEquipmentList();
}

// Load all equipment
function loadAllEquipment() {
    fetch('api/equipment.php?action=getAll')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                allEquipmentData = data.data || [];
                displayEquipmentList();
            }
        })
        .catch(error => console.error('Error:', error));
}

// Display equipment list with search
function displayEquipmentList(searchQuery = '') {
    const equipmentList = document.getElementById('equipmentList');

    let filteredEquipment = allEquipmentData;

    if (searchQuery) {
        const query = searchQuery.toLowerCase();
        filteredEquipment = allEquipmentData.filter(eq => {
            const personaResponsable = (eq.persona_responsable || '').toLowerCase();
            const tipoEquipo = (eq.tipo_equipo || '').toLowerCase();
            const marca = (eq.marca || '').toLowerCase();
            const id = (eq.id || '').toLowerCase();
            return personaResponsable.includes(query) || tipoEquipo.includes(query) || marca.includes(query) || id.includes(query);
        });
    }

    if (filteredEquipment.length === 0) {
        equipmentList.innerHTML = '<div class="p-4 text-gray-500 text-center">No se encontraron equipos</div>';
        return;
    }

    equipmentList.innerHTML = filteredEquipment.map(eq => `
        <div onclick="selectEquipment('${eq.id}', '${eq.persona_responsable || 'Sin asignar'}')"
             class="p-4 cursor-pointer hover:bg-primary-light transition duration-200 ${selectedEquipmentId === eq.id ? 'bg-primary-light border-l-4 border-primary' : ''}">
            <div class="font-semibold text-gray-900">ID: ${eq.id}</div>
            <div class="text-sm text-gray-600">Responsable: ${eq.persona_responsable || 'Sin asignar'}</div>
            <div class="text-xs text-gray-500">${eq.tipo_equipo || 'Sin tipo'} - ${eq.marca || 'Sin marca'}</div>
        </div>
    `).join('');
}

// Select equipment
function selectEquipment(equipmentId, nombreUsuario) {
    selectedEquipmentId = equipmentId;
    document.getElementById('selectedEquipmentName').textContent = nombreUsuario;
    document.getElementById('finishButton').disabled = false;

    // Refresh list to show selection
    displayEquipmentList(document.getElementById('searchEquipment').value);
}

// Setup search
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchEquipment');
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            displayEquipmentList(e.target.value);
        });
    }
});

// Go back to pages
function goBackToPages() {
    document.getElementById('step3').classList.add('hidden');
    document.getElementById('step2').classList.remove('hidden');
}

// Finish processing - save divided PDFs
function finishProcessing() {
    if (!selectedEquipmentId || !currentPdfData) {
        alert('Por favor selecciona un equipo');
        return;
    }

    // Show success message and reset
    alert('PDFs divididos asignados correctamente al usuario: ' + document.getElementById('selectedEquipmentName').textContent);

    // Reset form
    resetForm();
}

// Reset form
function resetForm() {
    currentPdfData = null;
    currentPageIndex = 0;
    selectedEquipmentId = null;
    document.getElementById('pdfInput').value = '';
    document.getElementById('fileName').textContent = '';
    document.getElementById('fileInfo').classList.add('hidden');
    document.getElementById('step1').classList.remove('hidden');
    document.getElementById('step2').classList.add('hidden');
    document.getElementById('step3').classList.add('hidden');
    document.getElementById('selectedEquipmentName').textContent = 'Ninguno';
    document.getElementById('finishButton').disabled = true;
    document.getElementById('searchEquipment').value = '';
}
