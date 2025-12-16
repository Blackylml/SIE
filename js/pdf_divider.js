let currentPdfFile = null;
let pdfPages = [];
let currentPageIndex = 0;
let pageAssignments = {}; // { pageIndex: equipmentId }
let allEquipmentData = [];
let currentSelectedEquipment = null;
let pdfFileBlob = null;

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    setupDropZone();
    loadAllEquipment();
    setupSearchFilter();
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

// Handle file selection
function handleFileSelect(file) {
    if (!file || file.type !== 'application/pdf') {
        alert('Por favor selecciona un archivo PDF');
        return;
    }

    uploadAndDividePDF(file);
}

// Upload and divide PDF
function uploadAndDividePDF(file) {
    pdfFileBlob = file;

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
            alert('Error al subir: ' + data.message);
            return;
        }

        uploadProgress.style.width = '50%';
        currentPdfFile = data.filename;

        // Divide PDF
        const divideForm = new FormData();
        divideForm.append('filename', data.filename);

        return fetch('api/pdf_processor.php?action=dividePDF', {
            method: 'POST',
            body: divideForm
        }).then(response => response.json());
    })
    .then(data => {
        if (!data.success) {
            alert('Error al dividir: ' + data.message);
            return;
        }

        uploadProgress.style.width = '100%';
        pdfPages = data.pages || [];
        pageAssignments = {};

        // Show step 2
        document.getElementById('step1').classList.add('hidden');
        document.getElementById('step2').classList.remove('hidden');

        document.getElementById('totalPages').textContent = pdfPages.length;
        currentPageIndex = 0;

        displayCurrentPage();
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error: ' + error.message);
    });
}

// Display current PDF page
async function displayCurrentPage() {
    if (!pdfPages || !pdfPages[currentPageIndex]) return;

    const page = pdfPages[currentPageIndex];
    document.getElementById('currentPage').textContent = currentPageIndex + 1;

    // Load and display PDF page using PDF.js
    try {
        // Convert the blob to a data URL if we have the original file
        let pdfSource;
        if (pdfFileBlob) {
            // Load original PDF and show only current page
            const arrayBuffer = await pdfFileBlob.arrayBuffer();
            pdfSource = { data: arrayBuffer };
        } else {
            // Fallback
            throw new Error('PDF file not available');
        }

        const pdf = await pdfjsLib.getDocument(pdfSource).promise;
        const pageNum = currentPageIndex + 1; // PDF pages are 1-indexed
        const pdfPage = await pdf.getPage(pageNum);
        const scale = 1.5;
        const viewport = pdfPage.getViewport({ scale });

        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d');
        canvas.height = viewport.height;
        canvas.width = viewport.width;

        const renderContext = {
            canvasContext: context,
            viewport: viewport
        };

        await pdfPage.render(renderContext).promise;

        const viewer = document.getElementById('pdfViewer');
        viewer.innerHTML = '';
        viewer.appendChild(canvas);
    } catch (error) {
        console.error('Error displaying PDF:', error);
        // Fallback: show placeholder
        document.getElementById('pdfViewer').innerHTML = `
            <div class="text-center text-gray-500">
                <div class="text-6xl mb-4">📄</div>
                <p class="font-medium">Página ${currentPageIndex + 1}</p>
                <p class="text-sm text-gray-400">${pdfPages[currentPageIndex].file_name}</p>
            </div>
        `;
    }

    // Update equipment selection
    updateEquipmentSelection();
}

// Update equipment selection display for current page
function updateEquipmentSelection() {
    const assignedEquipmentId = pageAssignments[currentPageIndex];

    if (assignedEquipmentId) {
        const equipment = allEquipmentData.find(eq => eq.id == assignedEquipmentId);
        if (equipment) {
            currentSelectedEquipment = assignedEquipmentId;
            document.getElementById('selectedEquipmentText').textContent =
                `${equipment.persona_responsable || 'Sin nombre'} (${equipment.id})`;
            document.getElementById('assignBtn').disabled = false;
        }
    } else {
        currentSelectedEquipment = null;
        document.getElementById('selectedEquipmentText').textContent = 'Ninguno';
        document.getElementById('assignBtn').disabled = true;
    }
}

