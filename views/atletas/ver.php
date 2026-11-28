<?php
/**
 * Vista: Ficha completa del atleta
 * 
 * Recibe del controlador: $atleta, $documentos, $historial, $edad, $nivel, $colorBadge
 * 
 * v2.1 — Botón "Ver" y "Eliminar" en cada documento.
 */
$rol = $_SESSION['usuario']['rol'] ?? 'Consulta';
?>

<div class="d-flex justify-content-between mb-4">
    <a href="?c=atletas&a=index" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
        <i class="bi bi-arrow-left"></i> Volver al listado
    </a>
    <?php if ($rol !== 'Consulta'): ?>
    <a href="?c=atletas&a=form&id=<?= (int)$atleta['id_atleta'] ?>" class="btn btn-sm btn-warning rounded-pill px-3">
        <i class="bi bi-pencil"></i> Editar Atleta
    </a>
    <?php endif; ?>
</div>

<div class="row g-4">
    <!-- COLUMNA IZQUIERDA: FOTO Y PERFIL -->
    <div class="col-lg-4 col-md-5">
        <div class="card border-0 shadow-sm h-100 card-perfil">
            <!-- Foto -->
            <div class="foto-container">
                <?php if($atleta['foto']): ?>
                    <img src="<?= BASE_URL . htmlspecialchars($atleta['foto']) ?>" 
                         class="foto-perfil"
                         alt="Foto del atleta">
                <?php else: ?>
                    <div class="d-flex align-items-center justify-content-center h-100">
                        <i class="bi bi-person-circle text-secondary icono-foto"></i>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="card-body text-center d-flex flex-column justify-content-center p-4">
                <h3 class="fw-bold mb-1"><?= htmlspecialchars($atleta['pnombre'] . ' ' . $atleta['papellido']) ?></h3>
                <p class="text-muted mb-3"><i class="bi bi-person-vcard"></i> <?= htmlspecialchars($atleta['cedula']) ?></p>
                <div>
                    <span class="badge <?= $colorBadge ?> badge-nivel-grande rounded-pill shadow-sm">
                        <?= htmlspecialchars($nivel) ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <!-- COLUMNA DERECHA: DATOS Y RÉCORD -->
    <div class="col-lg-8 col-md-7">
        
        <!-- Datos Personales -->
        <div class="card border-0 shadow-sm mb-4 card-perfil">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-4 border-bottom pb-3">
                    <i class="bi bi-person-lines-fill text-danger me-2"></i> Información Personal
                </h5>
                <div class="row g-4">
                    <div class="col-sm-6">
                        <small class="text-muted d-block text-uppercase mb-1 info-label">Fecha de Nacimiento</small>
                        <span class="fw-semibold fs-6">
                            <?= formatearFecha($atleta['fecha_nacimiento']) ?>
                            <?= $edad !== null ? '(' . $edad . ' años)' : '' ?>
                        </span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block text-uppercase mb-1 info-label">Club Actual</small>
                        <span class="fw-semibold fs-6 text-dark">
                            <i class="bi bi-building text-muted me-2"></i><?= htmlspecialchars($atleta['nombre_club'] ?? 'Sin club') ?>
                        </span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block text-uppercase mb-1 info-label">Categoría</small>
                        <span class="fw-semibold fs-6 text-dark">
                            <i class="bi bi-tags text-muted me-2"></i><?= htmlspecialchars($atleta['nombre_categoria'] ?? 'Sin categoría') ?>
                        </span>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block text-uppercase mb-1 info-label">Estado</small>
                        <span class="fw-semibold fs-6">
                            <?php if(!empty($atleta['activo'])): ?>
                                <span class="badge bg-success">Activo</span>
                            <?php else: ?>
                                <span class="badge bg-secondary">Inactivo</span>
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Récord Boxístico -->
        <div class="card border-0 shadow-sm card-perfil">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-4 border-bottom pb-3">
                    <i class="bi bi-trophy-fill text-warning me-2"></i> Récord Boxístico
                </h5>
                <div class="row g-3">
                    <div class="col-6 col-md-3">
                        <div class="p-3 text-center rounded-4 shadow-sm text-white record-vic">
                            <div class="fs-2 fw-bold"><?= (int)$atleta['victorias'] ?></div>
                            <div class="text-uppercase small fw-semibold record-lbl">Victorias</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 text-center rounded-4 shadow-sm text-white record-der">
                            <div class="fs-2 fw-bold"><?= (int)$atleta['derrotas'] ?></div>
                            <div class="text-uppercase small fw-semibold record-lbl">Derrotas</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 text-center rounded-4 shadow-sm text-white record-emp">
                            <div class="fs-2 fw-bold"><?= (int)$atleta['empates'] ?></div>
                            <div class="text-uppercase small fw-semibold record-lbl">Empates</div>
                        </div>
                    </div>
                    <div class="col-6 col-md-3">
                        <div class="p-3 text-center rounded-4 shadow-sm text-white record-tot">
                            <div class="fs-2 fw-bold"><?= (int)$atleta['total_combates'] ?></div>
                            <div class="text-uppercase small fw-semibold record-lbl">Total</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- SECCIÓN INFERIOR: DOCUMENTOS Y HISTORIAL -->
