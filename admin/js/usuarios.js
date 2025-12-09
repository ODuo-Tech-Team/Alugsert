// ===== USUARIOS PAGE =====

// Check authentication
requireAuth();

let users = [];
let editingId = null;

// DOM Elements
const userTableBody = document.getElementById('userTableBody');
const userModal = document.getElementById('userModal');
const userForm = document.getElementById('userForm');
const addUserBtn = document.getElementById('addUserBtn');
const closeModalBtn = document.getElementById('closeModal');
const cancelBtn = document.getElementById('cancelBtn');
const modalTitle = document.getElementById('modalTitle');
const searchUser = document.getElementById('searchUser');
const passwordModal = document.getElementById('passwordModal');
const passwordForm = document.getElementById('passwordForm');
const closePasswordModalBtn = document.getElementById('closePasswordModal');
const cancelPasswordBtn = document.getElementById('cancelPasswordBtn');

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    loadUsers();
    setupEventListeners();
});

// Setup Event Listeners
function setupEventListeners() {
    addUserBtn.addEventListener('click', openAddModal);
    closeModalBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);
    userForm.addEventListener('submit', handleSubmit);
    searchUser.addEventListener('input', filterUsers);

    // Password modal
    closePasswordModalBtn.addEventListener('click', closePasswordModal);
    cancelPasswordBtn.addEventListener('click', closePasswordModal);
    passwordForm.addEventListener('submit', handlePasswordChange);
}

// Load Users
async function loadUsers() {
    try {
        const data = await apiRequest('users.php');
        users = data.data || [];
        renderUsers(users);
    } catch (error) {
        console.error('Erro completo:', error);
        showAlert('Erro ao carregar usuários: ' + error.message, 'error');
        userTableBody.innerHTML = '<tr><td colspan="6" class="text-center">Erro ao carregar usuários</td></tr>';
    }
}

// Render Users Table
function renderUsers(items) {
    if (items.length === 0) {
        userTableBody.innerHTML = '<tr><td colspan="6" class="text-center">Nenhum usuário encontrado</td></tr>';
        return;
    }

    userTableBody.innerHTML = items.map(user => `
        <tr>
            <td>${user.id}</td>
            <td><strong>${user.username}</strong></td>
            <td>${user.email || '-'}</td>
            <td>${formatDate(user.created_at)}</td>
            <td>${user.last_login ? formatDate(user.last_login) : 'Nunca'}</td>
            <td>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary btn-sm" onclick="openEditModal(${user.id})">
                        Editar
                    </button>
                    <button class="btn btn-warning btn-sm" onclick="openPasswordModal(${user.id})">
                        Senha
                    </button>
                    <button class="btn btn-danger btn-sm" onclick="deleteUser(${user.id})" ${user.id === 1 ? 'disabled' : ''}>
                        Deletar
                    </button>
                </div>
            </td>
        </tr>
    `).join('');
}

// Filter Users
function filterUsers() {
    const searchTerm = searchUser.value.toLowerCase();

    if (!searchTerm) {
        renderUsers(users);
        return;
    }

    const filtered = users.filter(user =>
        user.username.toLowerCase().includes(searchTerm) ||
        (user.email && user.email.toLowerCase().includes(searchTerm))
    );

    renderUsers(filtered);
}

// Open Add Modal
function openAddModal() {
    editingId = null;
    modalTitle.textContent = 'Adicionar Usuário';
    userForm.reset();
    document.getElementById('userId').value = '';
    document.getElementById('password').required = true;
    document.getElementById('password_confirm').required = true;
    openModal('userModal');
}

// Open Edit Modal
async function openEditModal(id) {
    editingId = id;
    modalTitle.textContent = 'Editar Usuário';

    const user = users.find(u => u.id === id);
    if (!user) {
        showAlert('Usuário não encontrado', 'error');
        return;
    }

    // Populate form
    document.getElementById('userId').value = user.id;
    document.getElementById('username').value = user.username;
    document.getElementById('email').value = user.email || '';
    document.getElementById('password').value = '';
    document.getElementById('password_confirm').value = '';
    document.getElementById('password').required = false;
    document.getElementById('password_confirm').required = false;

    openModal('userModal');
}

// Close Modal
function closeModal() {
    userModal.classList.remove('active');
    userForm.reset();
    editingId = null;
}

