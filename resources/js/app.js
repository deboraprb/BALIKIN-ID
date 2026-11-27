import 'bootstrap/dist/js/bootstrap.bundle.min.js';

document.querySelectorAll('[data-save-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const isSaved = button.getAttribute('aria-pressed') === 'true';
        const itemLabel = button.getAttribute('data-item-label') || 'item';

        button.setAttribute('aria-pressed', String(!isSaved));
        button.setAttribute(
            'aria-label',
            isSaved ? `Save ${itemLabel}` : `Remove ${itemLabel} from saved items`,
        );
        button.classList.toggle('is-saved', !isSaved);
    });
});
