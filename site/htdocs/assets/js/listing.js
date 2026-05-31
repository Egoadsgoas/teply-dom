(() => {
    document.querySelectorAll('[data-gallery-thumb]').forEach((thumb) => {
        thumb.addEventListener('click', () => {
            const main = document.querySelector('[data-gallery-main]');
            if (main) {
                main.src = thumb.dataset.galleryThumb;
            }
        });
    });

    const requestForm = document.querySelector('[data-request-form]');
    requestForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const data = Object.fromEntries(new FormData(requestForm).entries());
        const button = requestForm.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            await window.TD.api('/api/requests.php?action=create', data);
            requestForm.reset();
            window.TD.notify('Заявка на просмотр сохранена.', 'success');
        } catch (error) {
            window.TD.notify(error.message, 'error');
        } finally {
            button.disabled = false;
        }
    });
})();
