<?php
/**
 * Modelo Club
 * 
 * v6.0 — Setters con Validators. Persistencia 100% por executeQuery().
 *        Mantiene queries de ubicación (estados/municipios/parroquias).
 */
class Club extends Model {
    
    private ?int $id_club = null;
    private ?string $nombre_club = null;
    private ?string $ubicacion = null;
    private ?int $id_parroquia = null;
    private ?string $telefono = null;
    private ?string $correo = null;
    private ?string $logo = null;
    
    private bool $skipValidation = false;
    
    // ==================== GETTERS ====================
    public function getIdClub(): ?int { return $this->id_club; }
    public function getNombreClub(): ?string { return $this->nombre_club; }
    public function getUbicacion(): ?string { return $this->ubicacion; }
    public function getIdParroquia(): ?int { return $this->id_parroquia; }
    public function getTelefono(): ?string { return $this->telefono; }
    public function getCorreo(): ?string { return $this->correo; }
    public function getLogo(): ?string { return $this->logo; }
    
    // ==================== SETTERS (usan Validators) ====================
    public function setIdClub(?int $id): self {
        if (!$this->skipValidation && $id !== null && $id <= 0) {
            throw new InvalidArgumentException("ID de club inválido");
        }
        $this->id_club = $id; return $this;
    }
    
    public function setNombreClub(?string $nombre): self {
        if (!$this->skipValidation && !empty($nombre)) {
            $this->nombre_club = Validators::textoGenerico($nombre, 'Nombre del club', 3, 100);
        } else {
            $this->nombre_club = $nombre ?: null;
        }
        return $this;
    }
    
    public function setUbicacion(?string $ubicacion): self {
        if (!$this->skipValidation && !empty($ubicacion)) {
            $this->ubicacion = Validators::textoGenerico($ubicacion, 'Ubicación', 1, 255);
        } else {
            $this->ubicacion = $ubicacion ?: null;
        }
        return $this;
    }
    
    public function setIdParroquia(?int $id_parroquia): self {
        if (!$this->skipValidation && $id_parroquia !== null && $id_parroquia <= 0) {
            throw new InvalidArgumentException("Parroquia inválida");
        }
        $this->id_parroquia = $id_parroquia; return $this;
    }
    
    public function setTelefono(?string $telefono): self {
        if (!$this->skipValidation && !empty($telefono)) {
            $this->telefono = Validators::telefono($telefono, 'Teléfono');
        } else {
            $this->telefono = $telefono ?: null;
        }
        return $this;
    }
    
    public function setCorreo(?string $correo): self {
        if (!$this->skipValidation && !empty($correo)) {
            $this->correo = Validators::email($correo, 'Correo');
        } else {
            $this->correo = $correo ?: null;
        }
        return $this;
    }
    
    public function setLogo(?string $logo): self { $this->logo = $logo; return $this; }
    
    public function disableValidation(): self { $this->skipValidation = true; return $this; }
    public function enableValidation(): self  { $this->skipValidation = false; return $this; }
    
    // ==================== AUXILIARES ====================
    public function loadFromArray(array $data): self {
        $this->disableValidation();
        if (isset($data['id_club']))      $this->setIdClub((int)$data['id_club']);
        if (isset($data['nombre_club']))  $this->setNombreClub($data['nombre_club']);
        if (isset($data['ubicacion']))    $this->setUbicacion($data['ubicacion']);
        if (isset($data['id_parroquia'])) $this->setIdParroquia((int)$data['id_parroquia']);
        if (isset($data['telefono']))     $this->setTelefono($data['telefono']);
        if (isset($data['correo']))       $this->setCorreo($data['correo']);
        if (isset($data['logo']))         $this->setLogo($data['logo']);
        $this->enableValidation();
        return $this;
    }
    
    public function toArray(): array {
        return [
            'id_club'      => $this->getIdClub(),
            'nombre_club'  => $this->getNombreClub(),
            'ubicacion'    => $this->getUbicacion(),
            'id_parroquia' => $this->getIdParroquia(),
            'telefono'     => $this->getTelefono(),
            'correo'       => $this->getCorreo(),
            'logo'         => $this->getLogo()
        ];
    }
    
    // ==================== CONSULTAS DE UBICACIÓN ====================
    public function getEstados(): array {
        try {
            return $this->executeQuery("SELECT * FROM estados ORDER BY nombre_estado", [], 'all');
        } catch (Exception $e) {
            $this->logError("Error en getEstados()", ['message' => $e->getMessage()]);
            return [];
        }
    }
    
    public function getMunicipios(int $id_estado): array {
        try {
            return $this->executeQuery(
                "SELECT * FROM municipios WHERE id_estado = :id ORDER BY nombre_municipio",
                [':id' => $id_estado], 'all'
            );
        } catch (Exception $e) {
            $this->logError("Error en getMunicipios()", ['id' => $id_estado, 'message' => $e->getMessage()]);
            return [];
        }
    }
    
