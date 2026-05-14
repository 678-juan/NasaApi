<?php
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/Conexion.php';

$datos = json_decode(file_get_contents('php://input'), true) ?? [];
$userId = (int)($datos['user_id'] ?? 0);
$nombreEvento = trim((string)($datos['nombre_evento'] ?? ''));
$fecha = trim((string)($datos['fecha'] ?? ''));
$fotoUrl = trim((string)($datos['foto_url'] ?? ''));
$acierto = !empty($datos['acierto']) ? 1 : 0;

if (!$userId || $nombreEvento === '' || $fecha === '' || $fotoUrl === '') {
    echo json_encode(['ok' => false, 'message' => 'Faltan datos']);
    exit;
}

$conexion = obtenerConexion();
if (!$conexion) {
    echo json_encode(['ok' => false, 'message' => 'No se pudo conectar a la base de datos']);
    exit;
}

mysqli_begin_transaction($conexion);

try {
    $usuario = null;
    $consultaUsuario = mysqli_prepare($conexion, 'SELECT username FROM users WHERE id = ? LIMIT 1');
    if (!$consultaUsuario) {
        throw new Exception('No se pudo consultar el usuario');
    }

    mysqli_stmt_bind_param($consultaUsuario, 'i', $userId);
    mysqli_stmt_execute($consultaUsuario);
    $resultadoUsuario = mysqli_stmt_get_result($consultaUsuario);
    $filaUsuario = $resultadoUsuario ? mysqli_fetch_assoc($resultadoUsuario) : null;
    mysqli_stmt_close($consultaUsuario);

    if (!$filaUsuario || empty($filaUsuario['username'])) {
        throw new Exception('Usuario no encontrado');
    }

    $usuario = $filaUsuario['username'];

    $sentenciaEvento = mysqli_prepare(
        $conexion,
        'INSERT INTO eventos (nombre_evento, fecha, usuario, user_id, foto_url, acierto) VALUES (?, ?, ?, ?, ?, ?)'
    );
    if (!$sentenciaEvento) {
        throw new Exception('No se pudo preparar el evento');
    }

    mysqli_stmt_bind_param($sentenciaEvento, 'sssisi', $nombreEvento, $fecha, $usuario, $userId, $fotoUrl, $acierto);
    if (!mysqli_stmt_execute($sentenciaEvento)) {
        throw new Exception('No se pudo guardar el evento');
    }
    mysqli_stmt_close($sentenciaEvento);

    $sentenciaPuntos = mysqli_prepare(
        $conexion,
        'INSERT INTO puntos (user_id, puntos) VALUES (?, ?) ON DUPLICATE KEY UPDATE puntos = puntos + VALUES(puntos)'
    );
    if (!$sentenciaPuntos) {
        throw new Exception('No se pudo preparar puntos');
    }

    $puntosAAgregar = $acierto ? 1 : 0;
    mysqli_stmt_bind_param($sentenciaPuntos, 'ii', $userId, $puntosAAgregar);
    if (!mysqli_stmt_execute($sentenciaPuntos)) {
        throw new Exception('No se pudieron actualizar los puntos');
    }
    mysqli_stmt_close($sentenciaPuntos);

    mysqli_commit($conexion);

    $puntosActuales = 0;
    $consultaPuntos = mysqli_prepare($conexion, 'SELECT puntos FROM puntos WHERE user_id = ? LIMIT 1');
    if ($consultaPuntos) {
        mysqli_stmt_bind_param($consultaPuntos, 'i', $userId);
        mysqli_stmt_execute($consultaPuntos);
        $resultadoPuntos = mysqli_stmt_get_result($consultaPuntos);
        $filaPuntos = $resultadoPuntos ? mysqli_fetch_assoc($resultadoPuntos) : null;
        if ($filaPuntos) {
            $puntosActuales = (int)$filaPuntos['puntos'];
        }
        mysqli_stmt_close($consultaPuntos);
    }

    mysqli_close($conexion);
    echo json_encode(['ok' => true, 'puntos' => $puntosActuales]);
} catch (Throwable $error) {
    mysqli_rollback($conexion);
    mysqli_close($conexion);
    echo json_encode(['ok' => false, 'message' => $error->getMessage()]);
}
