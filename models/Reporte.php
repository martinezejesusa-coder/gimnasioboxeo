<?php
/**
 * Modelo Reporte
 * 
 * Contiene toda la lógica de obtención de datos para los reportes.
 * Antes vivía en ReportesController::obtenerDatosReporte() (~80 líneas).
 * 
 * v1.0 — Migrado a executeQuery() con Validators.
 */
class Reporte extends Model {
    
    /** Columnas permitidas para ORDER BY (mapa nombre => SQL real) */
    private const COLUMNAS_ORDEN = [
        'cedula'    => 'a.cedula',
        'nombre'    => 'a.pnombre',
        'club'      => 'c.nombre_club',
        'nivel'     => 'a.total_combates',
        'victorias' => 'a.victorias',
        'derrotas'  => 'a.derrotas',
        'empates'   => 'a.empates',
        'total'     => 'a.total_combates',
        'winrate'   => '((a.victorias / NULLIF(a.total_combates, 0)) * 100)',
    ];
    
    /**
     * Obtiene los datos de un reporte según su tipo y parámetros.
     * 
     * @return array{datos: array, titulo: string}
     */
    public function obtenerDatos(string $tipo, array $params): array {
        try {
            $orderBy = $this->construirOrderBy($tipo, $params);
            
            switch ($tipo) {
                case 'atletas_categoria':
                    return $this->reporteAtletasCategoria($params, $orderBy);
                case 'atletas_club':
                    return $this->reporteAtletasClub($params, $orderBy);
                case 'ranking':
                    return $this->reporteRanking($orderBy);
                case 'rango_combates':
                    return $this->reporteRangoCombates($params, $orderBy);
                default:
                    return ['datos' => [], 'titulo' => ''];
            }
        } catch (Exception $e) {
            $this->logError("Error en obtenerDatos()", [
                'tipo' => $tipo,
                'message' => $e->getMessage()
            ]);
            return ['datos' => [], 'titulo' => ''];
        }
    }
    
    // ==================== ORDER BY ====================
    private function construirOrderBy(string $tipo, array $params): string {
        $ordenColumna   = $params['orden_columna']   ?? '';
        $ordenDireccion = strtoupper($params['orden_direccion'] ?? 'ASC');
        if (!in_array($ordenDireccion, ['ASC', 'DESC'], true)) {
            $ordenDireccion = 'ASC';
        }
        
        // Orden explícito del usuario
        if ($ordenColumna !== '' && isset(self::COLUMNAS_ORDEN[$ordenColumna])) {
            return " ORDER BY " . self::COLUMNAS_ORDEN[$ordenColumna] . " " . $ordenDireccion;
        }
        
        // Orden por defecto según tipo
        if ($tipo === 'ranking') {
            return " ORDER BY a.victorias DESC, a.total_combates DESC";
        }
        if ($tipo === 'rango_combates') {
            return " ORDER BY a.total_combates DESC, ((a.victorias / NULLIF(a.total_combates, 0)) * 100) DESC";
        }
        return " ORDER BY a.papellido ASC, a.pnombre ASC";
    }
    
    // ==================== REPORTES INDIVIDUALES ====================
    
    private function reporteAtletasCategoria(array $params, string $orderBy): array {
        $idCat = (int)($params['id_categoria'] ?? 0);
        if ($idCat <= 0) {
            return ['datos' => [], 'titulo' => ''];
        }
        
        $sql = "SELECT a.*, c.nombre_club 
                FROM vista_atletas a 
                LEFT JOIN clubes c ON c.id_club = a.id_club 
                WHERE a.id_categoria = :cat AND a.activo = 1" . $orderBy;
        
        $datos = $this->executeQuery($sql, [':cat' => $idCat], 'all');
        $this->calcularNiveles($datos);
        
        $nombreCat = $this->executeQuery(
            "SELECT nombre_categoria FROM categorias WHERE id_categoria = :id",
            [':id' => $idCat], 'column'
        );
        
        return [
            'datos'  => $datos,
            'titulo' => "Atletas por Categoría: " . ($nombreCat ?: 'Sin categoría'),
        ];
    }
    
    private function reporteAtletasClub(array $params, string $orderBy): array {
        $idClub = (int)($params['id_club'] ?? 0);
        if ($idClub <= 0) {
            return ['datos' => [], 'titulo' => ''];
        }
        
        $sql = "SELECT a.*, c.nombre_club 
                FROM vista_atletas a 
                LEFT JOIN clubes c ON c.id_club = a.id_club 
                WHERE a.id_club = :club AND a.activo = 1" . $orderBy;
        
        $datos = $this->executeQuery($sql, [':club' => $idClub], 'all');
        $this->calcularNiveles($datos);
        
        $nombreClub = $this->executeQuery(
            "SELECT nombre_club FROM clubes WHERE id_club = :id",
            [':id' => $idClub], 'column'
        );
        
        return [
            'datos'  => $datos,
            'titulo' => "Atletas por Club: " . ($nombreClub ?: 'Sin club'),
        ];
    }
    
    private function reporteRanking(string $orderBy): array {
        $sql = "SELECT a.*, c.nombre_club 
                FROM vista_atletas a 
                LEFT JOIN clubes c ON c.id_club = a.id_club 
                WHERE a.activo = 1" . $orderBy . " LIMIT 50";
        
        $datos = $this->executeQuery($sql, [], 'all');
        $this->calcularNiveles($datos);
        
        return [
            'datos'  => $datos,
            'titulo' => "Ranking del Gimnasio - Top 50",
        ];
    }
    
    private function reporteRangoCombates(array $params, string $orderBy): array {
        // Normalizar y validar min/max
        $min = max(0, (int)($params['min'] ?? 0));
        $max = max($min, (int)($params['max'] ?? 100));
        
        $sql = "SELECT a.*, c.nombre_club 
                FROM vista_atletas a 
                LEFT JOIN clubes c ON c.id_club = a.id_club 
                WHERE a.total_combates BETWEEN :min AND :max AND a.activo = 1" . $orderBy;
        
        $datos = $this->executeQuery($sql, [':min' => $min, ':max' => $max], 'all');
        $this->calcularNiveles($datos);
        
        return [
            'datos'  => $datos,
            'titulo' => "Atletas con {$min} - {$max} combates",
        ];
    }
    
    // ==================== AUXILIARES ====================
    
    /**
     * Calcula y añade el campo 'nivel_calculado' a cada atleta.
     * (Mutación por referencia para evitar copias costosas).
     */
    private function calcularNiveles(array &$atletas): void {
        foreach ($atletas as &$a) {
            $a['nivel_calculado'] = Atleta::calcularNivel((int)($a['total_combates'] ?? 0));
        }
        unset($a);
    }
    
    // ==================== LOGGING ====================
    private function logError(string $message, array $context = []): void {
        $log = "[Reporte ERROR] $message";
        if (!empty($context)) $log .= " | " . json_encode($context);
        error_log($log);
    }
}