<?php
/**
 * Controlador de Entrenadores
 * 
 * v6.1 — Validaciones con Validators::nombre() (unificado, sin espacios).
 *        form() y reRenderForm() inyectan $scriptsModulo → entrenadores.js.
 *        index() usa todosConClubes() (evita N+1).
 */
class EntrenadoresController extends Controller {
    
    public function index(): void {
        try {
            $this->requireLogin();
            $entrenadores = (new Entrenador())->todosConClubes();
            $clubes       = (new Club())->todos();
            $this->view('entrenadores/index', compact('entrenadores', 'clubes'));
        } catch (Exception $e) {
            error_log("[EntrenadoresController::index] " . $e->getMessage());
            $_SESSION['error'] = "Error al cargar la lista de entrenadores";
            $this->redirect('index.php?c=dashboard&a=index');
        }
    }
    
    public function form(): void {
        try {
            $this->requireRol(['Administrador', 'Entrenador']);
            $id              = (int)($_GET['id'] ?? 0);
            $m               = new Entrenador();
            $entrenador      = [];
            $clubesAsignados = [];
            $errores         = [];
            
            if ($id > 0) {
                $entrenador = $m->obtener($id);
                if (!$entrenador) throw new Exception("Entrenador no encontrado");
                $clubesAsignados = $m->clubesDe($id);
            }
            
            $clubes = (new Club())->todos();
            $paises = Club::getPaises();
            
            $scriptsModulo = ['public/js/entrenadores.js'];
            
            $this->view('entrenadores/form', compact(
                'entrenador', 'clubes', 'clubesAsignados', 'errores', 'paises', 'scriptsModulo'
            ));
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $this->redirect('index.php?c=entrenadores&a=index');
        }
    }
    
    public function guardar(): void {
        $this->requireRol(['Administrador', 'Entrenador']);
        $id      = (int)($_POST['id'] ?? 0);
        $errores = [];
        
        try {
            // ==================== NOMBRES ====================
            $pnombre = trim($_POST['pnombre_entrenador'] ?? '');
            if ($pnombre === '') {
                $errores['pnombre_entrenador'] = 'El primer nombre es obligatorio';
            } else {
                try { $pnombre = Validators::nombre($pnombre, 'Primer nombre', 2, 50); }
                catch (InvalidArgumentException $e) { $errores['pnombre_entrenador'] = $e->getMessage(); }
            }
            
            $snombre = trim($_POST['snombre_entrenador'] ?? '');
            if ($snombre !== '') {
                try { $snombre = Validators::nombre($snombre, 'Segundo nombre', 2, 50); }
                catch (InvalidArgumentException $e) { $errores['snombre_entrenador'] = $e->getMessage(); }
            }
            
            $papellido = trim($_POST['apellido_entrenador'] ?? '');
            if ($papellido === '') {
                $errores['apellido_entrenador'] = 'El primer apellido es obligatorio';
            } else {
                try { $papellido = Validators::nombre($papellido, 'Primer apellido', 2, 50); }
                catch (InvalidArgumentException $e) { $errores['apellido_entrenador'] = $e->getMessage(); }
            }
            
            $sapellido = trim($_POST['sapellido_entrenador'] ?? '');
            if ($sapellido !== '') {
                try { $sapellido = Validators::nombre($sapellido, 'Segundo apellido', 2, 50); }
                catch (InvalidArgumentException $e) { $errores['sapellido_entrenador'] = $e->getMessage(); }
            }
            
            // ==================== CÉDULA ====================
            $cedula = trim($_POST['cedula_entrenador'] ?? '');
            if ($cedula === '') {
                $errores['cedula_entrenador'] = 'La cédula es obligatoria';
            } else {
                try {
                    $cedula = Validators::cedula($cedula);
                    $m = new Entrenador();
                    if ($m->existeCedula($cedula, $id > 0 ? $id : null)) {
                        $errores['cedula_entrenador'] = 'Ya existe un entrenador con esa cédula';
                    }
                } catch (InvalidArgumentException $e) {
                    $errores['cedula_entrenador'] = $e->getMessage();
                }
            }
            
            // ==================== TELÉFONO ====================
            $telefono = trim($_POST['telefono'] ?? '');
            if ($telefono !== '') {
                try { $telefono = Validators::telefono($telefono, 'Teléfono'); }
                catch (InvalidArgumentException $e) { $errores['telefono'] = $e->getMessage(); }
            }
            
            // ==================== CORREO ====================
            $correo = trim($_POST['correo'] ?? '');
            if ($correo !== '') {
                try { $correo = Validators::email($correo, 'Correo'); }
                catch (InvalidArgumentException $e) { $errores['correo'] = $e->getMessage(); }
            }
            
            // ==================== RE-RENDER SI HAY ERRORES ====================
            if (!empty($errores)) {
                $_SESSION['error_toast'] = 'Error: ' . implode(' | ', array_values($errores));
                $this->reRenderForm($id, $errores);
                return;
            }
            
            // ==================== GUARDAR ====================
            $datos = [
                'pnombre_entrenador'   => $pnombre,
                'snombre_entrenador'   => $snombre ?: null,
                'apellido_entrenador'  => $papellido,
                'sapellido_entrenador' => $sapellido ?: null,
                'cedula_entrenador'    => $cedula,
                'telefono'             => $telefono ?: null,
                'correo'               => $correo ?: null,
                'activo'               => isset($_POST['activo']) ? 1 : 0,
            ];
            
            $m = new Entrenador();
            if ($id > 0) {
                $m->actualizar($id, $datos);
                $mensaje = "Entrenador actualizado correctamente";
            } else {
                $id = $m->crear($datos);
                $mensaje = "Entrenador creado correctamente";
            }
            
            if ($id) {
                $m->asignarClubes($id, $_POST['clubes'] ?? []);
            }
            
            $_SESSION['ok'] = $mensaje;
            $this->redirect('index.php?c=entrenadores&a=index');
            
        } catch (InvalidArgumentException $e) {
            $_SESSION['error_toast'] = $e->getMessage();
            $this->reRenderForm($id, ['general' => $e->getMessage()]);
        } catch (Exception $e) {
            error_log("[EntrenadoresController::guardar] " . $e->getMessage());
            $_SESSION['error_toast'] = "Error al guardar: " . $e->getMessage();
            $this->reRenderForm($id, ['general' => "Error al guardar: " . $e->getMessage()]);
        }
    }
    