    public function getParroquias(int $id_municipio): array {
        try {
            return $this->executeQuery(
                "SELECT * FROM parroquias WHERE id_municipio = :id ORDER BY nombre_parroquia",
                [':id' => $id_municipio], 'all'
            );
        } catch (Exception $e) {
            $this->logError("Error en getParroquias()", ['id' => $id_municipio, 'message' => $e->getMessage()]);
            return [];
        }
    }
    
    // ==================== CRUD ====================
    public function todos(): array {
        try {
            $sql = "SELECT c.*, 
                    (SELECT CONCAT(e.pnombre_entrenador, ' ', e.apellido_entrenador) 
                     FROM entrenador_club ec 
                     JOIN entrenadores e ON ec.id_entrenador = e.id_entrenador 
                     WHERE ec.id_club = c.id_club LIMIT 1) AS entrenador,
                    p.nombre_parroquia, m.nombre_municipio, est.nombre_estado
                    FROM clubes c
                    LEFT JOIN parroquias p ON c.id_parroquia = p.id_parroquia
                    LEFT JOIN municipios m ON p.id_municipio = m.id_municipio
                    LEFT JOIN estados est ON m.id_estado = est.id_estado
                    ORDER BY c.id_club DESC";
            return $this->executeQuery($sql, [], 'all');
        } catch (Exception $e) {
            $this->logError("Error en todos()", ['message' => $e->getMessage()]);
            return [];
        }
    }
    
    public function obtener(int $id): ?array {
        try {
            $this->disableValidation();
            $sql = "SELECT c.*, p.nombre_parroquia, m.nombre_municipio, m.id_municipio, 
                    est.nombre_estado, est.id_estado 
                    FROM clubes c
                    LEFT JOIN parroquias p ON c.id_parroquia = p.id_parroquia
                    LEFT JOIN municipios m ON p.id_municipio = m.id_municipio
                    LEFT JOIN estados est ON m.id_estado = est.id_estado
                    WHERE c.id_club = :id";
            $result = $this->executeQuery($sql, [':id' => $id], 'one');
            if ($result) $this->loadFromArray($result);
            $this->enableValidation();
            return $result ?: null;
        } catch (Exception $e) {
            $this->logError("Error en obtener()", ['id' => $id, 'message' => $e->getMessage()]);
            return null;
        }
    }
    
    public function atletasDe(int $id): array {
        try {
            $atletas = $this->executeQuery(
                "SELECT * FROM vista_atletas WHERE id_club = :id ORDER BY pnombre",
                [':id' => $id], 'all'
            );
            foreach ($atletas as &$a) {
                $a['nivel_calculado'] = Atleta::calcularNivel((int)$a['total_combates']);
            }
            unset($a);
            return $atletas;
        } catch (Exception $e) {
            $this->logError("Error en atletasDe()", ['id' => $id, 'message' => $e->getMessage()]);
            return [];
        }
    }
    
    public function entrenadoresDe(int $id): array {
        try {
            $sql = "SELECT e.* FROM entrenadores e
                    INNER JOIN entrenador_club ec ON ec.id_entrenador = e.id_entrenador
                    WHERE ec.id_club = :id ORDER BY e.pnombre_entrenador";
            return $this->executeQuery($sql, [':id' => $id], 'all');
        } catch (Exception $e) {
            $this->logError("Error en entrenadoresDe()", ['id' => $id, 'message' => $e->getMessage()]);
            return [];
        }
    }
    
    public function obtenerEntrenadorResponsable(int $idClub): ?int {
        try {
            $row = $this->executeQuery(
                "SELECT id_entrenador FROM entrenador_club WHERE id_club = :id LIMIT 1",
                [':id' => $idClub], 'one'
            );
            return $row ? (int)$row['id_entrenador'] : null;
        } catch (Exception $e) {
            $this->logError("Error en obtenerEntrenadorResponsable()", ['id' => $idClub, 'message' => $e->getMessage()]);
            return null;
        }
    }
    
    private function asignarEntrenadorResponsable(int $idClub, int $idEntrenador): void {
        try {
            $existe = (int)$this->executeQuery(
                "SELECT COUNT(*) FROM entrenador_club WHERE id_club = :id",
                [':id' => $idClub], 'column'
            );
            if ($existe > 0) {
                $this->executeQuery(
                    "UPDATE entrenador_club SET id_entrenador = :ent WHERE id_club = :club",
                    [':ent' => $idEntrenador, ':club' => $idClub], 'stmt'
                );
            } else {
                $this->executeQuery(
                    "INSERT INTO entrenador_club (id_entrenador, id_club) VALUES (:ent, :club)",
                    [':ent' => $idEntrenador, ':club' => $idClub], 'stmt'
                );
            }
        } catch (Exception $e) {
            $this->logError("Error en asignarEntrenadorResponsable()", ['message' => $e->getMessage()]);
        }
    }
    
