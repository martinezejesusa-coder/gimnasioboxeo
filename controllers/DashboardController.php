<?php
/**
 * Controlador del Dashboard
 * 
 * v4.0 — Sin `$db = Database::getInstance()` (no se usaba).
 *        Catch simplificado (debug solo si DEBUG_MODE).
 */
class DashboardController extends Controller {
    
    public function index(): void {
        try {
            $this->requireLogin();
            
            $dasData = new Dashboard();
            $stats            = $dasData->stats();
            $ultimos          = $dasData->ultimos();
            $nivelesQuery     = $dasData->niveles();
            
            $atletasNivel = [
                'Novato'     => (int)($nivelesQuery['Novato']     ?? 0),
                'Intermedio' => (int)($nivelesQuery['Intermedio'] ?? 0),
                'Avanzado'   => (int)($nivelesQuery['Avanzado']   ?? 0),
                'Experto'    => (int)($nivelesQuery['Experto']    ?? 0),
            ];
            
            $combatesMes      = $dasData->combatesMes();
            $torneosDetalle   = $dasData->torneosDetalle();
            
            $this->view('dashboard/index', compact(
                'stats', 'ultimos', 'atletasNivel', 'combatesMes', 'torneosDetalle'
            ));
            
        } catch (Throwable $e) {
            error_log("[DashboardController::index] " . $e->getMessage());
            
            // Modo debug: mostrar error en pantalla si estamos en el propio dashboard
            // (evita bucle de redirect)
            $currentUrl = $_SERVER['REQUEST_URI'] ?? '';
            if (defined('DEBUG_MODE') && DEBUG_MODE
                && strpos($currentUrl, 'c=dashboard') !== false
                && strpos($currentUrl, 'a=index') !== false) {
                die("
                    <div style='font-family:sans-serif;padding:20px;max-width:900px;margin:auto'>
                        <h1 style='color:#dc3545'>🚨 Error en el Dashboard</h1>
                        <p style='font-size:1.1rem'><strong>Mensaje:</strong> " . htmlspecialchars($e->getMessage()) . "</p>
                        <p><strong>Archivo:</strong> <code>" . htmlspecialchars($e->getFile()) . "</code></p>
                        <p><strong>Línea:</strong> <code>" . $e->getLine() . "</code></p>
                        <hr>
                        <h3>Stack trace:</h3>
                        <pre style='background:#f5f5f5;padding:15px;font-size:12px;overflow:auto;border-radius:5px'>" . htmlspecialchars($e->getTraceAsString()) . "</pre>
                        <hr>
                        <p><a href='?c=atletas&a=index'>← Ir a Atletas (funciona)</a></p>
                    </div>
                ");
            }
            
            $_SESSION['error'] = "Error al cargar el dashboard";
            $this->redirect('index.php?c=dashboard&a=index');
        }
    }
}