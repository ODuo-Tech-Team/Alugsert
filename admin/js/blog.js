// ===== BLOG PAGE =====

// Check authentication
requireAuth();

let posts = [];
let categories = [];
let editingId = null;

// DOM Elements
const postTableBody = document.getElementById('postTableBody');
const postModal = document.getElementById('postModal');
const postForm = document.getElementById('postForm');
const addPostBtn = document.getElementById('addPostBtn');
const closeModalBtn = document.getElementById('closeModal');
const cancelBtn = document.getElementById('cancelBtn');
const modalTitle = document.getElementById('modalTitle');
const imageInput = document.getElementById('image');
const imagePreview = document.getElementById('imagePreview');
const filterCategory = document.getElementById('filterCategory');
const filterPublished = document.getElementById('filterPublished');
const searchPost = document.getElementById('searchPost');

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    loadCategories();
    loadPosts();
    setupEventListeners();
});

// Setup Event Listeners
function setupEventListeners() {
    addPostBtn.addEventListener('click', openAddModal);
    closeModalBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);
    postForm.addEventListener('submit', handleSubmit);
    imageInput.addEventListener('change', handleImagePreview);

    // Filters
    filterCategory.addEventListener('change', filterPosts);
    filterPublished.addEventListener('change', filterPosts);
    searchPost.addEventListener('input', filterPosts);
}

