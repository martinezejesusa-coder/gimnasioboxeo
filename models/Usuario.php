<?php
/**
 * Modelo Usuario
 * 
 * v5.0 — Persistencia 100% por executeQuery().
 *        setUsername() solo valida FORMATO (unicidad en controller).
 *        Validación de password delegada a Validators::passwordFuerte().
 *        Añadido: obtenerHashActual(), rehashPassword(), actualizarUltimoAcceso(), listarServerSide().
 */
class Usuario extends Model {
    
    public const ROLES = ['Administrador', 'Entrenador', 'Consulta'];
    
    private ?int $id_usuario = null;
    private ?string $username = null;
    private ?string $password = null;   // ya hasheado
    private ?string $rol = null;
    private int $activo = 1;
    
    private bool $skipValidation = false;
    
    // ==================== GETTERS ====================
    public function getIdUsuario(): ?int { return $this->id_usuario; }
    public function getUsername(): ?string { return $this->username; }
    public function getRol(): ?string { return $this->rol; }
    public function getActivo(): int { return $this->activo; }
    
    /** Nunca devolver la contraseña por seguridad */
    public function getPassword(): ?string { return null; }
    
    // ==================== SETTERS ====================
    public function setIdUsuario(?int $id): self {
        if (!$this->skipValidation && $id !== null && $id <= 0) {
            throw new InvalidArgumentException("ID de usuario inválido");
        }
        $this->id_usuario = $id;
        return $this;
    }
    
    /**
     * Valida SOLO formato del username. La unicidad la controla el controller.
     */
    public function setUsername(?string $username): self {
        if (!$this->skipValidation && !empty($username)) {
            $this->username = Validators::username($username, 'Usuario');
        } else {
            $this->username = $username;
        }
        return $this;
    }
    
    /**
     * Hashea la contraseña. Valida fortaleza con Validators::passwordFuerte().
     */
    public function setPassword(?string $password): self {
        if (!$this->skipValidation && !empty($password)) {
            Validators::passwordFuerte($password, $this->username);
            $this->password = password_hash($password, PASSWORD_DEFAULT);
        } else {
            $this->password = $password;
        }
        return $this;
    }
    
    public function setRol(?string $rol): self {
        if (!$this->skipValidation && !empty($rol)) {
            $this->rol = Validators::enLista($rol, self::ROLES, 'Rol')
                ?? throw new InvalidArgumentException("Rol inválido");
        } else {
            $this->rol = $rol;
        }
        return $this;
    }
    
    public function setActivo(int $activo): self { $this->activo = $activo ? 1 : 0; return $this; }
    
    public function disableValidation(): self { $this->skipValidation = true;  return $this; }
    public function enableValidation(): self  { $this->skipValidation = false; return $this; }
    
    // ==================== AUXILIARES ====================
    public function loadFromArray(array $data): self {
        $this->disableValidation();
        if (isset($data['id_usuario'])) $this->setIdUsuario((int)$data['id_usuario']);
        if (isset($data['username']))   $this->setUsername($data['username']);
        if (isset($data['rol']))        $this->setRol($data['rol']);
        if (isset($data['activo']))     $this->setActivo((int)$data['activo']);
        $this->enableValidation();
        return $this;
    }
    
    public function toArray(): array {
        return [
            'id_usuario' => $this->getIdUsuario(),
            'username'   => $this->getUsername(),
            'rol'        => $this->getRol(),
            'activo'     => $this->getActivo()
        ];
    }
    
    // ==================== VALIDACIONES DE NEGOCIO ====================
    public function existeUsername(string $username, ?int $excluirId = null): bool {
        try {
            $sql = "SELECT COUNT(*) FROM usuarios WHERE LOWER(username) = LOWER(:username)";
            $params = [':username' => trim($username)];
            if ($excluirId !== null) {
                $sql .= " AND id_usuario != :id";
                $params[':id'] = $excluirId;
            }
            return (int)$this->executeQuery($sql, $params, 'column') > 0;
        } catch (Exception $e) {
            $this->logError("Error en existeUsername()", ['message' => $e->getMessage()]);
            return false;
        }
    }
    
    public function contarAdminsActivos(?int $excluirId = null): int {
        try {
            $sql = "SELECT COUNT(*) FROM usuarios WHERE rol = 'Administrador' AND activo = 1";
            $params = [];
            if ($excluirId !== null) {
                $sql .= " AND id_usuario != :id";
                $params[':id'] = $excluirId;
            }
            return (int)$this->executeQuery($sql, $params, 'column');
        } catch (Exception $e) {
            $this->logError("Error en contarAdminsActivos()", ['message' => $e->getMessage()]);
            return 0;
        }
    }
    
