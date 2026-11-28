<?php
$atleta = $atleta ?? [];
$documentosExistentes = $documentosExistentes ?? [];
$isEdit = !empty($atleta['id_atleta']);
$titulo = $isEdit ? 'Editar' : 'Nuevo';

function calcularEdadPHP($fecha) {
    if (empty($fecha)) return null;
    $fechaObj = new DateTime($fecha);
    $hoy = new DateTime();
    return $hoy->diff($fechaObj)->y;
}
$edadCalculada = calcularEdadPHP(old('fecha_nacimiento', $atleta['fecha_nacimiento'] ?? ''));

// Datos para el JS
$dataJs = json_encode(['isEdit' => $isEdit]);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-person-arms-up"></i> <?= $titulo ?> Atleta</h2>
    <a href="?c=atletas&a=index" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="?c=atletas&a=guardar" enctype="multipart/form-data" id="atletaForm" data-ajax data-validate novalidate>
            <input type="hidden" name="id" value="<?= old('id', $atleta['id_atleta'] ?? '') ?>">
            <!-- v2.1: foto anterior para permitir eliminación al reemplazar -->
            <input type="hidden" name="foto_anterior" value="<?= htmlspecialchars($atleta['foto'] ?? '') ?>">
            
            <!-- SECCIÓN 1: INFORMACIÓN PERSONAL -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="bi bi-person-badge"></i> Información Personal</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-3">
                            <label for="pnombre" class="form-label required">Primer Nombre</label>
                            <input type="text" name="pnombre" id="pnombre" class="<?= fieldClass('pnombre', $errores ?? []) ?>" required 
                                   minlength="2" maxlength="50"
                                   pattern="<?= patternAttr('solo_letras') ?>"
                                   value="<?= old('pnombre', $atleta['pnombre'] ?? '') ?>"
                                   placeholder="Ej: Juan"
                                   data-msg-required="El primer nombre es obligatorio"
                                   data-msg-pattern="Solo letras y espacios"
                                   data-msg-minlength="Mínimo 2 caracteres"
                                   data-msg-valid="Nombre válido"
                                   data-hint="Solo letras, entre 2 y 50 caracteres">
                            <div class="invalid-feedback d-block"><?= errorMsg('pnombre', $errores ?? []) ?></div>
                        </div>
                        <div class="col-md-3">
                            <label for="snombre" class="form-label">Segundo Nombre</label>
                            <input type="text" name="snombre" id="snombre" class="<?= fieldClass('snombre', $errores ?? []) ?>" 
                                   maxlength="50" 
                                   pattern="<?= patternAttr('solo_letras') ?>"
                                   value="<?= old('snombre', $atleta['snombre'] ?? '') ?>"
                                   placeholder="Ej: Carlos"
                                   data-msg-pattern="Solo letras y espacios"
                                   data-msg-valid="Nombre válido"
                                   data-hint="Opcional. Solo letras, máximo 50 caracteres">
                            <div class="invalid-feedback d-block"><?= errorMsg('snombre', $errores ?? []) ?></div>
                        </div>
                        <div class="col-md-3">
                            <label for="papellido" class="form-label required">Primer Apellido</label>
                            <input type="text" name="papellido" id="papellido" class="<?= fieldClass('papellido', $errores ?? []) ?>" required 
                                   minlength="2" maxlength="50" 
                                   pattern="<?= patternAttr('solo_letras') ?>"
                                   value="<?= old('papellido', $atleta['papellido'] ?? '') ?>"
                                   placeholder="Ej: Pérez"
                                   data-msg-required="El primer apellido es obligatorio"
                                   data-msg-pattern="Solo letras y espacios"
                                   data-msg-minlength="Mínimo 2 caracteres"
                                   data-msg-valid="Apellido válido"
                                   data-hint="Solo letras, entre 2 y 50 caracteres">
                            <div class="invalid-feedback d-block"><?= errorMsg('papellido', $errores ?? []) ?></div>
                        </div>
                        <div class="col-md-3">
                            <label for="sapellido" class="form-label">Segundo Apellido</label>
                            <input type="text" name="sapellido" id="sapellido" class="<?= fieldClass('sapellido', $errores ?? []) ?>" 
                                   maxlength="50" 
                                   pattern="<?= patternAttr('solo_letras') ?>"
                                   value="<?= old('sapellido', $atleta['sapellido'] ?? '') ?>"
                                   placeholder="Ej: González"
                                   data-msg-pattern="Solo letras y espacios"
                                   data-msg-valid="Apellido válido"
                                   data-hint="Opcional. Solo letras, máximo 50 caracteres">
                            <div class="invalid-feedback d-block"><?= errorMsg('sapellido', $errores ?? []) ?></div>
                        </div>
                        <div class="col-md-4">
                            <label for="cedula" class="form-label required">Cédula</label>
                            <input type="text" name="cedula" id="cedula" class="<?= fieldClass('cedula', $errores ?? []) ?>" required 
                                   maxlength="15" 
                                   pattern="<?= patternAttr('cedula') ?>"
                                   value="<?= old('cedula', $atleta['cedula'] ?? '') ?>"
                                   placeholder="V-12345678"
                                   data-msg-required="La cédula es obligatoria"
                                   data-msg-pattern="Formato inválido. Ejemplos: V-12345678, E-12345678"
                                   data-msg-valid="Cédula válida"
                                   data-hint="V-, E-, J-, P- o solo números">
                            <div class="invalid-feedback d-block"><?= errorMsg('cedula', $errores ?? []) ?></div>
                        </div>
                        <div class="col-md-4">
                            <label for="fechaNacimientoInput" class="form-label">Fecha de Nacimiento</label>
                            <input type="date" name="fecha_nacimiento" id="fechaNacimientoInput" class="<?= fieldClass('fecha_nacimiento', $errores ?? []) ?>" 
                                   value="<?= old('fecha_nacimiento', $atleta['fecha_nacimiento'] ?? '') ?>"
                                   max="<?= date('Y-m-d', strtotime('-5 years')) ?>"
                                   min="<?= date('Y-m-d', strtotime('-100 years')) ?>"
                                   data-msg-valid="Fecha válida"
                                   data-hint="El atleta debe tener al menos 5 años">
                            <div class="invalid-feedback d-block"><?= errorMsg('fecha_nacimiento', $errores ?? []) ?></div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Edad</label>
                            <input type="text" class="form-control" readonly id="edadInput"
                                   value="<?= $edadCalculada ? $edadCalculada . ' años' : 'No disponible' ?>">
                            <small class="text-muted">Calculada automáticamente</small>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- SECCIÓN 2: ASOCIACIONES -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="bi bi-building"></i> Asociaciones</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="id_club" class="form-label">Club</label>
                            <select name="id_club" id="id_club" class="<?= fieldClassSelect('id_club', $errores ?? []) ?>">
                                <option value="">-- Seleccionar club --</option>
                                <?php $clubSel = old('id_club', $atleta['id_club'] ?? ''); foreach($clubes as $c): ?>
                                    <option value="<?= htmlspecialchars($c['id_club']) ?>" <?= ($clubSel == $c['id_club']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['nombre_club']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback d-block"><?= errorMsg('id_club', $errores ?? []) ?></div>
                        </div>
                        <div class="col-md-6">
                            <label for="id_categoria" class="form-label">Categoría</label>
                            <select name="id_categoria" id="id_categoria" class="<?= fieldClassSelect('id_categoria', $errores ?? []) ?>">
                                <option value="">-- Seleccionar categoría --</option>
                                <?php $catSel = old('id_categoria', $atleta['id_categoria'] ?? ''); foreach($categorias as $c): ?>
                                    <option value="<?= htmlspecialchars($c['id_categoria']) ?>" <?= ($catSel == $c['id_categoria']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['nombre_categoria']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback d-block"><?= errorMsg('id_categoria', $errores ?? []) ?></div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- SECCIÓN 3: NIVEL (SOLO LECTURA) -->
            <?php if ($isEdit): ?>
            <div class="card mb-4 bg-light">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="bi bi-graph-up"></i> Nivel del Atleta (Calculado)</h5>
                </div>
                <div class="card-body">
                    <div class="row align-items-center">
                        <div class="col-md-6">
                            <h3 class="mb-0">
                                <span class="badge bg-<?= 
                                    ($atleta['nivel_calculado'] ?? 'Novato') == 'Novato' ? 'secondary' :
                                    (($atleta['nivel_calculado'] ?? '') == 'Intermedio' ? 'primary' :
                                    (($atleta['nivel_calculado'] ?? '') == 'Avanzado' ? 'warning' : 'danger')) ?>"
                                    style="font-size: 1.5rem;">
                                    <?= htmlspecialchars($atleta['nivel_calculado'] ?? 'Novato') ?>
                                </span>
                                <small class="text-muted ms-2">(<?= $atleta['total_combates'] ?? 0 ?> combates)</small>
                            </h3>
                        </div>
                        <div class="col-md-6">
                            <small class="text-muted">
                                <i class="bi bi-info-circle"></i> 
                                El nivel se calcula automáticamente:
                                <ul class="mt-2 mb-0">
                                    <li><strong>Novato:</strong> 0 - 5 combates</li>
                                    <li><strong>Intermedio:</strong> 6 - 20 combates</li>
                                    <li><strong>Avanzado:</strong> 21 - 40 combates</li>
                                    <li><strong>Experto:</strong> 41+ combates</li>
                                </ul>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- SECCIÓN 4: FOTO -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="bi bi-camera"></i> Foto de Perfil</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <label for="fotoInput" class="form-label">Seleccionar foto</label>
                            <input type="file" name="foto" class="form-control <?= hasError('foto', $errores ?? []) ? 'is-invalid' : '' ?>" 
                                   accept="image/jpeg,image/png,image/gif,image/webp" id="fotoInput">
                            <small class="text-muted">Formatos: JPG, PNG, GIF, WEBP. Máx 5MB</small>
                            <div class="invalid-feedback d-block"><?= errorMsg('foto', $errores ?? []) ?></div>
                        </div>
                        <div class="col-md-6">
                            <?php if (!empty($atleta['foto'])): ?>
                                <div class="text-center" id="fotoActual">
                                    <label class="form-label">Foto actual</label>
                                    <div>
                                        <img src="<?= BASE_URL . htmlspecialchars($atleta['foto']) ?>" 
                                             alt="Foto actual" class="img-thumbnail foto-thumb">
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div id="fotoPreview" class="mt-3 text-center" style="display: none;">
                            <label class="form-label">Vista previa</label>
                                <div>
                                    <img id="fotoPreviewImg" src="#" alt="Vista previa" class="foto-thumb">
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger mt-2 btn-remove-foto">
                                <i class="bi bi-x-circle"></i> Quitar foto seleccionada
                            </button>
                    </div>
                </div>
            </div>
            
            <!-- SECCIÓN 5: DOCUMENTOS -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="bi bi-paperclip"></i> Documentos</h5>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <label class="form-label fw-bold">Subir nuevos documentos</label>
                        <div id="dropZone" class="border rounded-3 p-4 text-center bg-light drop-zone">
                            <i class="bi bi-cloud-upload drop-zone-icon"></i>
                            <h5 class="mt-2">Arrastra y suelta tus documentos aquí</h5>
                            <p class="text-muted mb-0">o haz clic para seleccionar archivos</p>
                            <small class="text-muted">Formatos: PDF, JPG, PNG, DOC, DOCX (Max 5MB por archivo)</small>
                            <input type="file" name="documentos[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" class="d-none" id="documentosInput">
                        </div>
                        <div id="listaDocumentos" class="mt-3"></div>
                    </div>
                    
                    <?php if ($isEdit && !empty($documentosExistentes)): ?>
                        <div class="mt-4">
                            <label class="form-label fw-bold">Documentos actuales</label>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle">
                                    <thead class="table-light">
                                        <tr><th>Nombre</th><th>Fecha</th><th class="text-end">Acciones</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($documentosExistentes as $doc): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="bg-light p-2 rounded me-2 text-primary">
                                                            <i class="bi bi-file-earmark"></i>
                                                        </div>
                                                        <span class="text-truncate doc-nombre" title="<?= htmlspecialchars($doc['nombre_documento']) ?>">
                                                            <?= htmlspecialchars($doc['nombre_documento']) ?>
                                                        </span>
                                                    </div>
                                                </td>
                                                <td><?= date('d/m/Y H:i', strtotime($doc['fecha_subida'])) ?></td>
                                                <td class="text-end">
                                                    <a href="<?= BASE_URL . htmlspecialchars($doc['ruta_archivo']) ?>" target="_blank" 
                                                       class="btn btn-sm btn-outline-primary" title="Ver">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                    <a href="<?= BASE_URL . htmlspecialchars($doc['ruta_archivo']) ?>" download 
                                                       class="btn btn-sm btn-outline-success" title="Descargar">
                                                        <i class="bi bi-download"></i>
                                                    </a>
                                                    <?php if (($_SESSION['usuario']['rol'] ?? 'Consulta') !== 'Consulta'): ?>
                                                    <a href="?c=atletas&a=eliminarDocumento&id_documento=<?= $doc['id_documento'] ?>&id_atleta=<?= $atleta['id_atleta'] ?>"
                                                       class="btn btn-sm btn-outline-danger" 
                                                       title="Eliminar"
                                                       onclick="return confirm('¿Eliminar el documento «<?= htmlspecialchars($doc['nombre_documento']) ?>»?')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- BOTONES -->
            <div class="d-flex gap-2 justify-content-end">
                <button type="reset" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i> Limpiar</button>
                <a href="?c=atletas&a=index" class="btn btn-secondary"><i class="bi bi-x-circle"></i> Cancelar</a>
                <button type="submit" class="btn btn-primary" disabled>
                    <i class="bi bi-save"></i> Guardar Atleta
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    window.ATLETAS_DATA = <?= $dataJs ?>;
    window.BASE_URL = '<?= BASE_URL ?>';
</script>