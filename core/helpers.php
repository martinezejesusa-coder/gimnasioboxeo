<?php
/**
 * Helpers para formularios: preservar datos, mostrar errores y patrones HTML.
 */

if (!function_exists('old')) {
    function old(string $campo, $default = '') {
        $valor = isset($_POST[$campo]) ? $_POST[$campo] : $default;
        if (is_array($valor)) return $valor;
        return htmlspecialchars((string)$valor);
    }
}

if (!function_exists('hasError')) {
    function hasError(string $campo, array $errores = []): bool {
        return !empty($errores[$campo]);
    }
}

if (!function_exists('errorMsg')) {
    function errorMsg(string $campo, array $errores = []): string {
        return $errores[$campo] ?? '';
    }
}

if (!function_exists('fieldClass')) {
    function fieldClass(string $campo, array $errores = [], string $extra = ''): string {
        $clases = ['form-control'];
        if (!empty($extra)) $clases[] = $extra;
        if (hasError($campo, $errores)) {
            $clases[] = 'is-invalid';
        } elseif (isset($_POST[$campo]) && trim((string)$_POST[$campo]) !== '') {
            $clases[] = 'is-valid';
        }
        return implode(' ', $clases);
    }
}

if (!function_exists('fieldClassSelect')) {
    function fieldClassSelect(string $campo, array $errores = [], string $extra = ''): string {
        $clases = ['form-select'];
        if (!empty($extra)) $clases[] = $extra;
        if (hasError($campo, $errores)) {
            $clases[] = 'is-invalid';
        } elseif (isset($_POST[$campo]) && trim((string)$_POST[$campo]) !== '') {
            $clases[] = 'is-valid';
        }
        return implode(' ', $clases);
    }
}

if (!function_exists('renderErroresGenerales')) {
    function renderErroresGenerales(array $errores): string {
        if (empty($errores)) return '';
        $html = '<div class="alert alert-danger alert-errors alert-dismissible fade show">';
        $html .= '<strong><i class="bi bi-exclamation-triangle-fill"></i> Por favor corrige los siguientes errores:</strong>';
        $html .= '<ul>';
        foreach ($errores as $msg) {
            $html .= '<li>' . htmlspecialchars($msg) . '</li>';
        }
        $html .= '</ul>';
        $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        $html .= '</div>';
        return $html;
    }
}

if (!function_exists('calcularEdad')) {
    function calcularEdad(?string $fechaNacimiento): ?int {
        if (empty($fechaNacimiento)) return null;
        try {
            return (new DateTime($fechaNacimiento))->diff(new DateTime())->y;
        } catch (Exception $e) {
            return null;
        }
    }
}

if (!function_exists('formatearFecha')) {
    function formatearFecha(?string $fecha, string $formato = 'd/m/Y'): string {
        if (empty($fecha)) return '-';
        try {
            return (new DateTime($fecha))->format($formato);
        } catch (Exception $e) {
            return '-';
        }
    }
}

// ==================== PUENTE PATRONES HTML ====================

if (!function_exists('patternAttr')) {
    /**
     * Devuelve el valor listo para pattern="..." basado en Validators::pattern().
     * Ejemplo: pattern="<?= patternAttr('cedula') ?>"
     */
    function patternAttr(string $regla): string {
        if (!class_exists('Validators')) return '';
        return htmlspecialchars(Validators::pattern($regla), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('patternsJs')) {
    /**
     * Expone los patterns al frontend: window.PATTERNS = {...}
     * Requiere que el layout imprima <script>window.PATTERNS = <?= patternsJs() ?>;</script>
     */
    function patternsJs(): string {
        return json_encode([
            'cedula'      => Validators::pattern('cedula'),
            'telefono'    => Validators::pattern('telefono'),
            'solo_letras' => Validators::pattern('solo_letras'),
            'email'       => Validators::pattern('email'),
            'fecha'       => Validators::pattern('fecha'),
        ], JSON_UNESCAPED_UNICODE);
    }
}