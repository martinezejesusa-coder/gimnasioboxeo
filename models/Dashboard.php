<?php
/**
 * Modelo Dashboard
 * 
 * v2.0 — Migrado 100% a executeQuery(). Manejo de NULLs con COALESCE.
 */
class Dashboard extends Model {
    
    /**
     * Estadísticas generales del sistema.
     */
    public function stats(): array {
        try {
            return [
                // Atletas
                'atletas'              => (int)$this->executeQuery(
                    "SELECT COUNT(*) FROM atletas WHERE activo = 1", [], 'column'
                ),
                'atletas_inactivos'    => (int)$this->executeQuery(
                    "SELECT COUNT(*) FROM atletas WHERE activo = 0", [], 'column'
                ),
                // Combates
                'combates'             => (int)$this->executeQuery(
                    "SELECT COUNT(*) FROM combates", [], 'column'
                ),
                'combates_pendientes'  => (int)$this->executeQuery(
                    "SELECT COUNT(*) FROM combates WHERE resultado = 'Pendiente'", [], 'column'
                ),
                'combates_finalizados' => (int)$this->executeQuery(
                    "SELECT COUNT(*) FROM combates WHERE resultado != 'Pendiente'", [], 'column'
                ),
                // Entrenadores y Clubes
                'entrenadores'         => (int)$this->executeQuery(
                    "SELECT COUNT(*) FROM entrenadores", [], 'column'
                ),
                'clubes'               => (int)$this->executeQuery(
                    "SELECT COUNT(*) FROM clubes", [], 'column'
                ),
                // Torneos
                'torneos_activos'      => (int)$this->executeQuery(
                    "SELECT COUNT(*) FROM torneos 
                     WHERE fecha_inicio <= CURDATE() AND (fecha_fin IS NULL OR fecha_fin >= CURDATE())",
                    [], 'column'
                ),
                'torneos_proximos'     => (int)$this->executeQuery(
                    "SELECT COUNT(*) FROM torneos WHERE fecha_inicio > CURDATE()", [], 'column'
                ),
            ];
        } catch (Exception $e) {
            $this->logError("Error en stats()", ['message' => $e->getMessage()]);
            return [
                'atletas' => 0, 'atletas_inactivos' => 0,
                'combates' => 0, 'combates_pendientes' => 0, 'combates_finalizados' => 0,
                'entrenadores' => 0, 'clubes' => 0,
                'torneos_activos' => 0, 'torneos_proximos' => 0,
            ];
        }
    }
    
    /**
     * Últimos 5 combates registrados.
     */
    public function ultimos(): array {
        try {
            return $this->executeQuery(
                "SELECT cb.*, 
                    CONCAT(al.pnombre, ' ', al.papellido) AS local_nombre,
                    CONCAT(av.pnombre, ' ', av.papellido) AS visitante_nombre
                 FROM combates cb
                 LEFT JOIN atletas al ON al.id_atleta = cb.id_atleta_local
                 LEFT JOIN atletas av ON av.id_atleta = cb.id_atleta_visitante
                 ORDER BY cb.fecha DESC
                 LIMIT 5",
                [], 'all'
            );
        } catch (Exception $e) {
            $this->logError("Error en ultimos()", ['message' => $e->getMessage()]);
            return [];
        }
    }
    
    /**
     * Atletas agrupados por nivel (según total_combates).
     */
    public function niveles(): array {
        try {
            $row = $this->executeQuery(
                "SELECT 
                    COALESCE(SUM(CASE WHEN total_combates <= 5 THEN 1 ELSE 0 END), 0) AS Novato,
                    COALESCE(SUM(CASE WHEN total_combates BETWEEN 6 AND 20 THEN 1 ELSE 0 END), 0) AS Intermedio,
                    COALESCE(SUM(CASE WHEN total_combates BETWEEN 21 AND 40 THEN 1 ELSE 0 END), 0) AS Avanzado,
                    COALESCE(SUM(CASE WHEN total_combates >= 41 THEN 1 ELSE 0 END), 0) AS Experto
                 FROM vista_atletas
                 WHERE activo = 1",
                [], 'one'
            );
            return $row ?: ['Novato' => 0, 'Intermedio' => 0, 'Avanzado' => 0, 'Experto' => 0];
        } catch (Exception $e) {
            $this->logError("Error en niveles()", ['message' => $e->getMessage()]);
            return ['Novato' => 0, 'Intermedio' => 0, 'Avanzado' => 0, 'Experto' => 0];
        }
    }
    
    /**
     * Cantidad de combates del mes actual.
     */
    public function combatesMes(): int {
        try {
            return (int)$this->executeQuery(
                "SELECT COUNT(*) FROM combates 
                 WHERE MONTH(fecha) = MONTH(CURDATE()) AND YEAR(fecha) = YEAR(CURDATE())",
                [], 'column'
            );
        } catch (Exception $e) {
            $this->logError("Error en combatesMes()", ['message' => $e->getMessage()]);
            return 0;
        }
    }
    
    /**
     * Detalle de torneos activos (máx. 3).
     */
    public function torneosDetalle(): array {
        try {
            return $this->executeQuery(
                "SELECT nombre_torneo, fecha_inicio, fecha_fin FROM torneos 
                 WHERE fecha_inicio <= CURDATE() AND (fecha_fin IS NULL OR fecha_fin >= CURDATE())
                 LIMIT 3",
                [], 'all'
            );
        } catch (Exception $e) {
            $this->logError("Error en torneosDetalle()", ['message' => $e->getMessage()]);
            return [];
        }
    }
    
    // ==================== LOGGING ====================
    private function logError(string $message, array $context = []): void {
        $log = "[Dashboard ERROR] $message";
        if (!empty($context)) $log .= " | " . json_encode($context);
        error_log($log);
    }
}