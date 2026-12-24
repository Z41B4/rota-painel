document.querySelectorAll('[data-abrir]').forEach(button => {
    button.addEventListener('click', () => document.getElementById(button.dataset.abrir).showModal());
});
document.querySelectorAll('[data-fechar]').forEach(button => {
    button.addEventListener('click', () => button.closest('dialog').close());
});
document.querySelector('[data-reabrir]')?.showModal();
document.querySelector('[data-enviar]')?.addEventListener('change', event => event.target.form.requestSubmit());
document.querySelectorAll('dialog form').forEach(form => {
    form.addEventListener('submit', () => { form.querySelector('.primary').disabled = true; });
});
