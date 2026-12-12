<?php
// includes/footer.php
?>
    </main>
</div>

<!-- Global Toast Container -->
<div id="toast-container" class="fixed top-5 right-5 z-50 flex flex-col gap-3 pointer-events-none"></div>

<script>
function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    
    const styles = {
        success: 'bg-slate-900 text-white border-l-4 border-emerald-500',
        error: 'bg-slate-900 text-white border-l-4 border-red-500',
        info: 'bg-slate-900 text-white border-l-4 border-indigo-500'
    };
    
    const icons = {
        success: '<i class="fa-solid fa-circle-check text-emerald-400 text-lg"></i>',
        error: '<i class="fa-solid fa-circle-exclamation text-red-400 text-lg"></i>',
        info: '<i class="fa-solid fa-circle-info text-indigo-400 text-lg"></i>'
    };

    toast.className = `pointer-events-auto flex items-center gap-3 px-4 py-3.5 rounded-xl shadow-xl text-sm font-medium transform translate-x-full opacity-0 transition-all duration-300 ${styles[type] || styles.success}`;
    toast.innerHTML = `${icons[type] || icons.success}<span>${message}</span>`;

    container.appendChild(toast);

    // Trigger slide-in animation
    requestAnimationFrame(() => {
        toast.classList.remove('translate-x-full', 'opacity-0');
    });

    // Auto dismiss after 3.5 seconds
    setTimeout(() => {
        toast.classList.add('translate-x-full', 'opacity-0');
        setTimeout(() => toast.remove(), 300);
    }, 3500);
}

// Auto-trigger toast from URL query parameters & clean URL
document.addEventListener('DOMContentLoaded', () => {
    const url = new URL(window.location.href);
    const messages = {
        added: 'Product added successfully!',
        updated: 'Product updated successfully!',
        deleted: 'Record deleted successfully!',
        billed: 'Invoice generated! Successfully.'
    };
    for (const [key, msg] of Object.entries(messages)) {
        if (url.searchParams.get(key) === '1') {
            showToast(msg, 'success');
            url.searchParams.delete(key);
            window.history.replaceState({}, document.title, url.pathname);
        }
    }
});
</script>
</body>
</html>