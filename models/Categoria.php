<?php
/**
 * Modelo Categoria
 * 
 * v3.0 — Setters con Validators. Añadido todosConConteo() (elimina N+1).
 *        existeNombre() público (patrón de Torneo/Club).
 *        validarRangoPesos() público (para que el controller mapee el error).
 */
class Categoria extends Model {
    
    private ?int $id_categoria = null;
    private ?string $nombre_categoria = null;
    private ?float $peso_min = null;
    private ?float $peso_max = null;
    private bool $skipValidation = false;
    
    // ==================== GETTERS ====================
    public function getIdCategoria(): ?int { return $this->id_categoria; }
    public function getNombreCategoria(): ?string { return $this->nombre_categoria; }
    public function getPesoMin(): ?float { return $this->peso_min; }
    public function getPesoMax(): ?float { return $this->peso_max; }
    
    public function getRango(): string {
        if ($this->peso_min === null && $this->peso_max === null) return 'Sin rango';
        $min = $this->peso_min !== null ? number_format($this->peso_min, 2) : '?';
        $max = $this->peso_max !== null ? number_format($this->peso_max, 2) : '?';
        return "{$min} - {$max} kg";
    }
    
    // ==================== SETTERS (usan Validators) ====================
    public function setIdCategoria(?int $id): self {
        if (!$this->skipValidation && $id !== null && $id <= 0) {
            throw new InvalidArgumentException("ID de categoría inválido");
        }
        $this->id_categoria = $id;
        return $this;
    }
    
    public function setNombreCategoria(?string $nombre): self {
        if (!$this->skipValidation) {
            $nombre = trim((string)$nombre);
            if ($nombre === '') {
                throw new InvalidArgumentException("El nombre de la categoría es requerido");
            }
            $this->nombre_categoria = Validators::textoGenerico($nombre, 'Nombre de la categoría', 2, 50);
        } else {
            $this->nombre_categoria = $nombre;
        }
        return $this;
    }
    
    public function setPesoMin($peso): self {
        if (!$this->skipValidation) {
            $this->peso_min = ($peso === null || $peso === '')
                ? null
                : Validators::peso($peso, 'Peso mínimo');
        } else {
            $this->peso_min = ($peso === null || $peso === '') ? null : (float)$peso;
        }
        return $this;
    }
    
    public function setPesoMax($peso): self {
        if (!$this->skipValidation) {
            $this->peso_max = ($peso === null || $peso === '')
                ? null
                : Validators::peso($peso, 'Peso máximo');
        } else {
            $this->peso_max = ($peso === null || $peso === '') ? null : (float)$peso;
        }
        return $this;
    }
    
    /**
     * Regla de negocio: peso_max debe ser estrictamente mayor que peso_min.
     * Público para que el controller pueda capturar y mapear el error a 'peso_max'.
     */
    public function validarRangoPesos(): void {
        if ($this->peso_min !== null && $this->peso_max !== null) {
            if ($this->peso_max <= $this->peso_min) {
                throw new InvalidArgumentException("El peso máximo debe ser mayor que el peso mínimo");
            }
        }
    }
    
    public function disableValidation(): self { $this->skipValidation = true;  return $this; }
    public function enableValidation(): self  { $this->skipValidation = false; return $this; }
    
    // ==================== AUXILIARES ====================
    public function loadFromArray(array $data): self {
        $this->disableValidation();
        if (isset($data['id_categoria']))     $this->setIdCategoria((int)$data['id_categoria']);
        if (isset($data['nombre_categoria'])) $this->setNombreCategoria($data['nombre_categoria']);
        if (array_key_exists('peso_min', $data)) $this->setPesoMin($data['peso_min']);
        if (array_key_exists('peso_max', $data)) $this->setPesoMax($data['peso_max']);
        $this->enableValidation();
        return $this;
    }
    
    public function toArray(): array {
        return [
            'id_categoria'     => $this->getIdCategoria(),
            'nombre_categoria' => $this->getNombreCategoria(),
            'peso_min'         => $this->getPesoMin(),
            'peso_max'         => $this->getPesoMax()
        ];
    }
    
    // ==================== CRUD (todo por executeQuery) ====================
    
    /**
     * Devuelve todas las categorías ordenadas por nombre.
     * Usado por otros módulos (atletas, combates, etc.).
     */
    public function todos(): array {
        try {
            return $this->executeQuery(
                "SELECT * FROM categorias ORDER BY nombre_categoria",
                [], 'all'
            );
        } catch (Exception $e) {
            $this->logError("Error en todos()", ['message' => $e->getMessage()]);
            return [];
        }
    }
    
