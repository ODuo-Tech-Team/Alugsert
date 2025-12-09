// Blog Page - Load posts from database

function getApiBase() {
    return window.location.origin + window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/')) + '/api-php';
}

const API_BASE = getApiBase();

let allPosts = [];
let categories = [];

// Load categories
async function loadCategories() {
    try {
        const response = await fetch(`${API_BASE}/categories.php?type=blog`);
        const data = await response.json();
        categories = data.data || [];

        // Populate category filter
        const categoryFilter = document.getElementById('categoryFilter');
        categories.forEach(cat => {
            const option = document.createElement('option');
            option.value = cat.id;
            option.textContent = cat.name;
            categoryFilter.appendChild(option);
        });

        // Populate category badges
        const categoryBadges = document.getElementById('categoryBadges');
        const allBadge = document.createElement('div');
        allBadge.className = 'category-badge active';
        allBadge.textContent = 'Todos os Temas';
        allBadge.dataset.category = '';
        allBadge.onclick = () => selectCategoryBadge('');
        categoryBadges.appendChild(allBadge);

        categories.forEach(cat => {
            const badge = document.createElement('div');
            badge.className = 'category-badge';
            badge.textContent = cat.name;
            badge.dataset.category = cat.id;
            badge.onclick = () => selectCategoryBadge(cat.id);
            categoryBadges.appendChild(badge);
        });
    } catch (error) {
        console.error('Error loading categories:', error);
    }
}

// Select category badge
function selectCategoryBadge(categoryId) {
    const badges = document.querySelectorAll('.category-badge');
    badges.forEach(badge => {
        badge.classList.toggle('active', badge.dataset.category == categoryId);
    });

    document.getElementById('categoryFilter').value = categoryId;
    filterPosts();
}

// Load posts
async function loadPosts() {
    try {
        const response = await fetch(`${API_BASE}/blog.php?published=true`);
        const data = await response.json();
        allPosts = (data.data || []).map(post => ({
            ...post,
            image_url: post.image_url ? post.image_url : 'https://images.unsplash.com/photo-1504917595217-d4dc5ebe6122?w=800&h=600&fit=crop'
        }));
        renderPosts(allPosts);
    } catch (error) {
        console.error('Error loading posts:', error);
        document.getElementById('blogGrid').innerHTML = `
            <div class="no-results">
                <h3>Erro ao carregar artigos</h3>
                <p>Por favor, tente novamente mais tarde.</p>
            </div>
        `;
    }
}

// Calculate read time
function calculateReadTime(content) {
    const wordsPerMinute = 200;
    const words = content ? content.split(/\s+/).length : 0;
    const minutes = Math.ceil(words / wordsPerMinute);
    return `${minutes} min`;
}

// Format date
function formatDate(dateString) {
    const date = new Date(dateString);
    const day = date.getDate().toString().padStart(2, '0');
    const month = (date.getMonth() + 1).toString().padStart(2, '0');
    const year = date.getFullYear();
    return `${day}/${month}/${year}`;
}

// Render featured post
function renderFeaturedPost(post) {
    if (!post) return '';

    const categoryName = categories.find(c => c.id == post.category_id)?.name || '';
    const readTime = calculateReadTime(post.content);

    return `
        <div class="featured-post">
            <div class="featured-image-wrapper">
                <img src="${post.image_url}" alt="${post.title}" class="featured-image">
                ${categoryName ? `<div class="featured-badge">${categoryName}</div>` : ''}
            </div>
            <div class="featured-content">
                <div class="featured-meta">
                    <div class="meta-item">
                        <svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5zM1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4H1z"/>
                        </svg>
                        ${formatDate(post.created_at)}
                    </div>
                    <div class="meta-item">
                        <svg width="14" height="14" fill="currentColor" viewBox="0 0 16 16">
                            <path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71V3.5z"/>
                            <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0z"/>
                        </svg>
                        ${readTime}
                    </div>
                </div>
                <h2 class="featured-title">${post.title}</h2>
                <p class="featured-excerpt">${post.excerpt || ''}</p>
                <div class="featured-actions">
                    <a href="/blog-post?slug=${post.slug}" class="btn-read-featured">
                        Ler Artigo Completo
                        <svg width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                            <path fill-rule="evenodd" d="M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8z"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    `;
}

