/*
 * NephroCore - Máscaras do módulo de pacientes.
 *
 * As máscaras ajudam na digitação, mas a validação principal continua no PHP.
 */

document.addEventListener('DOMContentLoaded', function () {
    function onlyDigits(value) {
        return value.replace(/\D/g, '');
    }

    function maskCpf(value) {
        return onlyDigits(value)
            .slice(0, 11)
            .replace(/(\d{3})(\d)/, '$1.$2')
            .replace(/(\d{3})(\d)/, '$1.$2')
            .replace(/(\d{3})(\d{1,2})$/, '$1-$2');
    }

    function maskCep(value) {
        return onlyDigits(value)
            .slice(0, 8)
            .replace(/(\d{5})(\d)/, '$1-$2');
    }

    function maskPhone(value) {
        var digits = onlyDigits(value).slice(0, 11);

        if (digits.length <= 10) {
            return digits
                .replace(/(\d{2})(\d)/, '($1) $2')
                .replace(/(\d{4})(\d)/, '$1-$2');
        }

        return digits
            .replace(/(\d{2})(\d)/, '($1) $2')
            .replace(/(\d{5})(\d)/, '$1-$2');
    }

    document.querySelectorAll('.js-cpf').forEach(function (input) {
        input.addEventListener('input', function () {
            input.value = maskCpf(input.value);
        });
    });

    document.querySelectorAll('.js-cep').forEach(function (input) {
        input.addEventListener('input', function () {
            input.value = maskCep(input.value);
        });
    });

    document.querySelectorAll('.js-phone').forEach(function (input) {
        input.addEventListener('input', function () {
            input.value = maskPhone(input.value);
        });
    });
});