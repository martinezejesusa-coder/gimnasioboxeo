<?php
$rol = $_SESSION['usuario']['rol'] ?? 'Consulta';
?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <h2 class="mb-0"><i class="bi bi-person-arms-up text-danger"></i> Atletas</h2>
    <?php if($rol !== 'Consulta'): ?>
        <a href="?c=atletas&a=form" class="btn btn-primary">
            <i class="bi bi-plus-lg"></i> Nuevo Atleta
        </a>
    <?php endif; ?>
</div>

<!-- Filtros -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small text-uppercase fw-bold text-muted">Club</label>
                <select id="filtroClub" class="form-select">
                    <option value="">-- Todos --</option>
                    <?php foreach($clubes as $c): ?>
                        <option value="<?= $c['id_club'] ?>"><?= htmlspecialchars($c['nombre_club']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small text-uppercase fw-bold text-muted">Categoría</label>
                <select id="filtroCategoria" class="form-select">
                    <option value="">-- Todas --</option>
                    <?php foreach($categorias as $c): ?>
                        <option value="<?= $c['id_categoria'] ?>"><?= htmlspecialchars($c['nombre_categoria']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small text-uppercase fw-bold text-muted">Estado</label>
                <select id="filtroActivo" class="form-select">
                    <option value="">-- Todos --</option>
                    <option value="1">Activos</option>
                    <option value="0">Inactivos</option>
                </select>
            </div>
            <div class="col-md-1">
                <button type="button" id="btnFiltrar" class="btn btn-dark w-100"><i class="bi bi-funnel"></i></button>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <table id="tablaAtletas" class="table table-hover align-middle mb-0" style="width:100%">
            <thead class="table-dark">
                <tr>
                    <th class="text-center" style="width: 60px;">Foto</th>
                    <th>Cédula</th>
                    <th>Nombre</th>
                    <th>Club</th>
                    <th>Categoría</th>
                    <th class="text-center">Nivel</th>
                    <th class="text-center">Récord</th>
                    <th class="text-center" style="width: 140px;">Acciones</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<script>
    window.ROL_USUARIO = '<?= htmlspecialchars($rol) ?>';
</script>