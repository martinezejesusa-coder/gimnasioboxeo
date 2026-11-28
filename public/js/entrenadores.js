/* ============================================================
   LÓGICA DEL MÓDULO DE ENTRENADORES
   v1.1 — Teléfono con país (detección bidireccional), Select2 clubes.
   ============================================================ */
(function ($) {
    'use strict';

    $(document).ready(function () {
        if ($('#entrenadorForm').length) {
            initFormEntrenador();
        }
    });

    function initFormEntrenador() {
        initTelefonoConPais();
        initSelect2Clubes();
        initResetConfirm();
    }

    // ------------------------------------------------------------
    // TELÉFONO CON CÓDIGO DE PAÍS
    // ------------------------------------------------------------
    function initTelefonoConPais() {
        var selectPais    = document.getElementById('selectPais');
        var inputTelefono = document.getElementById('inputTelefono');
        if (!selectPais || !inputTelefono) return;

        function normalizeCountryCode(code) {
            code = String(code || '').trim();
            if (!code) return '';
            return code.charAt(0) === '+' ? code : '+' + code;
        }

        function detectarPaisDesdeInput() {
            var tel = (inputTelefono.value || '').trim();
            var match = tel.match(/^\+(\d+)/);
            if (!match) return;

            var codigoTel = '+' + match[1];
            var mejorOpcion = null;
            var mejorLongitud = 0;

            Array.prototype.forEach.call(selectPais.options, function (opt) {
                var codigo = normalizeCountryCode(opt.dataset.codigo);
                if (!codigo || codigo === '+') return;
                if (codigoTel.indexOf(codigo) === 0 && codigo.length > mejorLongitud) {
                    mejorOpcion = opt;
                    mejorLongitud = codigo.length;
                }
            });

            if (mejorOpcion && selectPais.value !== mejorOpcion.value) {
                selectPais.value = mejorOpcion.value;
            }
        }

        // 1) Detección inicial al cargar (modo edición)
        detectarPaisDesdeInput();

        // 2) Detección EN VIVO mientras el usuario tipea
        var timerDeteccion = null;
        inputTelefono.addEventListener('input', function () {
            clearTimeout(timerDeteccion);
            timerDeteccion = setTimeout(detectarPaisDesdeInput, 150);
        });

        // 3) Al cambiar el select: prepend del código al input
        selectPais.addEventListener('change', function () {
            var codigo = normalizeCountryCode(this.options[this.selectedIndex].dataset.codigo);
            if (!codigo || codigo === '+') return;

            var valor = (inputTelefono.value || '').trim();

            if (valor === '') {
                inputTelefono.focus();
                return;
            }

            if (valor.charAt(0) === '+') {
                var m = valor.match(/^\+\d+\s+(.*)$/);
                if (m) {
                    inputTelefono.value = codigo + ' ' + m[1];
                    inputTelefono.focus();
                }
            } else {
                inputTelefono.value = codigo + ' ' + valor;
                inputTelefono.focus();
            }
        });
    }

    // ------------------------------------------------------------
    // SELECT2 PARA CLUBES (MÚLTIPLE)
    // ------------------------------------------------------------
    function initSelect2Clubes() {
        if (!$.fn.select2) {
            console.warn('[entrenadores.js] Select2 no disponible');
            return;
        }

        var selectClubes = document.getElementById('clubes');
        if (!selectClubes) return;

        $(selectClubes).select2({
            theme: 'bootstrap-5',
            width: '100%',
            language: 'es',
            placeholder: '🔍 Busca y selecciona clubes...',
            allowClear: true,
            closeOnSelect: false
        });
    }

    // ------------------------------------------------------------
    // CONFIRMACIÓN DE LIMPIAR
    // ------------------------------------------------------------
    function initResetConfirm() {
        var $form = $('#entrenadorForm');
        if (!$form.length) return;

        $form.find('button[type="reset"]')
            .off('click.entrenadoresReset')
            .on('click.entrenadoresReset', function (e) {
                if (!confirm('¿Estás seguro de que deseas limpiar todos los campos del formulario?')) {
                    e.preventDefault();
                }
            });
    }

})(jQuery);