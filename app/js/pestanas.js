/* =============================================================================
   Pestañas

   Estructura esperada:
     <div data-pestanas>
         <button role="tab" aria-controls="id-del-panel" aria-selected="true">...</button>
         <div id="id-del-panel" role="tabpanel">...</div>
     </div>

   - Clic o flechas izquierda y derecha para cambiar de pestaña.
   - Si la dirección termina en #id-del-panel (por ejemplo prestamos.html#vencidos),
     esa pestaña se abre al cargar la página.
   ========================================================================== */
(function () {
    'use strict';

    document.querySelectorAll('[data-pestanas]').forEach(function (contenedor) {
        var botones = Array.prototype.slice.call(contenedor.querySelectorAll('[role="tab"]'));
        var paneles = Array.prototype.slice.call(contenedor.querySelectorAll('[role="tabpanel"]'));

        function activar(boton, enfocar) {
            botones.forEach(function (b) {
                var activo = b === boton;
                b.setAttribute('aria-selected', activo ? 'true' : 'false');
                b.tabIndex = activo ? 0 : -1;
            });
            paneles.forEach(function (panel) {
                panel.hidden = panel.id !== boton.getAttribute('aria-controls');
            });
            if (enfocar) { boton.focus(); }
        }

        botones.forEach(function (boton, indice) {
            boton.addEventListener('click', function () { activar(boton); });

            boton.addEventListener('keydown', function (evento) {
                var siguiente = null;
                if (evento.key === 'ArrowRight') {
                    siguiente = botones[(indice + 1) % botones.length];
                } else if (evento.key === 'ArrowLeft') {
                    siguiente = botones[(indice - 1 + botones.length) % botones.length];
                }
                if (siguiente) {
                    evento.preventDefault();
                    activar(siguiente, true);
                }
            });
        });

        // Abrir la pestaña indicada en la dirección (#vencidos, por ejemplo)
        function abrirDesdeDireccion() {
            var destino = window.location.hash.slice(1);
            var inicial = botones.filter(function (b) {
                return b.getAttribute('aria-controls') === destino;
            })[0];
            if (inicial) { activar(inicial); }
        }
        abrirDesdeDireccion();
        window.addEventListener('hashchange', abrirDesdeDireccion);
    });
})();
