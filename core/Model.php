<?php
/**
 * Modelo base. Provee acceso a la conexión PDO.
 * 
 * v2.0 — executeQuery() ahora acepta $types opcional para bindValue tipado.
 */
abstract class Model {
    protected PDO $db;
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Ejecuta una consulta preparada con parámetros nombrados.
     * 
     * @param string $sql        Consulta con placeholders :param
     * @param array  $params     Valores
     * @param string $fetchType  'all' | 'one' | 'column' | 'stmt'
     * @param array  $types      Mapa opcional [':clave' => PDO::PARAM_INT, ...]
     *                           Si se pasa, usa bindValue() tipado.
     *                           Si NO se pasa, comportamiento legacy (execute($params)).
     */
    protected function executeQuery(string $sql, array $params = [], string $fetchType = 'all', array $types = []): mixed {
        $stmt = $this->db->prepare($sql);
        
        if (empty($types)) {
            // Comportamiento legacy: no rompe nada existente
            $stmt->execute($params);
        } else {
            // Modo tipado: permite LIMIT/OFFSET como INT sin emulación
            foreach ($params as $key => $val) {
                $tipo = $types[$key] ?? (
                    is_int($val)   ? PDO::PARAM_INT  :
                    (is_null($val) ? PDO::PARAM_NULL : PDO::PARAM_STR)
                );
                $stmt->bindValue($key, $val, $tipo);
            }
            $stmt->execute();
        }
        
        return match($fetchType) {
            'all'    => $stmt->fetchAll(),
            'one'    => $stmt->fetch(),
            'column' => $stmt->fetchColumn(),
            'stmt'   => $stmt,
            default  => $stmt->fetchAll()
        };
    }
    
    public function getDb(): PDO {
        return $this->db;
    }
}