// Load Categories
async function loadCategories() {
    try {
        const data = await apiRequest('categories.php?type=blog');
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

// Load Posts
async function loadPosts() {
    try {
        const data = await apiRequest('blog.php', { noAuth: true });
        posts = data.data || [];
        renderPosts(posts);
    } catch (error) {
        showAlert('Erro ao carregar posts: ' + error.message, 'error');
        postTableBody.innerHTML = '<tr><td colspan="8" class="text-center">Erro ao carregar posts</td></tr>';
    }
}

// Render Posts Table
function renderPosts(items) {
    if (items.length === 0) {
        postTableBody.innerHTML = '<tr><td colspan="8" class="text-center">Nenhum post encontrado</td></tr>';
        return;
    }

    postTableBody.innerHTML = items.map(post => `
        <tr>
            <td>
                ${post.image_url
                    ? `<img src="${post.image_url}" alt="${post.title}">`
                    : '<span style="color: #999;">Sem imagem</span>'}
            </td>
            <td><strong>${truncate(post.title, 50)}</strong></td>
            <td>${getCategoryName(post.category_id)}</td>
            <td>
                <span class="badge ${post.published ? 'badge-success' : 'badge-warning'}">
                    ${post.published ? 'Publicado' : 'Rascunho'}
                </span>
            </td>
            <td>
                ${post.featured
                    ? '<span class="badge badge-info">Destaque</span>'
                    : '-'}
            </td>
            <td>${post.views || 0}</td>
            <td>${formatDate(post.created_at)}</td>
            <td>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary btn-sm" onclick="openEditModal(${post.id})">
                        Editar
                    </button>
                    <button class="btn btn-danger btn-sm" onclick="deletePost(${post.id})">
                        Deletar
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
}

// Get Category Name
function getCategoryName(categoryId) {
    const category = categories.find(cat => cat.id === categoryId);
    return category ? category.name : '-';
}

// Filter Posts
function filterPosts() {
    const categoryFilter = filterCategory.value;
    const publishedFilter = filterPublished.value;
    const searchTerm = searchPost.value.toLowerCase();

    let filtered = posts;

    // Filter by category
    if (categoryFilter) {
        filtered = filtered.filter(post => post.category_id == categoryFilter);
    }

    // Filter by published status
    if (publishedFilter !== '') {
        filtered = filtered.filter(post => post.published == publishedFilter);
    }

    // Filter by search
    if (searchTerm) {
        filtered = filtered.filter(post =>
            post.title.toLowerCase().includes(searchTerm) ||
            (post.excerpt && post.excerpt.toLowerCase().includes(searchTerm)) ||
            (post.content && post.content.toLowerCase().includes(searchTerm))
        );
    }

    renderPosts(filtered);
}

// Open Add Modal
function openAddModal() {
    editingId = null;
    modalTitle.textContent = 'Adicionar Post';
    postForm.reset();
    document.getElementById('postId').value = '';
    imagePreview.style.display = 'none';
    document.getElementById('currentImage').innerHTML = '';
    document.getElementById('published').checked = true;
    openModal('postModal');
}

// Open Edit Modal
async function openEditModal(id) {
    editingId = id;
    modalTitle.textContent = 'Editar Post';

    const post = posts.find(p => p.id === id);
    if (!post) {
        showAlert('Post não encontrado', 'error');
        return;
    }

    // Populate form
    document.getElementById('postId').value = post.id;
    document.getElementById('title').value = post.title;
    document.getElementById('category_id').value = post.category_id;
    document.getElementById('excerpt').value = post.excerpt || '';
    document.getElementById('content').value = post.content || '';
    document.getElementById('published').checked = post.published == 1;
    document.getElementById('featured').checked = post.featured == 1;

    // Show current image
    if (post.image_url) {
        document.getElementById('currentImage').innerHTML = `
            <div>
                <strong>Imagem atual:</strong><br>
                <img src="${post.image_url}" alt="${post.title}" style="max-width: 200px; border-radius: 4px; margin-top: 8px;">
            </div>
        `;
    }

    imagePreview.style.display = 'none';
    openModal('postModal');
}

// Close Modal
function closeModal() {
    postModal.classList.remove('active');
    postForm.reset();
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
        const formData = new FormData(postForm);

        // Convert checkboxes to 1/0
        formData.set('published', document.getElementById('published').checked ? '1' : '0');
        formData.set('featured', document.getElementById('featured').checked ? '1' : '0');

        let response;
        if (editingId) {
            // If updating with a new image, upload it first
            const hasNewImage = imageInput.files && imageInput.files.length > 0;

            if (hasNewImage) {
                // Upload image first using POST with action parameter
                const imageFormData = new FormData();
                imageFormData.append('image', imageInput.files[0]);
                imageFormData.append('action', 'update_image');

                try {
                    // Use POST for file upload (PHP populates $_FILES only for POST)
                    await apiRequest(`blog.php?id=${editingId}`, {
                        method: 'POST',
                        body: imageFormData
                    });
                } catch (error) {
                    throw new Error('Erro ao fazer upload da imagem: ' + error.message);
                }
            }

            // Update other fields with PUT (no image)
            const data = {};
            for (let [key, value] of formData.entries()) {
                // Skip image and id fields in update (image was handled above, id is in URL)
                if (key !== 'image' && key !== 'id') {
                    data[key] = value;
                }
            }

            response = await apiRequest(`blog.php?id=${editingId}`, {
                method: 'PUT',
                body: JSON.stringify(data),
                headers: {
                    'Content-Type': 'application/json'
                }
            });
        } else {
            // Create - Use FormData for file upload
            response = await apiRequest('blog.php', {
                method: 'POST',
                body: formData
            });
        }

        showAlert(editingId ? 'Post atualizado com sucesso!' : 'Post criado com sucesso!', 'success');
        closeModal();
        loadPosts(); // Reload list

    } catch (error) {
        showAlert('Erro ao salvar: ' + error.message, 'error');
    } finally {
        // Re-enable button
        saveBtn.disabled = false;
        btnText.style.display = 'inline';
        btnLoader.style.display = 'none';
    }
}

// Delete Post
async function deletePost(id) {
    if (!confirmDialog('Tem certeza que deseja deletar este post? Esta ação não pode ser desfeita.')) {
        return;
    }

    try {
        await apiRequest(`blog.php?id=${id}`, {
            method: 'DELETE'
        });

        showAlert('Post deletado com sucesso!', 'success');
        loadPosts(); // Reload list

    } catch (error) {
        showAlert('Erro ao deletar: ' + error.message, 'error');
    }
}
