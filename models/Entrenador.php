<?php
/**
 * Modelo Entrenador
 * 
 * v4.2 — Setters usan Validators::nombre() (unificado, sin espacios).
 *        CRUD y asignación de clubes por executeQuery().
 *        todosConClubes() para evitar N+1 en el index.
 */
class Entrenador extends Model {
    
    private ?int $id_entrenador = null;
    private ?string $pnombre_entrenador = null;
    private ?string $snombre_entrenador = null;
    private ?string $apellido_entrenador = null;
    private ?string $sapellido_entrenador = null;
    private ?string $cedula_entrenador = null;
    private ?string $telefono = null;
    private ?string $correo = null;
    private int $activo = 1;
    
    private bool $skipValidation = false;
    
    // ==================== GETTERS ====================
    public function getIdEntrenador(): ?int { return $this->id_entrenador; }
    public function getPnombreEntrenador(): ?string { return $this->pnombre_entrenador; }
    public function getSnombreEntrenador(): ?string { return $this->snombre_entrenador; }
    public function getApellidoEntrenador(): ?string { return $this->apellido_entrenador; }
    public function getSapellidoEntrenador(): ?string { return $this->sapellido_entrenador; }
    public function getCedulaEntrenador(): ?string { return $this->cedula_entrenador; }
    public function getTelefono(): ?string { return $this->telefono; }
    public function getCorreo(): ?string { return $this->correo; }
    public function getActivo(): int { return $this->activo; }
    
    // ==================== SETTERS (Validators::nombre) ====================
    public function setIdEntrenador(?int $id): self {
        if (!$this->skipValidation && $id !== null && $id <= 0) {
            throw new InvalidArgumentException("ID de entrenador inválido");
        }
        $this->id_entrenador = $id;
        return $this;
    }
    
    public function setPnombreEntrenador(?string $nombre): self {
        $this->pnombre_entrenador = ($nombre !== null && $nombre !== '')
            ? Validators::nombre($nombre, 'Primer nombre', 2, 50)
            : null;
        return $this;
    }
    
    public function setSnombreEntrenador(?string $nombre): self {
        $this->snombre_entrenador = ($nombre !== null && $nombre !== '')
            ? Validators::nombre($nombre, 'Segundo nombre', 2, 50)
            : null;
        return $this;
    }
    
    public function setApellidoEntrenador(?string $apellido): self {
        $this->apellido_entrenador = ($apellido !== null && $apellido !== '')
            ? Validators::nombre($apellido, 'Primer apellido', 2, 50)
            : null;
        return $this;
    }
    
    public function setSapellidoEntrenador(?string $apellido): self {
        $this->sapellido_entrenador = ($apellido !== null && $apellido !== '')
            ? Validators::nombre($apellido, 'Segundo apellido', 2, 50)
            : null;
        return $this;
    }
    
    public function setCedulaEntrenador(?string $cedula): self {
        $this->cedula_entrenador = ($cedula !== null && $cedula !== '')
            ? Validators::cedula($cedula)
            : null;
        return $this;
    }
    
    public function setTelefono(?string $telefono): self {
        $this->telefono = ($telefono !== null && $telefono !== '')
            ? Validators::telefono($telefono, 'Teléfono')
            : null;
        return $this;
    }
    
    public function setCorreo(?string $correo): self {
        $this->correo = ($correo !== null && $correo !== '')
            ? Validators::email($correo, 'Correo')
            : null;
        return $this;
    }
    
    public function setActivo(int $activo): self { $this->activo = $activo ? 1 : 0; return $this; }
    
    // ==================== CONTROL ====================
    public function disableValidation(): self { $this->skipValidation = true;  return $this; }
    public function enableValidation(): self  { $this->skipValidation = false; return $this; }
    
    // ==================== AUXILIARES ====================
    public function loadFromArray(array $data): self {
        $this->disableValidation();
        if (isset($data['id_entrenador']))       $this->setIdEntrenador((int)$data['id_entrenador']);
        if (isset($data['pnombre_entrenador']))  $this->setPnombreEntrenador($data['pnombre_entrenador']);
        if (isset($data['snombre_entrenador']))  $this->setSnombreEntrenador($data['snombre_entrenador']);
        if (isset($data['apellido_entrenador'])) $this->setApellidoEntrenador($data['apellido_entrenador']);
        if (isset($data['sapellido_entrenador']))$this->setSapellidoEntrenador($data['sapellido_entrenador']);
        if (isset($data['cedula_entrenador']))   $this->setCedulaEntrenador($data['cedula_entrenador']);
        if (isset($data['telefono']))            $this->setTelefono($data['telefono']);
        if (isset($data['correo']))              $this->setCorreo($data['correo']);
        if (isset($data['activo']))              $this->setActivo((int)$data['activo']);
        $this->enableValidation();
        return $this;
    }
    
