// WhatsApp Floating Button Component
(function() {
    'use strict';

    // Criar botão do WhatsApp
    function createWhatsAppButton() {
        // Verificar se já existe
        if (document.getElementById('whatsapp-button')) {
            return;
        }

        // Criar o link
        const whatsappLink = document.createElement('a');
        whatsappLink.id = 'whatsapp-button';
        whatsappLink.href = 'https://wa.link/6mco86';
        whatsappLink.target = '_blank';
        whatsappLink.rel = 'noopener noreferrer';
        whatsappLink.setAttribute('aria-label', 'Fale conosco no WhatsApp');
        whatsappLink.className = 'whatsapp-float';

        // Criar ícone SVG do WhatsApp
        whatsappLink.innerHTML = `
            <svg viewBox="0 0 32 32" xmlns="http://www.w3.org/2000/svg">
                <path fill="currentColor" d="M16 0C7.164 0 0 7.164 0 16c0 2.825.736 5.476 2.022 7.774L0 32l8.448-2.016A15.934 15.934 0 0016 32c8.836 0 16-7.164 16-16S24.836 0 16 0zm8.068 22.784c-.352.99-2.048 1.853-2.796 1.963-.748.11-1.453.345-4.888-1.019-4.36-1.728-7.144-6.145-7.362-6.425-.218-.28-1.78-2.37-1.78-4.52 0-2.15 1.128-3.206 1.528-3.645.4-.44.871-.55 1.162-.55.29 0 .582.003.837.015.268.013.627-.102.98.748.353.85 1.204 2.94 1.31 3.154.105.214.175.463.035.742-.14.28-.21.454-.418.699-.207.245-.436.547-.623.733-.208.207-.425.43-.183.844.243.414 1.081 1.783 2.322 2.888 1.597 1.422 2.941 1.865 3.36 2.074.42.21.665.175.91-.105.245-.28 1.05-1.225 1.33-1.645.28-.42.56-.35.945-.21.385.14 2.444 1.153 2.864 1.363.42.21.7.315.802.49.102.175.102 1.015-.25 2.005z"/>
            </svg>
            <span class="whatsapp-tooltip">Fale conosco</span>
        `;

        // Adicionar ao body
        document.body.appendChild(whatsappLink);

        // Animação de entrada
        setTimeout(() => {
            whatsappLink.classList.add('show');
        }, 500);
    }

    // Inicializar quando o DOM estiver pronto
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', createWhatsAppButton);
    } else {
        createWhatsAppButton();
    }
})();
