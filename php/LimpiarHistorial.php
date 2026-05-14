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
    ]);
    exit;
}

// Lee datos enviados desde JS.
$textoEnBruto = file_get_contents("php://input");
$cuerpo = json_decode($textoEnBruto, true);

if (!is_array($cuerpo)) {
    $cuerpo = $_POST;
}

// Toma usuario o user_id.
$usuario = $cuerpo["usuario"] ?? "";
$idUsuario = isset($cuerpo["user_id"]) ? (int)$cuerpo["user_id"] : null;

if (!$idUsuario && empty($usuario)) {
    echo json_encode(["ok" => true, "message" => "No hay usuario especificado."]);
    mysqli_close($conexion);
    exit;
}

// Elimina todos los eventos del usuario; prefiere user_id si está disponible.
if ($idUsuario) {
    $sql = "DELETE FROM eventos WHERE user_id = ?";
    $instruccion = mysqli_prepare($conexion, $sql);
    if ($instruccion) mysqli_stmt_bind_param($instruccion, "i", $idUsuario);
} else {
    $sql = "DELETE FROM eventos WHERE usuario = ?";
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
        "message" => "Error al limpiar el historial.",
    ]);
    mysqli_stmt_close($instruccion);
    mysqli_close($conexion);
    exit;
}

// Devuelve resultado.
echo json_encode([
    "ok" => true,
    "message" => "Historial limpiado correctamente.",
]);

mysqli_stmt_close($instruccion);
mysqli_close($conexion);

