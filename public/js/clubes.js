/* ============================================================
   LÓGICA DEL MÓDULO DE CLUBES
   v1.0 — Geografía AJAX, teléfono con país, preview de logo.
   ============================================================ */
(function ($) {
    'use strict';

    $(document).ready(function () {
        if ($('#formClub').length) {
            initFormClub();
        }
    });

    function initFormClub() {
        initGeografia();
        initTelefonoConPais();
        initLogoPreview();
        initResetConfirm();
    }

    // ------------------------------------------------------------
    // GEOGRAFÍA: estado → municipio → parroquia (cascada AJAX)
    // ------------------------------------------------------------
    function initGeografia() {
        var form          = document.getElementById('formClub');
        var selectEstado    = document.getElementById('selectEstado');
        var selectMunicipio = document.getElementById('selectMunicipio');
        var selectParroquia = document.getElementById('selectParroquia');
        if (!form || !selectEstado || !selectMunicipio || !selectParroquia) return;

        var idEstadoActual    = form.dataset.idEstado    || '';
        var idMunicipioActual = form.dataset.idMunicipio || '';
        var idParroquiaActual = form.dataset.idParroquia || '';

        async function cargarMunicipios(idEstado, idMunicipioSeleccionado) {
            selectMunicipio.innerHTML = '<option value="">-- Seleccionar municipio --</option>';
            selectParroquia.innerHTML = '<option value="">-- Seleccionar parroquia --</option>';
            selectParroquia.disabled  = true;

            if (!idEstado) {
                selectMunicipio.disabled = true;
                return;
            }

            try {
                var res = await fetch('?c=clubes&a=municipiosAjax&id_estado=' + encodeURIComponent(idEstado));
                var municipios = await res.json();
                selectMunicipio.disabled = false;

                municipios.forEach(function (m) {
                    var opt = document.createElement('option');
                    opt.value = m.id_municipio;
                    opt.textContent = m.nombre_municipio;
                    if (idMunicipioSeleccionado && idMunicipioSeleccionado == m.id_municipio) {
                        opt.selected = true;
                    }
                    selectMunicipio.appendChild(opt);
                });

                if (idMunicipioSeleccionado) {
                    await cargarParroquias(idMunicipioSeleccionado, idParroquiaActual);
                }
            } catch (e) {
                console.error('[clubes.js] Error cargando municipios:', e);
            }
        }

        async function cargarParroquias(idMunicipio, idParroquiaSeleccionada) {
            selectParroquia.innerHTML = '<option value="">-- Seleccionar parroquia --</option>';
            if (!idMunicipio) { selectParroquia.disabled = true; return; }

            try {
                var res = await fetch('?c=clubes&a=parroquiasAjax&id_municipio=' + encodeURIComponent(idMunicipio));
                var parroquias = await res.json();
                selectParroquia.disabled = false;

                parroquias.forEach(function (p) {
                    var opt = document.createElement('option');
                    opt.value = p.id_parroquia;
                    opt.textContent = p.nombre_parroquia;
                    if (idParroquiaSeleccionada && idParroquiaSeleccionada == p.id_parroquia) {
                        opt.selected = true;
                    }
                    selectParroquia.appendChild(opt);
                });
            } catch (e) {
                console.error('[clubes.js] Error cargando parroquias:', e);
            }
        }

        // Cambio de estado → recargar municipios, reset parroquia
        selectEstado.addEventListener('change', function () {
            cargarMunicipios(this.value, null);
        });

        // Cambio de municipio → recargar parroquias
        selectMunicipio.addEventListener('change', function () {
            cargarParroquias(this.value, null);
        });

        // Pre-carga inicial si estamos en edición (o re-render tras error)
        if (idEstadoActual) {
            cargarMunicipios(idEstadoActual, idMunicipioActual);
        } else {
            selectMunicipio.disabled = true;
            selectParroquia.disabled = true;
        }

        // Reset del form: limpiar municipio y parroquia dinámicos
        form.querySelector('button[type="reset"]')?.addEventListener('click', function () {
            setTimeout(function () {
                selectMunicipio.innerHTML = '<option value="">-- Seleccionar municipio --</option>';
                selectParroquia.innerHTML = '<option value="">-- Seleccionar parroquia --</option>';
                selectMunicipio.disabled = true;
                selectParroquia.disabled = true;
            }, 0);
        });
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

        // Detección inicial
        detectarPaisDesdeInput();

        // Detección en vivo (debounce 150ms)
        var timer = null;
        inputTelefono.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(detectarPaisDesdeInput, 150);
        });

        // Cambio de país → prepend al input
        selectPais.addEventListener('change', function () {
            var codigo = normalizeCountryCode(this.options[this.selectedIndex].dataset.codigo);
            if (!codigo || codigo === '+') return;

            var valor = (inputTelefono.value || '').trim();
            if (valor === '') { inputTelefono.focus(); return; }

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
    // PREVIEW DE LOGO + QUITAR SELECCIÓN
    // ------------------------------------------------------------
    function initLogoPreview() {
        var logoInput   = document.getElementById('logoInput');
        var logoPreview = document.getElementById('logoPreview');
        var previewImg  = document.getElementById('previewImg');
        var logoActual  = document.getElementById('logoActual');
        var btnQuitar   = document.getElementById('btnQuitarLogo');
        if (!logoInput || !logoPreview) return;

        logoInput.addEventListener('change', function () {
            var file = this.files && this.files[0];
            if (!file) {
                ocultarPreview();
                return;
            }
            var reader = new FileReader();
            reader.onload = function (ev) {
                previewImg.src = ev.target.result;
                logoPreview.style.display = 'block';
                if (logoActual) logoActual.style.display = 'none';
            };
            reader.readAsDataURL(file);
        });

        btnQuitar?.addEventListener('click', function (e) {
            e.preventDefault();
            logoInput.value = '';
            logoInput.files = null;
            ocultarPreview();
            if (logoActual) logoActual.style.display = 'block';
        });

        function ocultarPreview() {
            previewImg.src = '';
            logoPreview.style.display = 'none';
            if (logoActual) logoActual.style.display = 'block';
        }
    }

    // ------------------------------------------------------------
    // CONFIRMACIÓN DE LIMPIAR
    // ------------------------------------------------------------
    function initResetConfirm() {
        var $form = $('#formClub');
        if (!$form.length) return;

        $form.find('button[type="reset"]')
            .off('click.clubesReset')
            .on('click.clubesReset', function (e) {
                if (!confirm('¿Estás seguro de que deseas limpiar todos los campos del formulario?')) {
                    e.preventDefault();
                }
            });
    }

})(jQuery);