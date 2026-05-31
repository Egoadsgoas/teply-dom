(() => {
    const form = document.querySelector('[data-listing-form]');
    const ownerList = document.querySelector('[data-owner-list]');

    const cardHtml = (listing) => `
        <article class="owner-card" data-owner-card data-id="${window.TD.escape(listing.id)}"
            data-title="${window.TD.escape(listing.title)}"
            data-deal-type="${window.TD.escape(listing.dealType)}"
            data-type="${window.TD.escape(listing.type)}"
            data-price-rub="${window.TD.escape(listing.priceRub)}"
            data-rooms="${window.TD.escape(listing.rooms)}"
            data-area="${window.TD.escape(listing.area)}"
            data-floor="${window.TD.escape(listing.floor)}"
            data-total-floors="${window.TD.escape(listing.totalFloors)}"
            data-district="${window.TD.escape(listing.district)}"
            data-address="${window.TD.escape(listing.address)}"
            data-image="${window.TD.escape((listing.images || ['assets/images/apartment-1.jpg'])[0])}"
            data-description="${window.TD.escape(listing.description)}">
            <img src="/${window.TD.escape((listing.images || ['assets/images/apartment-1.jpg'])[0])}" alt="${window.TD.escape(listing.title)}">
            <div>
                <span class="status status--${window.TD.escape(listing.status)}">${window.TD.escape(listing.status)}</span>
                <h3>${window.TD.escape(listing.title)}</h3>
                <p>${window.TD.money(listing.priceRub)} · ${window.TD.escape(listing.district)}</p>
            </div>
            <div class="owner-card__actions">
                <button class="button button--ghost" type="button" data-edit-listing>Изменить</button>
                <button class="button button--danger" type="button" data-delete-listing>Удалить</button>
            </div>
        </article>`;

    const fillForm = (card) => {
        form.dataset.editingId = card.dataset.id;
        form.title.value = card.dataset.title || '';
        form.dealType.value = card.dataset.dealType || 'Продажа';
        form.type.value = card.dataset.type || 'Квартира';
        form.priceRub.value = card.dataset.priceRub || '';
        form.rooms.value = card.dataset.rooms || '';
        form.area.value = card.dataset.area || '';
        form.floor.value = card.dataset.floor || '';
        form.totalFloors.value = card.dataset.totalFloors || '';
        form.district.value = card.dataset.district || '';
        form.address.value = card.dataset.address || '';
        form.image.value = card.dataset.image || 'assets/images/apartment-1.jpg';
        form.description.value = card.dataset.description || '';
        form.querySelector('button[type="submit"]').textContent = 'Сохранить изменения';
        form.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const data = Object.fromEntries(new FormData(form).entries());
        const editingId = form.dataset.editingId;
        if (editingId) {
            data.id = editingId;
        }
        const action = editingId ? 'update' : 'create';
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        try {
            const payload = await window.TD.api(`/api/listings.php?action=${action}`, data);
            document.querySelector('[data-empty-owner]')?.remove();
            if (editingId) {
                document.querySelector(`[data-owner-card][data-id="${CSS.escape(editingId)}"]`)?.remove();
            }
            ownerList?.insertAdjacentHTML('afterbegin', cardHtml(payload.listing));
            form.reset();
            delete form.dataset.editingId;
            button.textContent = 'Отправить на модерацию';
            window.TD.notify(editingId ? 'Объявление обновлено и отправлено на модерацию.' : 'Объявление создано без перезагрузки.', 'success');
        } catch (error) {
            window.TD.notify(error.message, 'error');
        } finally {
            button.disabled = false;
        }
    });

    ownerList?.addEventListener('click', async (event) => {
        const card = event.target.closest('[data-owner-card]');
        if (!card) {
            return;
        }

        if (event.target.closest('[data-edit-listing]')) {
            fillForm(card);
            return;
        }

        if (!event.target.closest('[data-delete-listing]')) {
            return;
        }

        if (!confirm('Удалить объявление?')) {
            return;
        }
        try {
            await window.TD.api('/api/listings.php?action=delete', { id: card.dataset.id });
            card.remove();
            window.TD.notify('Объявление удалено без перезагрузки.', 'success');
        } catch (error) {
            window.TD.notify(error.message, 'error');
        }
    });

    document.querySelector('[data-request-list]')?.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-delete-request]');
        if (!button) {
            return;
        }
        const item = button.closest('[data-request-id]');
        try {
            await window.TD.api('/api/requests.php?action=delete', { id: item.dataset.requestId });
            item.remove();
            window.TD.notify('Заявка удалена.', 'success');
        } catch (error) {
            window.TD.notify(error.message, 'error');
        }
    });
})();
