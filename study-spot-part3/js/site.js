// Browser validation helps students catch mistakes before the PHP check.
const summary = document.getElementById('error-summary');
if (summary) summary.focus();
const form = document.querySelector('[data-validate]');
if (form) {
    form.addEventListener('submit', (event) => {
        const description = form.elements.description;
        if (description.value.trim().length < 20) {
            event.preventDefault();
            description.setCustomValidity('Please write at least 20 characters about this spot.');
            description.reportValidity();
        }
    });
    form.elements.description.addEventListener('input', (event) => event.target.setCustomValidity(''));
}