    public function crear(array $d): int|false {
        try {
            $this->enableValidation();
            $this->setNombreClub($d['nombre_club'] ?? null);
            if (!empty($d['ubicacion']))    $this->setUbicacion($d['ubicacion']);
            if (!empty($d['id_parroquia'])) $this->setIdParroquia((int)$d['id_parroquia']);
            if (!empty($d['telefono']))     $this->setTelefono($d['telefono']);
            if (!empty($d['correo']))       $this->setCorreo($d['correo']);
            if (!empty($d['logo']))         $this->setLogo($d['logo']);
            
            $this->executeQuery(
                "INSERT INTO clubes (nombre_club, ubicacion, id_parroquia, telefono, correo, logo) 
                 VALUES (:nombre, :ubicacion, :parroquia, :telefono, :correo, :logo)",
                [
                    ':nombre'    => $this->getNombreClub(),
                    ':ubicacion' => $this->getUbicacion(),
                    ':parroquia' => $this->getIdParroquia(),
                    ':telefono'  => $this->getTelefono(),
                    ':correo'    => $this->getCorreo(),
                    ':logo'      => $this->getLogo()
                ],
                'stmt'
            );
            $id = (int)$this->db->lastInsertId();
            if (!empty($d['id_entrenador'])) {
                $this->asignarEntrenadorResponsable($id, (int)$d['id_entrenador']);
            }
            return $id;
        } catch (Exception $e) {
            $this->logError("Error en crear()", ['message' => $e->getMessage()]);
            throw $e;
        }
    }
    
    public function actualizar(int $id, array $d): bool {
        try {
            $this->enableValidation();
            $this->setIdClub($id);
            $this->setNombreClub($d['nombre_club'] ?? null);
            if (!empty($d['ubicacion']))    $this->setUbicacion($d['ubicacion']);
            if (!empty($d['id_parroquia'])) $this->setIdParroquia((int)$d['id_parroquia']);
            if (!empty($d['telefono']))     $this->setTelefono($d['telefono']);
            if (!empty($d['correo']))       $this->setCorreo($d['correo']);
            if (!empty($d['logo']))         $this->setLogo($d['logo']);
            
            $sql = "UPDATE clubes SET nombre_club = :nombre, ubicacion = :ubicacion, 
                    id_parroquia = :parroquia, telefono = :telefono, correo = :correo";
            $params = [
                ':nombre'    => $this->getNombreClub(),
                ':ubicacion' => $this->getUbicacion(),
                ':parroquia' => $this->getIdParroquia(),
                ':telefono'  => $this->getTelefono(),
                ':correo'    => $this->getCorreo(),
                ':id'        => $id
            ];
            if (!empty($d['logo'])) {
                $sql .= ", logo = :logo";
                $params[':logo'] = $this->getLogo();
            }
            $sql .= " WHERE id_club = :id";
            
            $stmt = $this->executeQuery($sql, $params, 'stmt');
            if (!empty($d['id_entrenador'])) {
                $this->asignarEntrenadorResponsable($id, (int)$d['id_entrenador']);
            }
            return $stmt->rowCount() >= 0;
        } catch (Exception $e) {
            $this->logError("Error en actualizar()", ['id' => $id, 'message' => $e->getMessage()]);
            throw $e;
        }
    }
    
    public function eliminar(int $id): bool {
        try {
            $total = (int)$this->executeQuery(
                "SELECT COUNT(*) FROM atletas WHERE id_club = :id",
                [':id' => $id], 'column'
            );
            if ($total > 0) {
                throw new Exception("No se puede eliminar el club porque tiene $total atleta(s) asociado(s).");
            }
            
            $this->executeQuery(
                "DELETE FROM entrenador_club WHERE id_club = :id",
                [':id' => $id], 'stmt'
            );
            $stmt = $this->executeQuery(
                "DELETE FROM clubes WHERE id_club = :id",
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
            $sql = "SELECT COUNT(*) FROM clubes WHERE LOWER(nombre_club) = LOWER(:nombre)";
            $params = [':nombre' => trim($nombre)];
            if ($excluirId !== null) {
                $sql .= " AND id_club != :id";
                $params[':id'] = $excluirId;
            }
            return (int)$this->executeQuery($sql, $params, 'column') > 0;
        } catch (Exception $e) {
            $this->logError("Error en existeNombre()", ['message' => $e->getMessage()]);
            return false;
        }
    }
    
    public function existeCorreo(string $correo, ?int $excluirId = null): bool {
        try {
            $sql = "SELECT COUNT(*) FROM clubes WHERE LOWER(correo) = LOWER(:correo)";
            $params = [':correo' => trim($correo)];
            if ($excluirId !== null) {
                $sql .= " AND id_club != :id";
                $params[':id'] = $excluirId;
            }
            return (int)$this->executeQuery($sql, $params, 'column') > 0;
        } catch (Exception $e) {
            $this->logError("Error en existeCorreo()", ['message' => $e->getMessage()]);
            return false;
        }
    }
    
    public static function getPaises(): array {
        $archivo = __DIR__ . '/../data/paises.php';
        return file_exists($archivo) ? require $archivo : [];
    }
    
    // ==================== LOGGING ====================
    private function logError(string $message, array $context = []): void {
        $log = "[Club ERROR] $message";
        if (!empty($context)) $log .= " | " . json_encode($context);
        error_log($log);
    }
}