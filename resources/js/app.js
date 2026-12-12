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
