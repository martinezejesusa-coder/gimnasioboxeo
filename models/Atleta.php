<?php
/**
 * Modelo Atleta
 * Encapsulamiento estricto: crear()/actualizar() sin parámetros. executeQuery() en todo.
 * 
 * v2.0 — Setters usan Validators globales. listarServerSide() sin prepare() directo.
 */
class Atleta extends Model {
    
    public const NIVELES = ['Novato', 'Intermedio', 'Avanzado', 'Experto'];
    
    private ?int $id_atleta = null;
    private ?string $pnombre = null;
    private ?string $snombre = null;
    private ?string $papellido = null;
    private ?string $sapellido = null;
    private ?string $cedula = null;
    private ?string $fecha_nacimiento = null;
    private ?int $id_club = null;
    private ?int $id_categoria = null;
    private ?string $foto = null;
    private int $activo = 1;

    // ==================== GETTERS ====================
    public function getIdAtleta(): ?int { return $this->id_atleta; }
    public function getPnombre(): ?string { return $this->pnombre; }
    public function getSnombre(): ?string { return $this->snombre; }
    public function getPapellido(): ?string { return $this->papellido; }
    public function getSapellido(): ?string { return $this->sapellido; }
    public function getCedula(): ?string { return $this->cedula; }
    public function getFechaNacimiento(): ?string { return $this->fecha_nacimiento; }
    public function getIdClub(): ?int { return $this->id_club; }
    public function getIdCategoria(): ?int { return $this->id_categoria; }
    public function getFoto(): ?string { return $this->foto; }
    public function getActivo(): int { return $this->activo; }

    // ==================== SETTERS (usan Validators) ====================
    public function setIdAtleta(?int $id): void {
        if ($id !== null && $id <= 0) throw new InvalidArgumentException("ID de atleta inválido");
        $this->id_atleta = $id;
    }
    public function setPnombre(?string $nombre): void {
        $this->pnombre = ($nombre !== null && $nombre !== '')
            ? Validators::nombre($nombre, 'Primer nombre', 2, 50)
            : null;
    }
    public function setSnombre(?string $nombre): void {
        $this->snombre = ($nombre !== null && $nombre !== '')
            ? Validators::nombre($nombre, 'Segundo nombre', 2, 50)
            : null;
    }
    public function setPapellido(?string $apellido): void {
        $this->papellido = ($apellido !== null && $apellido !== '')
            ? Validators::nombre($apellido, 'Primer apellido', 2, 50)
            : null;
    }
    public function setSapellido(?string $apellido): void {
        $this->sapellido = ($apellido !== null && $apellido !== '')
            ? Validators::nombre($apellido, 'Segundo apellido', 2, 50)
            : null;
    }
    public function setCedula(?string $cedula): void {
        $this->cedula = ($cedula !== null && $cedula !== '')
            ? Validators::cedula($cedula)
            : null;
    }
    public function setFechaNacimiento(?string $fecha): void {
        $this->fecha_nacimiento = ($fecha !== null && $fecha !== '')
            ? Validators::fechaNacimiento($fecha, 5, 100)
            : null;
    }
    public function setIdClub(?int $id): void {
        if ($id !== null && $id <= 0) throw new InvalidArgumentException("ID de club inválido");
        $this->id_club = $id;
    }
    public function setIdCategoria(?int $id): void {
        if ($id !== null && $id <= 0) throw new InvalidArgumentException("ID de categoría inválido");
        $this->id_categoria = $id;
    }
    public function setFoto(?string $foto): void { $this->foto = $foto; }
    public function setActivo(int $activo): void { $this->activo = $activo; }

    // ==================== AUXILIARES ====================
    public static function calcularNivel(int $totalCombates): string {
        if ($totalCombates >= 41) return 'Experto';
        if ($totalCombates >= 21) return 'Avanzado';
        if ($totalCombates >= 6)  return 'Intermedio';
        return 'Novato';
    }

    public function getNombreCompleto(): string {
        return trim(
            $this->getPnombre() . ' ' .
            ($this->getSnombre()   ?? '') . ' ' .
            $this->getPapellido() . ' ' .
            ($this->getSapellido() ?? '')
        );
    }