    public function toArray(): array {
        return [
            'id_entrenador'       => $this->getIdEntrenador(),
            'pnombre_entrenador'  => $this->getPnombreEntrenador(),
            'snombre_entrenador'  => $this->getSnombreEntrenador(),
            'apellido_entrenador' => $this->getApellidoEntrenador(),
            'sapellido_entrenador'=> $this->getSapellidoEntrenador(),
            'cedula_entrenador'   => $this->getCedulaEntrenador(),
            'telefono'            => $this->getTelefono(),
            'correo'              => $this->getCorreo(),
            'activo'              => $this->getActivo()
        ];
    }
    
    public function getNombreCompleto(): string {
        return trim(
            $this->getPnombreEntrenador() . ' ' .
            ($this->getSnombreEntrenador() ?? '') . ' ' .
            $this->getApellidoEntrenador() . ' ' .
            ($this->getSapellidoEntrenador() ?? '')
        );
    }
    
    // ==================== CRUD ====================
    public function todos(): array {
        try {
            return $this->executeQuery(
                "SELECT * FROM entrenadores ORDER BY id_entrenador DESC",
                [], 'all'
            );
        } catch (Exception $e) {
            $this->logError("Error en todos()", ['message' => $e->getMessage()]);
            return [];
        }
    }
    
    /**
     * Trae todos los entrenadores con sus clubes (una sola query, sin N+1).
     */
    public function todosConClubes(): array {
        try {
            $sql = "SELECT e.*,
                    GROUP_CONCAT(ec.id_club ORDER BY ec.id_club SEPARATOR ',') AS id_clubes,
                    GROUP_CONCAT(c.nombre_club ORDER BY ec.id_club SEPARATOR '||') AS nombres_clubes
                    FROM entrenadores e
                    LEFT JOIN entrenador_club ec ON ec.id_entrenador = e.id_entrenador
                    LEFT JOIN clubes c           ON c.id_club = ec.id_club
                    GROUP BY e.id_entrenador
                    ORDER BY e.id_entrenador DESC";
            return $this->executeQuery($sql, [], 'all');
        } catch (Exception $e) {
            $this->logError("Error en todosConClubes()", ['message' => $e->getMessage()]);
            return [];
        }
    }
    
