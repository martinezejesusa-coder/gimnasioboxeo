/* ============================================================
   LÓGICA DEL MÓDULO DE ATLETAS
   v2.2 — Añadido: quitar archivos seleccionados + quitar foto nueva
   ============================================================ */
(function ($) {
    'use strict';

    $(document).ready(function () {
        if ($('#tablaAtletas').length) {
            initTablaAtletas();
        }
        if ($('#atletaForm').length) {
            initFormAtleta();
        }
    });

    // ============================================================
    // INDEX: DataTables server-side
    // ============================================================
    function initTablaAtletas() {
        var rol = window.ROL_USUARIO || 'Consulta';

        var table = $('#tablaAtletas').DataTable({
            processing: true,
            serverSide: true,
            ajax: {
                url: 'index.php?c=atletas&a=ajaxListar',
                type: 'POST',
                data: function (d) {
                    d.club      = $('#filtroClub').val()      || '';
                    d.categoria = $('#filtroCategoria').val() || '';
                    d.activo    = $('#filtroActivo').val()    || '';
                }
            },
            columns: [
                { data: 'foto', orderable: false, render: function (data) {
                    if (!data) return '<div class="text-center"><i class="bi bi-person-circle text-secondary fs-4"></i></div>';
                    return '<div class="text-center"><img src="' + (window.BASE_URL || '') + data +
                           '" class="rounded-circle" style="width:36px;height:36px;object-fit:cover;"></div>';
                }},
                { data: 'cedula' },
                { data: 'pnombre', render: function (d, t, row) {
                    return row.pnombre + ' ' + row.papellido;
                }},
                { data: 'nombre_club',      defaultContent: '-' },
                { data: 'nombre_categoria', defaultContent: '-' },
                { data: 'nivel_calculado', className: 'text-center', render: function (data) {
                    var color = 'secondary';
                    if (data === 'Intermedio') color = 'primary';
                    else if (data === 'Avanzado') color = 'warning text-dark';
                    else if (data === 'Experto') color = 'danger';
                    return '<span class="badge bg-' + color + '">' + (data || 'Novato') + '</span>';
                }},
                { data: null, orderable: false, className: 'text-center', render: function (d, t, row) {
                    var v   = parseInt(row.victorias) || 0;
                    var e   = parseInt(row.empates)   || 0;
                    var der = parseInt(row.derrotas)  || 0;
                    return '<span class="badge bg-success">'   + v   + 'V</span> ' +
                           '<span class="badge bg-secondary">' + e   + 'E</span> ' +
                           '<span class="badge bg-danger">'    + der + 'D</span>';
                }},
                { data: 'id_atleta', orderable: false, className: 'text-center', render: function (data) {
                    var b = '<div class="d-flex justify-content-center gap-1 flex-wrap">';
                    b += '<a class="btn btn-sm btn-info" href="?c=atletas&a=ver&id=' + data + '" title="Ver"><i class="bi bi-eye"></i></a>';
                    if (rol !== 'Consulta') {
                        b += '<a class="btn btn-sm btn-warning" href="?c=atletas&a=form&id=' + data + '" title="Editar"><i class="bi bi-pencil"></i></a>';
                    }
                    if (rol === 'Administrador') {
                        b += '<a class="btn btn-sm btn-outline-danger" href="?c=atletas&a=eliminar&id=' + data +
                             '" onclick="return confirm(\'¿Desactivar atleta?\')" title="Desactivar"><i class="bi bi-person-x"></i></a>';
                    }
                    return b + '</div>';
                }}
            ],
            order: [[1, 'asc']],
            pageLength: 10,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'Todos']],
            responsive: true,
            autoWidth: false,
            language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/es-ES.json' },
            dom: "<'row align-items-center mb-3'<'col-sm-12 col-md-8'B><'col-sm-12 col-md-4'f>>" +
                 "<'row'<'col-12'tr>>" +
                 "<'row align-items-center mt-3'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
            buttons: [
                { extend: 'copy',  text: '<i class="bi bi-files"></i> Copiar',  className: 'btn btn-sm btn-outline-dark' },
                { extend: 'excel', text: '<i class="bi bi-file-earmark-excel"></i> Excel', className: 'btn btn-sm btn-outline-success' },
                { extend: 'pdf',   text: '<i class="bi bi-file-earmark-pdf"></i> PDF',     className: 'btn btn-sm btn-outline-danger' },
                { extend: 'print', text: '<i class="bi bi-printer"></i> Imprimir',         className: 'btn btn-sm btn-outline-primary' }
            ]
        });

        $('#filtroClub, #filtroCategoria, #filtroActivo')
            .off('change.atletasFiltros')
            .on('change.atletasFiltros', function () { table.ajax.reload(); });
        $('#btnFiltrar')
            .off('click.atletasFiltrar')
            .on('click.atletasFiltrar', function (e) {
                e.preventDefault();
                table.ajax.reload();
            });
    }

    // ============================================================
    // FORM
    // ============================================================
    function initFormAtleta() {
        initDropZone();
        initFotoPreview();
        initEdadCalculator();
    }

    // ------------------------------------------------------------
    // DROPZONE — con gestión de archivos (agregar / quitar)
    // ------------------------------------------------------------
    function initDropZone() {
        var $dropZone = $('#dropZone');
        var $input    = $('#documentosInput');
        var $lista    = $('#listaDocumentos');
        if (!$dropZone.length || !$input.length) return;

        // Array persistente de archivos seleccionados
        var archivos = [];

        // ⚠️ Guard anti-recursión (el input está dentro del dropzone)
        $dropZone.off('click.atletasDrop').on('click.atletasDrop', function (e) {
            if (e.target === $input[0]) return;
            if ($(e.target).closest('button').length) return; // ignorar clics en botones internos
            $input[0].click();
        });

        $dropZone
            .off('dragover.atletasDrop dragenter.atletasDrop')
            .on('dragover.atletasDrop dragenter.atletasDrop', function (e) {
                e.preventDefault();
                e.stopPropagation();
                $(this).addClass('drag-over');
            });
        $dropZone
            .off('dragleave.atletasDrop dragend.atletasDrop drop.atletasDrop')
            .on('dragleave.atletasDrop dragend.atletasDrop drop.atletasDrop', function (e) {
                e.preventDefault();
                e.stopPropagation();
                $(this).removeClass('drag-over');
            });
        $dropZone.off('drop.atletasDrop').on('drop.atletasDrop', function (e) {
            var files = e.originalEvent.dataTransfer.files;
            if (files && files.length) {
                agregarArchivos(files);
            }
        });

        // Selección vía diálogo
        $input.off('change.atletasDrop').on('change.atletasDrop', function () {
            if (this.files && this.files.length) {
                agregarArchivos(this.files);
            }
        });

        // Limpiar TODOS los handlers previos UNA SOLA VEZ
        $lista.off('click.atletasDrop');

        // Quitar archivo individual (delegación de eventos)
        $lista.on('click.atletasDrop', '.btn-remove-doc', function (e) {
            e.preventDefault();
            e.stopPropagation();
            var idx = parseInt($(this).data('idx'), 10);
            if (isNaN(idx) || idx < 0 || idx >= archivos.length) return;
            archivos.splice(idx, 1);
            sincronizarInput();
            renderLista();
        });

        // Quitar todos
        $lista.on('click.atletasDrop', '.btn-clear-docs', function (e) {
            e.preventDefault();
            e.stopPropagation();
            archivos = [];
            sincronizarInput();
            renderLista();
        });

        function agregarArchivos(fileList) {
            for (var i = 0; i < fileList.length; i++) {
                // Evitar duplicados por nombre+tamaño
                var dup = archivos.some(function (f) {
                    return f.name === fileList[i].name && f.size === fileList[i].size;
                });
                if (!dup) archivos.push(fileList[i]);
            }
            sincronizarInput();
            renderLista();
        }

        /**
         * Reconstruye el FileList del input usando DataTransfer.
         * Fallback silencioso si no está disponible.
         */
        function sincronizarInput() {
            try {
                var dt = new DataTransfer();
                archivos.forEach(function (f) { dt.items.add(f); });
                $input[0].files = dt.files;
            } catch (e) {
                console.warn('[atletas.js] DataTransfer no disponible', e);
            }
        }

        function renderLista() {
            $lista.empty();
            if (!archivos.length) {
                $lista.html(
                    '<div class="alert alert-secondary py-2 mb-0">' +
                        '<i class="bi bi-inbox"></i> No hay archivos seleccionados.' +
                    '</div>'
                );
                return;
            }

            var html = '<div class="alert alert-info py-2 mb-0">' +
                '<div class="d-flex justify-content-between align-items-center mb-2">' +
                    '<strong><i class="bi bi-paperclip"></i> ' + archivos.length + ' archivo(s) seleccionado(s):</strong>' +
                    '<button type="button" class="btn btn-sm btn-outline-danger btn-clear-docs">' +
                        '<i class="bi bi-x-circle"></i> Quitar todos' +
                    '</button>' +
                '</div>' +
                '<ul class="mb-0 list-unstyled">';

            for (var i = 0; i < archivos.length; i++) {
                var f  = archivos[i];
                var kb = Math.round(f.size / 1024);
                html += '<li class="d-flex justify-content-between align-items-center py-1 border-bottom">' +
                    '<span class="text-truncate me-2" title="' + escapeHtml(f.name) + '">' +
                        '<i class="bi bi-file-earmark"></i> ' + escapeHtml(f.name) +
                        ' <small class="text-muted">(' + kb + ' KB)</small>' +
                    '</span>' +
                    '<button type="button" class="btn btn-sm btn-outline-danger btn-remove-doc" ' +
                        'data-idx="' + i + '" title="Quitar este archivo">' +
                        '<i class="bi bi-x-lg"></i>' +
                    '</button>' +
                '</li>';
            }
            html += '</ul></div>';
            $lista.html(html);
        }
    }

    // ------------------------------------------------------------
    // FOTO — preview + quitar
    // ------------------------------------------------------------
    function initFotoPreview() {
        var $input   = $('#fotoInput');
        var $preview = $('#fotoPreview');
        var $img     = $('#fotoPreviewImg');
        var $actual  = $('#fotoActual');
        if (!$input.length || !$preview.length) return;

        $input.off('change.atletasFoto').on('change.atletasFoto', function () {
            var file = this.files && this.files[0];
            if (!file) { ocultarPreview(); return; }
            var reader = new FileReader();
            reader.onload = function (e) {
                $img.attr('src', e.target.result);
                $preview.show();
                if ($actual.length) $actual.addClass('d-none'); // ocultar "foto actual"
            };
            reader.readAsDataURL(file);
        });

        // Botón "Quitar foto seleccionada"
        $preview.off('click.atletasFoto').on('click.atletasFoto', '.btn-remove-foto', function (e) {
            e.preventDefault();
            $input.val('');          // vaciar input file (sí se puede, no es read-only para vaciar)
            $input[0].files = null;  // asegurar
            ocultarPreview();
            if ($actual.length) $actual.removeClass('d-none'); // volver a mostrar la actual
        });

        function ocultarPreview() {
            $img.attr('src', '#');
            $preview.hide();
        }
    }

    // ------------------------------------------------------------
    // EDAD
    // ------------------------------------------------------------
    function initEdadCalculator() {
        var $fecha = $('#fechaNacimientoInput');
        var $edad  = $('#edadInput');
        if (!$fecha.length || !$edad.length) return;

        function calcular() {
            var val = $fecha.val();
            if (!val) { $edad.val('No disponible'); return; }
            var hoy = new Date();
            var nac = new Date(val);
            var edad = hoy.getFullYear() - nac.getFullYear();
            var m = hoy.getMonth() - nac.getMonth();
            if (m < 0 || (m === 0 && hoy.getDate() < nac.getDate())) edad--;
            $edad.val(edad + ' años');
        }
        $fecha.off('change.atletasEdad input.atletasEdad')
              .on('change.atletasEdad input.atletasEdad', calcular);
        calcular();
    }

    function escapeHtml(str) {
        return String(str).replace(/[&<>"']/g, function (m) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[m];
        });
    }

})(jQuery);