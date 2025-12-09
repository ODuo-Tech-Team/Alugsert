// ===== DASHBOARD =====

// Require authentication
requireAuth();

document.addEventListener('DOMContentLoaded', async () => {
    await loadDashboardData();
});

async function loadDashboardData() {
    try {
        // Load equipments
        const equipmentsResponse = await apiRequest('equipments.php');
        const equipments = equipmentsResponse.data || equipmentsResponse;

        // Load blog posts
        const postsResponse = await apiRequest('blog.php');
        const posts = postsResponse.data || postsResponse;

        // Update stats
        document.getElementById('totalEquipments').textContent = equipments.length;
        document.getElementById('availableEquipments').textContent =
            equipments.filter(e => e.available == 1).length;
        document.getElementById('totalPosts').textContent = posts.length;
        document.getElementById('publishedPosts').textContent =
            posts.filter(p => p.published == 1).length;

        // Display recent equipments
        displayRecentEquipments(equipments.slice(0, 5));

        // Display recent posts
        displayRecentPosts(posts.slice(0, 5));

    } catch (error) {
        showAlert('Erro ao carregar dados: ' + error.message, 'error');
    }
}

function displayRecentEquipments(equipments) {
    const tbody = document.querySelector('#recentEquipmentsTable tbody');

    if (equipments.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center">Nenhum equipamento cadastrado</td></tr>';
        return;
    }

    tbody.innerHTML = equipments.map(eq => `
        <tr>
            <td>
                ${eq.image
                    ? `<img src="../${eq.image}" alt="${eq.title}">`
                    : '<span>Sem imagem</span>'}
            </td>
            <td><strong>${eq.title}</strong></td>
            <td>${eq.category_name || '-'}</td>
            <td>${formatCurrency(eq.price_daily)}</td>
            <td>
                <span class="badge ${eq.available == 1 ? 'badge-success' : 'badge-danger'}">
                    ${eq.available == 1 ? 'Disponível' : 'Indisponível'}
                </span>
            </td>
            <td>${new Date(eq.created_at).toLocaleDateString('pt-BR')}</td>
        </tr>
    `).join('');
}

function displayRecentPosts(posts) {
    const tbody = document.querySelector('#recentPostsTable tbody');

    if (posts.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center">Nenhum post cadastrado</td></tr>';
        return;
    }

    tbody.innerHTML = posts.map(post => `
        <tr>
            <td><strong>${post.title}</strong></td>
            <td>${post.category_name || '-'}</td>
            <td>${post.author || '-'}</td>
            <td>
                <span class="badge ${post.published == 1 ? 'badge-success' : 'badge-warning'}">
                    ${post.published == 1 ? 'Publicado' : 'Rascunho'}
                </span>
            </td>
            <td>${post.views || 0}</td>
            <td>${new Date(post.created_at).toLocaleDateString('pt-BR')}</td>
        </tr>
    `).join('');
}
