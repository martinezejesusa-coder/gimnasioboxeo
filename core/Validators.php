<?php
/**
 * Validators — Reglas de validación reutilizables (server-side).
 * 
 * v6.0 — Consolidado final del sistema.
 *        Fuente única de verdad para Atleta, Juez, Entrenador, Club,
 *        Categoría, Torneo, Combate y Usuario.
 * 
 * Uso típico en setters:
 *   $this->nombre = Validators::nombre($valor, 'Primer nombre');
 *   $this->cedula = Validators::cedula($valor);
 *   $this->peso   = Validators::peso($valor, 'Peso mínimo');
 */
class Validators {
    
    // ==================== REGEX GLOBALES ====================
    
    /**
     * Solo letras + acentos + apóstrofes + puntos + guiones.
     * SIN espacios (los nombres/apellidos van en campos separados).
     * Acepta: "María", "O'Brien", "García-López", "J.R."
     */
    public const REGEX_SOLO_LETRAS     = '/^[a-zA-ZáéíóúüñÑÜÁÉÍÓÚ\'\.\-]+$/u';
    
    /**
     * Texto mixto genérico (nombres de torneo, club, categoría, lugar, ubicación).
     * Acepta letras, números, espacios, guiones, puntos, comas, &, ;, :, #, °, º, ª, paréntesis.
     */
    public const REGEX_NOMBRE_GENERICO = '/^[a-zA-Z0-9áéíóúüñÑÜÁÉÍÓÚ\s\-\.&,;:#°ºª\(\)]+$/u';
    
    /** Cédula venezolana: V-, E-, J-, P- seguido de 6-9 dígitos (o solo números) */
    public const REGEX_CEDULA          = '/^[VEJP]?-?\d{6,9}$/u';
    
    /** Fecha en formato YYYY-MM-DD */
    public const REGEX_FECHA           = '/^\d{4}-\d{2}-\d{2}$/';
    
    /** Teléfono internacional: 7-20 dígitos con +, -, (), ., espacios */
    public const REGEX_TELEFONO        = '/^\+?[\d\s\-\(\)\.]{7,20}$/';
    
    /** Email estándar */
    public const REGEX_EMAIL           = '/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/';
    
    /** Username: letras, números y guión bajo. 3-50 caracteres */
    public const REGEX_USERNAME        = '/^[a-zA-Z0-9_]{3,50}$/';
    
    // ==================== VALIDADORES ====================
    
    /**
     * Valida nombre/apellido (letras, acentos, apóstrofes, puntos, guiones).
     * NO permite espacios: cada nombre/apellido va en su propio campo.
     */
    public static function nombre(string $valor, string $campo = 'Nombre', int $min = 2, int $max = 50): string {
        $valor = trim($valor);
        if (mb_strlen($valor) < $min || mb_strlen($valor) > $max) {
            throw new InvalidArgumentException("$campo debe tener entre $min y $max caracteres");
        }
        if (!preg_match(self::REGEX_SOLO_LETRAS, $valor)) {
            throw new InvalidArgumentException("$campo solo puede contener letras y caracteres básicos (sin espacios)");
        }
        return $valor;
    }
    
    /**
     * Valida texto mixto (nombres de torneo, club, categoría, lugar, etc.).
     */
    public static function textoGenerico(string $valor, string $campo = 'Texto', int $min = 1, int $max = 255): string {
        $valor = trim($valor);
        $len = mb_strlen($valor);
        if ($len < $min || $len > $max) {
            throw new InvalidArgumentException("$campo debe tener entre $min y $max caracteres");
        }
        if (!preg_match(self::REGEX_NOMBRE_GENERICO, $valor)) {
            throw new InvalidArgumentException("$campo contiene caracteres no permitidos");
        }
        return $valor;
    }
    
    /**
     * Valida y normaliza una cédula venezolana.
     * Acepta "12345678" → "V-12345678" / "v12345678" → "V-12345678".
     */
    public static function cedula(string $valor): string {
        $valor = strtoupper(preg_replace('/\s+/', '', trim($valor)));
        if (!preg_match(self::REGEX_CEDULA, $valor)) {
            throw new InvalidArgumentException("Formato inválido. Use V-, E-, J-, P- seguido de 6 a 9 dígitos");
        }
        if (preg_match('/^([VEJP]?)-?(\d{6,9})$/u', $valor, $m)) {
            $letra = $m[1] !== '' ? $m[1] : 'V';
            $valor = $letra . '-' . $m[2];
        }
        return $valor;
    }
    
    /**
     * Normaliza una cédula para comparación (sin guiones, con V por defecto).
     * Útil para detectar duplicados independientemente del formato.
     */
    public static function normalizarCedula(string $cedula): string {
        $c = strtoupper(preg_replace('/[\s\-]/', '', trim($cedula)));
        if (preg_match('/^\d+$/', $c)) $c = 'V' . $c;
        return $c;
    }
    
    /**
     * Valida una fecha YYYY-MM-DD y verifica que sea una fecha real (no 2025-02-31).
     */
    public static function fecha(string $valor, string $campo = 'Fecha'): string {
        if (!preg_match(self::REGEX_FECHA, $valor)) {
            throw new InvalidArgumentException("$campo debe tener formato YYYY-MM-DD");
        }
        [$y, $m, $d] = array_map('intval', explode('-', $valor));
        if (!checkdate($m, $d, $y)) {
            throw new InvalidArgumentException("$campo no es una fecha válida");
        }
        return $valor;
    }
    
