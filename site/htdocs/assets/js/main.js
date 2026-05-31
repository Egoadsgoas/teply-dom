(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const toast = document.querySelector('[data-toast]');

    window.TD = {
        csrf,
        async api(url, data = {}) {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrf,
                },
                body: JSON.stringify({ ...data, csrf }),
            });
            const payload = await response.json().catch(() => ({ ok: false, error: 'Ошибка ответа сервера.' }));
            if (!response.ok || !payload.ok) {
                throw new Error(payload.error || 'Запрос не выполнен.');
            }
            return payload;
        },
        notify(message, type = 'info') {
            if (!toast) {
                return;
            }
            toast.textContent = message;
            toast.style.background = type === 'error' ? '#b42318' : type === 'success' ? '#2d6a4f' : '#102a43';
            toast.classList.add('is-visible');
            clearTimeout(window.__toastTimer);
            window.__toastTimer = setTimeout(() => toast.classList.remove('is-visible'), 3200);
        },
        escape(value) {
            return String(value ?? '').replace(/[&<>"']/g, (char) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;',
            })[char]);
        },
        money(value) {
            return new Intl.NumberFormat('ru-RU').format(Number(value || 0)) + ' ₽';
        },
    };

    const navToggle = document.querySelector('[data-nav-toggle]');
    const mainNav = document.querySelector('[data-main-nav]');
    const headerActions = document.querySelector('.header-actions');
    navToggle?.addEventListener('click', () => {
        mainNav?.classList.toggle('is-open');
        headerActions?.classList.toggle('is-open');
    });

    const scrollTop = document.querySelector('[data-scroll-top]');
    window.addEventListener('scroll', () => {
        scrollTop?.classList.toggle('is-visible', window.scrollY > 500);
    }, { passive: true });
    scrollTop?.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

    document.querySelectorAll('[data-tabs]').forEach((tabs) => {
        const buttons = [...tabs.querySelectorAll('[data-tab-target]')];
        const activate = (name) => {
            buttons.forEach((button) => button.classList.toggle('is-active', button.dataset.tabTarget === name));
            document.querySelectorAll('[data-auth-form]').forEach((form) => {
                form.classList.toggle('is-active', form.dataset.authForm === name);
            });
        };
        buttons.forEach((button) => button.addEventListener('click', () => activate(button.dataset.tabTarget)));
        if (location.hash === '#register') {
            activate('register');
        }
    });
})();
