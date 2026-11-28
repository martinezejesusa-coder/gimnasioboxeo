/* ============================================================
   LÓGICA DEL MÓDULO DE CATEGORÍAS
   v1.0 — Validación cruzada peso_max > peso_min.
   ============================================================ */
(function ($) {
    'use strict';

    $(document).ready(function () {
        if ($('#formCategoria').length) {
            initFormCategoria();
        }
    });

    function initFormCategoria() {
        initPesosCruzados();
    }

    /**
     * Actualiza dinámicamente el `min` del campo peso_max para que sea
     * siempre > peso_min. validaciones.js lo usa automáticamente.
     */
    function initPesosCruzados() {
        var min = document.getElementById('peso_min');
        var max = document.getElementById('peso_max');
        if (!min || !max) return;

        function actualizarMinMax() {
            var valorMin = parseFloat(min.value);

            if (isNaN(valorMin)) {
                max.removeAttribute('data-min-dinamico');
                max.setAttribute('min', '0');
            } else {
                var nuevoMin = (valorMin + 0.01).toFixed(2);
                max.setAttribute('min', nuevoMin);
                max.setAttribute('data-min-dinamico', nuevoMin);
            }

            if (max.value !== '' && typeof window.revalidarCampo === 'function') {
                window.revalidarCampo(max);
            }
        }

        min.addEventListener('input', actualizarMinMax);
        min.addEventListener('change', actualizarMinMax);

        // Ejecutar al cargar (por si estamos editando)
        actualizarMinMax();
    }

})(jQuery);