<?php
$entrenador      = $entrenador      ?? [];
$errores         = $errores         ?? [];
$clubesAsignados = $clubesAsignados ?? [];
$paises          = $paises          ?? [];
$isEdit          = !empty($entrenador['id_entrenador']);
$titulo          = $isEdit ? 'Editar' : 'Nuevo';
?>

<?= renderErroresGenerales($errores) ?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h2><i class="bi bi-person-badge"></i> <?= $titulo ?> Entrenador</h2>
    <a href="?c=entrenadores&a=index" class="btn btn-secondary">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
</div>

<div class="card">
    <div class="card-body">
        <form method="POST" action="?c=entrenadores&a=guardar" id="entrenadorForm" data-validate novalidate>
            <input type="hidden" name="id" value="<?= old('id', $entrenador['id_entrenador'] ?? '') ?>">
            
            <!-- SECCIÓN 1: INFORMACIÓN PERSONAL -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="bi bi-person-badge"></i> Información Personal</h5>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="pnombre_entrenador" class="form-label required">Primer Nombre</label>
                            <input type="text" name="pnombre_entrenador" id="pnombre_entrenador" class="<?= fieldClass('pnombre_entrenador', $errores) ?>" required 
                                   minlength="2" maxlength="50"
                                   pattern="<?= patternAttr('solo_letras') ?>"
                                   value="<?= old('pnombre_entrenador', $entrenador['pnombre_entrenador'] ?? '') ?>"
                                   placeholder="Ej: Juan"
                                   data-msg-required="El primer nombre es obligatorio"
                                   data-msg-minlength="Mínimo 2 caracteres"
                                   data-msg-pattern="Solo letras (sin espacios)"
                                   data-msg-valid="Nombre válido"
                                   data-hint="Solo letras, sin espacios. Entre 2 y 50 caracteres">
                            <div class="invalid-feedback d-block"><?= errorMsg('pnombre_entrenador', $errores) ?></div>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="snombre_entrenador" class="form-label">Segundo Nombre</label>
                            <input type="text" name="snombre_entrenador" id="snombre_entrenador" class="<?= fieldClass('snombre_entrenador', $errores) ?>" 
                                   maxlength="50"
                                   pattern="<?= patternAttr('solo_letras') ?>"
                                   value="<?= old('snombre_entrenador', $entrenador['snombre_entrenador'] ?? '') ?>"
                                   placeholder="Ej: Carlos"
                                   data-msg-pattern="Solo letras (sin espacios)"
                                   data-msg-valid="Nombre válido"
                                   data-hint="Opcional. Solo letras, sin espacios. Máximo 50 caracteres">
                            <div class="invalid-feedback d-block"><?= errorMsg('snombre_entrenador', $errores) ?></div>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="apellido_entrenador" class="form-label required">Primer Apellido</label>
                            <input type="text" name="apellido_entrenador" id="apellido_entrenador" class="<?= fieldClass('apellido_entrenador', $errores) ?>" required 
                                   minlength="2" maxlength="50"
                                   pattern="<?= patternAttr('solo_letras') ?>"
                                   value="<?= old('apellido_entrenador', $entrenador['apellido_entrenador'] ?? '') ?>"
                                   placeholder="Ej: Pérez"
                                   data-msg-required="El primer apellido es obligatorio"
                                   data-msg-minlength="Mínimo 2 caracteres"
                                   data-msg-pattern="Solo letras (sin espacios)"
                                   data-msg-valid="Apellido válido"
                                   data-hint="Solo letras, sin espacios. Entre 2 y 50 caracteres">
                            <div class="invalid-feedback d-block"><?= errorMsg('apellido_entrenador', $errores) ?></div>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="sapellido_entrenador" class="form-label">Segundo Apellido</label>
                            <input type="text" name="sapellido_entrenador" id="sapellido_entrenador" class="<?= fieldClass('sapellido_entrenador', $errores) ?>" 
                                   maxlength="50"
                                   pattern="<?= patternAttr('solo_letras') ?>"
                                   value="<?= old('sapellido_entrenador', $entrenador['sapellido_entrenador'] ?? '') ?>"
                                   placeholder="Ej: González"
                                   data-msg-pattern="Solo letras (sin espacios)"
                                   data-msg-valid="Apellido válido"
                                   data-hint="Opcional. Solo letras, sin espacios. Máximo 50 caracteres">
                            <div class="invalid-feedback d-block"><?= errorMsg('sapellido_entrenador', $errores) ?></div>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="cedula_entrenador" class="form-label required">Cédula</label>
                            <input type="text" name="cedula_entrenador" id="cedula_entrenador" class="<?= fieldClass('cedula_entrenador', $errores) ?>" required 
                                   maxlength="15"
                                   pattern="<?= patternAttr('cedula') ?>"
                                   value="<?= old('cedula_entrenador', $entrenador['cedula_entrenador'] ?? '') ?>"
                                   placeholder="V-12345678"
                                   data-msg-required="La cédula es obligatoria"
                                   data-msg-pattern="Formato inválido. Ejemplos: V-12345678, E-12345678, 12345678"
                                   data-msg-valid="Cédula válida"
                                   data-hint="V- (venezolano), E- (extranjero), J- (jurídico), P- (pasaporte) o solo números">
                            <div class="invalid-feedback d-block"><?= errorMsg('cedula_entrenador', $errores) ?></div>
                        </div>
                        
                        <!-- Teléfono con selector de país -->
                        <div class="col-md-4">
                            <label for="inputTelefono" class="form-label">Teléfono</label>
                            <div class="input-group">
                                <select id="selectPais" class="form-select" style="max-width: 130px;">
                                    <option value="">🌐 País</option>
                                    <?php 
                                    $paisPreferido = $_SESSION['pais_preferido'] ?? 'VE';
                                    foreach($paises as $code => $info): ?>
                                        <option value="<?= $code ?>" data-codigo="<?= htmlspecialchars($info['codigo']) ?>"
                                            <?= ($paisPreferido === $code) ? 'selected' : '' ?>>
                                            <?= $info['bandera'] ?> <?= htmlspecialchars($info['codigo']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <input type="tel" name="telefono" id="inputTelefono" class="<?= fieldClass('telefono', $errores) ?>" 
                                       maxlength="25"
                                       pattern="<?= patternAttr('telefono') ?>"
                                       value="<?= old('telefono', $entrenador['telefono'] ?? '') ?>"
                                       placeholder="+58 412-1234567"
                                       data-msg-pattern="Solo números, +, -, (), espacios y puntos"
                                       data-msg-valid="Teléfono válido"
                                       data-hint="Acepta formato nacional e internacional">
                            </div>
                            <div class="invalid-feedback d-block"><?= errorMsg('telefono', $errores) ?></div>
                        </div>
                        
                        <div class="col-md-4">
                            <label for="correo" class="form-label">Correo Electrónico</label>
                            <input type="email" name="correo" id="correo" class="<?= fieldClass('correo', $errores) ?>" 
                                   maxlength="100"
                                   value="<?= old('correo', $entrenador['correo'] ?? '') ?>"
                                   placeholder="entrenador@ejemplo.com"
                                   data-msg-email="Ingresa un correo válido (ejemplo@dominio.com)"
                                   data-msg-valid="Correo válido"
                                   data-hint="Correo de contacto del entrenador">
                            <div class="invalid-feedback d-block"><?= errorMsg('correo', $errores) ?></div>
                        </div>
                        
                        <!-- Estado activo -->
                        <div class="col-md-12">
                            <label class="form-label d-block">Estado</label>
                            <div class="form-check form-switch">
                                <input type="checkbox" name="activo" class="form-check-input" id="activoCheck" 
                                       <?= (!isset($entrenador['activo']) || !empty($entrenador['activo'])) ? 'checked' : '' ?>>
                                <label for="activoCheck" class="form-check-label">
                                    <i class="bi bi-check-circle-fill text-success"></i> Entrenador activo
                                </label>
                                <small class="text-muted d-block">Los entrenadores inactivos no se asignan a clubes nuevos</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- SECCIÓN 2: CLUBES ASIGNADOS -->
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5 class="mb-0"><i class="bi bi-building"></i> Clubes Asignados</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-12">
                            <label for="clubes" class="form-label">Selecciona los clubes donde trabaja este entrenador</label>
                            <?php 
                            $clubesSeleccionados = old('clubes', $clubesAsignados ?? []);
                            if (!is_array($clubesSeleccionados)) $clubesSeleccionados = [];
                            ?>
                            <select name="clubes[]" id="clubes" multiple class="form-select" size="6" style="min-height: 150px;"
                                    data-hint="Busca y selecciona los clubes donde trabaja este entrenador">
                                <?php foreach($clubes as $c): ?>
                                    <option value="<?= htmlspecialchars($c['id_club']) ?>" 
                                        <?= in_array($c['id_club'], $clubesSeleccionados) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['nombre_club']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- BOTONES -->
            <div class="d-flex gap-2 justify-content-end">
                <button type="reset" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i> Limpiar</button>
                <a href="?c=entrenadores&a=index" class="btn btn-secondary"><i class="bi bi-x-circle"></i> Cancelar</a>
                <button type="submit" class="btn btn-primary" disabled>
                    <i class="bi bi-save"></i> Guardar Entrenador
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    <?php if (isset($_SESSION['error_toast'])): ?>
        if (typeof mostrarNotificacion === 'function') {
            mostrarNotificacion("<?= addslashes($_SESSION['error_toast']) ?>", 'danger', 'Error de Validación');
        }
        <?php unset($_SESSION['error_toast']); ?>
    <?php endif; ?>
});
</script>