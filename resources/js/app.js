import 'bootstrap/dist/js/bootstrap.bundle.min.js';

const reportStartForm = document.querySelector('#report-start-form');

if (reportStartForm) {
    const reportType = reportStartForm.querySelector('#report-type');
    const reportActions = {
        found: reportStartForm.dataset.foundAction,
        lost: reportStartForm.dataset.lostAction,
    };

    reportType.addEventListener('change', () => {
        reportStartForm.action = reportActions[reportType.value];
    });
}

document.querySelectorAll('[data-save-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const isSaved = button.getAttribute('aria-pressed') === 'true';
        const itemLabel = button.getAttribute('data-item-label') || 'barang';

        button.setAttribute('aria-pressed', String(!isSaved));
        button.setAttribute(
            'aria-label',
            isSaved ? `Simpan ${itemLabel}` : `Hapus ${itemLabel} dari daftar tersimpan`,
        );
        button.classList.toggle('is-saved', !isSaved);
    });
});
