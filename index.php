<?php

/**
 * Front controller (Router básico)
 * URL: index.php?c=controlador&a=accion
 * 
 * @version 2.1 - Incluye Validators global
 */

// ==================== VALIDACIÓN DE ARCHIVOS DE CONFIGURACIÓN ====================

$configFile = __DIR__ . '/config/config.php';
if (!file_exists($configFile)) {
    die("Error: Archivo de configuración no encontrado en: config/config.php");
}
require_once $configFile;

// ==================== VALIDACIÓN DE ARCHIVOS DEL CORE ====================

$coreFiles = [
    'Database'   => __DIR__ . '/core/Database.php',
    'Model'      => __DIR__ . '/core/Model.php',
    'Controller' => __DIR__ . '/core/Controller.php',
    'helpers'    => __DIR__ . '/core/helpers.php',
    'Validators' => __DIR__ . '/core/Validators.php',   // ← NUEVO
];

foreach ($coreFiles as $nombre => $ruta) {
    if (!file_exists($ruta)) {
        die("Error: Archivo core '$nombre' no encontrado en: $ruta");
    }
    require_once $ruta;
}

// ==================== AUTOLOAD DE MODELOS Y CONTROLADORES ====================

spl_autoload_register(function ($class) {
    $directorios = [
        __DIR__ . '/models/',
        __DIR__ . '/controllers/',
    ];
    
    foreach ($directorios as $directorio) {
        $archivo = $directorio . $class . '.php';
        if (file_exists($archivo)) {
            require_once $archivo;
            return true;
        }
    }
    
    error_log("Clase no encontrada: $class");
    return false;
});

// ==================== VALIDACIÓN DE PARÁMETROS ====================

$controlador = $_GET['c'] ?? 'auth';
$accion      = $_GET['a'] ?? 'login';

if (!preg_match('/^[a-zA-Z0-9_]+$/', $controlador)) {
    die("Error: Nombre de controlador inválido");
}
if (!preg_match('/^[a-zA-Z0-9_]+$/', $accion)) {
    die("Error: Nombre de acción inválido");
}

// ==================== INSTANCIAR CONTROLADOR ====================

$claseControlador = ucfirst($controlador) . 'Controller';

if (!class_exists($claseControlador)) {
    http_response_code(404);
    die("Error 404: Controlador '$claseControlador' no existe");
}

try {
    $ctrl = new $claseControlador();
    
    if (!method_exists($ctrl, $accion)) {
        http_response_code(404);
        die("Error 404: Acción '$accion' no existe en el controlador '$claseControlador'");
    }
    
    $ctrl->$accion();
    
} catch (Exception $e) {
    error_log("Error en el controlador: " . $e->getMessage());
    
    if (defined('DEBUG_MODE') && DEBUG_MODE === true) {
        die("Error: " . $e->getMessage());
    } else {
        die("Error interno del servidor. Por favor, contacte al administrador.");
    }
}