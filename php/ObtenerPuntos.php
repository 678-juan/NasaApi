<?php
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/Conexion.php';

$idUsuario = (int)($_GET['user_id'] ?? 0);
if (!$idUsuario) {
    echo json_encode(['ok' => false, 'puntos' => 0]);
    exit;
}

$conexion = obtenerConexion();
if (!$conexion) {
    echo json_encode(['ok' => false, 'puntos' => 0, 'message' => 'No se pudo conectar a la base de datos']);
    exit;
}

$sentencia = mysqli_prepare($conexion, 'SELECT puntos FROM puntos WHERE user_id = ? LIMIT 1');
if (!$sentencia) {
    mysqli_close($conexion);
    echo json_encode(['ok' => false, 'puntos' => 0, 'message' => 'No se pudo consultar puntos']);
    exit;
}

mysqli_stmt_bind_param($sentencia, 'i', $idUsuario);
mysqli_stmt_execute($sentencia);
$resultado = mysqli_stmt_get_result($sentencia);
$fila = $resultado ? mysqli_fetch_assoc($resultado) : null;

mysqli_stmt_close($sentencia);
mysqli_close($conexion);

echo json_encode(['ok' => true, 'puntos' => (int)($fila['puntos'] ?? 0)]);
