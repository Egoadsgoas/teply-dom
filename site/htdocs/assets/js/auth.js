(() => {
    const forms = document.querySelectorAll('[data-auth-form]');

    forms.forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const action = form.dataset.authForm;
            const data = Object.fromEntries(new FormData(form).entries());
            const button = form.querySelector('button[type="submit"]');
            button.disabled = true;
            try {
                await window.TD.api(`/api/auth.php?action=${action}`, data);
                window.TD.notify('Готово, открываю кабинет.', 'success');
                setTimeout(() => location.href = '/dashboard.php', 500);
            } catch (error) {
                window.TD.notify(error.message, 'error');
            } finally {
                button.disabled = false;
            }
        });
    });
})();
