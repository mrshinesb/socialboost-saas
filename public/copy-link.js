document.querySelectorAll('[data-copy-link]').forEach((button) => {
    const input = document.getElementById(button.dataset.copyLink);
    const status = button.closest('.share-link').querySelector('[role="status"]');
    button.hidden = false;
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(input.value);
            status.textContent = button.dataset.copyOk;
        } catch {
            input.focus();
            input.select();
            status.textContent = button.dataset.copyFallback;
        }
    });
});
