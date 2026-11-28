<?php
/**
 * Configuración global del sistema
 */
define('DB_HOST', 'localhost');
define('DB_USER', 'jesus');
define('DB_PASS', '1234');
define('DB_NAME', 'gimnasio_boxeo');

// URL base: ajustar según despliegue
define('BASE_URL', 'http://localhost/boxeo/');

// Modo debug (mostrar errores detallados en pantalla, credenciales demo, etc.)
define('DEBUG_MODE', false);

// Zona horaria
date_default_timezone_set('America/Caracas');

// ==================== SESIÓN SEGURA ====================
if (session_status() === PHP_SESSION_NONE) {
    // Solo aplicar 'secure' si estamos en HTTPS
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    
    session_set_cookie_params([
        'lifetime' => 0,              // hasta cerrar navegador
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,       // requiere HTTPS
        'httponly' => true,           // JavaScript NO puede leer la cookie
        'samesite' => 'Lax',          // protege contra CSRF desde otros sitios
    ]);
    
    session_name('BOXEO_SESSID');     // nombre custom (dificulta ataques genéricos)
    session_start();
}