(() => {
    const adminList = document.querySelector('[data-admin-list]');

    adminList?.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-admin-action]');
        if (!button) {
            return;
        }
        const card = button.closest('[data-admin-card]');
        const action = button.dataset.adminAction;
        const data = { id: card.dataset.id };
        if (action === 'reject') {
            data.comment = prompt('Комментарий для автора объявления:', 'Нужно доработать описание или данные объекта.') || '';
        }
        if (action === 'delete' && !confirm('Удалить объявление окончательно?')) {
            return;
        }
        try {
            const payload = await window.TD.api(`/api/listings.php?action=${action}`, data);
            if (action === 'delete') {
                card.remove();
            } else {
                const status = card.querySelector('.status');
                status.textContent = payload.listing.status;
                status.className = `status status--${payload.listing.status}`;
            }
            window.TD.notify('Действие выполнено.', 'success');
        } catch (error) {
            window.TD.notify(error.message, 'error');
        }
    });

    document.querySelector('[data-admin-requests]')?.addEventListener('change', async (event) => {
        const select = event.target.closest('[data-request-status]');
        if (!select) {
            return;
        }
        const item = select.closest('[data-request-id]');
        try {
            await window.TD.api('/api/requests.php?action=status', {
                id: item.dataset.requestId,
                status: select.value,
            });
            window.TD.notify('Статус заявки обновлен.', 'success');
        } catch (error) {
            window.TD.notify(error.message, 'error');
        }
    });
})();
