// ===== EQUIPAMENTOS PAGE =====

// Check authentication
requireAuth();

let equipments = [];
let categories = [];
let editingId = null;

// DOM Elements
const equipmentTableBody = document.getElementById('equipmentTableBody');
const equipmentModal = document.getElementById('equipmentModal');
const equipmentForm = document.getElementById('equipmentForm');
const addEquipmentBtn = document.getElementById('addEquipmentBtn');
const closeModalBtn = document.getElementById('closeModal');
const cancelBtn = document.getElementById('cancelBtn');
const modalTitle = document.getElementById('modalTitle');
const imageInput = document.getElementById('image');
const imagePreview = document.getElementById('imagePreview');
const filterCategory = document.getElementById('filterCategory');
const filterAvailable = document.getElementById('filterAvailable');
const searchEquipment = document.getElementById('searchEquipment');

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    loadCategories();
    loadEquipments();
    setupEventListeners();
});

// Setup Event Listeners
function setupEventListeners() {
    addEquipmentBtn.addEventListener('click', openAddModal);
    closeModalBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);
    equipmentForm.addEventListener('submit', handleSubmit);
    imageInput.addEventListener('change', handleImagePreview);

    // Business type change handler
    const businessTypeSelect = document.getElementById('business_type');
    businessTypeSelect.addEventListener('change', handleBusinessTypeChange);

    // Filters
    filterCategory.addEventListener('change', filterEquipments);
    filterAvailable.addEventListener('change', filterEquipments);
    searchEquipment.addEventListener('input', filterEquipments);
}

// Handle Business Type Change
function handleBusinessTypeChange() {
    const businessType = document.getElementById('business_type').value;
    const rentalSection = document.getElementById('rentalPricesSection');
    const saleSection = document.getElementById('salePriceSection');

    // Show/hide sections based on business type
    if (businessType === 'rental') {
        rentalSection.style.display = 'block';
        saleSection.style.display = 'none';
    } else if (businessType === 'sale') {
        rentalSection.style.display = 'none';
        saleSection.style.display = 'block';
    } else if (businessType === 'both') {
        rentalSection.style.display = 'block';
        saleSection.style.display = 'block';
    }
}

// Load Categories
async function loadCategories() {
    try {
        const data = await apiRequest('categories.php?type=equipment');
        categories = data.data || [];

        // Populate category filter
        filterCategory.innerHTML = '<option value="">Todas as Categorias</option>';
        categories.forEach(cat => {
            filterCategory.innerHTML += `<option value="${cat.id}">${cat.name}</option>`;
        });

        // Populate category select in form
        const categorySelect = document.getElementById('category_id');
        categorySelect.innerHTML = '<option value="">Selecione uma categoria</option>';
        categories.forEach(cat => {
            categorySelect.innerHTML += `<option value="${cat.id}">${cat.name}</option>`;
        });
    } catch (error) {
        showAlert('Erro ao carregar categorias: ' + error.message, 'error');
    }
}

// Load Equipments
async function loadEquipments() {
    try {
        const data = await apiRequest('equipments.php', { noAuth: true });
        equipments = data.data || [];
        renderEquipments(equipments);
    } catch (error) {
        showAlert('Erro ao carregar equipamentos: ' + error.message, 'error');
        equipmentTableBody.innerHTML = '<tr><td colspan="7" class="text-center">Erro ao carregar equipamentos</td></tr>';
    }
}

// Render Equipments Table
function renderEquipments(items) {
    if (items.length === 0) {
        equipmentTableBody.innerHTML = '<tr><td colspan="7" class="text-center">Nenhum equipamento encontrado</td></tr>';
        return;
    }

    equipmentTableBody.innerHTML = items.map(equipment => `
        <tr>
            <td>
                ${equipment.image
                    ? `<img src="../${equipment.image}" alt="${equipment.title}" style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px;">`
                    : '<span style="color: #999;">Sem imagem</span>'}
            </td>
            <td><strong>${equipment.title}</strong></td>
            <td>${getCategoryName(equipment.category_id)}</td>
            <td>${getBusinessTypeBadge(equipment.business_type)}</td>
            <td>${getPriceDisplay(equipment)}</td>
            <td>
                <span class="badge ${equipment.available ? 'badge-success' : 'badge-danger'}">
                    ${equipment.available ? 'Disponível' : 'Indisponível'}
                </span>
            </td>
            <td>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary btn-sm" onclick="openEditModal(${equipment.id})">
                        Editar
                    </button>
                    <button class="btn btn-danger btn-sm" onclick="deleteEquipment(${equipment.id})">
                        Deletar
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
}

// Get Business Type Badge
function getBusinessTypeBadge(businessType) {
    const types = {
        'rental': '<span class="badge badge-info">Locação</span>',
        'sale': '<span class="badge badge-success">Venda</span>',
        'both': '<span class="badge badge-warning">Ambos</span>'
    };
    return types[businessType] || '<span class="badge">-</span>';
}

// Get Price Display
function getPriceDisplay(equipment) {
    const prices = [];
    if (equipment.price_daily) {
        prices.push(`R$ ${parseFloat(equipment.price_daily).toFixed(2)}/dia`);
    }
    if (equipment.price_sale) {
        prices.push(`R$ ${parseFloat(equipment.price_sale).toFixed(2)}`);
    }
    return prices.length > 0 ? prices.join('<br>') : '-';
}

