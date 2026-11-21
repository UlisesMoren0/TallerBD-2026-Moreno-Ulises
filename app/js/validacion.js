/* =============================================================================
   Validación básica de formularios

   Los formularios con el atributo data-demo se validan en el navegador.
   Como todavía no hay backend, en lugar de enviarse muestran un aviso.

   Atributos que reconoce:
     data-demo               activa esta validación en el formulario
     data-destino="x.html"   al ser válido, abre esa página (por ejemplo, el login)
     data-mensaje="texto"    texto del aviso cuando el formulario es válido
     data-ahora              en un campo datetime-local, lo rellena con la fecha y hora actual
     data-aviso="texto"      en un botón, muestra ese aviso al hacer clic
   ========================================================================== */
(function () {
    'use strict';

    /* ---- Aviso temporal en la esquina ---- */
    function mostrarAviso(texto) {
        var aviso = document.querySelector('.aviso');
        if (!aviso) {
            aviso = document.createElement('div');
            aviso.className = 'aviso';
            aviso.setAttribute('role', 'status');
            document.body.appendChild(aviso);
        }
        aviso.textContent = texto;
        aviso.hidden = false;
        clearTimeout(aviso.temporizador);
        aviso.temporizador = setTimeout(function () {
            aviso.hidden = true;
        }, 5000);
    }

    /* ---- Mensajes de error junto a cada campo ---- */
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

    /* ---- Regla de negocio: la devolución prevista no puede ser anterior al préstamo ---- */
    function validarFechas(formulario) {
        var inicio = formulario.querySelector('[name="fecha_prestamo"]');
        var fin = formulario.querySelector('[name="fecha_prevista_devolucion"]');
        if (!inicio || !fin) { return; }
        // El formato de datetime-local (AAAA-MM-DDThh:mm) se puede comparar como texto
        if (inicio.value && fin.value && fin.value < inicio.value) {
            fin.setCustomValidity('La fecha prevista de devolución no puede ser anterior a la fecha del préstamo.');
        } else {
            fin.setCustomValidity('');
        }
    }

    /* ---- Fecha y hora actual en los campos marcados con data-ahora ---- */
    function rellenarFechaActual() {
        document.querySelectorAll('input[data-ahora]').forEach(function (campo) {
            if (campo.value) { return; }
            var ahora = new Date();
            ahora.setMinutes(ahora.getMinutes() - ahora.getTimezoneOffset());
            campo.value = ahora.toISOString().slice(0, 16);
        });
    }

    /* ---- Validación al enviar ---- */
    function iniciarFormulario(formulario) {
        formulario.setAttribute('novalidate', '');

        formulario.addEventListener('submit', function (evento) {
            evento.preventDefault();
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

            if (primerInvalido) {
                primerInvalido.focus();
                return;
            }
            if (formulario.dataset.destino) {
                window.location.href = formulario.dataset.destino;
                return;
            }
            mostrarAviso(formulario.dataset.mensaje ||
                'Formulario válido. Todavía no está conectado a la base de datos.');
        });

        // Quita el error en cuanto el campo vuelve a ser válido
        formulario.addEventListener('input', function (evento) {
            validarFechas(formulario);
            if (evento.target.checkValidity && evento.target.checkValidity()) {
                limpiarError(evento.target);
            }
        });
    }

    document.querySelectorAll('form[data-demo]').forEach(iniciarFormulario);
    rellenarFechaActual();

    document.querySelectorAll('[data-aviso]').forEach(function (boton) {
        boton.addEventListener('click', function () {
            mostrarAviso(boton.dataset.aviso);
        });
    });
})();
