/* NephroCore - Mascara simples para valores monetarios brasileiros. */
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.js-money').forEach(function (input) {
        input.addEventListener('input', function () {
            var digits = input.value.replace(/\D/g, '');
            if (digits === '') { input.value = ''; return; }
            var value = (parseInt(digits, 10) / 100).toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            input.value = value;
        });
    });
});