<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . "/Conexion.php";
$conexion = obtenerConexion();
if (!$conexion) { echo json_encode(['ok' => false]); exit; }

$idUsuario = $_GET['user_id'] ?? null;

if (!$idUsuario) {
  echo json_encode(['ok' => false]);
  exit;
}

$resultado = @mysqli_query($conexion, "SELECT * FROM logs WHERE user_id = $idUsuario ORDER BY created_at DESC LIMIT 100");
$registros = [];
while ($fila = mysqli_fetch_assoc($resultado)) {
  $registros[] = $fila;
}

echo json_encode(['ok' => true, 'logs' => $registros]);
