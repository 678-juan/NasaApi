<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . "/Conexion.php";
$conexion = obtenerConexion();
if (!$conexion) {
  echo json_encode(['ok' => false, 'message' => 'Error de conexión']);
  exit;
}

$idUsuario = isset($_GET['user_id']) ? (int)$_GET['user_id'] : null;
$agruparPor = $_GET['groupBy'] ?? 'total';

if (!$idUsuario) {
  echo json_encode(['ok' => false, 'message' => 'user_id no proporcionado']);
  exit;
}

if ($agruparPor === 'semana') {
  $resultado = @mysqli_query($conexion, "
    SELECT DATE_FORMAT(fecha, '%Y-W') as semana, 
           COUNT(*) as total,
           GROUP_CONCAT(CONCAT(nombre_evento, ' (', DATE_FORMAT(fecha, '%d/%m/%Y'), ')') SEPARATOR ' | ') as eventos
    FROM eventos 
    WHERE user_id = $idUsuario AND YEAR(fecha) = YEAR(NOW())
    GROUP BY YEAR(fecha), WEEK(fecha, 1)
    ORDER BY fecha DESC
  ");
} elseif ($agruparPor === 'mes') {
  $resultado = @mysqli_query($conexion, "
    SELECT DATE_FORMAT(fecha, '%Y-%m') as mes,
           COUNT(*) as total,
           GROUP_CONCAT(CONCAT(nombre_evento, ' (', DATE_FORMAT(fecha, '%d/%m/%Y'), ')') SEPARATOR ' | ') as eventos
    FROM eventos 
    WHERE user_id = $idUsuario
    GROUP BY YEAR(fecha), MONTH(fecha)
    ORDER BY fecha DESC
  ");
} else {
  $resultado = @mysqli_query($conexion, "
    SELECT COUNT(*) as total,
           GROUP_CONCAT(CONCAT(nombre_evento, ' (', DATE_FORMAT(fecha, '%d/%m/%Y'), ')') SEPARATOR ' | ') as eventos
    FROM eventos 
    WHERE user_id = $idUsuario
  ");
}

$datos = [];
if ($resultado) {
  while ($fila = mysqli_fetch_assoc($resultado)) {
    $datos[] = $fila;
  }
  echo json_encode(['ok' => true, 'data' => $datos]);
} else {
  echo json_encode(['ok' => false, 'data' => [], 'message' => 'Error en la consulta']);
}

mysqli_close($conexion);