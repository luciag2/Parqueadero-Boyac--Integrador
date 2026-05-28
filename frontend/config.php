<?php
/**
 * PARQUEADERO BOYACÁ — config.php
 * Configuración central: URL de la API Java, función apiRequest() con cURL
 */

define('API_BASE_URL', 'http://localhost:8080/parqueadero-api/api');
define('APP_NAME', 'Parqueadero Boyacá');
define('APP_VERSION', '2.0');

/**
 * Realiza peticiones HTTP a la API Java usando cURL.
 * Retorna un array con 'data', 'status' y 'error'.
 */
function apiRequest(string $endpoint, string $metodo = 'GET', array $datos = []): array {
    $url = API_BASE_URL . $endpoint;
    $ch  = curl_init($url);

    $opciones = [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => strtoupper($metodo),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_FAILONERROR    => false,   // capturamos el status manualmente
    ];

    if (!empty($datos)) {
        $opciones[CURLOPT_POSTFIELDS] = json_encode($datos);
    }

    curl_setopt_array($ch, $opciones);

    $respuesta  = curl_exec($ch);
    $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError  = curl_error($ch);
    curl_close($ch);

    // Error de red / timeout
    if ($respuesta === false) {
        return [
            'data'   => null,
            'status' => 0,
            'error'  => 'No se pudo conectar al servidor backend. Verifique que Tomcat esté corriendo. (' . $curlError . ')',
        ];
    }

    // Intentamos decodificar JSON
    $decoded = json_decode($respuesta, true);

    return [
        'data'   => $decoded,
        'status' => $httpStatus,
        'error'  => ($httpStatus >= 400) ? ($decoded['error'] ?? 'Error HTTP ' . $httpStatus) : null,
    ];
}

/** Helpers de respuesta */
function apiOk(array $result): bool    { return $result['status'] >= 200 && $result['status'] < 300; }
function apiData(array $result): mixed { return $result['data'] ?? []; }
function apiError(array $result): string { return $result['error'] ?? 'Error desconocido'; }

/** Navbar helper */
function navLink(string $href, string $icon, string $label): string {
    $active = basename($_SERVER['PHP_SELF']) === $href ? 'active' : '';
    return "<li><a href=\"{$href}\" class=\"{$active}\"><span class=\"nav-icon\">{$icon}</span> {$label}</a></li>";
}

/** Formatear pesos colombianos */
function formatCOP(float $amount): string {
    return '$ ' . number_format($amount, 0, ',', '.');
}

/** Icono por tipo de vehículo */
function vehicleIcon(string $tipo): string {
    return match (strtoupper($tipo)) {
        'MOTO'   => '🏍️',
        'CAMION' => '🚛',
        default  => '🚗',
    };
}

/** Tiempo transcurrido legible */
function tiempoTranscurrido(string $desde): string {
    $diff = time() - strtotime($desde);
    if ($diff < 60) return $diff . 's';
    if ($diff < 3600) return floor($diff/60) . 'min';
    $h = floor($diff/3600);
    $m = floor(($diff % 3600)/60);
    return $h . 'h ' . ($m > 0 ? $m . 'min' : '');
}
?>
