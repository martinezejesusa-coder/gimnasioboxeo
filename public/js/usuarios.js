/* ============================================================
   LÓGICA DEL MÓDULO DE USUARIOS
   v1.0 — Toggle password, medidor de fortaleza, sincronización
           de required en edición, confirmación de reset.
   ============================================================ */
(function ($) {
    'use strict';

    $(document).ready(function () {
        if ($('#usuarioForm').length) {
            initFormUsuario();
        }
    });

    function initFormUsuario() {
        initTogglePassword();
        initMedidorFortaleza();
        initSincronizarPassword();
        initResetConfirm();
    }

    // ------------------------------------------------------------
    // TOGGLE VER / OCULTAR CONTRASEÑA
    // ------------------------------------------------------------
    function initTogglePassword() {
        function setup(btnId, inputId, iconId) {
            var btn   = document.getElementById(btnId);
            var input = document.getElementById(inputId);
            var icon  = document.getElementById(iconId);
            if (!btn || !input || !icon) return;

            btn.addEventListener('click', function () {
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.className = 'bi bi-eye-slash';
                } else {
                    input.type = 'password';
                    icon.className = 'bi bi-eye';
                }
            });
        }
        setup('togglePass',        'passwordInput',        'eyeIcon');
        setup('togglePassConfirm', 'passwordConfirmInput', 'eyeIconConfirm');
    }

    // ------------------------------------------------------------
    // MEDIDOR DE FORTALEZA DE LA CONTRASEÑA
    // ------------------------------------------------------------
    function initMedidorFortaleza() {
        var passwordInput    = document.getElementById('passwordInput');
        var strengthContainer = document.getElementById('strengthContainer');
        var strengthBar      = document.getElementById('strengthBar');
        var strengthText     = document.getElementById('strengthText');
        var reqList          = document.getElementById('reqList');
        if (!passwordInput || !strengthBar || !strengthText) return;

        function evaluarFortaleza(pass) {
            var checks = {
                len:     pass.length >= 8,
                upper:   /[A-Z]/.test(pass),
                lower:   /[a-z]/.test(pass),
                num:     /[0-9]/.test(pass),
                special: /[^A-Za-z0-9]/.test(pass),
                long:    pass.length >= 12
            };
            var score = 0;
            if (checks.len)     score++;
            if (checks.upper)   score++;
            if (checks.lower)   score++;
            if (checks.num)     score++;
            if (checks.special) score++;
            if (checks.long)    score++;
            return { score: score, checks: checks };
        }

        passwordInput.addEventListener('input', function () {
            var val = this.value;

            if (val.length === 0) {
                if (strengthContainer) strengthContainer.style.display = 'none';
                if (reqList)           reqList.style.display = 'none';
                return;
            }

            if (strengthContainer) strengthContainer.style.display = 'block';
            if (reqList)           reqList.style.display = 'block';

            var r = evaluarFortaleza(val);

            ['len', 'upper', 'lower', 'num'].forEach(function (req) {
                var li = reqList.querySelector('[data-req="' + req + '"]');
                if (!li) return;
                var label = li.textContent.trim().replace(/^.\s*/, '');
                if (r.checks[req]) {
                    li.className = 'small text-success';
                    li.innerHTML = '<i class="bi bi-check-circle-fill"></i> ' + label;
                } else {
                    li.className = 'small text-muted';
                    li.innerHTML = '<i class="bi bi-circle"></i> ' + label;
                }
            });

            var pct, cls, txt;
            if      (r.score <= 2) { pct = 25;  cls = 'bg-danger';  txt = '🔴 Débil'; }
            else if (r.score === 3) { pct = 50;  cls = 'bg-warning'; txt = '🟡 Aceptable'; }
            else if (r.score === 4) { pct = 75;  cls = 'bg-info';    txt = '🔵 Buena'; }
            else if (r.score === 5) { pct = 90;  cls = 'bg-success'; txt = '🟢 Fuerte'; }
            else                    { pct = 100; cls = 'bg-success'; txt = '💪 Excelente'; }

            strengthBar.style.width = pct + '%';
            strengthBar.className   = 'progress-bar ' + cls;
            strengthText.textContent = txt;
            strengthText.className   = 'd-block mt-1 ' + (r.score <= 2 ? 'text-danger' : r.score <= 3 ? 'text-warning' : 'text-success');
        });
    }

    // ------------------------------------------------------------
    // SINCRONIZAR REQUIRED / REVALIDAR EN MODO EDICIÓN
    // En edición: password es opcional.
    // Si el usuario escribe algo en password → confirm pasa a required.
    // Si vacía password → confirm se limpia y pierde required.
    // ------------------------------------------------------------
    function initSincronizarPassword() {
        var passwordInput        = document.getElementById('passwordInput');
        var passwordConfirmInput = document.getElementById('passwordConfirmInput');
        var form                 = document.getElementById('usuarioForm');
        if (!passwordInput || !passwordConfirmInput || !form) return;

        var isEdit = form.dataset.isEdit === '1';
        if (!isEdit) return; // En modo "Nuevo" ambos son always required

        // Al tipear password
        passwordInput.addEventListener('input', function () {
            if (this.value.length > 0) {
                passwordConfirmInput.setAttribute('required', 'required');
            } else {
                passwordConfirmInput.removeAttribute('required');
                passwordConfirmInput.value = '';
                passwordConfirmInput.classList.remove('is-valid', 'is-invalid');
            }
            if (typeof window.revalidarCampo === 'function') {
                window.revalidarCampo(passwordConfirmInput);
            }
        });

        // Al tipear confirm: revalidar coincidencia
        passwordConfirmInput.addEventListener('input', function () {
            if (typeof window.revalidarCampo === 'function') {
                window.revalidarCampo(passwordConfirmInput);
            }
        });
    }

    // ------------------------------------------------------------
    // CONFIRMACIÓN DE LIMPIAR
    // ------------------------------------------------------------
    function initResetConfirm() {
        var $form = $('#usuarioForm');
        if (!$form.length) return;

        $form.find('button[type="reset"]')
            .off('click.usuariosReset')
            .on('click.usuariosReset', function (e) {
                if (!confirm('¿Estás seguro de que deseas limpiar todos los campos del formulario?')) {
                    e.preventDefault();
                }
            });
    }

})(jQuery);