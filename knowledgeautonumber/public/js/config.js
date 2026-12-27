/**
 * Knowledge AutoNumber - GLPI plugin
 * Settings page: live preview of the number format and prefix validation.
 *
 * Printed by front/config.form.php through Html::scriptBlock(), which adds GLPI's CSP nonce
 * where GLPI enforces a Content-Security-Policy. Settings come from data-* attributes.
 */
(function () {
    document.querySelectorAll('form[data-kbn-config]').forEach(function (form) {
        const prefix_input = form.querySelector('[name="prefix"]');
        const digits_input = form.querySelector('[name="digits"]');
        if (!prefix_input || !digits_input) {
            return;
        }
        const separator = form.dataset.kbnSeparator;
        const example_value = parseInt(form.dataset.kbnExampleValue, 10);
        const next_value = parseInt(form.dataset.kbnNextValue, 10);
        const min_digits = parseInt(form.dataset.kbnMinDigits, 10);
        const max_digits = parseInt(form.dataset.kbnMaxDigits, 10);

        const build = function (value) {
            const prefix = prefix_input.value.trim().toUpperCase() || '??';
            let digits = parseInt(digits_input.value, 10);
            if (Number.isNaN(digits)) {
                digits = min_digits;
            }
            digits = Math.min(Math.max(digits, min_digits), max_digits);
            return prefix + separator + String(value).padStart(digits, '0');
        };
        const refresh = function () {
            form.querySelector('[data-kbn-example-new]').textContent = build(example_value);
            form.querySelector('[data-kbn-next]').textContent = build(next_value);
            prefix_input.classList.toggle('is-invalid', !/^[A-Za-z0-9]{2}$/.test(prefix_input.value.trim()));
        };

        prefix_input.setAttribute('pattern', '[A-Za-z0-9]{2}');
        prefix_input.setAttribute('minlength', '2');
        prefix_input.setAttribute('autocomplete', 'off');
        prefix_input.addEventListener('input', refresh);
        digits_input.addEventListener('input', refresh);
    });
})();
