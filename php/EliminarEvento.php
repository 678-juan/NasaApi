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

// Toma el ID del evento.
$idEvento = $cuerpo["id"] ?? 0;

if (empty($idEvento)) {
    http_response_code(400);
    echo json_encode([
        "ok" => false,
        "message" => "ID de evento no proporcionado.",
    ]);
    mysqli_close($conexion);
    exit;
}

// Elimina el evento (solo por id).
$sql = "DELETE FROM eventos WHERE id = ?";
$instruccion = mysqli_prepare($conexion, $sql);

if (!$instruccion) {
    http_response_code(500);
    echo json_encode([
        "ok" => false,
        "message" => "No se pudo preparar la consulta.",
    ]);
    mysqli_close($conexion);
    exit;
}

mysqli_stmt_bind_param($instruccion, "i", $idEvento);
$exito = mysqli_stmt_execute($instruccion);

if (!$exito) {
    http_response_code(500);
    echo json_encode([
        "ok" => false,
        "message" => "Error al eliminar el evento.",
    ]);
    mysqli_stmt_close($instruccion);
    mysqli_close($conexion);
    exit;
}

// Devuelve resultado.
echo json_encode([
    "ok" => true,
    "message" => "Evento eliminado correctamente.",
]);

mysqli_stmt_close($instruccion);
mysqli_close($conexion);