    private function reRenderForm(int $id, array $errores): void {
        $m = new Entrenador();
        $entrenador = ($id > 0) ? $m->obtener($id) : [];
        
        if (!empty($_POST)) {
            $entrenador = array_merge($entrenador ?: [], [
                'id_entrenador'        => $id,
                'pnombre_entrenador'   => trim($_POST['pnombre_entrenador']   ?? ''),
                'snombre_entrenador'   => trim($_POST['snombre_entrenador']   ?? ''),
                'apellido_entrenador'  => trim($_POST['apellido_entrenador']  ?? ''),
                'sapellido_entrenador' => trim($_POST['sapellido_entrenador'] ?? ''),
                'cedula_entrenador'    => trim($_POST['cedula_entrenador']    ?? ''),
                'telefono'             => trim($_POST['telefono']             ?? ''),
                'correo'               => trim($_POST['correo']               ?? ''),
                'activo'               => isset($_POST['activo']) ? 1 : 0,
            ]);
        }
        
        $clubesAsignados = !empty($_POST['clubes'])
            ? array_map('intval', (array)$_POST['clubes'])
            : (($id > 0) ? $m->clubesDe($id) : []);
        
        $clubes = (new Club())->todos();
        $paises = Club::getPaises();
        
        $scriptsModulo = ['public/js/entrenadores.js'];
        
        $this->view('entrenadores/form', compact(
            'entrenador', 'clubes', 'clubesAsignados', 'errores', 'paises', 'scriptsModulo'
        ));
    }
    
    public function eliminar(): void {
        $this->requireRol(['Administrador']);
        try {
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) throw new InvalidArgumentException("ID inválido");
            $m = new Entrenador();
            if (!$m->obtener($id)) throw new Exception("Entrenador no encontrado");
            if ($m->eliminar($id)) $_SESSION['ok']    = "Entrenador eliminado correctamente";
            else                   $_SESSION['error'] = "No se pudo eliminar";
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        $this->redirect('index.php?c=entrenadores&a=index');
    }
}