<div class="row g-4 mt-2">
    <!-- Documentos -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100 card-perfil">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-4 border-bottom pb-3">
                    <i class="bi bi-file-earmark-text text-primary me-2"></i> Documentos Adjuntos
                    <?php if (!empty($documentos)): ?>
                        <span class="badge bg-primary ms-2"><?= count($documentos) ?></span>
                    <?php endif; ?>
                </h5>
                <div class="table-responsive">
                    <table class="table table-borderless table-hover align-middle mb-0">
                        <tbody>
                        <?php foreach($documentos as $d): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-light p-2 rounded me-3 text-primary">
                                            <i class="bi bi-file-earmark fs-5"></i>
                                        </div>
                                        <div>
                                            <div class="fw-semibold text-truncate doc-nombre" 
                                                 title="<?= htmlspecialchars($d['nombre_documento']) ?>">
                                                <?= htmlspecialchars($d['nombre_documento']) ?>
                                            </div>
                                            <small class="text-muted"><?= formatearFecha($d['fecha_subida']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-end">
                                    <a href="<?= BASE_URL . htmlspecialchars($d['ruta_archivo']) ?>" 
                                       target="_blank" 
                                       class="btn btn-sm btn-light rounded-circle shadow-sm" 
                                       title="Ver">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="<?= BASE_URL . htmlspecialchars($d['ruta_archivo']) ?>" 
                                       download 
                                       class="btn btn-sm btn-light rounded-circle shadow-sm" 
                                       title="Descargar">
                                        <i class="bi bi-download"></i>
                                    </a>
                                    <?php if ($rol !== 'Consulta'): ?>
                                    <a href="?c=atletas&a=eliminarDocumento&id_documento=<?= $d['id_documento'] ?>&id_atleta=<?= (int)$atleta['id_atleta'] ?>"
                                       class="btn btn-sm btn-light rounded-circle shadow-sm text-danger" 
                                       title="Eliminar"
                                       onclick="return confirm('¿Eliminar el documento «<?= htmlspecialchars($d['nombre_documento']) ?>»?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; if(!$documentos): ?>
                            <tr>
                                <td class="text-muted text-center py-5" colspan="2">
                                    <i class="bi bi-folder-x fs-2 d-block mb-2 text-secondary"></i> Sin documentos
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Historial -->
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100 card-perfil">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-4 border-bottom pb-3">
                    <i class="bi bi-clock-history text-success me-2"></i> Historial de Combates
                    <?php if (!empty($historial)): ?>
                        <span class="badge bg-success ms-2"><?= count($historial) ?></span>
                    <?php endif; ?>
                </h5>
                <div class="table-responsive">
                    <table class="table table-borderless table-hover align-middle mb-0">
                        <tbody>
                        <?php foreach($historial as $c): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= htmlspecialchars($c['rival'] ?? 'N/A') ?></div>
                                <small class="text-muted">
                                    <?= formatearFecha($c['fecha']) ?>
                                    <?php if (!empty($c['nombre_torneo'])): ?>
                                        · <?= htmlspecialchars($c['nombre_torneo']) ?>
                                    <?php endif; ?>
                                </small>
                            </td>
                            <td class="text-end">
                                <span class="badge bg-<?= $c['color_resultado'] ?> rounded-pill px-3">
                                    <?= htmlspecialchars($c['resultado_atleta']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; if(!$historial): ?>
                            <tr>
                                <td class="text-muted text-center py-5" colspan="2">
                                    <i class="bi bi-calendar-x fs-2 d-block mb-2 text-secondary"></i> Sin combates
                                </td>
                            </tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>