// Navigate pages
function nextPage() {
    if (currentPageIndex < pdfPages.length - 1) {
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

// Load all equipment
function loadAllEquipment() {
    fetch('api/equipment.php')
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                allEquipmentData = data.data || [];
            }
        })
        .catch(error => console.error('Error:', error));
}

// Setup search filter
function setupSearchFilter() {
    const searchInput = document.getElementById('searchEquipment');
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            displayEquipmentList(e.target.value);
        });
    }
}

// Display equipment list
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
            return personaResponsable.includes(query) || tipoEquipo.includes(query) ||
                   marca.includes(query) || id.includes(query);
        });
    }

    if (filteredEquipment.length === 0) {
        equipmentList.innerHTML = '<div class="text-center text-gray-400 text-sm py-4">No se encontraron equipos</div>';
        return;
    }

    equipmentList.innerHTML = filteredEquipment.map(eq => `
        <button onclick="selectEquipmentForPage('${eq.id}')"
                class="w-full text-left p-2 rounded hover:bg-primary-light transition duration-200 ${currentSelectedEquipment === eq.id ? 'bg-primary-light border-l-4 border-primary' : 'border-l-4 border-transparent'}">
            <div class="font-medium text-sm text-gray-900">${eq.id}</div>
            <div class="text-xs text-gray-600">${eq.persona_responsable || 'Sin asignar'}</div>
            <div class="text-xs text-gray-500">${eq.tipo_equipo || ''} - ${eq.marca || ''}</div>
        </button>
    `).join('');
}

// Select equipment for current page
function selectEquipmentForPage(equipmentId) {
    currentSelectedEquipment = equipmentId;
    const equipment = allEquipmentData.find(eq => eq.id == equipmentId);

    document.getElementById('selectedEquipmentText').textContent =
        `${equipment.persona_responsable || 'Sin nombre'} (${equipment.id})`;
    document.getElementById('assignBtn').disabled = false;

    // Refresh list highlight
    displayEquipmentList(document.getElementById('searchEquipment').value);
}

// Assign current page
function assignCurrentPage() {
    if (!currentSelectedEquipment) {
        alert('Por favor selecciona un usuario/equipo');
        return;
    }

    pageAssignments[currentPageIndex] = currentSelectedEquipment;

    // Move to next page
    if (currentPageIndex < pdfPages.length - 1) {
        nextPage();
    } else {
        alert('Todas las páginas asignadas. Haz clic en "Finalizar Asignación"');
    }
}

// Unassign current page
function unassignCurrentPage() {
    delete pageAssignments[currentPageIndex];
    currentSelectedEquipment = null;
    document.getElementById('selectedEquipmentText').textContent = 'Ninguno';
    document.getElementById('assignBtn').disabled = true;
    document.getElementById('searchEquipment').value = '';
    displayEquipmentList();
}

// Finish processing
function finishProcessing() {
    const unassigned = pdfPages.filter((_, idx) => !pageAssignments[idx]);

    if (unassigned.length > 0) {
        if (!confirm(`Hay ${unassigned.length} página(s) sin asignar. ¿Continuar de todas formas?`)) {
            return;
        }
    }

    // Send assignments to backend
    const assignments = [];
    pdfPages.forEach((page, idx) => {
        if (pageAssignments[idx]) {
            assignments.push({
                page_number: page.page_number,
                file_name: page.file_name,
                file_path: page.file_path,
                equipment_id: pageAssignments[idx]
            });
        }
    });

    fetch('api/pdf_processor.php?action=assignPages', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            pdf_filename: currentPdfFile,
            assignments: assignments
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Páginas asignadas correctamente!');
            resetForm();
        } else {
            alert('Error: ' + (data.message || 'Error desconocido'));
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error: ' + error.message);
    });
}

// Reset form
function resetForm() {
    currentPdfFile = null;
    pdfPages = [];
    currentPageIndex = 0;
    pageAssignments = {};
    currentSelectedEquipment = null;

    document.getElementById('pdfInput').value = '';
    document.getElementById('fileName').textContent = '';
    document.getElementById('fileInfo').classList.add('hidden');
    document.getElementById('uploadProgress').style.width = '0%';

    document.getElementById('step1').classList.remove('hidden');
    document.getElementById('step2').classList.add('hidden');

    document.getElementById('searchEquipment').value = '';
    displayEquipmentList();
}
