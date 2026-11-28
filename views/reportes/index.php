<?php
$tipo = $tipo ?? '';
$datos = $datos ?? [];
$clubes = $clubes ?? [];
$categorias = $categorias ?? [];
$tituloReporte = $tituloReporte ?? '';
?>

<div class="reportes-page">
    
    <!-- Header -->
    <div class="page-header mb-4">
        <div>
            <h2 class="page-title">
                <i class="bi bi-file-earmark-bar-graph"></i> 
                Reportes y Estadísticas
            </h2>
            <p class="page-subtitle">Analiza el rendimiento de los atletas del gimnasio</p>
        </div>
    </div>

    <!-- Filtros -->
    <div class="filters-card mb-4">
        <div class="filters-header">
            <h6 class="filters-title">
                <i class="bi bi-funnel"></i> Filtros del Reporte
            </h6>
        </div>
        <form method="GET" id="reporteForm" novalidate>
            <input type="hidden" name="c" value="reportes">
            <input type="hidden" name="a" value="index">
            
            <div class="row g-3">
                <div class="col-12">
                    <label class="filter-label">Tipo de Reporte</label>
                    <div class="report-type-selector">
                        <input type="radio" class="report-type-input" name="tipo" id="tipo_cat" value="atletas_categoria" 
                               <?= $tipo === 'atletas_categoria' ? 'checked' : '' ?>>
                        <label class="report-type-label" for="tipo_cat">
                            <i class="bi bi-tags-fill"></i>
                            <span>Por Categoría</span>
                        </label>
                        
                        <input type="radio" class="report-type-input" name="tipo" id="tipo_club" value="atletas_club" 
                               <?= $tipo === 'atletas_club' ? 'checked' : '' ?>>
                        <label class="report-type-label" for="tipo_club">
                            <i class="bi bi-building-fill"></i>
                            <span>Por Club</span>
                        </label>
                        
                        <input type="radio" class="report-type-input" name="tipo" id="tipo_rank" value="ranking" 
                               <?= $tipo === 'ranking' ? 'checked' : '' ?>>
                        <label class="report-type-label" for="tipo_rank">
                            <i class="bi bi-trophy-fill"></i>
                            <span>Ranking</span>
                        </label>
                        
                        <input type="radio" class="report-type-input" name="tipo" id="tipo_rango" value="rango_combates" 
                               <?= $tipo === 'rango_combates' ? 'checked' : '' ?>>
                        <label class="report-type-label" for="tipo_rango">
                            <i class="bi bi-bar-chart-fill"></i>
                            <span>Rango Combates</span>
                        </label>
                    </div>
                </div>
                
                <!-- Filtros dinámicos -->
                <?php if ($tipo === 'atletas_categoria'): ?>
                <div class="col-md-6">
                    <label for="id_categoria" class="filter-label">
                        <i class="bi bi-tags"></i> Selecciona una Categoría
                    </label>
                    <select name="id_categoria" id="id_categoria" class="form-select select-buscable">
                        <option value="">-- Seleccionar categoría --</option>
                        <?php foreach($categorias as $c): ?>
                            <option value="<?= (int)$c['id_categoria'] ?>" 
                                <?= ($_GET['id_categoria'] ?? '') == $c['id_categoria'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nombre_categoria']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <?php if ($tipo === 'atletas_club'): ?>
                <div class="col-md-6">
                    <label for="id_club" class="filter-label">
                        <i class="bi bi-building"></i> Selecciona un Club
                    </label>
                    <select name="id_club" id="id_club" class="form-select select-buscable">
                        <option value="">-- Seleccionar club --</option>
                        <?php foreach($clubes as $c): ?>
                            <option value="<?= (int)$c['id_club'] ?>" 
                                <?= ($_GET['id_club'] ?? '') == $c['id_club'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['nombre_club']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
                <?php if ($tipo === 'rango_combates'): ?>
                <div class="col-md-3">
                    <label for="min" class="filter-label">
                        <i class="bi bi-arrow-down-circle"></i> Combates Mín
                    </label>
                    <input type="number" name="min" id="min" 
                           value="<?= (int)($_GET['min'] ?? 0) ?>" 
                           class="form-control" min="0" max="999">
                </div>
                <div class="col-md-3">
                    <label for="max" class="filter-label">
                        <i class="bi bi-arrow-up-circle"></i> Combates Máx
                    </label>
                    <input type="number" name="max" id="max" 
                           value="<?= (int)($_GET['max'] ?? 100) ?>" 
                           class="form-control" min="0" max="999">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="button" id="btnAplicarRango" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Aplicar
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Resultados -->
    <div id="resultadosContainer">
        <?php if ($tipo && !empty($datos)): ?>
            <?php include __DIR__ . '/_tabla.php'; ?>
        <?php elseif ($tipo): ?>
            <div class="empty-state">
                <div class="empty-state-icon"><i class="bi bi-inbox"></i></div>
                <h4>No hay resultados</h4>
                <p>No se encontraron atletas que coincidan con los filtros seleccionados.</p>
            </div>
        <?php else: ?>
            <div class="welcome-state">
                <div class="welcome-icon">
                    <i class="bi bi-file-earmark-bar-graph"></i>
                </div>
                <h4>Selecciona un tipo de reporte</h4>
                <p>Elige una de las opciones de arriba para comenzar a analizar el rendimiento de los atletas</p>
                <div class="welcome-hints">
                    <div class="hint-item">
                        <i class="bi bi-tags text-primary"></i>
                        <span>Atletas por categoría</span>
                    </div>
                    <div class="hint-item">
                        <i class="bi bi-building text-success"></i>
                        <span>Atletas por club</span>
                    </div>
                    <div class="hint-item">
                        <i class="bi bi-trophy text-warning"></i>
                        <span>Ranking general</span>
                    </div>
                    <div class="hint-item">
                        <i class="bi bi-bar-chart text-info"></i>
                        <span>Por rango de combates</span>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Overlay de carga -->
    <div id="loadingOverlay" class="loading-overlay">
        <div class="loading-spinner">
            <div class="spinner-ring"></div>
        </div>
        <p class="loading-text">Cargando reporte...</p>
    </div>
</div>

<?php /* Config para reportes.js */ ?>
<script>
window.REPORTES_CONFIG = {
    tipoActual: <?= json_encode($tipo) ?>
};
</script>

