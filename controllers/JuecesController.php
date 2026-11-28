<?php
/**
 * Controlador de Jueces
 * 
 * v3.0 — Validaciones delegadas a Validators. Re-render unificado.
 *        Añadido conteo de tarjetas (ya no lo hace la vista).
 */
class JuecesController extends Controller {
    
    public function index(): void {
        try {
            $this->requireRol(['Administrador']);
            $jueces = (new Juez())->todosConInactivos();
            $this->view('jueces/index', compact('jueces'));
        } catch (Exception $e) {
            error_log("[JuecesController::index] " . $e->getMessage());
            $_SESSION['error'] = "Error al cargar la lista de jueces";
            $this->redirect('index.php?c=dashboard&a=index');
        }
    }
    
    public function form(): void {
        try {
            $this->requireRol(['Administrador']);
            $id      = (int)($_GET['id'] ?? 0);
            $juez    = [];
            $errores = [];
            $stats   = ['tarjetas' => 0];
            
            if ($id > 0) {
                $model = new Juez();
                $juez  = $model->obtener($id);
                if (!$juez) throw new Exception("Juez no encontrado");
                $stats = ['tarjetas' => $model->contarTarjetas($id)];
            }
            
            $this->view('jueces/form', compact('juez', 'errores', 'stats'));
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $this->redirect('index.php?c=jueces&a=index');
        }
    }
    
    public function guardar(): void {
        $this->requireRol(['Administrador']);
        $id      = (int)($_POST['id'] ?? 0);
        $errores = [];
        
        try {
            // ==================== NOMBRE ====================
            $pnombre = trim($_POST['pnombre'] ?? '');
            if ($pnombre === '') {
                $errores['pnombre'] = 'El nombre del juez es obligatorio';
            } else {
                try { $pnombre = Validators::nombre($pnombre, 'Nombre del juez', 2, 50); }
                catch (InvalidArgumentException $e) { $errores['pnombre'] = $e->getMessage(); }
            }
            
            // ==================== APELLIDO ====================
            $papellido = trim($_POST['papellido'] ?? '');
            if ($papellido === '') {
                $errores['papellido'] = 'El apellido del juez es obligatorio';
            } else {
                try { $papellido = Validators::nombre($papellido, 'Apellido del juez', 2, 50); }
                catch (InvalidArgumentException $e) { $errores['papellido'] = $e->getMessage(); }
            }
            
            // ==================== CÉDULA (opcional) ====================
            $cedula = trim($_POST['cedula'] ?? '');
            if ($cedula !== '') {
                try {
                    $cedula = Validators::cedula($cedula);
                    $m = new Juez();
                    if ($m->existeCedula($cedula, $id > 0 ? $id : null)) {
                        $errores['cedula'] = 'Ya existe un juez registrado con esa cédula';
                    }
                } catch (InvalidArgumentException $e) {
                    $errores['cedula'] = $e->getMessage();
                }
            }
            
            // ==================== RE-RENDER SI HAY ERRORES ====================
            if (!empty($errores)) {
                $_SESSION['error_toast'] = 'Error: ' . implode(' | ', array_values($errores));
                $this->reRenderForm($id, $errores);
                return;
            }
            
            // ==================== GUARDAR ====================
            $datos = [
                'pnombre'   => $pnombre,
                'papellido' => $papellido,
                'cedula'    => $cedula !== '' ? $cedula : null,
                'activo'    => isset($_POST['activo']) ? 1 : 0,
            ];
            
            $m = new Juez();
            if ($id > 0) {
                $m->actualizar($id, $datos);
                $mensaje = "Juez actualizado correctamente";
            } else {
                $m->crear($datos);
                $mensaje = "Juez creado correctamente";
            }
            
            $_SESSION['ok'] = $mensaje;
            $this->redirect('index.php?c=jueces&a=index');
            
        } catch (InvalidArgumentException $e) {
            $_SESSION['error_toast'] = $e->getMessage();
            $this->reRenderForm($id, ['general' => $e->getMessage()]);
        } catch (Exception $e) {
            error_log("[JuecesController::guardar] " . $e->getMessage());
            $_SESSION['error_toast'] = "Error al guardar: " . $e->getMessage();
            $this->reRenderForm($id, ['general' => "Error al guardar: " . $e->getMessage()]);
        }
    }
    
    private function reRenderForm(int $id, array $errores): void {
        $model = new Juez();
        $juez  = ($id > 0) ? $model->obtener($id) : [];
        
        if (!empty($_POST)) {
            $juez = array_merge($juez ?: [], [
                'id_juez'   => $id,
                'pnombre'   => trim($_POST['pnombre']   ?? ''),
                'papellido' => trim($_POST['papellido'] ?? ''),
                'cedula'    => trim($_POST['cedula']    ?? ''),
                'activo'    => isset($_POST['activo']) ? 1 : 0,
            ]);
        }
        
        $stats = ($id > 0) ? ['tarjetas' => $model->contarTarjetas($id)] : ['tarjetas' => 0];
        $this->view('jueces/form', compact('juez', 'errores', 'stats'));
    }
    
    public function eliminar(): void {
        $this->requireRol(['Administrador']);
        try {
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) throw new InvalidArgumentException("ID de juez inválido");
            $m = new Juez();
            if (!$m->obtener($id)) throw new Exception("Juez no encontrado");
            if ($m->eliminar($id)) $_SESSION['ok']    = "Juez eliminado correctamente";
            else                   $_SESSION['error'] = "No se pudo eliminar el juez";
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        $this->redirect('index.php?c=jueces&a=index');
    }
    
    public function activar(): void {
        $this->requireRol(['Administrador']);
        try {
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) throw new InvalidArgumentException("ID de juez inválido");
            $m = new Juez();
            if (!$m->obtener($id)) throw new Exception("Juez no encontrado");
            $m->activar($id);
            $_SESSION['ok'] = "Juez activado correctamente";
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        $this->redirect('index.php?c=jueces&a=index');
    }
    
    public function desactivar(): void {
        $this->requireRol(['Administrador']);
        try {
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) throw new InvalidArgumentException("ID de juez inválido");
            $m = new Juez();
            if (!$m->obtener($id)) throw new Exception("Juez no encontrado");
            $m->desactivar($id);
            $_SESSION['ok'] = "Juez desactivado correctamente";
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        $this->redirect('index.php?c=jueces&a=index');
    }
}