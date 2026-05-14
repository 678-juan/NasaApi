/* Registrador: logs en TXT y respuestas en BD */
async function registrarLog(accion, evento_nombre = null) {
  try {
    const user_id = localStorage.getItem('nasa_user_id');
    if (!user_id) return;
    await fetch('php/RegistrarLog.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ user_id: parseInt(user_id), accion, evento_nombre }),
    });
  } catch (err) {
    // no bloquear la experiencia del usuario si el log falla
  }
}

async function registrarRespuesta(respuesta) {
  const user_id = Number(respuesta?.user_id || localStorage.getItem('nasa_user_id') || 0);
  if (!user_id) return false;

  try {
    const resp = await fetch('php/GuardarEvento.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        user_id,
        nombre_evento: respuesta.nombre_evento,
        fecha: respuesta.fecha,
        foto_url: respuesta.foto_url,
        acierto: respuesta.acierto ? 1 : 0,
      }),
    });
    const data = await resp.json();
    return !!data.ok;
  } catch (err) {
    return false;
  }
}

window.registrarLog = registrarLog;
window.registrarRespuesta = registrarRespuesta;
