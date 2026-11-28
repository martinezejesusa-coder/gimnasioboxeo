<?php
/**
 * Controlador de Clubes
 * 
 * v2.0 — Validators centralizados. Upload con MIME real (finfo) + bin2hex.
 *        Logo anterior eliminado al reemplazar. AJAX con $this->json().
 *        reRenderForm() unificado. Pasa $scriptsModulo → clubes.js.
 */
class ClubesController extends Controller {
    
    private const UPLOAD_LOGOS_DIR = '/../public/uploads/clubes/';
    private const MAX_LOGO_SIZE    = 2 * 1024 * 1024; // 2 MB
    private const ALLOWED_LOGO_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];
    
    public function index(): void {
        try {
            $this->requireLogin();
            $clubes = (new Club())->todos();
            $this->view('clubes/index', compact('clubes'));
        } catch (Exception $e) {
            $_SESSION['error'] = "Error al cargar la lista de clubes";
            $this->redirect('index.php?c=dashboard&a=index');
        }
    }
    
    public function ver(): void {
        try {
            $this->requireLogin();
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) throw new InvalidArgumentException("ID de club inválido");
            
            $m = new Club();
            $club = $m->obtener($id);
            if (!$club) throw new Exception("Club no encontrado");
            
            $atletas      = $m->atletasDe($id);
            $entrenadores = $m->entrenadoresDe($id);
            $this->view('clubes/ver', compact('club', 'atletas', 'entrenadores'));
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $this->redirect('index.php?c=clubes&a=index');
        }
    }
    
    public function form(): void {
        try {
            $this->requireRol(['Administrador', 'Entrenador']);
            $id = (int)($_GET['id'] ?? 0);
            $club = []; $entrenadorActual = null; $errores = [];
            
            if ($id > 0) {
                $m = new Club();
                $club = $m->obtener($id);
                if (!$club) throw new Exception("Club no encontrado");
                $entrenadorActual = $m->obtenerEntrenadorResponsable($id);
            }
            
            $entrenadores = (new Entrenador())->todos();
            $estados      = (new Club())->getEstados();
            $paises       = Club::getPaises();
            
            $scriptsModulo = ['public/js/clubes.js'];
            
            $this->view('clubes/form', compact(
                'club', 'entrenadores', 'entrenadorActual', 'errores', 'estados', 'paises', 'scriptsModulo'
            ));
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $this->redirect('index.php?c=clubes&a=index');
        }
    }
    
    public function guardar(): void {
        $this->requireRol(['Administrador', 'Entrenador']);
        $id      = (int)($_POST['id'] ?? 0);
        $errores = [];
        
        try {
            // ==================== NOMBRE ====================
            $nombre = trim($_POST['nombre_club'] ?? '');
            if ($nombre === '') {
                $errores['nombre_club'] = 'El nombre del club es obligatorio';
            } else {
                try {
                    $nombre = Validators::textoGenerico($nombre, 'Nombre del club', 3, 100);
                    $m = new Club();
                    if ($m->existeNombre($nombre, $id > 0 ? $id : null)) {
                        $errores['nombre_club'] = 'Ya existe un club con ese nombre';
                    }
                } catch (InvalidArgumentException $e) {
                    $errores['nombre_club'] = $e->getMessage();
                }
            }
            
            // ==================== UBICACIÓN ====================
            $ubicacion = trim($_POST['ubicacion'] ?? '');
            if ($ubicacion !== '') {
                try { $ubicacion = Validators::textoGenerico($ubicacion, 'Ubicación', 1, 255); }
                catch (InvalidArgumentException $e) { $errores['ubicacion'] = $e->getMessage(); }
            }
            
            // ==================== GEOGRAFÍA ====================
            $id_parroquia = !empty($_POST['id_parroquia']) ? (int)$_POST['id_parroquia'] : null;
            
            // ==================== TELÉFONO ====================
            $telefono = trim($_POST['telefono'] ?? '');
            if ($telefono !== '') {
                try { $telefono = Validators::telefono($telefono, 'Teléfono'); }
                catch (InvalidArgumentException $e) { $errores['telefono'] = $e->getMessage(); }
            }
            
            // ==================== CORREO ====================
            $correo = trim($_POST['correo'] ?? '');
            if ($correo !== '') {
                try {
                    $correo = Validators::email($correo, 'Correo');
                    $m = new Club();
                    if ($m->existeCorreo($correo, $id > 0 ? $id : null)) {
                        $errores['correo'] = 'Ya existe un club con ese correo';
                    }
                } catch (InvalidArgumentException $e) {
                    $errores['correo'] = $e->getMessage();
                }
            }
            
            // ==================== LOGO ====================
            $logoRuta = null;
            if (!empty($_FILES['logo']['name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
                try {
                    $logoRuta = $this->procesarLogo();
                } catch (InvalidArgumentException $e) {
                    $errores['logo'] = $e->getMessage();
                } catch (Exception $e) {
                    error_log("[ClubesController][logo] " . $e->getMessage());
                    $errores['logo'] = "Error al subir el logo";
                }
            }
            
            // ==================== RE-RENDER SI HAY ERRORES ====================
            if (!empty($errores)) {
                $_SESSION['error_toast'] = 'Error: ' . implode(' | ', array_values($errores));
                $this->reRenderForm($id, $errores, $logoRuta);
                return;
            }
            
            // ==================== GUARDAR ====================
            $datos = [
                'nombre_club'   => $nombre,
                'ubicacion'     => $ubicacion ?: null,
                'id_parroquia'  => $id_parroquia,
                'telefono'      => $telefono ?: null,
                'correo'        => $correo ?: null,
                'logo'          => $logoRuta,
                'id_entrenador' => !empty($_POST['id_entrenador']) ? (int)$_POST['id_entrenador'] : null,
            ];
            
            $m = new Club();
            if ($id > 0) {
                $m->actualizar($id, $datos);
                $mensaje = "Club actualizado correctamente";
            } else {
                $id = $m->crear($datos);
                $mensaje = "Club creado correctamente";
            }
            
            // ==================== ELIMINAR LOGO ANTERIOR ====================
            if ($logoRuta) {
                $logoAnterior = $_POST['logo_anterior'] ?? null;
                if ($logoAnterior && $logoAnterior !== $logoRuta) {
                    $this->eliminarArchivoFisico($logoAnterior);
                }
            }
            
            $_SESSION['ok'] = $mensaje;
            $this->redirect('index.php?c=clubes&a=index');
            
        } catch (InvalidArgumentException $e) {
            $_SESSION['error_toast'] = $e->getMessage();
            $this->reRenderForm($id, ['general' => $e->getMessage()]);
        } catch (Exception $e) {
            error_log("[ClubesController::guardar] " . $e->getMessage());
            $_SESSION['error_toast'] = "Error al guardar: " . $e->getMessage();
            $this->reRenderForm($id, ['general' => "Error al guardar: " . $e->getMessage()]);
        }
    }
    
    private function reRenderForm(int $id, array $errores, ?string $logoRuta = null): void {
        $m = new Club();
        $club = ($id > 0) ? $m->obtener($id) : [];
        
        if (!empty($_POST)) {
            $club = array_merge($club ?: [], [
                'id_club'       => $id,
                'nombre_club'   => trim($_POST['nombre_club'] ?? ''),
                'ubicacion'     => trim($_POST['ubicacion']   ?? ''),
                'id_estado'     => !empty($_POST['id_estado'])    ? (int)$_POST['id_estado']    : null,
                'id_municipio'  => !empty($_POST['id_municipio']) ? (int)$_POST['id_municipio'] : null,
                'id_parroquia'  => !empty($_POST['id_parroquia']) ? (int)$_POST['id_parroquia'] : null,
                'telefono'      => trim($_POST['telefono'] ?? ''),
                'correo'        => trim($_POST['correo']   ?? ''),
                'logo'          => $logoRuta ?? ($club['logo'] ?? null),
            ]);
        }
        
        $entrenadores = (new Entrenador())->todos();
        $estados      = (new Club())->getEstados();
        $paises       = Club::getPaises();
        $entrenadorActual = !empty($_POST['id_entrenador'])
            ? (int)$_POST['id_entrenador']
            : ($id > 0 ? $m->obtenerEntrenadorResponsable($id) : null);
        
        $scriptsModulo = ['public/js/clubes.js'];
        
        $this->view('clubes/form', compact(
            'club', 'entrenadores', 'entrenadorActual', 'errores', 'estados', 'paises', 'scriptsModulo'
        ));
    }
    
    public function eliminar(): void {
        $this->requireRol(['Administrador']);
        try {
            $id = (int)($_GET['id'] ?? 0);
            (new Club())->eliminar($id);
            $_SESSION['ok'] = "Club eliminado correctamente";
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        $this->redirect('index.php?c=clubes&a=index');
    }
    
    // ==================== ENDPOINTS AJAX ====================
    public function municipiosAjax(): void {
        $this->requireLogin();
        try {
            $id_estado = (int)($_GET['id_estado'] ?? 0);
            $this->json((new Club())->getMunicipios($id_estado));
        } catch (Exception $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }
    
    public function parroquiasAjax(): void {
        $this->requireLogin();
        try {
            $id_municipio = (int)($_GET['id_municipio'] ?? 0);
            $this->json((new Club())->getParroquias($id_municipio));
        } catch (Exception $e) {
            $this->json(['error' => $e->getMessage()], 500);
        }
    }
    
    // ==================== UPLOADS ====================
    private function procesarLogo(): string {
        $archivo = $_FILES['logo'];
        
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException("Error de subida del logo (código: {$archivo['error']})");
        }
        if ($archivo['size'] > self::MAX_LOGO_SIZE) {
            throw new InvalidArgumentException("El logo excede 2MB");
        }
        
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
        if (!isset(self::ALLOWED_LOGO_MIMES[$mime])) {
            throw new InvalidArgumentException("El archivo no es una imagen válida (MIME: $mime)");
        }
        $extension = self::ALLOWED_LOGO_MIMES[$mime];
        
        $nombreArchivo = 'club_' . bin2hex(random_bytes(10)) . '.' . $extension;
        $rutaDestino   = __DIR__ . self::UPLOAD_LOGOS_DIR . $nombreArchivo;
        $directorio    = dirname($rutaDestino);
        if (!is_dir($directorio)) mkdir($directorio, 0755, true);
        
        if (!move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
            throw new Exception("Error al mover el logo al destino");
        }
        return 'public/uploads/clubes/' . $nombreArchivo;
    }
    
    private function eliminarArchivoFisico(string $rutaRelativa): void {
        $rutaFisica = __DIR__ . '/../' . ltrim($rutaRelativa, '/');
        if (file_exists($rutaFisica) && is_file($rutaFisica)) {
            @unlink($rutaFisica);
        }
    }
}