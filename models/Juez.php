<?php
/**
 * Modelo Juez
 * 
 * v2.0 — Setters con Validators. Persistencia 100% por executeQuery().
 *        Añadido contarTarjetas() y listarServerSide().
 */
class Juez extends Model {
    
    private ?int $id_juez = null;
    private ?string $pnombre = null;
    private ?string $papellido = null;
    private ?string $cedula = null;
    private int $activo = 1;
    private bool $skipValidation = false;
    
    // ==================== GETTERS ====================
    public function getIdJuez(): ?int { return $this->id_juez; }
    public function getPnombre(): ?string { return $this->pnombre; }
    public function getPapellido(): ?string { return $this->papellido; }
    public function getCedula(): ?string { return $this->cedula; }
    public function getActivo(): int { return $this->activo; }
    public function getNombreCompleto(): string {
        return trim($this->getPnombre() . ' ' . $this->getPapellido());
    }
    
    // ==================== SETTERS (usan Validators) ====================
    public function setIdJuez(?int $id): self {
        if (!$this->skipValidation && $id !== null && $id <= 0) {
            throw new InvalidArgumentException("ID de juez inválido");
        }
        $this->id_juez = $id;
        return $this;
    }
    
    public function setPnombre(?string $nombre): self {
        if (!$this->skipValidation && !empty($nombre)) {
            $this->pnombre = Validators::nombre($nombre, 'Nombre del juez', 2, 50);
        } else {
            $this->pnombre = $nombre ?: null;
        }
        return $this;
    }
    
    public function setPapellido(?string $apellido): self {
        if (!$this->skipValidation && !empty($apellido)) {
            $this->papellido = Validators::nombre($apellido, 'Apellido del juez', 2, 50);
        } else {
            $this->papellido = $apellido ?: null;
        }
        return $this;
    }
    
    public function setCedula(?string $cedula): self {
        if (!$this->skipValidation && !empty($cedula)) {
            $this->cedula = Validators::cedula($cedula);
        } else {
            $this->cedula = $cedula ?: null;
        }
        return $this;
    }
    
    public function setActivo(int $activo): self { $this->activo = $activo ? 1 : 0; return $this; }
    
    public function disableValidation(): self { $this->skipValidation = true;  return $this; }
    public function enableValidation(): self  { $this->skipValidation = false; return $this; }
    
    // ==================== AUXILIARES ====================
    public function loadFromArray(array $data): self {
        $this->disableValidation();
        if (isset($data['id_juez']))   $this->setIdJuez((int)$data['id_juez']);
        if (isset($data['pnombre']))   $this->setPnombre($data['pnombre']);
        if (isset($data['papellido'])) $this->setPapellido($data['papellido']);
        if (isset($data['cedula']))    $this->setCedula($data['cedula']);
        if (isset($data['activo']))    $this->setActivo((int)$data['activo']);
        $this->enableValidation();
        return $this;
    }
    
    public function toArray(): array {
        return [
            'id_juez'   => $this->getIdJuez(),
            'pnombre'   => $this->getPnombre(),
            'papellido' => $this->getPapellido(),
            'cedula'    => $this->getCedula(),
            'activo'    => $this->getActivo()
        ];
    }
    
    // ==================== CRUD (todo por executeQuery) ====================
    public function todos(): array {
        try {
            return $this->executeQuery(
                "SELECT * FROM jueces WHERE activo = 1 ORDER BY papellido, pnombre",
                [], 'all'
            );
        } catch (Exception $e) {
            $this->logError("Error en todos()", ['message' => $e->getMessage()]);
            return [];
        }
    }
    
    public function todosConInactivos(): array {
        try {
            return $this->executeQuery(
                "SELECT * FROM jueces ORDER BY activo DESC, papellido, pnombre",
                [], 'all'
            );
        } catch (Exception $e) {
            $this->logError("Error en todosConInactivos()", ['message' => $e->getMessage()]);
            return [];
        }
    }
    
