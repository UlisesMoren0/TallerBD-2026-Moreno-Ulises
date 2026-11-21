/* =============================================================================
   Filtros de tablas

   Cada control con data-filtra="id-de-la-tabla" filtra las filas de esa tabla:
     - un campo de texto busca en toda la fila (sin distinguir acentos ni mayúsculas)
     - un select con data-campo="estado" compara con el atributo data-estado de la fila

   El contador se escribe en el elemento con id="contador-id-de-la-tabla".
   La fila con la clase "vacio" se muestra cuando ninguna fila coincide.
   ========================================================================== */
(function () {
    'use strict';

    // Quita acentos y pasa a minúsculas para comparar
    function normalizar(texto) {
        return texto.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    }

    function iniciarTabla(idTabla) {
        var tabla = document.getElementById(idTabla);
        if (!tabla) { return; }

        var filas = Array.prototype.slice.call(tabla.querySelectorAll('tbody tr:not(.vacio)'));
        var filaVacia = tabla.querySelector('tr.vacio');
        var contador = document.getElementById('contador-' + idTabla);
        var controles = document.querySelectorAll('[data-filtra="' + idTabla + '"]');

        function filtrar() {
            var visibles = 0;

            filas.forEach(function (fila) {
                var coincide = true;

                controles.forEach(function (control) {
                    if (!coincide || !control.value) { return; }
                    if (control.dataset.campo) {
                        // Filtro por un atributo de la fila (estado, categoría, departamento...)
                        coincide = fila.dataset[control.dataset.campo] === control.value;
                    } else {
                        // Búsqueda de texto en toda la fila
                        coincide = normalizar(fila.textContent).indexOf(normalizar(control.value)) !== -1;
                    }
                });

                fila.hidden = !coincide;
                if (coincide) { visibles++; }
            });

            if (filaVacia) { filaVacia.hidden = visibles !== 0; }
            if (contador) {
                contador.textContent = 'Mostrando ' + visibles + ' de ' + filas.length + ' ' +
                    (contador.dataset.nombre || 'registros');
            }
        }

        controles.forEach(function (control) {
            control.addEventListener('input', filtrar);
        });
        filtrar();
    }

    // Una tabla por cada identificador distinto
    var tablas = {};
    document.querySelectorAll('[data-filtra]').forEach(function (control) {
        tablas[control.dataset.filtra] = true;
    });
    Object.keys(tablas).forEach(iniciarTabla);
})();
