<?php
/**
 * Controlador de Atletas
 * 
 * v2.0 — Validación MIME real (finfo), nombres aleatorios seguros (bin2hex),
 *        reporte de errores de upload, eliminación de foto anterior al reemplazar.
 */
class AtletasController extends Controller {
    
    private const UPLOAD_FOTOS_DIR = '/../public/uploads/atletas/';
    private const UPLOAD_DOCS_DIR  = '/../public/uploads/documentos/';
    private const MAX_FILE_SIZE    = 5 * 1024 * 1024;
    
    // Extensiones + MIME reales permitidos (validación doble)
    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];
    private const ALLOWED_DOC_MIMES = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    ];
    
    public function index(): void {
        try {
            $this->requireLogin();
            $clubes     = (new Club())->todos();
            $categorias = (new Categoria())->todos();
            $scriptsModulo = ['public/js/atletas.js'];
            $this->view('atletas/index', compact('clubes', 'categorias', 'scriptsModulo'));
        } catch (Exception $e) {
            error_log("[AtletasController::index] " . $e->getMessage());
            $_SESSION['error'] = "Error al cargar la lista de atletas";
            $this->redirect('index.php?c=dashboard&a=index');
        }
    }
    
    public function ajaxListar(): void {
        $this->requireLogin();
        try {
            $resultado = (new Atleta())->listarServerSide($_POST);
            $this->json($resultado);
        } catch (Exception $e) {
            error_log("[AtletasController::ajaxListar] " . $e->getMessage());
            $this->json(['error' => $e->getMessage()], 500);
        }
    }
    
    public function ver(): void {
        try {
            $this->requireLogin();
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) throw new InvalidArgumentException("ID inválido");
            
            $model  = new Atleta();
            $atleta = $model->obtener($id);
            if (!$atleta) throw new Exception("Atleta no encontrado");
            
            $documentos = $model->documentos($id);
            $historial  = $model->historialCombates($id);
            
            $edad = calcularEdad($atleta['fecha_nacimiento']);
            
            $nivel      = $atleta['nivel_calculado'] ?? 'Novato';
            $colorBadge = 'bg-secondary';
            if ($nivel === 'Intermedio') $colorBadge = 'bg-primary';
            elseif ($nivel === 'Avanzado') $colorBadge = 'bg-warning text-dark';
            elseif ($nivel === 'Experto') $colorBadge = 'bg-danger';
            
            foreach ($historial as &$c) {
                $esLocal = (int)$c['id_atleta_local'] === $id;
                $c['rival'] = $esLocal ? $c['visitante_nombre'] : $c['local_nombre'];
                
                $resultado = $c['resultado'];
                if ($resultado === 'Empate') {
                    $c['resultado_atleta'] = 'Empate';
                    $c['color_resultado']  = 'secondary';
                } elseif (($esLocal && $resultado === 'Local') || (!$esLocal && $resultado === 'Visitante')) {
                    $c['resultado_atleta'] = 'Victoria';
                    $c['color_resultado']  = 'success';
                } elseif ($resultado !== 'Pendiente') {
                    $c['resultado_atleta'] = 'Derrota';
                    $c['color_resultado']  = 'danger';
                } else {
                    $c['resultado_atleta'] = 'Pendiente';
                    $c['color_resultado']  = 'warning';
                }
            }
            unset($c);
            
            $this->view('atletas/ver', compact(
                'atleta', 'documentos', 'historial', 'edad', 'nivel', 'colorBadge'
            ));
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $this->redirect('index.php?c=atletas&a=index');
        }
    }
    
    public function form(): void {
        try {
            $this->requireRol(['Administrador', 'Entrenador']);
            $id = (int)($_GET['id'] ?? 0);
            $atleta = [];
            $documentosExistentes = [];
            
            if ($id > 0) {
                $model = new Atleta();
                $atleta = $model->obtener($id);
                if (!$atleta) throw new Exception("Atleta no encontrado");
                $documentosExistentes = $model->documentos($id);
            }
            
            $clubes     = (new Club())->todos();
            $categorias = (new Categoria())->todos();
            $scriptsModulo = ['public/js/atletas.js'];
            
            $this->view('atletas/form', compact(
                'atleta', 'clubes', 'categorias', 'documentosExistentes', 'scriptsModulo'
            ));
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
            $this->redirect('index.php?c=atletas&a=index');
        }
    }
    
    public function guardar(): void {
        $this->requireRol(['Administrador', 'Entrenador']);
        $id = (int)($_POST['id'] ?? 0);
        $esEdicion = $id > 0;
        $errores = [];
        
        try {
            $model = new Atleta();
            if ($esEdicion) $model->setIdAtleta($id);
            
            // ==================== SETTERS ====================
            try { $model->setPnombre($_POST['pnombre'] ?? null); }
            catch (InvalidArgumentException $e) { $errores['pnombre'] = $e->getMessage(); }
            
            try { $model->setSnombre($_POST['snombre'] ?? null); }
            catch (InvalidArgumentException $e) { $errores['snombre'] = $e->getMessage(); }
            
            try { $model->setPapellido($_POST['papellido'] ?? null); }
            catch (InvalidArgumentException $e) { $errores['papellido'] = $e->getMessage(); }
            
            try { $model->setSapellido($_POST['sapellido'] ?? null); }
            catch (InvalidArgumentException $e) { $errores['sapellido'] = $e->getMessage(); }
            
            try { $model->setFechaNacimiento($_POST['fecha_nacimiento'] ?? null); }
            catch (InvalidArgumentException $e) { $errores['fecha_nacimiento'] = $e->getMessage(); }
            
            try { $model->setIdClub(!empty($_POST['id_club']) ? (int)$_POST['id_club'] : null); }
            catch (InvalidArgumentException $e) { $errores['id_club'] = $e->getMessage(); }
            
            try { $model->setIdCategoria(!empty($_POST['id_categoria']) ? (int)$_POST['id_categoria'] : null); }
            catch (InvalidArgumentException $e) { $errores['id_categoria'] = $e->getMessage(); }
            
            // ==================== CÉDULA ====================
            $cedula = trim($_POST['cedula'] ?? '');
            if ($cedula === '') {
                $errores['cedula'] = 'La cédula es obligatoria';
            } else {
                try {
                    $model->setCedula($cedula);
                    if ($model->existeCedula($model->getCedula(), $esEdicion ? $id : null)) {
                        $errores['cedula'] = 'Ya existe un atleta registrado con esa cédula';
                    }
                } catch (InvalidArgumentException $e) {
                    $errores['cedula'] = $e->getMessage();
                }
            }
            
            // ==================== FOTO ====================
            $rutaFotoNueva = null;
            if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                try {
                    $rutaFotoNueva = $this->procesarFoto();
                    $model->setFoto($rutaFotoNueva);
                } catch (InvalidArgumentException $e) {
                    $errores['foto'] = $e->getMessage();
                } catch (Exception $e) {
                    error_log("[AtletasController::guardar][foto] " . $e->getMessage());
                    $errores['foto'] = "Error al subir la foto";
                }
            }
            
            if (!empty($errores)) {
                $this->json([
                    'status'  => 'error',
                    'mensaje' => 'Por favor, corrige los errores del formulario',
                    'errores' => $errores
                ], 422);
            }
            
            // ==================== PERSISTIR ====================
            if ($esEdicion) {
                $model->actualizar();
                $mensaje = "Atleta actualizado correctamente";
            } else {
                $id = $model->crear();
                $mensaje = "Atleta creado correctamente";
            }
            
            // ==================== ELIMINAR FOTO ANTERIOR ====================
            if ($esEdicion && $rutaFotoNueva) {
                $fotoAnterior = $_POST['foto_anterior'] ?? null;
                if ($fotoAnterior && $fotoAnterior !== $rutaFotoNueva) {
                    $this->eliminarArchivoFisico($fotoAnterior);
                }
            }
            
            // ==================== DOCUMENTOS ====================
            $resultadoDocs = $this->procesarDocumentos($model, $id);
            if ($resultadoDocs['subidos'] > 0) {
                $mensaje .= " Se subieron {$resultadoDocs['subidos']} documento(s)";
            }
            if (!empty($resultadoDocs['errores'])) {
                $mensaje .= " (" . count($resultadoDocs['errores']) . " archivo(s) rechazado(s))";
            }
            
            $this->json([
                'status'       => 'success',
                'mensaje'      => $mensaje,
                'url_redirect' => BASE_URL . 'index.php?c=atletas&a=index'
            ]);
            
        } catch (InvalidArgumentException $e) {
            $this->json(['status' => 'error', 'mensaje' => $e->getMessage()], 422);
        } catch (Exception $e) {
            error_log("[AtletasController::guardar] " . $e->getMessage());
            $this->json(['status' => 'error', 'mensaje' => 'Error interno: ' . $e->getMessage()], 500);
        }
    }
    
    public function eliminar(): void {
        $this->requireRol(['Administrador']);
        try {
            $id = (int)($_GET['id'] ?? 0);
            if ($id <= 0) throw new InvalidArgumentException("ID inválido");
            $model = new Atleta();
            if (!$model->obtener($id)) throw new Exception("Atleta no encontrado");
            if ($model->eliminar($id)) $_SESSION['ok'] = "Atleta desactivado correctamente";
            else throw new Exception("No se pudo desactivar el atleta");
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        $this->redirect('index.php?c=atletas&a=index');
    }
    
    /**
     * Elimina un documento del atleta (registro + archivo físico).
     */
    public function eliminarDocumento(): void {
        $this->requireRol(['Administrador', 'Entrenador']);
        $idDoc    = (int)($_GET['id_documento'] ?? 0);
        $idAtleta = (int)($_GET['id_atleta']    ?? 0);
        
        try {
            if ($idDoc <= 0 || $idAtleta <= 0) {
                throw new InvalidArgumentException("Parámetros inválidos");
            }
            $model = new Atleta();
            if (!$model->eliminarDocumento($idDoc, $idAtleta)) {
                throw new Exception("No se pudo eliminar el documento");
            }
            $_SESSION['ok'] = "Documento eliminado correctamente";
        } catch (Exception $e) {
            $_SESSION['error'] = $e->getMessage();
        }
        
        $this->redirect('index.php?c=atletas&a=form&id=' . $idAtleta);
    }
    
    // ==================== UPLOADS ====================
    
    /**
     * Procesa la foto con validación de MIME real (finfo).
     */
    private function procesarFoto(): string {
        $archivo = $_FILES['foto'];
        
        if ($archivo['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException("Error de subida de foto (código: {$archivo['error']})");
        }
        if ($archivo['size'] > self::MAX_FILE_SIZE) {
            throw new InvalidArgumentException("La foto excede 5MB");
        }
        
        // Validación de MIME real
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($archivo['tmp_name']);
        if (!isset(self::ALLOWED_IMAGE_MIMES[$mime])) {
            throw new InvalidArgumentException("El archivo no es una imagen válida (MIME: $mime)");
        }
        $extension = self::ALLOWED_IMAGE_MIMES[$mime];
        
        // Nombre seguro y aleatorio
        $nombreArchivo = 'atleta_' . bin2hex(random_bytes(10)) . '.' . $extension;
        $rutaDestino   = __DIR__ . self::UPLOAD_FOTOS_DIR . $nombreArchivo;
        $directorio    = dirname($rutaDestino);
        if (!is_dir($directorio)) mkdir($directorio, 0755, true);
        
        if (!move_uploaded_file($archivo['tmp_name'], $rutaDestino)) {
            throw new Exception("Error al mover la foto al destino");
        }
        return 'public/uploads/atletas/' . $nombreArchivo;
    }
    
    /**
     * Procesa los documentos. Retorna array con conteo y errores.
     */
    private function procesarDocumentos(Atleta $model, int $atletaId): array {
        $resultado = ['subidos' => 0, 'errores' => []];
        if (empty($_FILES['documentos']['name'][0])) return $resultado;
        
        $archivos = $_FILES['documentos'];
        $finfo    = new finfo(FILEINFO_MIME_TYPE);
        
        for ($i = 0; $i < count($archivos['name']); $i++) {
            if (empty($archivos['name'][$i]) || $archivos['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }
            
            $nombreOriginal = $archivos['name'][$i];
            $tmpPath        = $archivos['tmp_name'][$i];
            $tamano         = $archivos['size'][$i];
            
            try {
                if ($tamano > self::MAX_FILE_SIZE) {
                    throw new Exception("'{$nombreOriginal}' excede 5MB");
                }
                
                $mime = $finfo->file($tmpPath);
                if (!isset(self::ALLOWED_DOC_MIMES[$mime])) {
                    throw new Exception("'{$nombreOriginal}' tiene tipo no permitido ($mime)");
                }
                $extension = self::ALLOWED_DOC_MIMES[$mime];
                
                $nombreArchivo = 'doc_' . bin2hex(random_bytes(10)) . '.' . $extension;
                $rutaDestino   = __DIR__ . self::UPLOAD_DOCS_DIR . $nombreArchivo;
                $directorio    = dirname($rutaDestino);
                if (!is_dir($directorio)) mkdir($directorio, 0755, true);
                
                if (!move_uploaded_file($tmpPath, $rutaDestino)) {
                    throw new Exception("Error al mover '{$nombreOriginal}'");
                }
                
                $model->agregarDocumento(
                    $atletaId,
                    $nombreOriginal,
                    'public/uploads/documentos/' . $nombreArchivo
                );
                $resultado['subidos']++;
                
            } catch (Exception $e) {
                $resultado['errores'][] = $e->getMessage();
                error_log("[AtletasController][doc] " . $e->getMessage());
            }
        }
        return $resultado;
    }
    
    /**
     * Elimina un archivo físico del disco de forma segura.
     */
    private function eliminarArchivoFisico(string $rutaRelativa): void {
        $rutaFisica = __DIR__ . '/../' . ltrim($rutaRelativa, '/');
        if (file_exists($rutaFisica) && is_file($rutaFisica)) {
            @unlink($rutaFisica);
        }
    }
}