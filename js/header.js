// ===== HEADER HTML TEMPLATE =====
function getHeaderHTML() {
    return `<header class="header-fixed">
    <!-- Top Bar -->
    <div class="header-top">
        <div class="container">
            <div class="top-bar-content">
                <div class="top-bar-left">
                    <a href="https://wa.link/6mco86" class="top-bar-link">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                        </svg>
                        <span>(16) 3945 9555</span>
                    </a>
                    <a href="mailto:vendas@alugsert.com.br" class="top-bar-link email-link">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon">
                            <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                            <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                        </svg>
                        <span class="email-text">vendas@alugsert.com.br</span>
                    </a>
                </div>
                <div class="top-bar-right">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="icon">
                        <circle cx="12" cy="12" r="10"></circle>
                        <polyline points="12 6 12 12 16 14"></polyline>
                    </svg>
                    <span class="hours-text">Seg-Sex: 8-18h</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Header -->
    <div class="header-main">
        <div class="container">
            <div class="header-content">
                <!-- Logo -->
                <a class="logo-link" href="/">
                    <img src="assets/images/logo.png" alt="Alug-Sert" class="logo-img" onerror="this.src='https://via.placeholder.com/200x80?text=ALUGSERT'">
                </a>

                <!-- Desktop Navigation -->
                <nav class="nav-desktop">
                    <a class="nav-link" href="/">Home</a>
                    <a class="nav-link" href="/sobre">Sobre Nós</a>
                    <a class="nav-link" href="/industria">Indústria</a>
                    <a class="nav-link" href="/civil">Construção Civil</a>
                    <a class="nav-link" href="/epis">EPIs</a>
                    <a class="nav-link" href="/insumos">Insumos</a>
                    <a class="nav-link" href="/contato">Contato</a>
                    <a class="nav-link" href="/blog">Blog</a>
                    <a href="https://wa.link/6mco86" target="_blank" class="btn-quote" style="text-decoration: none;">Solicitar Orçamento</a>
                </nav>

                <!-- Mobile Menu Button -->
                <button class="menu-toggle" aria-label="Toggle menu">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="menu-icon">
                        <line x1="4" x2="20" y1="12" y2="12"></line>
                        <line x1="4" x2="20" y1="6" y2="6"></line>
                        <line x1="4" x2="20" y1="18" y2="18"></line>
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile Navigation -->
    <nav class="nav-mobile">
        <div class="mobile-menu-content">
            <a class="nav-link-mobile" href="/">Home</a>
            <a class="nav-link-mobile" href="/sobre">Sobre Nós</a>
            <a class="nav-link-mobile" href="/industria">Indústria</a>
            <a class="nav-link-mobile" href="/civil">Construção Civil</a>
            <a class="nav-link-mobile" href="/epis">EPIs</a>
            <a class="nav-link-mobile" href="/insumos">Insumos</a>
            <a class="nav-link-mobile" href="/contato">Contato</a>
            <a class="nav-link-mobile" href="/blog">Blog</a>
            <a href="https://wa.link/6mco86" target="_blank" class="btn-quote-mobile" style="text-decoration: none; display: block; text-align: center;">Solicitar Orçamento</a>
        </div>
    </nav>
</header>`;
}

// ===== LOAD HEADER DYNAMICALLY =====
function loadHeader() {
    // Insert header at the beginning of body
    document.body.insertAdjacentHTML('afterbegin', getHeaderHTML());

    // Initialize header functionality after loading
    initializeHeader();
}

// ===== INITIALIZE HEADER FUNCTIONALITY =====
function initializeHeader() {
    const menuToggle = document.querySelector('.menu-toggle');
    const navMobile = document.querySelector('.nav-mobile');
    const navLinksMobile = document.querySelectorAll('.nav-link-mobile');
    const quoteButtons = document.querySelectorAll('.btn-quote, .btn-quote-mobile');

    // Mobile menu toggle
    if (menuToggle && navMobile) {
        menuToggle.addEventListener('click', () => {
            navMobile.classList.toggle('active');

            // Animate menu icon
            const menuIcon = menuToggle.querySelector('.menu-icon');
            if (menuIcon) {
                menuIcon.style.transform = navMobile.classList.contains('active')
                    ? 'rotate(90deg)'
                    : 'rotate(0deg)';
            }
        });

        // Close menu when clicking on a link
        navLinksMobile.forEach(link => {
            link.addEventListener('click', () => {
                navMobile.classList.remove('active');
                const menuIcon = menuToggle.querySelector('.menu-icon');
                if (menuIcon) {
                    menuIcon.style.transform = 'rotate(0deg)';
                }
            });
        });

        // Close menu when clicking outside
        document.addEventListener('click', (e) => {
            if (!menuToggle.contains(e.target) && !navMobile.contains(e.target)) {
                navMobile.classList.remove('active');
                const menuIcon = menuToggle.querySelector('.menu-icon');
                if (menuIcon) {
                    menuIcon.style.transform = 'rotate(0deg)';
                }
            }
        });
    }

    // Quote buttons are now direct links to WhatsApp - no need for event listeners

    // Highlight active page in navigation
    highlightActivePage();

    // Add scroll effect to header
    addScrollEffect();
}

// ===== HIGHLIGHT ACTIVE PAGE =====
function highlightActivePage() {
    const currentPath = window.location.pathname;
    const navLinks = document.querySelectorAll('.nav-link, .nav-link-mobile');

    navLinks.forEach(link => {
        const linkPath = new URL(link.href).pathname;

        // Check if current page matches the link
        if (currentPath === linkPath ||
            (currentPath === '/' && linkPath === '/') ||
            (currentPath.includes(linkPath) && linkPath !== '/')) {
            link.style.color = 'var(--primary-color)';
            link.style.fontWeight = '700';
        }
    });
}

// ===== ADD SCROLL EFFECT =====
function addScrollEffect() {
    const header = document.querySelector('.header-fixed');
    let lastScroll = 0;

    window.addEventListener('scroll', () => {
        const currentScroll = window.pageYOffset;

        // Add shadow on scroll
        if (currentScroll > 50) {
            header.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.15)';
        } else {
            header.style.boxShadow = '0 2px 8px rgba(0, 0, 0, 0.1)';
        }

        lastScroll = currentScroll;
    });
}

// ===== LOAD HEADER ON PAGE LOAD =====
document.addEventListener('DOMContentLoaded', loadHeader);