    public function esUltimoAdmin(int $id): bool {
        try {
            $usuario = $this->obtener($id);
            if (!$usuario) return false;
            if ($usuario['rol'] !== 'Administrador') return false;
            if ((int)$usuario['activo'] !== 1) return false;
            return $this->contarAdminsActivos($id) === 0;
        } catch (Exception $e) {
            return false;
        }
    }
    
    // ==================== AUTENTICACIÓN ====================
    public function autenticar(string $username, string $password): array|false {
        try {
            $usuario = $this->executeQuery(
                "SELECT * FROM usuarios WHERE username = :username LIMIT 1",
                [':username' => $username],
                'one'
            );
            
            if (!$usuario) {
                $this->logError("Login fallido", ['username' => $username, 'razon' => 'no existe']);
                return false;
            }
            
            if ((int)$usuario['activo'] === 0) {
                $this->logError("Login fallido", ['username' => $username, 'razon' => 'inactivo']);
                return false;
            }
            
            if (!password_verify($password, $usuario['password'])) {
                $this->logError("Login fallido", ['username' => $username, 'razon' => 'contraseña incorrecta']);
                return false;
            }
            
            unset($usuario['password']);
            $this->logInfo("Login exitoso", ['id' => $usuario['id_usuario'], 'username' => $username]);
            return $usuario;
        } catch (Exception $e) {
            $this->logError("Error en autenticar()", ['message' => $e->getMessage()]);
            return false;
        }
    }
    
    // ==================== SEGURIDAD: REHASH Y ÚLTIMO ACCESO ====================
    
    /**
     * Devuelve el hash actual de la contraseña del usuario (solo para rehash interno).
     * ⚠️ No exponer este método públicamente en controladores.
     */
    public function obtenerHashActual(int $id): ?string {
        try {
            return $this->executeQuery(
                "SELECT password FROM usuarios WHERE id_usuario = :id",
                [':id' => $id], 'column'
            ) ?: null;
        } catch (Exception $e) {
            $this->logError("Error en obtenerHashActual()", ['id' => $id, 'message' => $e->getMessage()]);
            return null;
        }
    }
    
    /**
     * Rehashea la contraseña del usuario (útil cuando cambia el algoritmo).
     */
    public function rehashPassword(int $id, string $passwordPlano): bool {
        try {
            $nuevoHash = password_hash($passwordPlano, PASSWORD_DEFAULT);
            $stmt = $this->executeQuery(
                "UPDATE usuarios SET password = :hash WHERE id_usuario = :id",
                [':hash' => $nuevoHash, ':id' => $id], 'stmt'
            );
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            $this->logError("Error en rehashPassword()", ['id' => $id, 'message' => $e->getMessage()]);
            return false;
        }
    }
    
    /**
     * Actualiza el campo `last_login` si la columna existe.
     * Si no existe, devuelve false silenciosamente.
     * 
     * 📌 OPCIONAL: requiere migración SQL:
     *    ALTER TABLE usuarios ADD COLUMN last_login DATETIME NULL AFTER created_at;
     */
    public function actualizarUltimoAcceso(int $id): bool {
        try {
            $stmt = $this->executeQuery(
                "UPDATE usuarios SET last_login = NOW() WHERE id_usuario = :id",
                [':id' => $id], 'stmt'
            );
            return $stmt->rowCount() >= 0;
        } catch (Exception $e) {
            // Columna no existe → silencioso
            return false;
        }
    }
    
    // ==================== CRUD ====================
    public function todos(): array {
        try {
            return $this->executeQuery(
                "SELECT id_usuario, username, rol, activo FROM usuarios ORDER BY id_usuario DESC",
                [], 'all'
            );
        } catch (Exception $e) {
            $this->logError("Error en todos()", ['message' => $e->getMessage()]);
            return [];
        }
    }
    
