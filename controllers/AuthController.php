<?php
/**
 * Controlador de Autenticación
 * 
 * v3.2 — Usa renderStandalone() para el login 
 *         seguridad (CSRF, session_regenerate, rate limit).
 */
class AuthController extends Controller {
    
    private const MAX_INTENTOS = 5;
    private const BLOQUEO_SEG  = 15 * 60; // 15 minutos
    
    public function login(): void {
        $this->securityHeaders();
        
        // Si ya hay sesión activa → al dashboard
        if (isset($_SESSION['usuario'])) {
            $this->redirect('index.php?c=dashboard&a=index');
            return;
        }
        
        $error = null;
        
        // ¿Está bloqueado por intentos fallidos?
        if ($this->estaBloqueado()) {
            $minutosRestantes = (int)ceil(($this->bloqueoExpira() - time()) / 60);
            $csrfToken = $this->csrfToken();
            $this->renderStandalone('auth/login', [
                'error'     => "Demasiados intentos fallidos. Intenta de nuevo en {$minutosRestantes} minuto(s).",
                'csrfToken' => $csrfToken,
            ]);
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            try {
                // CSRF
                $this->verifyCsrf();
                
                $username = trim($_POST['username'] ?? '');
                $password = $_POST['password'] ?? '';
                
                if ($username === '' || $password === '') {
                    throw new InvalidArgumentException("Completa usuario y contraseña");
                }
                
                $usuarioModel = new Usuario();
                $usuario = $usuarioModel->autenticar($username, $password);
                
                if (!$usuario) {
                    $this->registrarIntentoFallido();
                    throw new Exception("Usuario o contraseña incorrectos");
                }
                
                // ==================== LOGIN EXITOSO ====================
                
                session_regenerate_id(true);
                
                $this->rehashPasswordSiNecesario($usuarioModel, (int)$usuario['id_usuario'], $password);
                
                $_SESSION['usuario'] = $usuario;
                
                unset($_SESSION['login_attempts']);
                unset($_SESSION['login_blocked_until']);
                
                $this->actualizarUltimoAcceso($usuarioModel, (int)$usuario['id_usuario']);
                
                $redirect = $_SESSION['redirect_after_login'] ?? 'index.php?c=dashboard&a=index';
                unset($_SESSION['redirect_after_login']);
                
                if (strpos($redirect, 'http') === 0 && strpos($redirect, BASE_URL) !== 0) {
                    $redirect = 'index.php?c=dashboard&a=index';
                }
                if (strpos($redirect, BASE_URL) === 0) {
                    $redirect = substr($redirect, strlen(BASE_URL));
                }
                if (strpos($redirect, '/index.php') !== false) {
                    $pos = strpos($redirect, '/index.php');
                    $redirect = substr($redirect, $pos + 1);
                }
                
                $this->redirect($redirect);
                return;
                
            } catch (InvalidArgumentException $e) {
                $error = $e->getMessage();
                error_log("[AuthController::login] " . $e->getMessage());
            } catch (Exception $e) {
                $error = $e->getMessage();
                error_log("[AuthController::login] " . $e->getMessage());
            }
        }
        
        // Renderizar vista con CSRF token
        $csrfToken = $this->csrfToken();
        $this->renderStandalone('auth/login', compact('error', 'csrfToken'));
    }
    
    public function logout(): void {
        $_SESSION = [];
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        
        session_destroy();
        $this->redirect('index.php?c=auth&a=login');
    }
    
    // ==================== AUXILIARES DE SEGURIDAD ====================
    
    private function estaBloqueado(): bool {
        return !empty($_SESSION['login_blocked_until'])
            && time() < (int)$_SESSION['login_blocked_until'];
    }
    
    private function bloqueoExpira(): int {
        return (int)($_SESSION['login_blocked_until'] ?? 0);
    }
    
    private function registrarIntentoFallido(): void {
        $intentos = (int)($_SESSION['login_attempts'] ?? 0) + 1;
        $_SESSION['login_attempts'] = $intentos;
        
        if ($intentos >= self::MAX_INTENTOS) {
            $_SESSION['login_blocked_until'] = time() + self::BLOQUEO_SEG;
            $_SESSION['login_attempts']      = 0;
            error_log("[AuthController] Bloqueo por {$intentos} intentos fallidos");
        }
    }
    
    private function rehashPasswordSiNecesario(Usuario $model, int $idUsuario, string $passwordPlano): void {
        try {
            $hash = $model->obtenerHashActual($idUsuario);
            if ($hash && password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                $model->rehashPassword($idUsuario, $passwordPlano);
            }
        } catch (Exception $e) {
            // Silencioso
        }
    }
    
    private function actualizarUltimoAcceso(Usuario $model, int $idUsuario): void {
        try {
            $model->actualizarUltimoAcceso($idUsuario);
        } catch (Exception $e) {
            // Silencioso si la columna no existe
        }
    }
}