// Render posts
function renderPosts(posts) {
    const grid = document.getElementById('blogGrid');
    const resultsCount = document.getElementById('resultsCount');

    if (!grid || !resultsCount) {
        console.error('Blog grid or results count element not found');
        return;
    }

    const count = posts.length;
    resultsCount.textContent = `Mostrando ${count} ${count === 1 ? 'artigo' : 'artigos'}`;

    if (posts.length === 0) {
        grid.innerHTML = `
            <div class="no-results">
                <h3>Nenhum artigo encontrado</h3>
                <p>Tente ajustar seus filtros de busca.</p>
                <button class="btn-clear" onclick="clearFilters()">Limpar Filtros</button>
            </div>
        `;
        return;
    }

    // Render all posts in 3 columns
    grid.innerHTML = posts.map((post, index) => {
        const categoryName = categories.find(c => c.id == post.category_id)?.name || '';
        const readTime = calculateReadTime(post.content);
        const delay = (index % 6) * 0.05;
        const isFeatured = post.featured == 1;

        return `
            <div class="blog-card" style="animation-delay: ${delay}s">
                <div class="blog-image-wrapper">
                    <img src="${post.image_url}" alt="${post.title}" class="blog-image">
                    ${isFeatured ? `<div class="blog-badge" style="background: #00b846;">Destaque</div>` : categoryName ? `<div class="blog-badge">${categoryName}</div>` : ''}
                </div>
                <div class="blog-content">
                    <div class="blog-meta">
                        <div class="meta-item">
                            <svg width="12" height="12" fill="currentColor" viewBox="0 0 16 16">
                                <path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5zM1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4H1z"/>
                            </svg>
                            ${formatDate(post.created_at)}
                        </div>
                        <div class="meta-item">
                            <svg width="12" height="12" fill="currentColor" viewBox="0 0 16 16">
                                <path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71V3.5z"/>
                                <path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0z"/>
                            </svg>
                            ${readTime}
                        </div>
                    </div>
                    <h3 class="blog-title">${post.title}</h3>
                    <p class="blog-excerpt">${post.excerpt || ''}</p>
                    <a href="/blog-post?slug=${post.slug}" class="btn-read-article">
                        Ler Artigo
                        <svg width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
                            <path fill-rule="evenodd" d="M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8z"/>
                        </svg>
                    </a>
                </div>
            </div>
        `;
    }).join('');
}

// Filter posts
function filterPosts() {
    const categoryId = document.getElementById('categoryFilter').value;
    const searchTerm = document.getElementById('searchInput').value.toLowerCase();

    let filtered = allPosts;

    if (categoryId) {
        filtered = filtered.filter(post => post.category_id == categoryId);
    }

    if (searchTerm) {
        filtered = filtered.filter(post =>
            post.title.toLowerCase().includes(searchTerm) ||
            (post.excerpt && post.excerpt.toLowerCase().includes(searchTerm)) ||
            (post.content && post.content.toLowerCase().includes(searchTerm))
        );
    }

    renderPosts(filtered);
}

// Clear filters
function clearFilters() {
    document.getElementById('categoryFilter').value = '';
    document.getElementById('searchInput').value = '';
    selectCategoryBadge('');
}

// Load more posts (placeholder)
function loadMorePosts() {
    alert('Todos os artigos foram carregados!');
}

// Event listeners
document.getElementById('categoryFilter')?.addEventListener('change', filterPosts);
document.getElementById('searchInput')?.addEventListener('input', filterPosts);

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    loadCategories();
    loadPosts();
});
