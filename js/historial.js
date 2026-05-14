document.addEventListener('DOMContentLoaded', () => {
  const usuarioGuardado = localStorage.getItem('nasa_username');
  const idUsuario = localStorage.getItem('nasa_user_id');
  const listaHistorial = document.getElementById('lista-historial');

  if (!usuarioGuardado || !idUsuario) {
    listaHistorial.innerHTML = '<div class="empty-state"><p>Por favor, <a href="login.html">inicia sesión</a>.</p></div>';
    return;
  }

  document.getElementById('nombre-usuario').textContent = `Hola, ${usuarioGuardado}`;
  document.getElementById('user-info').textContent = `Usuario: ${usuarioGuardado}`;

  const botonUsuario = document.getElementById('boton-usuario');
  const menuUsuario = document.getElementById('menu-usuario');

  botonUsuario.addEventListener('click', () => {
    menuUsuario.hidden = !menuUsuario.hidden;
    botonUsuario.setAttribute('aria-expanded', String(!menuUsuario.hidden));
  });

  document.addEventListener('click', (event) => {
    if (!event.target.closest('.user-fab')) menuUsuario.hidden = true;
  });

  document.getElementById('boton-cerrar-sesion').addEventListener('click', () => {
    localStorage.removeItem('nasa_username');
    localStorage.removeItem('nasa_user_id');
    window.location.href = 'login.html';
  });

  cargarPuntos(idUsuario);
  cargarIntentos(idUsuario);

  async function cargarPuntos(userId) {
    try {
      const resp = await fetch(`php/ObtenerPuntos.php?user_id=${userId}`);
      const datos = await resp.json();
      if (datos.ok) {
        document.getElementById('user-info').textContent = `Usuario: ${usuarioGuardado} · Puntos: ${datos.puntos ?? 0}`;
      }
    } catch (err) {
      // no bloquear el historial si no se pueden cargar los puntos
    }
  }

  async function cargarIntentos(userId) {
    try {
      const resp = await fetch(`php/ObtenerHistorial.php?user_id=${userId}`);
      const datos = await resp.json();

      if (!datos.ok || !datos.eventos?.length) {
        listaHistorial.innerHTML = '<div class="empty-state"><p>No hay intentos guardados.</p></div>';
        return;
      }

      listaHistorial.innerHTML = '';

      for (const evento of datos.eventos) {
        const card = document.createElement('div');
        card.className = 'evento-card game-log';

        const media = document.createElement('div');
        media.className = 'evento-media';

        const img = document.createElement('img');
        img.className = 'evento-imagen';
        img.alt = evento?.nombre_evento || 'Intento del quiz';
        img.loading = 'lazy';
        img.src = evento?.foto_url || '';

        media.appendChild(img);

        const details = document.createElement('div');
        details.className = 'evento-info';
        details.innerHTML = `
          <p class="evento-nombre">${evento?.nombre_evento || 'Intento del quiz'}</p>
          <p class="evento-fecha">${evento?.acierto ? 'Acertó' : 'Falló'} · ${new Date(evento?.created_at || '').toLocaleString()}</p>
        `;

        card.appendChild(media);
        card.appendChild(details);
        listaHistorial.appendChild(card);
      }
    } catch (err) {
      listaHistorial.innerHTML = '<div class="empty-state"><p>Error al cargar el historial.</p></div>';
    }
  }
});