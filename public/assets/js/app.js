document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-currency]').forEach((input) => {
        input.addEventListener('blur', () => {
            const value = Number(input.value);
            if (Number.isFinite(value) && value >= 0) {
                input.value = Math.round(value * 100) / 100;
            }
        });
    });
});
