<?php
/**
 * Controlador de Categorías
 * 
 * v3.0 — Validators::textoGenerico/peso. reRenderForm() unificado.
 *        index() usa todosConConteo() (sin N+1). Pasa $scriptsModulo.
 */
class CategoriasController extends Controller {
    
    public function index(): void {
        try {
            $this->requireRol(['Administrador']);
            $categorias = (new Categoria())->todosConConteo();
            $this->view('categorias/index', compact('categorias'));
        } catch (Exception $e) {
            error_log("[CategoriasController::index] " . $e->getMessage());
            $_SESSION['error'] = "Error al cargar la lista de categorías";
            $this->redirect('index.php?c=dashboard&a=index');
        }
    }
    
    public function form(): void {
        try {
            $this->requireRol(['Administrador']);
            $id        = (int)($_GET['id'] ?? 0);
            $categoria = [];
            $errores   = [];
            $stats     = ['atletas' => 0];
            
            if ($id > 0) {
                $m = new Categoria();
                $categoria = $m->obtener($id);
                if (!$categoria) throw new Exception("Categoría no encontrada");
                $stats = ['atletas' => $m->contarAtletas($id)];
            }
            
            $scriptsModulo = ['public/js/categorias.js'];
            
            $this->view('categorias/form', compact(
                'categoria', 'errores', 'stats', 'scriptsModulo'
            ));
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $this->redirect('index.php?c=categorias&a=index');
        }
    }
    
    public function guardar(): void {
        $this->requireRol(['Administrador']);
        $id      = (int)($_POST['id'] ?? 0);
        $errores = [];
        
        try {
            // ==================== NOMBRE ====================
            $nombre = trim($_POST['nombre_categoria'] ?? '');
            if ($nombre === '') {
                $errores['nombre_categoria'] = 'El nombre de la categoría es obligatorio';
            } else {
                try {
                    $nombre = Validators::textoGenerico($nombre, 'Nombre de la categoría', 2, 50);
                    $m = new Categoria();
                    if ($m->existeNombre($nombre, $id > 0 ? $id : null)) {
                        $errores['nombre_categoria'] = 'Ya existe una categoría con ese nombre';
                    }
                } catch (InvalidArgumentException $e) {
                    $errores['nombre_categoria'] = $e->getMessage();
                }
            }
            
            // ==================== PESOS ====================
            $pesoMin = ($_POST['peso_min'] ?? '') !== '' ? $_POST['peso_min'] : null;
            $pesoMax = ($_POST['peso_max'] ?? '') !== '' ? $_POST['peso_max'] : null;
            
            $modelo = new Categoria();
            
            if ($pesoMin !== null) {
                try { $modelo->setPesoMin($pesoMin); }
                catch (InvalidArgumentException $e) { $errores['peso_min'] = $e->getMessage(); }
            }
            if ($pesoMax !== null) {
                try { $modelo->setPesoMax($pesoMax); }
                catch (InvalidArgumentException $e) { $errores['peso_max'] = $e->getMessage(); }
            }
            if (empty($errores['peso_min']) && empty($errores['peso_max'])) {
                try { $modelo->validarRangoPesos(); }
                catch (InvalidArgumentException $e) { $errores['peso_max'] = $e->getMessage(); }
            }
            
            // ==================== RE-RENDER SI HAY ERRORES ====================
            if (!empty($errores)) {
                $_SESSION['error_toast'] = 'Error: ' . implode(' | ', array_values($errores));
                $this->reRenderForm($id, $errores);
                return;
            }
            
            // ==================== GUARDAR ====================
            $datos = [
                'nombre_categoria' => $nombre,
                'peso_min'         => $pesoMin,
                'peso_max'         => $pesoMax,
            ];
            
            if ($id > 0) {
                $modelo->actualizar($id, $datos);
                $mensaje = "Categoría actualizada correctamente";
            } else {
                $modelo->crear($datos);
                $mensaje = "Categoría creada correctamente";
            }
            
            $_SESSION['ok'] = $mensaje;
            $this->redirect('index.php?c=categorias&a=index');
            
        } catch (InvalidArgumentException $e) {
            $_SESSION['error_toast'] = $e->getMessage();
            $this->reRenderForm($id, ['general' => $e->getMessage()]);
        } catch (Exception $e) {
            error_log("[CategoriasController::guardar] " . $e->getMessage());
            $_SESSION['error_toast'] = "Error al guardar: " . $e->getMessage();
            $this->reRenderForm($id, ['general' => "Error al guardar: " . $e->getMessage()]);
        }
    }
    
    private function reRenderForm(int $id, array $errores): void {
        $m = new Categoria();
        $categoria = ($id > 0) ? $m->obtener($id) : [];
        
        if (!empty($_POST)) {
            $categoria = array_merge($categoria ?: [], [
                'id_categoria'     => $id,
                'nombre_categoria' => trim($_POST['nombre_categoria'] ?? ''),
                'peso_min'         => ($_POST['peso_min'] ?? '') !== '' ? $_POST['peso_min'] : null,
                'peso_max'         => ($_POST['peso_max'] ?? '') !== '' ? $_POST['peso_max'] : null,
            ]);
        }
        
        $stats = ($id > 0) ? ['atletas' => $m->contarAtletas($id)] : ['atletas' => 0];
        $scriptsModulo = ['public/js/categorias.js'];
        
        $this->view('categorias/form', compact(
            'categoria', 'errores', 'stats', 'scriptsModulo'
        ));
    }
    
    public function eliminar(): void {
        $this->requireRol(['Administrador']);
        try {
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) throw new InvalidArgumentException("ID de categoría inválido");
            $m = new Categoria();
            if (!$m->obtener($id)) throw new Exception("Categoría no encontrada");
            if ($m->eliminar($id)) $_SESSION['ok']    = "Categoría eliminada correctamente";
            else                   $_SESSION['error'] = "No se pudo eliminar la categoría";
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        $this->redirect('index.php?c=categorias&a=index');
    }
}