    public function obtener(int $id): ?array {
        try {
            $this->disableValidation();
            $result = $this->executeQuery(
                "SELECT * FROM entrenadores WHERE id_entrenador = :id",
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
            $this->setPnombreEntrenador($d['pnombre_entrenador'] ?? null)
                 ->setSnombreEntrenador($d['snombre_entrenador'] ?? null)
                 ->setApellidoEntrenador($d['apellido_entrenador'] ?? null)
                 ->setSapellidoEntrenador($d['sapellido_entrenador'] ?? null)
                 ->setCedulaEntrenador($d['cedula_entrenador'] ?? null)
                 ->setTelefono($d['telefono'] ?? null)
                 ->setCorreo($d['correo'] ?? null)
                 ->setActivo($d['activo'] ?? 1);
            
            $this->executeQuery(
                "INSERT INTO entrenadores 
                    (pnombre_entrenador, snombre_entrenador, apellido_entrenador, 
                     sapellido_entrenador, cedula_entrenador, telefono, correo, activo)
                 VALUES 
                    (:pnombre, :snombre, :papellido, :sapellido, :cedula, :telefono, :correo, :activo)",
                [
                    ':pnombre'   => $this->getPnombreEntrenador(),
                    ':snombre'   => $this->getSnombreEntrenador(),
                    ':papellido' => $this->getApellidoEntrenador(),
                    ':sapellido' => $this->getSapellidoEntrenador(),
                    ':cedula'    => $this->getCedulaEntrenador(),
                    ':telefono'  => $this->getTelefono(),
                    ':correo'    => $this->getCorreo(),
                    ':activo'    => $this->getActivo()
                ],
                'stmt'
            );
            
            $id = (int)$this->db->lastInsertId();
            $this->setIdEntrenador($id);
            return $id;
        } catch (Exception $e) {
            $this->logError("Error en crear()", ['message' => $e->getMessage()]);
            throw $e;
        }
    }
    
    public function actualizar(int $id, array $d): bool {
        try {
            $this->enableValidation();
            $this->setIdEntrenador($id);
            $this->setPnombreEntrenador($d['pnombre_entrenador'] ?? null)
                 ->setSnombreEntrenador($d['snombre_entrenador'] ?? null)
                 ->setApellidoEntrenador($d['apellido_entrenador'] ?? null)
                 ->setSapellidoEntrenador($d['sapellido_entrenador'] ?? null)
                 ->setCedulaEntrenador($d['cedula_entrenador'] ?? null)
                 ->setTelefono($d['telefono'] ?? null)
                 ->setCorreo($d['correo'] ?? null)
                 ->setActivo($d['activo'] ?? 1);
            
            $stmt = $this->executeQuery(
                "UPDATE entrenadores SET 
                    pnombre_entrenador = :pnombre, 
                    snombre_entrenador = :snombre, 
                    apellido_entrenador = :papellido,
                    sapellido_entrenador = :sapellido, 
                    cedula_entrenador = :cedula, 
                    telefono = :telefono, 
                    correo = :correo, 
                    activo = :activo
                 WHERE id_entrenador = :id",
                [
                    ':pnombre'   => $this->getPnombreEntrenador(),
                    ':snombre'   => $this->getSnombreEntrenador(),
                    ':papellido' => $this->getApellidoEntrenador(),
                    ':sapellido' => $this->getSapellidoEntrenador(),
                    ':cedula'    => $this->getCedulaEntrenador(),
                    ':telefono'  => $this->getTelefono(),
                    ':correo'    => $this->getCorreo(),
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
            $this->executeQuery(
                "DELETE FROM entrenador_club WHERE id_entrenador = :id",
                [':id' => $id], 'stmt'
            );
            $stmt = $this->executeQuery(
                "DELETE FROM entrenadores WHERE id_entrenador = :id",
                [':id' => $id], 'stmt'
            );
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            $this->logError("Error en eliminar()", ['id' => $id, 'message' => $e->getMessage()]);
            throw $e;
        }
    }
    
    public function asignarClubes(int $id, array $clubes): void {
        try {
            $this->executeQuery(
                "DELETE FROM entrenador_club WHERE id_entrenador = :id",
                [':id' => $id], 'stmt'
            );
            if (empty($clubes)) return;
            
            foreach ($clubes as $idClub) {
                $this->executeQuery(
                    "INSERT IGNORE INTO entrenador_club (id_entrenador, id_club) VALUES (:ent, :club)",
                    [':ent' => $id, ':club' => (int)$idClub],
                    'stmt'
                );
            }
        } catch (Exception $e) {
            $this->logError("Error en asignarClubes()", ['id' => $id, 'message' => $e->getMessage()]);
            throw $e;
        }
    }
    
    public function clubesDe(int $id): array {
        try {
            $rows = $this->executeQuery(
                "SELECT id_club FROM entrenador_club WHERE id_entrenador = :id",
                [':id' => $id], 'all'
            );
            return array_map(fn($r) => (int)$r['id_club'], $rows);
        } catch (Exception $e) {
            $this->logError("Error en clubesDe()", ['id' => $id, 'message' => $e->getMessage()]);
            return [];
        }
    }
    
    public function existeCedula(string $cedula, ?int $excluirId = null): bool {
        try {
            $normalizada = Validators::normalizarCedula($cedula);
            $sql = "SELECT cedula_entrenador FROM entrenadores";
            $params = [];
            if ($excluirId !== null) {
                $sql .= " WHERE id_entrenador != :id";
                $params[':id'] = $excluirId;
            }
            $existentes = $this->executeQuery($sql, $params, 'all');
            foreach ($existentes as $row) {
                if (Validators::normalizarCedula((string)$row['cedula_entrenador']) === $normalizada) {
                    return true;
                }
            }
            return false;
        } catch (Exception $e) {
            $this->logError("Error en existeCedula()", ['message' => $e->getMessage()]);
            return false;
        }
    }
    
    // ==================== LOGGING ====================
    private function logError(string $message, array $context = []): void {
        $log = "[Entrenador ERROR] $message";
        if (!empty($context)) $log .= " | " . json_encode($context);
        error_log($log);
    }
}