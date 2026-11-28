/* ============================================================
   LÓGICA DEL MÓDULO DE REPORTES
   v1.0 — AJAX con filtros, renderizado dinámico, DataTable y PDF.
   ============================================================ */
(function () {
    'use strict';

    var form, resultadosContainer, loadingOverlay;
    var ultimaPeticion = null;
    var timeoutDebounce = null;
    var dataTableInstance = null;
    var ordenActual = { columna: '', direccion: '' };

    var MAPEO_COLUMNAS = {
        0: '', 1: 'cedula', 2: 'nombre', 3: 'club', 4: 'nivel',
        5: 'victorias', 6: 'derrotas', 7: 'empates', 8: 'total', 9: 'winrate'
    };

    document.addEventListener('DOMContentLoaded', function () {
        form = document.getElementById('reporteForm');
        resultadosContainer = document.getElementById('resultadosContainer');
        loadingOverlay = document.getElementById('loadingOverlay');

        if (!form || !resultadosContainer) return;

        initFormulario();
        initRadiosTipo();
        initSelect2Filtros();
        initDataTableExistente();
        initListenersFiltros();
    });

    // ============================================================
    // FORM: evitar submit nativo
    // ============================================================
    function initFormulario() {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            e.stopPropagation();
            return false;
        });
    }

    // ============================================================
    // RADIOS DE TIPO: recargan la página para mostrar filtros
    // ============================================================
    function initRadiosTipo() {
        document.querySelectorAll('input[name="tipo"]').forEach(function (radio) {
            radio.addEventListener('change', function () {
                window.location.href = '?c=reportes&a=index&tipo=' + this.value;
            });
        });
    }

    // ============================================================
    // SELECT2: aplicar en los <select> de filtros
    // ============================================================
    function initSelect2Filtros() {
        if (!window.jQuery || !jQuery.fn || !jQuery.fn.select2) return;

        ['#id_categoria', '#id_club'].forEach(function (sel) {
            var $el = jQuery(sel);
            if (!$el.length) return;
            if ($el.hasClass('select2-hidden-accessible')) return;

            $el.select2({
                theme: 'bootstrap-5',
                width: '100%',
                language: 'es',
                placeholder: '🔍 Buscar...',
                allowClear: true
            });

            $el.on('select2:select select2:clear', function () {
                cargarReporteDebounce();
            });
        });
    }

    // ============================================================
    // LISTENERS: min/max/rango
    // ============================================================
    function initListenersFiltros() {
        var minInput = document.getElementById('min');
        var maxInput = document.getElementById('max');
        if (minInput) minInput.addEventListener('change', cargarReporteDebounce);
        if (maxInput) maxInput.addEventListener('change', cargarReporteDebounce);

        var btnRango = document.getElementById('btnAplicarRango');
        if (btnRango) btnRango.addEventListener('click', cargarReporte);

        // Fallback: si Select2 NO cargó, los <select> nativos disparan change
        ['id_categoria', 'id_club'].forEach(function (id) {
            var el = document.getElementById(id);
            if (!el) return;
            el.addEventListener('change', function () {
                if (!window.jQuery || !jQuery(el).hasClass('select2-hidden-accessible')) {
                    cargarReporteDebounce();
                }
            });
        });
    }

    // ============================================================
    // DATATABLE: si ya hay tabla en el DOM (carga inicial SSR)
    // ============================================================
    function initDataTableExistente() {
        if (!document.getElementById('tablaReporte')) return;
        if (!window.jQuery || !jQuery.fn.DataTable) return;
        inicializarDataTable();
    }

    // ============================================================
    // DEBOUNCE
    // ============================================================
    function cargarReporteDebounce() {
        clearTimeout(timeoutDebounce);
        timeoutDebounce = setTimeout(cargarReporte, 250);
    }

    // ============================================================
    // CARGA AJAX
    // ============================================================
    function cargarReporte() {
        var params = obtenerParametros();
        var tipo = params.get('tipo');

        if (!tipo) {
            resultadosContainer.innerHTML = estadoBienvenida();
            return;
        }

        if (tipo === 'atletas_categoria' && !params.get('id_categoria')) return;
        if (tipo === 'atletas_club'      && !params.get('id_club'))      return;

        params.set('c', 'reportes');
        params.set('a', 'ajax');

        if (ultimaPeticion) ultimaPeticion.abort();
        loadingOverlay.classList.add('active');
        resultadosContainer.classList.add('loading');

        var controller = new AbortController();
        ultimaPeticion = controller;

        fetch('index.php?' + params.toString(), {
            signal: controller.signal,
            headers: { 'Accept': 'application/json' }
        })
            .then(function (response) {
                if (!response.ok) throw new Error('Error HTTP ' + response.status);
                var ct = response.headers.get('content-type') || '';
                if (ct.indexOf('application/json') === -1) {
                    return response.text().then(function (txt) {
                        throw new Error('Respuesta no es JSON: ' + txt.substring(0, 200));
                    });
                }
                return response.json();
            })
            .then(function (data) {
                if (data.status === 'error') throw new Error(data.message || 'Error');
                renderizarResultados(data);

                var nuevaUrl = window.location.pathname + '?' + params.toString();
                window.history.pushState({}, '', nuevaUrl);
            })
            .catch(function (error) {
                if (error.name === 'AbortError') return;
                console.error('[reportes.js] Error:', error);
                resultadosContainer.innerHTML =
                    '<div class="alert alert-danger">' +
                    '<i class="bi bi-exclamation-triangle"></i> Error: ' + escapeHtml(error.message) +
                    '</div>';
            })
            .finally(function () {
                ultimaPeticion = null;
                loadingOverlay.classList.remove('active');
                resultadosContainer.classList.remove('loading');
            });
    }

    // Exponer para botón "Aplicar"
    window.cargarReporte = cargarReporte;

    // ============================================================
    // PARÁMETROS
    // ============================================================
    function obtenerParametros() {
        var formData = new FormData(form);
        var params = new URLSearchParams();
        for (var par of formData.entries()) {
            var k = par[0], v = par[1];
            if (v !== '' && v !== null) params.append(k, v);
        }
        if (ordenActual.columna) {
            params.set('orden_columna', ordenActual.columna);
            params.set('orden_direccion', ordenActual.direccion);
        }
        return params;
    }

    // ============================================================
    // RENDER
    // ============================================================
    function renderizarResultados(data) {
        if (!data.datos || data.datos.length === 0) {
            resultadosContainer.innerHTML = estadoVacio();
            return;
        }

        var totalV = 0, totalD = 0, totalE = 0, totalComb = 0;
        data.datos.forEach(function (a) {
            totalV    += parseInt(a.victorias) || 0;
            totalD    += parseInt(a.derrotas) || 0;
            totalE    += parseInt(a.empates) || 0;
            totalComb += parseInt(a.total_combates) || 0;
        });
        var winRateGlobal = totalComb > 0 ? Math.round((totalV / totalComb) * 1000) / 10 : 0;

        var html = '<div class="row g-3 mb-4">';
        html += tarjetaResumen('primary', 'people-fill',   data.total,         'Atletas');
        html += tarjetaResumen('success', 'trophy-fill',   totalV,             'Victorias');
        html += tarjetaResumen('danger',  'x-circle-fill', totalD,             'Derrotas');
        html += tarjetaResumen('info',    'fire',          winRateGlobal + '%', 'Win Rate Global');
        html += '</div>';

        html += '<div class="report-header mb-3">';
        html += '<div class="report-header-left">';
        html += '<h4 class="report-title"><i class="bi bi-file-earmark-bar-graph text-danger"></i> ' + escapeHtml(data.titulo) + '</h4>';
        html += '<span class="report-badge">' + data.total + ' registros</span>';
        html += '</div>';
        html += '<div class="report-header-right">';
        html += '<button type="button" class="btn btn-danger btn-export" id="btnExportarAjax"><i class="bi bi-file-pdf"></i><span>Exportar PDF</span></button>';
        html += '</div>';
        html += '</div>';

        html += '<div class="card report-card"><div class="card-body p-0"><div class="table-responsive">';
        html += '<table class="table report-table mb-0" id="tablaReporte">';
        html += '<thead><tr>';
        html += '<th class="text-center" style="width:50px;">#</th>';
        html += '<th>Cédula</th><th>Atleta</th><th>Club</th>';
        html += '<th class="text-center">Nivel</th>';
        html += '<th class="text-center">V</th><th class="text-center">D</th>';
        html += '<th class="text-center">E</th><th class="text-center">Total</th>';
        html += '<th class="text-center" style="width:120px;">Win Rate</th>';
        html += '</tr></thead><tbody>';

        data.datos.forEach(function (a, idx) {
            var total     = parseInt(a.total_combates) || 0;
            var victorias = parseInt(a.victorias) || 0;
            var derrotas  = parseInt(a.derrotas) || 0;
            var empates   = parseInt(a.empates) || 0;
            var winRate   = total > 0 ? Math.round((victorias / total) * 1000) / 10 : 0;
            var nivel     = a.nivel_calculado || 'Novato';

            var nivelClass = nivel === 'Novato' ? 'secondary'
                : nivel === 'Intermedio' ? 'primary'
                : nivel === 'Avanzado' ? 'warning' : 'danger';
            var winRateClass = winRate >= 70 ? 'success' : (winRate >= 40 ? 'warning' : 'danger');
            var iniciales = ((a.pnombre || ' ').charAt(0) + (a.papellido || ' ').charAt(0)).toUpperCase();

            html += '<tr class="report-row">';
            html += '<td class="text-center" data-order="' + (idx + 1) + '"><span class="row-number">' + (idx + 1) + '</span></td>';
            html += '<td data-order="' + escapeHtml(a.cedula) + '"><span class="cedula-text">' + escapeHtml(a.cedula) + '</span></td>';
            html += '<td data-order="' + escapeHtml(a.pnombre + ' ' + a.papellido) + '">'
                  + '<div class="atleta-cell"><div class="atleta-avatar">' + iniciales + '</div>'
                  + '<div class="atleta-info"><strong>' + escapeHtml(a.pnombre + ' ' + a.papellido) + '</strong></div></div></td>';
            html += '<td data-order="' + escapeHtml(a.nombre_club || 'Sin club') + '">'
                  + '<span class="club-text"><i class="bi bi-building text-muted"></i> ' + escapeHtml(a.nombre_club || 'Sin club') + '</span></td>';
            html += '<td class="text-center" data-order="' + nivel + '"><span class="badge badge-level bg-' + nivelClass + '">' + escapeHtml(nivel) + '</span></td>';
            html += '<td class="text-center" data-order="' + victorias + '"><span class="stat-badge stat-win">' + victorias + '</span></td>';
            html += '<td class="text-center" data-order="' + derrotas + '"><span class="stat-badge stat-loss">' + derrotas + '</span></td>';
            html += '<td class="text-center" data-order="' + empates + '"><span class="stat-badge stat-draw">' + empates + '</span></td>';
            html += '<td class="text-center" data-order="' + total + '"><span class="total-badge">' + total + '</span></td>';
            html += '<td class="text-center" data-order="' + winRate + '"><div class="win-rate-container">'
                  + '<div class="win-rate-bar"><div class="win-rate-fill bg-' + winRateClass + '" style="width:' + winRate + '%"></div></div>'
                  + '<span class="win-rate-text text-' + winRateClass + '">' + winRate + '%</span></div></td>';
            html += '</tr>';
        });

        html += '</tbody></table></div></div></div>';
        resultadosContainer.innerHTML = html;

        inicializarDataTable();
        bindBotonExportar();
    }

    // ============================================================
    // DATATABLE
    // ============================================================
    function inicializarDataTable() {
        if (!window.jQuery || !jQuery.fn || !jQuery.fn.DataTable) return;

        if (dataTableInstance) {
            try { dataTableInstance.destroy(); } catch (e) {}
            dataTableInstance = null;
        }
        if (jQuery.fn.DataTable.isDataTable('#tablaReporte')) {
            jQuery('#tablaReporte').DataTable().destroy();
        }

        dataTableInstance = jQuery('#tablaReporte').DataTable({
            language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
            pageLength: 10,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Todos']],
            order: [],
            responsive: true,
            autoWidth: false,
            dom: '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>rt<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>'
        });

        dataTableInstance.on('order.dt', function () {
            var order = dataTableInstance.order();
            if (order && order.length > 0) {
                ordenActual.columna   = MAPEO_COLUMNAS[order[0][0]] || '';
                ordenActual.direccion = order[0][1].toUpperCase();
            } else {
                ordenActual.columna   = '';
                ordenActual.direccion = '';
            }
        });
    }

    // ============================================================
    // EXPORTAR (PDF)
    // ============================================================
    function bindBotonExportar() {
        var btn = document.getElementById('btnExportarAjax');
        if (!btn) return;
        btn.addEventListener('click', function () {
            var params = obtenerParametros();
            params.set('c', 'reportes');
            params.set('a', 'exportar');
            window.open('index.php?' + params.toString(), '_blank');
        });
    }

    // ============================================================
    // TEMPLATES
    // ============================================================
    function tarjetaResumen(color, icono, valor, label) {
        return '<div class="col-md-3"><div class="stat-card stat-card-' + color + '">'
             + '<div class="stat-icon"><i class="bi bi-' + icono + '"></i></div>'
             + '<div class="stat-content"><div class="stat-value">' + valor + '</div>'
             + '<div class="stat-label">' + label + '</div></div></div></div>';
    }

    function estadoVacio() {
        return '<div class="empty-state">'
             + '<div class="empty-state-icon"><i class="bi bi-inbox"></i></div>'
             + '<h4>No hay resultados</h4>'
             + '<p>No se encontraron atletas que coincidan con los filtros seleccionados.</p>'
             + '</div>';
    }

    function estadoBienvenida() {
        return '<div class="welcome-state">'
             + '<div class="welcome-icon"><i class="bi bi-file-earmark-bar-graph"></i></div>'
             + '<h4>Selecciona un tipo de reporte</h4>'
             + '<p>Elige una de las opciones de arriba para comenzar</p>'
             + '</div>';
    }

    function escapeHtml(text) {
        if (text === null || text === undefined) return '';
        return String(text).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

})();