<?php
/**
 * Controlador de Reportes
 * 
 * v6.0 — Lógica delegada a Model Reporte.
 *        AJAX usa $this->json() (no header+echo+exit).
 *        Pasa $scriptsModulo → reportes.js.
 *        
 */
class ReportesController extends Controller {
    
    public function index(): void {
        try {
            $this->requireLogin();
            
            $tipo = trim($_GET['tipo'] ?? '');
            $datos = [];
            $tituloReporte = '';
            
            if ($tipo !== '') {
                $resultado = (new Reporte())->obtenerDatos($tipo, $_GET);
                $datos         = $resultado['datos'];
                $tituloReporte = $resultado['titulo'];
            }
            
            $clubes     = (new Club())->todos();
            $categorias = (new Categoria())->todos();
            
            $scriptsModulo = ['public/js/reportes.js'];
            
            $this->view('reportes/index', compact(
                'tipo', 'datos', 'clubes', 'categorias', 'tituloReporte', 'scriptsModulo'
            ));
            
        } catch (Exception $e) {
            error_log("[ReportesController::index] " . $e->getMessage());
            $_SESSION['error'] = "Error al cargar los reportes";
            $this->redirect('index.php?c=dashboard&a=index');
        }
    }
    
    public function ajax(): void {
        try {
            $this->requireLogin();
            
            $tipo = trim($_GET['tipo'] ?? '');
            if ($tipo === '') {
                $this->json([
                    'status' => 'success',
                    'tipo'   => '',
                    'titulo' => '',
                    'datos'  => [],
                    'total'  => 0
                ]);
            }
            
            $resultado = (new Reporte())->obtenerDatos($tipo, $_GET);
            
            $this->json([
                'status' => 'success',
                'tipo'   => $tipo,
                'titulo' => $resultado['titulo'],
                'datos'  => $resultado['datos'],
                'total'  => count($resultado['datos'])
            ]);
            
        } catch (Throwable $e) {
            error_log("[ReportesController::ajax] " . $e->getMessage());
            $this->json([
                'status'  => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
    
    public function exportar(): void {
        try {
            $this->requireLogin();
            
            $tipo = trim($_GET['tipo'] ?? '');
            $resultado = (new Reporte())->obtenerDatos($tipo, $_GET);
            
            $datos         = $resultado['datos'];
            $tituloReporte = $resultado['titulo'];
            
            // PDF es un HTML autónomo, se incluye directo (sin layout)
            include __DIR__ . '/../views/reportes/pdf.php';
            
        } catch (Exception $e) {
            error_log("[ReportesController::exportar] " . $e->getMessage());
            $_SESSION['error'] = "Error al exportar el reporte";
            $this->redirect('index.php?c=reportes&a=index');
        }
    }
}