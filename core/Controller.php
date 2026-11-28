<?php
/**
 * Controlador Base
 * 
 * Proporciona funcionalidades comunes a todos los controladores.
 * 
 * v2.0 — Añadido: CSRF token, verificación CSRF, security headers.
 */
abstract class Controller {
    
    /**
     * Renderiza una vista dentro de su plantilla principal.
     */
    protected function view(string $vista, array $datos = [], string $layout = 'main'): void {
        extract($datos);
        $contenidoVista = __DIR__ . '/../views/' . $vista . '.php';
        
        if (!file_exists($contenidoVista)) {
            die("Vista no encontrada: $vista");
        }
        
        ob_start();
        include $contenidoVista;
        $contenido = ob_get_clean();
        
        include __DIR__ . '/../views/layouts/' . $layout . '.php';
    }

    /**
     * Envía una respuesta en formato JSON y termina la ejecución del script.
     */
    protected function json(array $data, int $statusCode = 200): void {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * Determina si la petición actual se realizó mediante AJAX.
     */
    protected function isAjax(): bool {
        $isXmlHttpRequest = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
                            strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        
        $acceptsJson = isset($_SERVER['HTTP_ACCEPT']) && 
                       strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;

        return $isXmlHttpRequest || $acceptsJson;
    }

    /**
     * Verifica que el usuario haya iniciado sesión. Redirige o devuelve error según el tipo de petición.
     */
    protected function requireLogin(): void {
        if (!isset($_SESSION['usuario'])) {
            if ($this->isAjax()) {
                $this->json(['status' => 'error', 'mensaje' => 'Sesión expirada', 'redirect' => 'index.php?c=auth&a=login'], 401);
            }
            // Guardar URL actual para redirigir después del login
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '';
            header('Location: ' . BASE_URL . 'index.php?c=auth&a=login');
            exit;
        }
    }

    /**
     * Restringe el acceso a roles específicos. Redirige o devuelve error según el tipo de petición.
     */
    protected function requireRol(array $roles): void {
        $this->requireLogin();
        
        if (!in_array($_SESSION['usuario']['rol'], $roles)) {
            if ($this->isAjax()) {
                $this->json(['status' => 'error', 'mensaje' => 'No tienes permisos para esta acción'], 403);
            }
            $_SESSION['error'] = 'No tiene permisos para acceder a esta sección.';
            header('Location: ' . BASE_URL . 'index.php?c=dashboard&a=index');
            exit;
        }
    }

    /**
     * Redirige a una URL interna.
     */
    protected function redirect(string $url): void {
        header('Location: ' . BASE_URL . $url);
        exit;
    }
    
    // ==================== CSRF ====================
    
    /**
     * Genera (o reutiliza) un token CSRF en sesión.
     */
    protected function csrfToken(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
    
    /**
     * Verifica que el token CSRF del POST coincida con el de la sesión.
     * Lanza InvalidArgumentException si no coincide.
     */
    protected function verifyCsrf(): void {
        $tokenSesion = $_SESSION['csrf_token'] ?? '';
        $tokenPost   = $_POST['csrf_token']   ?? '';
        
        if ($tokenSesion === '' || !hash_equals($tokenSesion, $tokenPost)) {
            throw new InvalidArgumentException("Token de seguridad inválido. Recarga la página e intenta de nuevo.");
        }
    }
    
    // ==================== Headers de seguridad ====================
    
    /**
     * Aplica cabeceras de seguridad básicas a la respuesta.
     * Llamar antes de renderizar cualquier vista.
     */
    protected function securityHeaders(): void {
        if (headers_sent()) return;
        
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
        /**
     * Renderiza una vista SIN layout (sin sidebar, sin topbar).
     * 
     * La vista debe contener HTML completo (<!DOCTYPE html>, <head>, <body>).
     * Útil para pantallas de autenticación, errores, PDFs, etc.
     * 
     * Uso: $this->renderStandalone('auth/login', compact('error'));
     */
    protected function renderStandalone(string $vista, array $datos = []): void {
        extract($datos);
        $archivo = __DIR__ . '/../views/' . $vista . '.php';
        
        if (!file_exists($archivo)) {
            die("Vista no encontrada: $vista");
        }
        
        include $archivo;
    }
}