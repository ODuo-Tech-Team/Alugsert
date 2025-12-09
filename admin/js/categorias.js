// ===== CATEGORIAS PAGE =====

// Check authentication
requireAuth();

let equipmentCategories = [];
let blogCategories = [];
let editingId = null;
let editingType = null;

// DOM Elements
const equipmentCategoryTableBody = document.getElementById('equipmentCategoryTableBody');
const blogCategoryTableBody = document.getElementById('blogCategoryTableBody');
const categoryModal = document.getElementById('categoryModal');
const categoryForm = document.getElementById('categoryForm');
const addEquipmentCategoryBtn = document.getElementById('addEquipmentCategoryBtn');
const addBlogCategoryBtn = document.getElementById('addBlogCategoryBtn');
const closeModalBtn = document.getElementById('closeModal');
const cancelBtn = document.getElementById('cancelBtn');
const modalTitle = document.getElementById('modalTitle');
const nameInput = document.getElementById('name');
const slugInput = document.getElementById('slug');

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    loadCategories();
    setupEventListeners();
});

// Setup Event Listeners
function setupEventListeners() {
    addEquipmentCategoryBtn.addEventListener('click', () => openAddModal('equipment'));
    addBlogCategoryBtn.addEventListener('click', () => openAddModal('blog'));
    closeModalBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);
    categoryForm.addEventListener('submit', handleSubmit);

    // Auto-generate slug from name
    nameInput.addEventListener('input', () => {
        if (!editingId) {
            slugInput.value = generateSlug(nameInput.value);
        }
    });
}

// Generate slug from string
function generateSlug(text) {
    return text
        .toString()
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '') // Remove accents
        .replace(/[^\w\s-]/g, '') // Remove special chars
        .replace(/\s+/g, '-') // Replace spaces with -
        .replace(/-+/g, '-') // Replace multiple - with single -
        .trim();
}

// Load Categories
async function loadCategories() {
    try {
        // Load equipment categories
        const equipmentData = await apiRequest('categories.php?type=equipment', { noAuth: true });
        equipmentCategories = equipmentData.data || [];
        renderCategories(equipmentCategories, equipmentCategoryTableBody, 'equipment');

        // Load blog categories
        const blogData = await apiRequest('categories.php?type=blog', { noAuth: true });
        blogCategories = blogData.data || [];
        renderCategories(blogCategories, blogCategoryTableBody, 'blog');

    } catch (error) {
        showAlert('Erro ao carregar categorias: ' + error.message, 'error');
    }
}

// Render Categories Table
function renderCategories(categories, tableBody, type) {
    if (categories.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="3" class="text-center">Nenhuma categoria encontrada</td></tr>';
        return;
    }

    tableBody.innerHTML = categories.map(cat => `
        <tr>
            <td><strong>${cat.name}</strong></td>
            <td><code>${cat.slug}</code></td>
            <td>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary btn-sm" onclick="openEditModal(${cat.id}, '${type}')">
                        Editar
                    </button>
                    <button class="btn btn-danger btn-sm" onclick="deleteCategory(${cat.id}, '${type}')">
                        Deletar
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
}

// Open Add Modal
function openAddModal(type) {
    editingId = null;
    editingType = type;
    modalTitle.textContent = `Adicionar Categoria de ${type === 'equipment' ? 'Equipamento' : 'Blog'}`;
    categoryForm.reset();
    document.getElementById('categoryId').value = '';
    document.getElementById('categoryType').value = type;
    openModal('categoryModal');
}

// Open Edit Modal
async function openEditModal(id, type) {
    editingId = id;
    editingType = type;
    modalTitle.textContent = `Editar Categoria de ${type === 'equipment' ? 'Equipamento' : 'Blog'}`;

    const categories = type === 'equipment' ? equipmentCategories : blogCategories;
    const category = categories.find(cat => cat.id === id);

    if (!category) {
        showAlert('Categoria não encontrada', 'error');
        return;
    }

    // Populate form
    document.getElementById('categoryId').value = category.id;
    document.getElementById('categoryType').value = type;
    document.getElementById('name').value = category.name;
    document.getElementById('slug').value = category.slug;
    document.getElementById('description').value = category.description || '';

    openModal('categoryModal');
}

// Close Modal
function closeModal() {
    categoryModal.classList.remove('active');
    categoryForm.reset();
    editingId = null;
    editingType = null;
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
        const formData = new FormData(categoryForm);
        const data = Object.fromEntries(formData.entries());

        let response;
        if (editingId) {
            // Update
            response = await apiRequest(`categories.php?id=${editingId}`, {
                method: 'PUT',
                body: JSON.stringify(data),
                headers: {
                    'Content-Type': 'application/json'
                }
            });
        } else {
            // Create
            response = await apiRequest('categories.php', {
                method: 'POST',
                body: JSON.stringify(data),
                headers: {
                    'Content-Type': 'application/json'
                }
            });
        }

        showAlert(editingId ? 'Categoria atualizada com sucesso!' : 'Categoria criada com sucesso!', 'success');
        closeModal();
        loadCategories(); // Reload list

    } catch (error) {
        showAlert('Erro ao salvar: ' + error.message, 'error');
    } finally {
        // Re-enable button
        saveBtn.disabled = false;
        btnText.style.display = 'inline';
        btnLoader.style.display = 'none';
    }
}

// Delete Category
async function deleteCategory(id, type) {
    if (!confirmDialog('Tem certeza que deseja deletar esta categoria? Esta ação não pode ser desfeita.')) {
        return;
    }

    try {
        await apiRequest(`categories.php?id=${id}`, {
            method: 'DELETE'
        });

        showAlert('Categoria deletada com sucesso!', 'success');
        loadCategories(); // Reload list

    } catch (error) {
        showAlert('Erro ao deletar: ' + error.message, 'error');
    }
}