    /**
     * Categorías con conteo de atletas activos en una sola query (sin N+1).
     * GROUP BY + LEFT JOIN evita hacer 1 query por categoría.
     */
    public function todosConConteo(): array {
        try {
            $sql = "SELECT c.*,
                    COUNT(a.id_atleta) AS total_atletas
                    FROM categorias c
                    LEFT JOIN atletas a ON a.id_categoria = c.id_categoria AND a.activo = 1
                    GROUP BY c.id_categoria
                    ORDER BY c.nombre_categoria";
            return $this->executeQuery($sql, [], 'all');
        } catch (Exception $e) {
            $this->logError("Error en todosConConteo()", ['message' => $e->getMessage()]);
            return [];
        }
    }
    
    public function obtener(int $id): ?array {
        try {
            $this->disableValidation();
            $result = $this->executeQuery(
                "SELECT * FROM categorias WHERE id_categoria = :id",
                [':id' => $id], 'one'
            );
            if ($result) $this->loadFromArray($result);
            $this->enableValidation();
            return $result ?: null;
        } catch (Exception $e) {
            $this->logError("Error en obtener()", ['id' => $id, 'message' => $e->getMessage()]);
            return null;
        }
    }
    
    public function crear(array $d): int|false {
        try {
            $this->enableValidation();
            $this->setNombreCategoria($d['nombre_categoria'] ?? null)
                 ->setPesoMin($d['peso_min'] ?? null)
                 ->setPesoMax($d['peso_max'] ?? null);
            $this->validarRangoPesos();
            
            $this->executeQuery(
                "INSERT INTO categorias (nombre_categoria, peso_min, peso_max) 
                 VALUES (:nombre, :min, :max)",
                [
                    ':nombre' => $this->getNombreCategoria(),
                    ':min'    => $this->getPesoMin(),
                    ':max'    => $this->getPesoMax()
                ],
                'stmt'
            );
            
            $id = (int)$this->db->lastInsertId();
            $this->setIdCategoria($id);
            return $id;
        } catch (Exception $e) {
            $this->logError("Error en crear()", ['message' => $e->getMessage()]);
            throw $e;
        }
    }
    
    public function actualizar(int $id, array $d): bool {
        try {
            $this->enableValidation();
            $this->setIdCategoria($id);
            $this->setNombreCategoria($d['nombre_categoria'] ?? null)
                 ->setPesoMin($d['peso_min'] ?? null)
                 ->setPesoMax($d['peso_max'] ?? null);
            $this->validarRangoPesos();
            
            $stmt = $this->executeQuery(
                "UPDATE categorias 
                 SET nombre_categoria = :nombre, peso_min = :min, peso_max = :max 
                 WHERE id_categoria = :id",
                [
                    ':nombre' => $this->getNombreCategoria(),
                    ':min'    => $this->getPesoMin(),
                    ':max'    => $this->getPesoMax(),
                    ':id'     => $id
                ],
                'stmt'
            );
            return $stmt->rowCount() >= 0;
        } catch (Exception $e) {
            $this->logError("Error en actualizar()", ['id' => $id, 'message' => $e->getMessage()]);
            throw $e;
        }
    }
    
    public function eliminar(int $id): bool {
        try {
            $total = (int)$this->executeQuery(
                "SELECT COUNT(*) FROM atletas WHERE id_categoria = :id",
                [':id' => $id], 'column'
            );
            if ($total > 0) {
                throw new Exception("No se puede eliminar la categoría porque tiene $total atleta(s) asociado(s). Reasígnalos primero.");
            }
            
            $stmt = $this->executeQuery(
                "DELETE FROM categorias WHERE id_categoria = :id",
                [':id' => $id], 'stmt'
            );
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            $this->logError("Error en eliminar()", ['id' => $id, 'message' => $e->getMessage()]);
            throw $e;
        }
    }
    
    public function existeNombre(string $nombre, ?int $excluirId = null): bool {
        try {
            $sql = "SELECT COUNT(*) FROM categorias WHERE LOWER(nombre_categoria) = LOWER(:nombre)";
            $params = [':nombre' => trim($nombre)];
            if ($excluirId !== null) {
                $sql .= " AND id_categoria != :id";
                $params[':id'] = $excluirId;
            }
            return (int)$this->executeQuery($sql, $params, 'column') > 0;
        } catch (Exception $e) {
            $this->logError("Error en existeNombre()", ['message' => $e->getMessage()]);
            return false;
        }
    }
    
    public function contarAtletas(int $id): int {
        try {
            return (int)$this->executeQuery(
                "SELECT COUNT(*) FROM atletas WHERE id_categoria = :id AND activo = 1",
                [':id' => $id], 'column'
            );
        } catch (Exception $e) {
            $this->logError("Error en contarAtletas()", ['id' => $id, 'message' => $e->getMessage()]);
            return 0;
        }
    }
    
    // ==================== LOGGING ====================
    private function logError(string $message, array $context = []): void {
        $log = "[Categoria ERROR] $message";
        if (!empty($context)) $log .= " | " . json_encode($context);
        error_log($log);
    }
}