    public function getEdad(): ?int {
        if (!$this->getFechaNacimiento()) return null;
        return (new DateTime($this->getFechaNacimiento()))->diff(new DateTime())->y;
    }

    // ==================== CRUD ====================
    public function todos(array $filtros = []): array {
        try {
            $sql = "SELECT v.*, c.nombre_club, cat.nombre_categoria
                    FROM vista_atletas v
                    LEFT JOIN clubes c ON c.id_club = v.id_club
                    LEFT JOIN categorias cat ON cat.id_categoria = v.id_categoria
                    WHERE 1=1";
            $params = [];
            if (!empty($filtros['club']))      { $sql .= " AND v.id_club = :club";           $params[':club']      = $filtros['club']; }
            if (!empty($filtros['categoria'])) { $sql .= " AND v.id_categoria = :categoria"; $params[':categoria'] = $filtros['categoria']; }
            if (isset($filtros['activo']) && $filtros['activo'] !== '') {
                $sql .= " AND v.activo = :activo";
                $params[':activo'] = $filtros['activo'];
            }
            $sql .= " ORDER BY v.id_atleta DESC";
            
            $resultados = $this->executeQuery($sql, $params, 'all');
            foreach ($resultados as &$row) {
                $row['nivel_calculado'] = self::calcularNivel((int)$row['total_combates']);
            }
            unset($row);
            return $resultados;
        } catch (Exception $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function obtener(int $id): ?array {
        try {
            $this->setIdAtleta($id);
            $sql = "SELECT v.*, c.nombre_club, cat.nombre_categoria 
                    FROM vista_atletas v
                    LEFT JOIN clubes c ON c.id_club = v.id_club
                    LEFT JOIN categorias cat ON cat.id_categoria = v.id_categoria
                    WHERE v.id_atleta = :id";
            $result = $this->executeQuery($sql, [':id' => $this->getIdAtleta()], 'one');
            if ($result) {
                $result['nivel_calculado'] = self::calcularNivel((int)$result['total_combates']);
            }
            return $result;
        } catch (Exception $e) {
            error_log($e->getMessage());
            return null;
        }
    }

    public function documentos(int $id): array {
        try {
            $sql = "SELECT * FROM atleta_documentos WHERE id_atleta = :id ORDER BY fecha_subida DESC";
            return $this->executeQuery($sql, [':id' => $id], 'all');
        } catch (Exception $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function historialCombates(int $id): array {
        try {
            $sql = "SELECT cb.*, t.nombre_torneo,
                    CONCAT(al.pnombre, ' ', al.papellido) AS local_nombre,
                    CONCAT(av.pnombre, ' ', av.papellido) AS visitante_nombre
                    FROM combates cb
                    LEFT JOIN torneos t ON t.id_torneo = cb.id_torneo
                    LEFT JOIN atletas al ON al.id_atleta = cb.id_atleta_local
                    LEFT JOIN atletas av ON av.id_atleta = cb.id_atleta_visitante
                    WHERE cb.id_atleta_local = :id OR cb.id_atleta_visitante = :id
                    ORDER BY cb.fecha DESC";
            return $this->executeQuery($sql, [':id' => $id], 'all');
        } catch (Exception $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function crear(): int {
        try {
            $sql = "INSERT INTO atletas (
                        pnombre, snombre, papellido, sapellido, cedula,
                        fecha_nacimiento, id_club, id_categoria, foto
                    ) VALUES (
                        :pnombre, :snombre, :papellido, :sapellido, :cedula,
                        :fecha_nacimiento, :id_club, :id_categoria, :foto
                    )";
            $this->executeQuery($sql, [
                ':pnombre'          => $this->getPnombre(),
                ':snombre'          => $this->getSnombre(),
                ':papellido'        => $this->getPapellido(),
                ':sapellido'        => $this->getSapellido(),
                ':cedula'           => $this->getCedula(),
                ':fecha_nacimiento' => $this->getFechaNacimiento(),
                ':id_club'          => $this->getIdClub(),
                ':id_categoria'     => $this->getIdCategoria(),
                ':foto'             => $this->getFoto()
            ], 'stmt');
            
            $id = (int)$this->db->lastInsertId();
            $this->setIdAtleta($id);
            return $id;
        } catch (InvalidArgumentException $e) {
            throw $e;
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw new Exception("Error al crear el atleta");
        }
    }

    public function actualizar(): bool {
        try {
            $sql = "UPDATE atletas SET 
                        pnombre = :pnombre, snombre = :snombre, papellido = :papellido,
                        sapellido = :sapellido, cedula = :cedula, fecha_nacimiento = :fecha_nacimiento,
                        id_club = :id_club, id_categoria = :id_categoria";
            $params = [
                ':pnombre'          => $this->getPnombre(),
                ':snombre'          => $this->getSnombre(),
                ':papellido'        => $this->getPapellido(),
                ':sapellido'        => $this->getSapellido(),
                ':cedula'           => $this->getCedula(),
                ':fecha_nacimiento' => $this->getFechaNacimiento(),
                ':id_club'          => $this->getIdClub(),
                ':id_categoria'     => $this->getIdCategoria(),
                ':id_atleta'        => $this->getIdAtleta()
            ];
            if ($this->getFoto()) {
                $sql .= ", foto = :foto";
                $params[':foto'] = $this->getFoto();
            }
            $sql .= " WHERE id_atleta = :id_atleta";
            
            $stmt = $this->executeQuery($sql, $params, 'stmt');
            return $stmt->rowCount() > 0;
        } catch (InvalidArgumentException $e) {
            throw $e;
        } catch (Exception $e) {
            error_log($e->getMessage());
            throw new Exception("Error al actualizar el atleta");
        }
    }

    public function eliminar(int $id): bool {
        try {
            $this->setIdAtleta($id);
            $stmt = $this->executeQuery(
                "UPDATE atletas SET activo = 0 WHERE id_atleta = :id",
                [':id' => $this->getIdAtleta()],
                'stmt'
            );
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function agregarDocumento(int $id, string $nombre, string $ruta): void {
        try {
            $sql = "INSERT INTO atleta_documentos (id_atleta, nombre_documento, ruta_archivo) 
                    VALUES (:id, :nombre, :ruta)";
            $this->executeQuery($sql, [':id' => $id, ':nombre' => $nombre, ':ruta' => $ruta], 'stmt');
        } catch (Exception $e) {
            error_log($e->getMessage());
        }
    }

    public function ranking(): array {
        try {
            $sql = "SELECT v.*, c.nombre_club 
                    FROM vista_atletas v 
                    LEFT JOIN clubes c ON c.id_club = v.id_club 
                    WHERE v.activo = 1 
                    ORDER BY v.victorias DESC, v.total_combates DESC 
                    LIMIT 50";
            $resultados = $this->executeQuery($sql, [], 'all');
            foreach ($resultados as &$row) {
                $row['nivel_calculado'] = self::calcularNivel((int)$row['total_combates']);
            }
            unset($row);
            return $resultados;
        } catch (Exception $e) {
            error_log($e->getMessage());
            return [];
        }
    }

    public function existeCedula(string $cedula, ?int $excluirId = null): bool {
        try {
            $normalizada = Validators::normalizarCedula($cedula);
            $sql = "SELECT cedula FROM atletas";
            $params = [];
            if ($excluirId !== null) {
                $sql .= " WHERE id_atleta != :id";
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
            error_log($e->getMessage());
            return false;
        }
    }

    /**
     * Lista paginada server-side (DataTables).
     * 
     * - Un solo :search con CONCAT_WS.
     * - Todos los bindValue tipados vía executeQuery($types).
     * - Sin prepare() directo.
     */
    public function listarServerSide(array $params): array {
        try {
            $draw        = (int)($params['draw']   ?? 1);
            $start       = (int)($params['start']  ?? 0);
            $length      = (int)($params['length'] ?? 10);
            $searchValue = trim($params['search']['value'] ?? '');
            
            $filtroClub      = (int)($params['club']      ?? 0);
            $filtroCategoria = (int)($params['categoria'] ?? 0);
            $filtroActivo    = $params['activo'] ?? '';
            
            $columnasPermitidas = [
                0 => 'v.cedula', 1 => 'v.pnombre', 2 => 'c.nombre_club',
                3 => 'cat.nombre_categoria', 4 => 'v.total_combates', 5 => 'v.victorias'
            ];
            
            $orderBy = 'ORDER BY v.id_atleta DESC';
            if (isset($params['order'][0]['column'], $params['order'][0]['dir'])) {
                $colIndex = (int)$params['order'][0]['column'];
                $dir = strtoupper($params['order'][0]['dir']) === 'ASC' ? 'ASC' : 'DESC';
                if (isset($columnasPermitidas[$colIndex])) {
                    $orderBy = "ORDER BY {$columnasPermitidas[$colIndex]} {$dir}";
                }
            }
            
            $from = "FROM vista_atletas v
                     LEFT JOIN clubes c      ON c.id_club         = v.id_club
                     LEFT JOIN categorias cat ON cat.id_categoria = v.id_categoria";
            
            $whereParts  = [];
            $paramsQuery = [];
            $types       = [];
            
            if ($searchValue !== '') {
                $whereParts[] = "CONCAT_WS(' ', v.cedula, v.pnombre, v.papellido, c.nombre_club) LIKE :search";
                $paramsQuery[':search'] = "%{$searchValue}%";
            }
            if ($filtroClub > 0) {
                $whereParts[] = "v.id_club = :club";
                $paramsQuery[':club'] = $filtroClub;
                $types[':club'] = PDO::PARAM_INT;
            }
            if ($filtroCategoria > 0) {
                $whereParts[] = "v.id_categoria = :categoria";
                $paramsQuery[':categoria'] = $filtroCategoria;
                $types[':categoria'] = PDO::PARAM_INT;
            }
            if ($filtroActivo !== '') {
                $whereParts[] = "v.activo = :activo";
                $paramsQuery[':activo'] = (int)$filtroActivo;
                $types[':activo'] = PDO::PARAM_INT;
            }
            
            $where = !empty($whereParts) ? 'WHERE ' . implode(' AND ', $whereParts) : '';
            
            $totalData     = (int)$this->executeQuery("SELECT COUNT(*) {$from}", [], 'column');
            $totalFiltered = (int)$this->executeQuery("SELECT COUNT(*) {$from} {$where}", $paramsQuery, 'column', $types);
            
            $sql = "SELECT v.*, c.nombre_club, cat.nombre_categoria
                    {$from} {$where} {$orderBy}";
            
            if ($length != -1) {
                $sql .= " LIMIT :length OFFSET :start";
                $paramsQuery[':length'] = $length;
                $paramsQuery[':start']  = $start;
                $types[':length'] = PDO::PARAM_INT;
                $types[':start']  = PDO::PARAM_INT;
            }
            
            $data = $this->executeQuery($sql, $paramsQuery, 'all', $types);
            
            foreach ($data as &$row) {
                $row['nivel_calculado'] = self::calcularNivel((int)$row['total_combates']);
            }
            unset($row);
            
            return [
                'draw'            => $draw,
                'recordsTotal'    => $totalData,
                'recordsFiltered' => $totalFiltered,
                'data'            => $data
            ];
        } catch (Exception $e) {
            error_log("[Atleta::listarServerSide] " . $e->getMessage());
            return ['draw' => 1, 'recordsTotal' => 0, 'recordsFiltered' => 0, 'data' => []];
        }
    }
        /**
     * Elimina un documento del atleta (DB + archivo físico).
     * v2.1 — Añadido para completar CRUD de documentos.
     */
    public function eliminarDocumento(int $idDocumento, int $idAtleta): bool {
        try {
            // Verificar que el documento pertenezca al atleta
            $doc = $this->executeQuery(
                "SELECT * FROM atleta_documentos WHERE id_documento = :id AND id_atleta = :atleta",
                [':id' => $idDocumento, ':atleta' => $idAtleta],
                'one'
            );
            if (!$doc) return false;
            
            // Eliminar registro
            $this->executeQuery(
                "DELETE FROM atleta_documentos WHERE id_documento = :id",
                [':id' => $idDocumento], 'stmt'
            );
            
            // Eliminar archivo físico si existe
            $rutaFisica = __DIR__ . '/../' . $doc['ruta_archivo'];
            if (file_exists($rutaFisica) && is_file($rutaFisica)) {
                @unlink($rutaFisica);
            }
            return true;
        } catch (Exception $e) {
            error_log("[Atleta::eliminarDocumento] " . $e->getMessage());
            return false;
        }
    }
}