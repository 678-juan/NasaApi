<?php
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . "/Conexion.php";
$conexion = obtenerConexion();
if (!$conexion) {
    http_response_code(500);
    echo json_encode(["ok" => false, "message" => "Error de conexión."]);
    exit;
}

// Asegura existencia de tabla puntos (user_id-based). Mantiene compatibilidad básica con esquema antiguo.
$crearTablaPuntos = "CREATE TABLE IF NOT EXISTS puntos (
    user_id INT NOT NULL PRIMARY KEY,
    puntos INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
mysqli_query($conexion, $crearTablaPuntos);

$textoEnBruto = file_get_contents('php://input');
$cuerpo = json_decode($textoEnBruto, true);
if (!is_array($cuerpo)) {
    $cuerpo = $_GET;
}

$idUsuario = isset($cuerpo['user_id']) ? (int)$cuerpo['user_id'] : null;
$usuario = $cuerpo['usuario'] ?? '';

// Si se proporciona user_id, usarlo; si no, intentar resolver por username (legacy)
if ($idUsuario) {
    $sql = "SELECT puntos FROM puntos WHERE user_id = ? LIMIT 1";
    $instruccion = mysqli_prepare($conexion, $sql);
    if ($instruccion) {
        mysqli_stmt_bind_param($instruccion, "i", $idUsuario);
        mysqli_stmt_execute($instruccion);
        $resultado = mysqli_stmt_get_result($instruccion);
        $puntos = 0;
        if ($fila = mysqli_fetch_assoc($resultado)) {
            $puntos = (int)$fila['puntos'];
        }
        mysqli_stmt_close($instruccion);
        echo json_encode(["ok" => true, "puntos" => $puntos]);
        mysqli_close($conexion);
        exit;
    }
} else if (!empty($usuario)) {
    // Legacy support: try to map username -> user_id then lookup; if no mapping, return 0
    $sqlUsuario = "SELECT id FROM users WHERE username = ? LIMIT 1";
    $instruccionUsuario = mysqli_prepare($conexion, $sqlUsuario);
    if ($instruccionUsuario) {
        mysqli_stmt_bind_param($instruccionUsuario, "s", $usuario);
        mysqli_stmt_execute($instruccionUsuario);
        $resultadoUsuario = mysqli_stmt_get_result($instruccionUsuario);
        if ($filaUsuario = mysqli_fetch_assoc($resultadoUsuario)) {
            $idUsuarioResuelto = (int)$filaUsuario['id'];
            mysqli_stmt_close($instruccionUsuario);
            $sqlPuntos = "SELECT puntos FROM puntos WHERE user_id = ? LIMIT 1";
            $instruccionPuntos = mysqli_prepare($conexion, $sqlPuntos);
            if ($instruccionPuntos) {
                mysqli_stmt_bind_param($instruccionPuntos, "i", $idUsuarioResuelto);
                mysqli_stmt_execute($instruccionPuntos);
                $resultadoPuntos = mysqli_stmt_get_result($instruccionPuntos);
                $puntos = 0;
                if ($filaPuntos = mysqli_fetch_assoc($resultadoPuntos)) $puntos = (int)$filaPuntos['puntos'];
                mysqli_stmt_close($instruccionPuntos);
                echo json_encode(["ok" => true, "puntos" => $puntos]);
                mysqli_close($conexion);
                exit;
            }
        }
        mysqli_stmt_close($instruccionUsuario);
    }
}

// Por defecto, devolver 0 si no se pudo resolver.
echo json_encode(["ok" => true, "puntos" => 0]);
mysqli_close($conexion);