// Handle Form Submit
async function handleSubmit(e) {
    e.preventDefault();

    const saveBtn = document.getElementById('saveBtn');
    const btnText = saveBtn.querySelector('.btn-text');
    const btnLoader = saveBtn.querySelector('.btn-loader');

    // Validate passwords
    const password = document.getElementById('password').value;
    const passwordConfirm = document.getElementById('password_confirm').value;

    if (password || passwordConfirm) {
        if (password !== passwordConfirm) {
            showAlert('As senhas não conferem', 'error');
            return;
        }
        if (password.length < 6) {
            showAlert('A senha deve ter pelo menos 6 caracteres', 'error');
            return;
        }
    } else if (!editingId) {
        showAlert('Senha é obrigatória para novos usuários', 'error');
        return;
    }

    // Disable button and show loader
    saveBtn.disabled = true;
    btnText.style.display = 'none';
    btnLoader.style.display = 'flex';

    try {
        const formData = new FormData(userForm);

        // Remove password if empty (for edit)
        if (!password && editingId) {
            formData.delete('password');
            formData.delete('password_confirm');
        }

        let response;
        if (editingId) {
            // Update - use POST with _method override for FormData support
            formData.append('_method', 'PUT');
            response = await apiRequest(`users.php?id=${editingId}`, {
                method: 'POST',
                body: formData
            });
        } else {
            // Create
            response = await apiRequest('users.php', {
                method: 'POST',
                body: formData
            });
        }

        showAlert(editingId ? 'Usuário atualizado com sucesso!' : 'Usuário criado com sucesso!', 'success');
        closeModal();
        loadUsers(); // Reload list

    } catch (error) {
        showAlert('Erro ao salvar: ' + error.message, 'error');
    } finally {
        // Re-enable button
        saveBtn.disabled = false;
        btnText.style.display = 'inline';
        btnLoader.style.display = 'none';
    }
}

// Delete User
async function deleteUser(id) {
    if (id === 1) {
        showAlert('Não é possível deletar o usuário administrador padrão', 'error');
        return;
    }

    if (!confirmDialog('Tem certeza que deseja deletar este usuário? Esta ação não pode ser desfeita.')) {
        return;
    }

    try {
        await apiRequest(`users.php?id=${id}`, {
            method: 'DELETE'
        });

        showAlert('Usuário deletado com sucesso!', 'success');
        loadUsers(); // Reload list

    } catch (error) {
        showAlert('Erro ao deletar: ' + error.message, 'error');
    }
}

// Open Password Modal
function openPasswordModal(id) {
    const user = users.find(u => u.id === id);
    if (!user) {
        showAlert('Usuário não encontrado', 'error');
        return;
    }

    document.getElementById('passwordUserId').value = id;
    passwordForm.reset();
    openModal('passwordModal');
}

// Close Password Modal
function closePasswordModal() {
    passwordModal.classList.remove('active');
    passwordForm.reset();
}

// Handle Password Change
async function handlePasswordChange(e) {
    e.preventDefault();

    const saveBtn = document.getElementById('savePasswordBtn');
    const btnText = saveBtn.querySelector('.btn-text');
    const btnLoader = saveBtn.querySelector('.btn-loader');

    const userId = document.getElementById('passwordUserId').value;
    const newPassword = document.getElementById('new_password').value;
    const newPasswordConfirm = document.getElementById('new_password_confirm').value;

    // Validate
    if (newPassword !== newPasswordConfirm) {
        showAlert('As senhas não conferem', 'error');
        return;
    }

    if (newPassword.length < 6) {
        showAlert('A senha deve ter pelo menos 6 caracteres', 'error');
        return;
    }

    // Disable button and show loader
    saveBtn.disabled = true;
    btnText.style.display = 'none';
    btnLoader.style.display = 'flex';

    try {
        const formData = new FormData();
        formData.append('_method', 'PUT'); // Method override for FormData support
        formData.append('password', newPassword);

        await apiRequest(`users.php?id=${userId}`, {
            method: 'POST', // Use POST with _method override for FormData
            body: formData
        });

        showAlert('Senha alterada com sucesso!', 'success');
        closePasswordModal();

    } catch (error) {
        showAlert('Erro ao alterar senha: ' + error.message, 'error');
    } finally {
        // Re-enable button
        saveBtn.disabled = false;
        btnText.style.display = 'inline';
        btnLoader.style.display = 'none';
    }
}
