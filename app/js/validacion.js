// Validación en el navegador. Solo ayuda a quien captura: PHP vuelve a validar todo.
// data-validar en un form = se revisa antes de enviarse
// data-confirmar="texto" en un form = pide confirmación (bajas y eliminaciones)
// data-ahora en un datetime-local = se llena con la fecha y hora actual
(function () {
    'use strict';

    function mostrarError(control, mensaje) {
        var campo = control.closest('.campo');
        if (!campo) { return; }
        var error = campo.querySelector('.campo-error');
        if (!error) {
            error = document.createElement('p');
            error.className = 'campo-error';
            error.id = 'error-' + (control.id || control.name);
            campo.appendChild(error);
        }
        error.textContent = mensaje;
        control.setAttribute('aria-invalid', 'true');
        control.setAttribute('aria-describedby', error.id);
    }

    function limpiarError(control) {
        var campo = control.closest('.campo');
        var error = campo && campo.querySelector('.campo-error');
        if (error) { error.remove(); }
        control.removeAttribute('aria-invalid');
        control.removeAttribute('aria-describedby');
    }

    // La devolución prevista no puede ser antes del préstamo
    function validarFechas(formulario) {
        var inicio = formulario.querySelector('[name="fecha_prestamo"]');
        var fin = formulario.querySelector('[name="fecha_prevista_devolucion"]');
        if (!inicio || !fin) { return; }
        // AAAA-MM-DDThh:mm se puede comparar como texto
        if (inicio.value && fin.value && fin.value < inicio.value) {
            fin.setCustomValidity('La fecha prevista de devolución no puede ser anterior a la fecha del préstamo.');
        } else {
            fin.setCustomValidity('');
        }
    }

    function rellenarFechaActual() {
        document.querySelectorAll('input[data-ahora]').forEach(function (campo) {
            if (campo.value) { return; }
            var ahora = new Date();
            ahora.setMinutes(ahora.getMinutes() - ahora.getTimezoneOffset());
            campo.value = ahora.toISOString().slice(0, 16);
        });
    }

    function iniciarFormulario(formulario) {
        formulario.addEventListener('submit', function (evento) {
            validarFechas(formulario);

            var primerInvalido = null;
            formulario.querySelectorAll('input, select, textarea').forEach(function (control) {
                if (control.checkValidity()) {
                    limpiarError(control);
                } else {
                    mostrarError(control, control.validationMessage);
                    if (!primerInvalido) { primerInvalido = control; }
                }
            });

            // si algo está mal no se envía; si todo está bien el form sigue su camino a PHP
            if (primerInvalido) {
                evento.preventDefault();
                primerInvalido.focus();
            }
        });

        formulario.addEventListener('input', function (evento) {
            validarFechas(formulario);
            if (evento.target.checkValidity && evento.target.checkValidity()) {
                limpiarError(evento.target);
            }
        });
    }

    document.querySelectorAll('form[data-validar]').forEach(iniciarFormulario);

    document.querySelectorAll('form[data-confirmar]').forEach(function (formulario) {
        formulario.addEventListener('submit', function (evento) {
            if (!window.confirm(formulario.dataset.confirmar)) {
                evento.preventDefault();
            }
        });
    });

    rellenarFechaActual();
})();
