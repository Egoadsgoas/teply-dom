(() => {
    document.addEventListener('click', async (event) => {
        const favoriteButton = event.target.closest('.favorite-toggle');
        if (!favoriteButton) {
            return;
        }
        event.preventDefault();
        const listingId = favoriteButton.dataset.listingId;
        if (!listingId) {
            return;
        }
        try {
            const payload = await window.TD.api('/api/favorites.php?action=toggle', { listingId });
            favoriteButton.classList.toggle('is-active', payload.favorite);
            if (!favoriteButton.classList.contains('icon-button')) {
                favoriteButton.textContent = payload.favorite ? 'В избранном' : 'Добавить в избранное';
            }
            window.TD.notify(payload.favorite ? 'Добавлено в избранное.' : 'Удалено из избранного.', 'success');
        } catch (error) {
            if (String(error.message).includes('Требуется вход')) {
                window.TD.notify('Войдите, чтобы пользоваться избранным.', 'error');
                setTimeout(() => location.href = '/auth.php', 900);
                return;
            }
            window.TD.notify(error.message, 'error');
        }
    });

    const grid = document.querySelector('[data-listing-grid]');
    document.querySelectorAll('[data-view]').forEach((button) => {
        button.addEventListener('click', () => {
            document.querySelectorAll('[data-view]').forEach((item) => item.classList.remove('is-active'));
            button.classList.add('is-active');
            grid?.classList.toggle('is-list', button.dataset.view === 'list');
        });
    });

    const filterForm = document.querySelector('[data-filter-form]');
    filterForm?.querySelectorAll('select').forEach((select) => {
        select.addEventListener('change', () => filterForm.requestSubmit());
    });
})();
