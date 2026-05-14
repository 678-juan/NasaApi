<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . "/Conexion.php";
$conexion = obtenerConexion();
if (!$conexion) { echo json_encode(['ok' => false]); exit; }

$datos = json_decode(file_get_contents('php://input'), true);
$idUsuario = $datos['user_id'] ?? null;
$accion = $datos['accion'] ?? '';
$nombreEvento = $datos['evento_nombre'] ?? null;

if ($idUsuario) {
  @mysqli_query($conexion, "INSERT INTO logs (user_id, accion, evento_nombre) VALUES ($idUsuario, '$accion', '$nombreEvento')");
  echo json_encode(['ok' => true]);
} else {
  echo json_encode(['ok' => false]);
}
?>
