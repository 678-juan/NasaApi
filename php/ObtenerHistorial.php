<?php
// Respuesta en JSON.
header("Content-Type: application/json; charset=UTF-8");

// Carga la conexion.
require_once __DIR__ . "/Conexion.php";

// Conecta a MySQL.
$conexion = obtenerConexion();

if (!$conexion) {
    http_response_code(500);
    echo json_encode([
        "ok" => false,
        "message" => "Error de conexión con la base de datos.",
        "debug" => mysqli_connect_error(),
    ]);
    exit;
}

// Asegura existencia de tabla eventos con estructura mínima.
$crearEventos = "CREATE TABLE IF NOT EXISTS eventos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_evento TEXT NOT NULL,
    fecha DATE NOT NULL,
    usuario VARCHAR(255) DEFAULT NULL,
    user_id INT DEFAULT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
mysqli_query($conexion, $crearEventos);

// Lee datos enviados desde JS.
$textoEnBruto = file_get_contents("php://input");
$cuerpo = json_decode($textoEnBruto, true);

if (!is_array($cuerpo)) {
    $cuerpo = $_GET;
}

// Acepta usuario o user_id (si el frontend pasa nasa_user_id mejor).
$usuario = $cuerpo["usuario"] ?? "";
$idUsuario = isset($cuerpo["user_id"]) ? (int)$cuerpo["user_id"] : null;

// Obtiene el historial ordenado por fecha descendente; prefiere user_id cuando se provee.
if ($idUsuario) {
    $sql = "SELECT id, nombre_evento, fecha, DATE_FORMAT(fecha, '%d/%m/%Y') as fecha_formateada FROM eventos WHERE user_id = ? ORDER BY fecha DESC LIMIT 100";
    $instruccion = mysqli_prepare($conexion, $sql);
    if ($instruccion) mysqli_stmt_bind_param($instruccion, "i", $idUsuario);
} else {
    if (empty($usuario)) {
        echo json_encode([
            "ok" => true,
            "message" => "Usuario no proporcionado.",
            "total" => 0,
            "eventos" => []
        ]);
        mysqli_close($conexion);
        exit;
    }
    $sql = "SELECT id, nombre_evento, fecha, DATE_FORMAT(fecha, '%d/%m/%Y') as fecha_formateada FROM eventos WHERE usuario = ? ORDER BY fecha DESC LIMIT 100";
    $instruccion = mysqli_prepare($conexion, $sql);
    if ($instruccion) mysqli_stmt_bind_param($instruccion, "s", $usuario);
}

if (!$instruccion) {
    http_response_code(500);
    echo json_encode([
        "ok" => false,
        "message" => "No se pudo preparar la consulta.",
    ]);
    mysqli_close($conexion);
    exit;
}
$exito = mysqli_stmt_execute($instruccion);

if (!$exito) {
    http_response_code(500);
    echo json_encode([
        "ok" => false,
        "message" => "Error al obtener el historial.",
    ]);
    mysqli_stmt_close($instruccion);
    mysqli_close($conexion);
    exit;
}

$resultado = mysqli_stmt_get_result($instruccion);
$eventos = [];

while ($fila = mysqli_fetch_assoc($resultado)) {
    $eventos[] = $fila;
}

// Devuelve resultado.
echo json_encode([
    "ok" => true,
    "message" => "Historial obtenido correctamente.",
    "total" => count($eventos),
    "eventos" => $eventos,
]);

mysqli_stmt_close($instruccion);
mysqli_close($conexion);