// Get Category Name
function getCategoryName(categoryId) {
    const category = categories.find(cat => cat.id === categoryId);
    return category ? category.name : '-';
}

// Filter Equipments
function filterEquipments() {
    const categoryFilter = filterCategory.value;
    const availableFilter = filterAvailable.value;
    const searchTerm = searchEquipment.value.toLowerCase();

    let filtered = equipments;

    // Filter by category
    if (categoryFilter) {
        filtered = filtered.filter(eq => eq.category_id == categoryFilter);
    }

    // Filter by availability
    if (availableFilter !== '') {
        filtered = filtered.filter(eq => eq.available == availableFilter);
    }

    // Filter by search
    if (searchTerm) {
        filtered = filtered.filter(eq =>
            eq.title.toLowerCase().includes(searchTerm) ||
            (eq.description && eq.description.toLowerCase().includes(searchTerm))
        );
    }

    renderEquipments(filtered);
}

// Open Add Modal
function openAddModal() {
    editingId = null;
    modalTitle.textContent = 'Adicionar Equipamento';
    equipmentForm.reset();
    document.getElementById('equipmentId').value = '';
    imagePreview.style.display = 'none';
    document.getElementById('currentImage').innerHTML = '';
    document.getElementById('available').checked = true;
    document.getElementById('business_type').value = 'rental';
    handleBusinessTypeChange(); // Show/hide price sections
    equipmentModal.classList.add('active');
}

// Open Edit Modal
async function openEditModal(id) {
    editingId = id;
    modalTitle.textContent = 'Editar Equipamento';

    const equipment = equipments.find(eq => eq.id === id);
    if (!equipment) {
        showAlert('Equipamento não encontrado', 'error');
        return;
    }

    // Populate form
    document.getElementById('equipmentId').value = equipment.id;
    document.getElementById('title').value = equipment.title;
    document.getElementById('category_id').value = equipment.category_id;
    document.getElementById('business_type').value = equipment.business_type || 'rental';
    document.getElementById('description').value = equipment.description || '';
    document.getElementById('content').value = equipment.content || '';
    document.getElementById('available').checked = equipment.available == 1;
    document.getElementById('featured').checked = equipment.featured == 1;

    // Populate price fields
    document.getElementById('price_daily').value = equipment.price_daily || '';
    document.getElementById('price_weekly').value = equipment.price_weekly || '';
    document.getElementById('price_monthly').value = equipment.price_monthly || '';
    document.getElementById('price_sale').value = equipment.price_sale || '';

    // Show/hide price sections based on business type
    handleBusinessTypeChange();

    // Show current image
    if (equipment.image) {
        document.getElementById('currentImage').innerHTML = `
            <div>
                <strong>Imagem atual:</strong><br>
                <img src="../${equipment.image}" alt="${equipment.title}" style="max-width: 200px; border-radius: 4px; margin-top: 8px;">
            </div>
        `;
    }

    imagePreview.style.display = 'none';
    equipmentModal.classList.add('active');
}

// Close Modal
function closeModal() {
    equipmentModal.classList.remove('active');
    equipmentForm.reset();
    editingId = null;
}

// Handle Image Preview
function handleImagePreview(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = (e) => {
            imagePreview.src = e.target.result;
            imagePreview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    } else {
        imagePreview.style.display = 'none';
    }
}

// Handle Form Submit
async function handleSubmit(e) {
    e.preventDefault();

    const saveBtn = document.getElementById('saveBtn');
    const btnText = saveBtn.querySelector('.btn-text');
    const btnLoader = saveBtn.querySelector('.btn-loader');

    // Disable button and show loader
    saveBtn.disabled = true;
    btnText.style.display = 'none';
    btnLoader.style.display = 'flex';

    try {
        const formData = new FormData(equipmentForm);

        // Convert checkboxes to 1/0
        formData.set('available', document.getElementById('available').checked ? '1' : '0');
        formData.set('featured', document.getElementById('featured').checked ? '1' : '0');

        if (editingId) {
            // Update - use POST with _method parameter for file upload support
            formData.append('_method', 'PUT');
            await apiRequest(`equipments.php?id=${editingId}`, {
                method: 'POST',
                body: formData
            });
        } else {
            // Create
            await apiRequest('equipments.php', {
                method: 'POST',
                body: formData
            });
        }

        showAlert(editingId ? 'Equipamento atualizado com sucesso!' : 'Equipamento criado com sucesso!', 'success');
        closeModal();
        loadEquipments(); // Reload list

    } catch (error) {
        showAlert('Erro ao salvar: ' + error.message, 'error');
    } finally {
        // Re-enable button
        saveBtn.disabled = false;
        btnText.style.display = 'inline';
        btnLoader.style.display = 'none';
    }
}

// Delete Equipment
async function deleteEquipment(id) {
    if (!confirmDialog('Tem certeza que deseja deletar este equipamento? Esta ação não pode ser desfeita.')) {
        return;
    }

    try {
        await apiRequest(`equipments.php?id=${id}`, {
            method: 'DELETE'
        });

        showAlert('Equipamento deletado com sucesso!', 'success');
        loadEquipments(); // Reload list

    } catch (error) {
        showAlert('Erro ao deletar: ' + error.message, 'error');
    }
}