    /**
     * Valida fecha de nacimiento + rango de edad.
     */
    public static function fechaNacimiento(string $valor, int $min = 5, int $max = 100): string {
        self::fecha($valor, 'Fecha de nacimiento');
        $edad = (new DateTime($valor))->diff(new DateTime())->y;
        if ($edad < $min) throw new InvalidArgumentException("Debe tener al menos $min años");
        if ($edad > $max) throw new InvalidArgumentException("Edad fuera de rango (máx $max años)");
        return $valor;
    }
    
    /**
     * Valida entero positivo.
     */
    public static function enteroPositivo($valor, string $campo = 'Valor'): int {
        $v = filter_var($valor, FILTER_VALIDATE_INT);
        if ($v === false || $v <= 0) {
            throw new InvalidArgumentException("$campo debe ser un entero positivo");
        }
        return $v;
    }
    
    /**
     * Valida que un entero esté en un conjunto permitido.
     */
    public static function enteroEnConjunto($valor, array $permitidos, string $campo = 'Valor'): int {
        $v = (int)$valor;
        if (!in_array($v, $permitidos, true)) {
            throw new InvalidArgumentException("$campo inválido. Permitidos: " . implode(', ', $permitidos));
        }
        return $v;
    }
    
    /**
     * Valida que un string esté en un conjunto de valores permitidos (enum).
     * Devuelve null si el valor viene vacío/null.
     */
    public static function enLista(?string $valor, array $permitidos, string $campo = 'Valor'): ?string {
        if ($valor === null || $valor === '') return null;
        if (!in_array($valor, $permitidos, true)) {
            throw new InvalidArgumentException("$campo inválido");
        }
        return $valor;
    }
    
    /**
     * Valida teléfono internacional.
     */
    public static function telefono(string $valor, string $campo = 'Teléfono'): string {
        $valor = trim($valor);
        if (!preg_match(self::REGEX_TELEFONO, $valor)) {
            throw new InvalidArgumentException("$campo inválido (7-20 dígitos)");
        }
        return $valor;
    }
    
    /**
     * Valida email.
     */
    public static function email(string $valor, string $campo = 'Correo'): string {
        $valor = trim($valor);
        if (!filter_var($valor, FILTER_VALIDATE_EMAIL) || !preg_match(self::REGEX_EMAIL, $valor)) {
            throw new InvalidArgumentException("$campo no es un email válido");
        }
        return $valor;
    }
    
    /**
     * Valida y redondea un peso (0 - 999.99 kg).
     */
    public static function peso($valor, string $campo = 'Peso'): float {
        if (!is_numeric($valor)) {
            throw new InvalidArgumentException("$campo debe ser numérico");
        }
        $v = round((float)$valor, 2);
        if ($v < 0 || $v > 999.99) {
            throw new InvalidArgumentException("$campo fuera de rango (0 - 999.99)");
        }
        return $v;
    }
    
    /**
     * Valida un nombre de usuario (letras, números, guión bajo).
     */
    public static function username(string $valor, string $campo = 'Usuario'): string {
        $valor = trim($valor);
        if (!preg_match(self::REGEX_USERNAME, $valor)) {
            throw new InvalidArgumentException("$campo debe tener entre 3 y 50 caracteres (letras, números y guión bajo)");
        }
        return $valor;
    }
    
    /**
     * Valida fortaleza de contraseña (sin hashear).
     * Reglas: 8-72 caracteres, al menos 1 mayúscula, 1 minúscula, 1 número.
     * No puede ser igual al username (opcional).
     */
    public static function passwordFuerte(string $password, ?string $username = null): string {
        if (strlen($password) < 8) {
            throw new InvalidArgumentException("La contraseña debe tener al menos 8 caracteres");
        }
        if (strlen($password) > 72) {
            throw new InvalidArgumentException("La contraseña no puede tener más de 72 caracteres");
        }
        if (!preg_match('/[A-Z]/', $password)) {
            throw new InvalidArgumentException("La contraseña debe contener al menos una letra mayúscula");
        }
        if (!preg_match('/[a-z]/', $password)) {
            throw new InvalidArgumentException("La contraseña debe contener al menos una letra minúscula");
        }
        if (!preg_match('/[0-9]/', $password)) {
            throw new InvalidArgumentException("La contraseña debe contener al menos un número");
        }
        if ($username && strtolower($password) === strtolower(trim($username))) {
            throw new InvalidArgumentException("La contraseña no puede ser igual al nombre de usuario");
        }
        return $password;
    }
    
    // ==================== PUENTE PHP → HTML (pattern="") ====================
    
    /**
     * Devuelve el valor listo para pattern="..." en inputs HTML.
     * Fuente única de verdad: las regex de esta clase.
     * 
     * Uso en vistas:
     *   <input pattern="<?= patternAttr('solo_letras') ?>">
     *   <input pattern="<?= patternAttr('cedula') ?>">
     */
    public static function pattern(string $regla): string {
        $mapa = [
            'cedula'         => '[VEJPvejp]?-?[0-9]{6,9}',
            'telefono'       => '\\+?[\\d\\s\\-\\(\\)\\.]{7,20}',
            'solo_letras'    => '[a-zA-ZáéíóúüñÑÜÁÉÍÓÚ\\\'\\.\\-]{2,50}',
            'username'       => '[a-zA-Z0-9_]{3,50}',
            'email'          => '[a-zA-Z0-9._%+\\-]+@[a-zA-Z0-9.\\-]+\\.[a-zA-Z]{2,}',
            'fecha'          => '\\d{4}-\\d{2}-\\d{2}',
            'texto_generico' => '[a-zA-Z0-9áéíóúüñÑÜÁÉÍÓÚ\\s\\-\\.&,;:#°ºª\\(\\)]+',
        ];
        return $mapa[$regla] ?? '';
    }
}