<?php

/**
 * Komponen footer - Royal Midnight Gold Edition
 * Memuat toast dengan desain elegan dan helper JavaScript
 */
?>

<!-- Toast Container: Diposisikan di area yang tidak mengganggu navigasi -->
<div id="toastContainer" class="fixed bottom-6 right-6 z-[100] flex flex-col gap-3 pointer-events-none"></div>

<!-- Style Khusus untuk Animasi Toast Mewah -->
<style>
    @keyframes slideInGold {
        from {
            transform: translateX(100%) scale(0.9);
            opacity: 0;
        }

        to {
            transform: translateX(0) scale(1);
            opacity: 1;
        }
    }

    @keyframes slideOutGold {
        from {
            transform: translateX(0) scale(1);
            opacity: 1;
        }

        to {
            transform: translateX(120%) scale(0.9);
            opacity: 0;
        }
    }

    .animate-toast-in {
        animation: slideInGold 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
    }

    .animate-toast-out {
        animation: slideOutGold 0.3s ease-in forwards;
    }
</style>

<script>
    /**
     * Menampilkan Toast dengan tema Royal Midnight Gold
     */
    function showToast(message, type = 'success', duration = 4000) {
        const container = document.getElementById('toastContainer');
        const toast = document.createElement('div');

        // Pemetaan Warna & Icon sesuai tema Midnight Gold
        let config = {
            bg: 'bg-slate-900',
            border: 'border-amber-500/50',
            text: 'text-white',
            accent: 'text-amber-500',
            icon: '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>'
        };

        if (type === 'error') {
            config.border = 'border-red-500/50';
            config.accent = 'text-red-500';
            config.icon = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>';
        } else if (type === 'warning') {
            config.border = 'border-amber-600/50';
            config.accent = 'text-amber-600';
            config.icon = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>';
        }

        // Assembly Class Toast
        toast.className = `${config.bg} ${config.text} border-l-4 ${config.border} min-w-[300px] px-5 py-4 rounded-2xl shadow-[0_10px_30px_rgba(0,0,0,0.3)] flex items-center gap-4 pointer-events-auto animate-toast-in`;

        toast.innerHTML = `
        <div class="${config.accent} shrink-0">${config.icon}</div>
        <div class="flex-1">
            <p class="text-xs uppercase tracking-widest font-black opacity-50 mb-0.5">${type}</p>
            <p class="text-sm font-semibold">${message}</p>
        </div>
        <button onclick="this.parentElement.remove()" class="text-slate-500 hover:text-white transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18"></path><path d="m6 6 12 12"></path></svg>
        </button>
    `;

        container.appendChild(toast);

        setTimeout(() => {
            toast.classList.replace('animate-toast-in', 'animate-toast-out');
            setTimeout(() => toast.remove(), 300);
        }, duration);
    }

    // Integrasi Flash Message PHP
    <?php
    $flash_type = $_SESSION['flash_type'] ?? '';
    $flash_message = $_SESSION['flash_message'] ?? '';
    unset($_SESSION['flash_type'], $_SESSION['flash_message']);
    ?>
    <?php if ($flash_message !== ''): ?>
        document.addEventListener('DOMContentLoaded', () => {
            showToast('<?php echo addslashes($flash_message); ?>', '<?php echo addslashes($flash_type); ?>');
        });
    <?php endif; ?>

    /**
     * Helper Modal dengan efek Fade-In Smooth
     */
    function openModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex', 'animate-[fadeIn_0.2s_ease-out]');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.replace('animate-[fadeIn_0.2s_ease-out]', 'animate-[fadeOut_0.2s_ease-in]');
            setTimeout(() => {
                modal.classList.add('hidden');
                modal.classList.remove('flex', 'animate-[fadeOut_0.2s_ease-in]');
                document.body.style.overflow = '';
            }, 200);
        }
    }

    // Event Listeners Utama
    document.addEventListener('click', (e) => {
        if (e.target.classList.contains('modal-backdrop')) {
            const modal = e.target.closest('[id$="Modal"]');
            if (modal) closeModal(modal.id);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const openModal = document.querySelector('[id$="Modal"]:not(.hidden)');
            if (openModal) closeModal(openModal.id);
        }
    });

    // Dropdown positioning helper
    function clampDropdownPanel(panel) {
        if (!panel) return;
        panel.style.left = '';
        panel.style.right = '0px';
        requestAnimationFrame(() => {
            const margin = 16;
            const rect = panel.getBoundingClientRect();
            let shift = 0;
            if (rect.right > window.innerWidth - margin) shift -= rect.right - (window.innerWidth - margin);
            if (rect.left + shift < margin) shift += margin - (rect.left + shift);
            panel.style.transform = shift !== 0 ? `translateX(${shift}px)` : 'none';
        });
    }

    document.querySelectorAll('details').forEach((details) => {
        details.addEventListener('toggle', () => {
            const panel = details.querySelector('.js-dropdown-panel');
            if (details.open) clampDropdownPanel(panel);
        });
    });
</script>

</body>

</html>