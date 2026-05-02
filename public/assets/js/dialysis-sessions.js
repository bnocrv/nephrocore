/*
 * NephroCore - UX das sessões de diálise.
 *
 * Estes alertas ajudam visualmente, mas a validação obrigatória fica no PHP.
 */

document.addEventListener('DOMContentLoaded', function () {
    var form = document.querySelector('.js-dialysis-form');
    if (!form) return;

    var pre = form.querySelector('.js-pre-weight');
    var post = form.querySelector('.js-post-weight');
    var loss = form.querySelector('.js-weight-loss');
    var alerts = form.querySelector('.js-clinical-alerts');
    var sysStart = form.querySelector('.js-sys-start');
    var sysEnd = form.querySelector('.js-sys-end');
    var tempStart = form.querySelector('.js-temp-start');
    var tempEnd = form.querySelector('.js-temp-end');

    function numberFrom(input) {
        if (!input || input.value === '') return null;
        var value = parseFloat(input.value.replace(',', '.'));
        return Number.isNaN(value) ? null : value;
    }

    function render() {
        var preValue = numberFrom(pre);
        var postValue = numberFrom(post);
        if (preValue !== null && postValue !== null) {
            loss.textContent = 'Perda de peso: ' + (preValue - postValue).toFixed(2) + ' kg';
        } else {
            loss.textContent = 'Perda de peso: não calculada';
        }

        var messages = [];
        var startPressure = numberFrom(sysStart);
        var endPressure = numberFrom(sysEnd);
        var t1 = numberFrom(tempStart);
        var t2 = numberFrom(tempEnd);

        if (startPressure !== null && startPressure > 180) messages.push('Atenção: pressão sistólica inicial maior que 180.');
        if (endPressure !== null && endPressure < 90) messages.push('Atenção: pressão sistólica final menor que 90.');
        if ((t1 !== null && t1 > 37.8) || (t2 !== null && t2 > 37.8)) messages.push('Atenção: temperatura maior que 37.8°C.');

        alerts.innerHTML = messages.map(function (message) {
            return '<div class="alert alert-warning py-2 mb-2">' + message + '</div>';
        }).join('');
    }

    [pre, post, sysStart, sysEnd, tempStart, tempEnd].forEach(function (input) {
        if (input) input.addEventListener('input', render);
    });

    render();
});