    public function obtener(int $id): ?array {
        try {
            $this->disableValidation();
            $result = $this->executeQuery(
                "SELECT * FROM jueces WHERE id_juez = :id",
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
            $this->setPnombre($d['pnombre'] ?? null)
                 ->setPapellido($d['papellido'] ?? null)
                 ->setCedula($d['cedula'] ?? null)
                 ->setActivo($d['activo'] ?? 1);
            
            $this->executeQuery(
                "INSERT INTO jueces (pnombre, papellido, cedula, activo) 
                 VALUES (:pnombre, :papellido, :cedula, :activo)",
                [
                    ':pnombre'   => $this->getPnombre(),
                    ':papellido' => $this->getPapellido(),
                    ':cedula'    => $this->getCedula(),
                    ':activo'    => $this->getActivo()
                ],
                'stmt'
            );
            
            $id = (int)$this->db->lastInsertId();
            $this->setIdJuez($id);
            return $id;
        } catch (Exception $e) {
            $this->logError("Error en crear()", ['message' => $e->getMessage()]);
            throw $e;
        }
    }
    
    public function actualizar(int $id, array $d): bool {
        try {
            $this->enableValidation();
            $this->setIdJuez($id);
            $this->setPnombre($d['pnombre'] ?? null)
                 ->setPapellido($d['papellido'] ?? null)
                 ->setCedula($d['cedula'] ?? null)
                 ->setActivo($d['activo'] ?? 1);
            
            $stmt = $this->executeQuery(
                "UPDATE jueces 
                 SET pnombre = :pnombre, papellido = :papellido, cedula = :cedula, activo = :activo 
                 WHERE id_juez = :id",
                [
                    ':pnombre'   => $this->getPnombre(),
                    ':papellido' => $this->getPapellido(),
                    ':cedula'    => $this->getCedula(),
                    ':activo'    => $this->getActivo(),
                    ':id'        => $id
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
                "SELECT COUNT(*) FROM tarjetas_puntuacion WHERE id_juez = :id",
                [':id' => $id], 'column'
            );
            if ($total > 0) {
                throw new Exception("No se puede eliminar el juez porque tiene $total tarjeta(s) de puntuación asociadas. Desactívelo en su lugar.");
            }
            
            $stmt = $this->executeQuery(
                "DELETE FROM jueces WHERE id_juez = :id",
                [':id' => $id], 'stmt'
            );
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            $this->logError("Error en eliminar()", ['id' => $id, 'message' => $e->getMessage()]);
            throw $e;
        }
    }
    
    public function activar(int $id): bool {
        try {
            $stmt = $this->executeQuery(
                "UPDATE jueces SET activo = 1 WHERE id_juez = :id",
                [':id' => $id], 'stmt'
            );
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            $this->logError("Error en activar()", ['id' => $id, 'message' => $e->getMessage()]);
            return false;
        }
    }
    
    public function desactivar(int $id): bool {
        try {
            $stmt = $this->executeQuery(
                "UPDATE jueces SET activo = 0 WHERE id_juez = :id",
                [':id' => $id], 'stmt'
            );
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            $this->logError("Error en desactivar()", ['id' => $id, 'message' => $e->getMessage()]);
            return false;
        }
    }
    
    public function existeCedula(string $cedula, ?int $excluirId = null): bool {
        try {
            $normalizada = Validators::normalizarCedula($cedula);
            $sql = "SELECT cedula FROM jueces";
            $params = [];
            if ($excluirId !== null) {
                $sql .= " WHERE id_juez != :id";
                $params[':id'] = $excluirId;
            }
            $existentes = $this->executeQuery($sql, $params, 'all');
            foreach ($existentes as $row) {
                if (Validators::normalizarCedula((string)$row['cedula']) === $normalizada) {
                    return true;
                }
            }
            return false;
        } catch (Exception $e) {
            $this->logError("Error en existeCedula()", ['message' => $e->getMessage()]);
            return false;
        }
    }
    
    /**
     * Cuenta las tarjetas de puntuación asociadas a un juez.
     */
    public function contarTarjetas(int $id): int {
        try {
            return (int)$this->executeQuery(
                "SELECT COUNT(*) FROM tarjetas_puntuacion WHERE id_juez = :id",
                [':id' => $id], 'column'
            );
        } catch (Exception $e) {
            $this->logError("Error en contarTarjetas()", ['id' => $id, 'message' => $e->getMessage()]);
            return 0;
        }
    }
    
    /**
     * Listado paginado server-side (para uso futuro con DataTables).
     */
    public function listarServerSide(array $params): array {
        try {
            $draw        = (int)($params['draw']   ?? 1);
            $start       = (int)($params['start']  ?? 0);
            $length      = (int)($params['length'] ?? 10);
            $searchValue = trim($params['search']['value'] ?? '');
            $filtroActivo = $params['activo'] ?? '';
            
            $columnasPermitidas = [
                0 => 'id_juez', 1 => 'pnombre', 2 => 'cedula', 3 => 'activo'
            ];
            
            $orderBy = 'ORDER BY activo DESC, papellido, pnombre';
            if (isset($params['order'][0]['column'], $params['order'][0]['dir'])) {
                $colIndex = (int)$params['order'][0]['column'];
                $dir = strtoupper($params['order'][0]['dir']) === 'ASC' ? 'ASC' : 'DESC';
                if (isset($columnasPermitidas[$colIndex])) {
                    $orderBy = "ORDER BY {$columnasPermitidas[$colIndex]} {$dir}";
                }
            }
            
            $whereParts  = [];
            $paramsQuery = [];
            $types       = [];
            
            if ($searchValue !== '') {
                $whereParts[] = "CONCAT_WS(' ', pnombre, papellido, cedula) LIKE :search";
                $paramsQuery[':search'] = "%{$searchValue}%";
            }
            if ($filtroActivo !== '') {
                $whereParts[] = "activo = :activo";
                $paramsQuery[':activo'] = (int)$filtroActivo;
                $types[':activo'] = PDO::PARAM_INT;
            }
            
            $where = !empty($whereParts) ? 'WHERE ' . implode(' AND ', $whereParts) : '';
            
            $totalData     = (int)$this->executeQuery("SELECT COUNT(*) FROM jueces", [], 'column');
            $totalFiltered = (int)$this->executeQuery("SELECT COUNT(*) FROM jueces {$where}", $paramsQuery, 'column', $types);
            
            $sql = "SELECT id_juez, pnombre, papellido, cedula, activo FROM jueces {$where} {$orderBy}";
            
            if ($length != -1) {
                $sql .= " LIMIT :length OFFSET :start";
                $paramsQuery[':length'] = $length;
                $paramsQuery[':start']  = $start;
                $types[':length'] = PDO::PARAM_INT;
                $types[':start']  = PDO::PARAM_INT;
            }
            
            $data = $this->executeQuery($sql, $paramsQuery, 'all', $types);
            
            return [
                'draw'            => $draw,
                'recordsTotal'    => $totalData,
                'recordsFiltered' => $totalFiltered,
                'data'            => $data
            ];
        } catch (Exception $e) {
            $this->logError("Error en listarServerSide()", ['message' => $e->getMessage()]);
            return ['draw' => 1, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []];
        }
    }
    
    // ==================== LOGGING ====================
    private function logError(string $message, array $context = []): void {
        $log = "[Juez ERROR] $message";
        if (!empty($context)) $log .= " | " . json_encode($context);
        error_log($log);
    }
}