    public function obtener(int $id): ?array {
        try {
            $this->disableValidation();
            $result = $this->executeQuery(
                "SELECT id_usuario, username, rol, activo FROM usuarios WHERE id_usuario = :id",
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
            $this->setUsername($d['username'] ?? null)
                 ->setPassword($d['password'] ?? null)
                 ->setRol($d['rol'] ?? 'Consulta')
                 ->setActivo($d['activo'] ?? 1);
            
            $this->executeQuery(
                "INSERT INTO usuarios (username, password, rol, activo) 
                 VALUES (:username, :password, :rol, :activo)",
                [
                    ':username' => $this->getUsername(),
                    ':password' => $this->password,
                    ':rol'      => $this->getRol(),
                    ':activo'   => $this->getActivo()
                ],
                'stmt'
            );
            
            $id = (int)$this->db->lastInsertId();
            $this->setIdUsuario($id);
            $this->logInfo("Usuario creado", ['id' => $id, 'username' => $this->getUsername()]);
            return $id;
        } catch (Exception $e) {
            $this->logError("Error en crear()", ['message' => $e->getMessage()]);
            throw $e;
        }
    }
    
    public function actualizar(int $id, array $d): bool {
        try {
            $this->enableValidation();
            $this->setIdUsuario($id);
            $this->setUsername($d['username'] ?? null)
                 ->setRol($d['rol'] ?? 'Consulta')
                 ->setActivo($d['activo'] ?? 1);
            
            if (!empty($d['password'])) {
                $this->setPassword($d['password']);
                $stmt = $this->executeQuery(
                    "UPDATE usuarios SET username = :username, password = :password, rol = :rol, activo = :activo 
                     WHERE id_usuario = :id",
                    [
                        ':username' => $this->getUsername(),
                        ':password' => $this->password,
                        ':rol'      => $this->getRol(),
                        ':activo'   => $this->getActivo(),
                        ':id'       => $id
                    ],
                    'stmt'
                );
            } else {
                $stmt = $this->executeQuery(
                    "UPDATE usuarios SET username = :username, rol = :rol, activo = :activo 
                     WHERE id_usuario = :id",
                    [
                        ':username' => $this->getUsername(),
                        ':rol'      => $this->getRol(),
                        ':activo'   => $this->getActivo(),
                        ':id'       => $id
                    ],
                    'stmt'
                );
            }
            
            $this->logInfo("Usuario actualizado", ['id' => $id]);
            return $stmt->rowCount() >= 0;
        } catch (Exception $e) {
            $this->logError("Error en actualizar()", ['id' => $id, 'message' => $e->getMessage()]);
            throw $e;
        }
    }
    
    public function eliminar(int $id): bool {
        try {
            $stmt = $this->executeQuery(
                "DELETE FROM usuarios WHERE id_usuario = :id",
                [':id' => $id], 'stmt'
            );
            $this->logInfo("Usuario eliminado", ['id' => $id]);
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            $this->logError("Error en eliminar()", ['id' => $id, 'message' => $e->getMessage()]);
            return false;
        }
    }
    
    public function desactivar(int $id): bool {
        try {
            $stmt = $this->executeQuery(
                "UPDATE usuarios SET activo = 0 WHERE id_usuario = :id",
                [':id' => $id], 'stmt'
            );
            $this->logInfo("Usuario desactivado", ['id' => $id]);
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            $this->logError("Error en desactivar()", ['id' => $id, 'message' => $e->getMessage()]);
            return false;
        }
    }
    
    public function activar(int $id): bool {
        try {
            $stmt = $this->executeQuery(
                "UPDATE usuarios SET activo = 1 WHERE id_usuario = :id",
                [':id' => $id], 'stmt'
            );
            $this->logInfo("Usuario activado", ['id' => $id]);
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            $this->logError("Error en activar()", ['id' => $id, 'message' => $e->getMessage()]);
            return false;
        }
    }
    
    // ==================== LISTADO SERVER-SIDE ====================
    public function listarServerSide(array $params): array {
        try {
            $draw        = (int)($params['draw']   ?? 1);
            $start       = (int)($params['start']  ?? 0);
            $length      = (int)($params['length'] ?? 10);
            $searchValue = trim($params['search']['value'] ?? '');
            $filtroRol    = $params['rol']    ?? '';
            $filtroActivo = $params['activo'] ?? '';
            
            $columnasPermitidas = [
                0 => 'id_usuario', 1 => 'username', 2 => 'rol', 3 => 'activo'
            ];
            
            $orderBy = 'ORDER BY id_usuario DESC';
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
                $whereParts[] = "CONCAT_WS(' ', username, rol) LIKE :search";
                $paramsQuery[':search'] = "%{$searchValue}%";
            }
            if ($filtroRol !== '') {
                $whereParts[] = "rol = :rol";
                $paramsQuery[':rol'] = $filtroRol;
            }
            if ($filtroActivo !== '') {
                $whereParts[] = "activo = :activo";
                $paramsQuery[':activo'] = (int)$filtroActivo;
                $types[':activo'] = PDO::PARAM_INT;
            }
            
            $where = !empty($whereParts) ? 'WHERE ' . implode(' AND ', $whereParts) : '';
            
            $totalData     = (int)$this->executeQuery("SELECT COUNT(*) FROM usuarios", [], 'column');
            $totalFiltered = (int)$this->executeQuery("SELECT COUNT(*) FROM usuarios {$where}", $paramsQuery, 'column', $types);
            
            $sql = "SELECT id_usuario, username, rol, activo FROM usuarios {$where} {$orderBy}";
            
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
        $log = "[Usuario ERROR] $message";
        if (!empty($context)) $log .= " | " . json_encode($context);
        error_log($log);
    }
    
    private function logInfo(string $message, array $context = []): void {
        if (defined('DEBUG_MODE') && DEBUG_MODE) {
            $log = "[Usuario INFO] $message";
            if (!empty($context)) $log .= " | " . json_encode($context);
            error_log($log);
        }
    }
}