<?php
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/Conexion.php';

$idUsuario = (int)($_GET['user_id'] ?? 0);
if (!$idUsuario) {
    echo json_encode(['ok' => false, 'eventos' => []]);
    exit;
}

$conexion = obtenerConexion();
if (!$conexion) {
    echo json_encode(['ok' => false, 'eventos' => [], 'message' => 'No se pudo conectar a la base de datos']);
    exit;
}

$sentencia = mysqli_prepare(
    $conexion,
    'SELECT id, nombre_evento, fecha, usuario, user_id, foto_url, acierto, created_at FROM eventos WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 100'
);
if (!$sentencia) {
    mysqli_close($conexion);
    echo json_encode(['ok' => false, 'eventos' => [], 'message' => 'No se pudo consultar el historial']);
    exit;
}

mysqli_stmt_bind_param($sentencia, 'i', $idUsuario);
mysqli_stmt_execute($sentencia);
$resultado = mysqli_stmt_get_result($sentencia);

$eventos = [];
while ($fila = mysqli_fetch_assoc($resultado)) {
    $eventos[] = $fila;
}

mysqli_stmt_close($sentencia);
mysqli_close($conexion);

echo json_encode(['ok' => true, 'eventos' => $eventos]);
