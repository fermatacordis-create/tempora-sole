// Tempora: cuenta atrás de los exámenes. GNU GPL v3 or later.
(function() {
    'use strict';

    var bar = document.querySelector('.local-tempora');
    var main = document.querySelector('[role="main"]') || document.querySelector('#region-main');
    if (!bar) {
        return;
    }
    if (main) {
        main.insertBefore(bar, main.firstChild);
    }
    bar.classList.add('is-placed');

    // Manda la hora del campus, no la del dispositivo.
    var skew = Number(bar.dataset.now) * 1000 - Date.now();

    // Lo que se cierra vuelve a salir el último día: es cuando importa.
    function key(exam) {
        var last = Number(exam.dataset.until) * 1000 - Date.now() - skew < 864e5;
        return 'tempora-' + exam.dataset.id + (last ? '-last' : '');
    }
    function hidden(exam) {
        try {
            return localStorage.getItem(key(exam)) === '1';
        } catch (e) {
            return false;
        }
    }
    function refresh() {
        var more = bar.querySelector('.local-tempora-more');
        if (more && !more.querySelector('.local-tempora-exam:not([hidden])')) {
            more.hidden = true;
        }
        bar.hidden = !bar.querySelector('.local-tempora-exam:not([hidden])');
        // Si se cierra el primero, los demás quedan a la vista.
        if (more && !bar.hidden && bar.querySelector(':scope > .local-tempora-exam').hidden) {
            more.open = true;
        }
    }

    var exams = Array.prototype.slice.call(bar.querySelectorAll('.local-tempora-exam'));
    exams.forEach(function(exam) {
        var close = exam.querySelector('.local-tempora-close');
        exam.hidden = hidden(exam);
        close.hidden = false;
        close.addEventListener('click', function() {
            try {
                localStorage.setItem(key(exam), '1');
            } catch (e) {
                // Sin almacenamiento, se cierra solo en esta página.
            }
            exam.hidden = true;
            refresh();
        });
    });
    refresh();

    function tick() {
        var now = Date.now() + skew;
        exams.forEach(function(exam) {
            var left = Number(exam.dataset.until) * 1000 - now;
            if (left <= 0) {
                if (!exam.classList.contains('is-open')) {
                    if ('opens' in exam.dataset) {
                        exam.querySelector('.local-tempora-when').textContent = exam.querySelector('.local-tempora-when').dataset.open;
                        exam.classList.add('is-open');
                    } else {
                        exam.hidden = true;
                        refresh();
                    }
                }
                return;
            }
            // Pasada la medianoche, «mañana» ya es hoy.
            var when = exam.querySelector('.local-tempora-when');
            if (now >= Number(exam.dataset.midnight) * 1000 && when.textContent !== when.dataset.today) {
                when.textContent = when.dataset.today;
            }
            var minutes = Math.ceil(left / 6e4);
            var days = Math.floor(minutes / 1440);
            var hours = Math.floor(minutes % 1440 / 60);
            var pattern = days ? bar.dataset.days : hours ? bar.dataset.hours : bar.dataset.minutes;
            exam.querySelector('.local-tempora-left b').textContent =
                pattern.replace('%d', days).replace('%h', hours).replace('%m', minutes % 60);
        });
    }
    tick();
    setInterval(tick, 1000);
})();
