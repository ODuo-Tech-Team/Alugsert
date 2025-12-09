// ===== FOOTER HTML TEMPLATE =====
function getFooterHTML() {
    const currentYear = new Date().getFullYear();

    return `<footer class="footer">
    <div class="container footer-container">
        <div class="footer-grid">
            <!-- Company Info -->
            <div class="footer-column">
                <img src="assets/images/logo.png" alt="Alug-Sert" class="footer-logo" onerror="this.src='assets/images/logo.png'">
                <p class="footer-description">
                    Locação e Venda de Equipamentos para Construção Civil e Indústria
                </p>
            </div>

            <!-- Quick Links -->
            <div class="footer-column">
                <h3 class="footer-title">Links Rápidos</h3>
                <ul class="footer-links">
                    <li><a href="/" class="footer-link">Home</a></li>
                    <li><a href="/sobre" class="footer-link">Sobre Nós</a></li>
                    <li><a href="/industria" class="footer-link">Indústria</a></li>
                    <li><a href="/civil" class="footer-link">Construção Civil</a></li>
                    <li><a href="/epis" class="footer-link">EPIs</a></li>
                    <li><a href="/insumos" class="footer-link">Insumos</a></li>
                    <li><a href="/contato" class="footer-link">Contato</a></li>
                    <li><a href="/blog" class="footer-link">Blog</a></li>
                </ul>
            </div>

            <!-- Unidades 1 e 2 -->
            <div class="footer-column">
                <!-- Unidade 1 -->
                <h3 class="footer-title">Unidade - Sertãozinho</h3>
                <ul class="footer-contact">
                    <li class="contact-item">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        <span>Av. Manoel Pavan, 109 - São João<br>Sertãozinho - SP, 14160-100</span>
                    </li>
                    <li class="contact-item">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                        </svg>
                        <a href="https://wa.link/6mco86">(16) 3945-9555</a>
                    </li>
                    <li class="contact-item">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                        </svg>
                        <a href="mailto:vendas@alugsert.com.br">vendas@alugsert.com.br</a>
                    </li>
                    <li class="contact-item">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>Segunda a Sexta: 8:00 às 18:00</span>
                    </li>
                </ul>

                <!-- Unidade 2 -->
                <h3 class="footer-title" style="margin-top: 2rem;">Unidade - Pontal</h3>
                <ul class="footer-contact">
                    <li class="contact-item">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        <span>Rua Elpídio Vicente, 429 - Centro<br>Pontal - SP, 14180-970</span>
                    </li>
                    <li class="contact-item">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"></path>
                        </svg>
                        <a href="https://wa.link/6mco86">(16) 99794-8749</a>
                    </li>
                    <li class="contact-item">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                        </svg>
                        <a href="mailto:vendas@alugsert.com.br">vendas@alugsert.com.br</a>
                    </li>
                    <li class="contact-item">
                        <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span>Segunda a Sexta: 8:00 às 18:00</span>
                    </li>
                </ul>
            </div>

            <!-- Redes Sociais -->
            <div class="footer-column">
                <h3 class="footer-title">Redes Sociais</h3>
                <div class="social-links">
                    <a href="https://www.facebook.com/AlugSert/" class="social-link" aria-label="Facebook" target="_blank">
                        <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                        </svg>
                    </a>
                    <a href="https://www.instagram.com/alugsert/" class="social-link" aria-label="Instagram" target="_blank">
                        <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zm0-2.163c-3.259 0-3.667.014-4.947.072-4.358.2-6.78 2.618-6.98 6.98-.059 1.281-.073 1.689-.073 4.948 0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98 1.281.058 1.689.072 4.948.072 3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98-1.281-.059-1.69-.073-4.949-.073zm0 5.838c-3.403 0-6.162 2.759-6.162 6.162s2.759 6.163 6.162 6.163 6.162-2.759 6.162-6.163c0-3.403-2.759-6.162-6.162-6.162zm0 10.162c-2.209 0-4-1.79-4-4 0-2.209 1.791-4 4-4s4 1.791 4 4c0 2.21-1.791 4-4 4zm6.406-11.845c-.796 0-1.441.645-1.441 1.44s.645 1.44 1.441 1.44c.795 0 1.439-.645 1.439-1.44s-.644-1.44-1.439-1.44z"/>
                        </svg>
                    </a>
                </div>
            </div>
        </div>

        <!-- Footer Bottom -->
        <div class="footer-bottom">
            <p class="copyright">&copy; ${currentYear} Alug-Sert. Todos os direitos reservados.</p>
        </div>
    </div>
</footer>`;
}

// ===== LOAD FOOTER DYNAMICALLY =====
function loadFooter() {
    // Find footer placeholder or append to body
    const footerPlaceholder = document.getElementById('footer-placeholder');

    if (footerPlaceholder) {
        footerPlaceholder.innerHTML = getFooterHTML();
    } else {
        document.body.insertAdjacentHTML('beforeend', getFooterHTML());
    }
}

// ===== LOAD FOOTER ON PAGE LOAD =====
document.addEventListener('DOMContentLoaded', loadFooter);
