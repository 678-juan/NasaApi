/* Lógica del juego separada del menú de usuario y del registro (registrador) */
(function () {
  const claveApi = 'b91D0ZK6U8KZronDvDxDmSgXOvVRPkslzM1HH3LB';
  const RONDAS_TOTALES = 8;

  const gameStartBtn = document.getElementById('game-start');
  const gameTituloEl = document.getElementById('game-titulo');
  const gameChoicesEl = document.getElementById('game-choices');
  const gameFeedback = document.getElementById('game-feedback');

  let session = null;

  async function obtenerImagenesApod(cantidad = 8) {
    const url = new URL('https://api.nasa.gov/planetary/apod');
    url.searchParams.set('api_key', claveApi);
    url.searchParams.set('count', cantidad);

    try {
      const resp = await fetch(url.toString());
      if (!resp.ok) {
        console.error('APOD API responded with', resp.status);
        return [];
      }
      const data = await resp.json();
      const imgs = Array.isArray(data) ? data : [data];
      return imgs.filter((item) => item.media_type === 'image' && item.url).slice(0, cantidad);
    } catch (err) {
      console.error('Error obteniendo APOD:', err);
      return [];
    }
  }

  function mezclar(lista) {
    return [...lista].sort(() => Math.random() - 0.5);
  }

  function renderizarRonda(target, choices) {
    if (!gameTituloEl || !gameChoicesEl || !gameFeedback) return;
    gameTituloEl.textContent = target.title;
    gameChoicesEl.innerHTML = '';
    gameFeedback.textContent = `Ronda ${session.round}/${session.totalRounds} · Aciertos: ${session.score}`;

    const shuffled = mezclar(choices);
    for (const choice of shuffled) {
      const button = document.createElement('button');
      button.className = 'game-choice';
      button.innerHTML = `<img src="${choice.url}" alt="Imagen del quiz" loading="lazy" />`;
      button.addEventListener('click', () => manejarEleccion(choice, target));
      gameChoicesEl.appendChild(button);
    }
  }

  async function iniciarJuego() {
    session = { round: 0, totalRounds: RONDAS_TOTALES, score: 0, active: true, pool: [], targets: [] };
    if (gameStartBtn) {
      gameStartBtn.hidden = true;
      gameStartBtn.disabled = true;
      gameStartBtn.textContent = 'Iniciar juego';
    }
    if (gameFeedback) gameFeedback.textContent = 'Cargando preguntas...';

    const imagenes = await obtenerImagenesApod(RONDAS_TOTALES);
    if (!imagenes || imagenes.length < RONDAS_TOTALES) {
      if (gameFeedback) gameFeedback.textContent = 'No se pudieron cargar las 8 preguntas. Revisa la consola para detalles.';
      finalizarSesion();
      return;
    }

    session.pool = mezclar(imagenes);
    session.targets = [...session.pool];

    await siguienteRonda();
  }

  async function siguienteRonda() {
    if (!session || !session.active) return;
    session.round += 1;
    if (session.round > session.totalRounds) return terminarPartida();

    const target = session.targets[session.round - 1];
    if (!target) {
      if (gameFeedback) gameFeedback.textContent = 'No se pudieron preparar las preguntas.';
      finalizarSesion();
      return;
    }

    const distractores = session.pool.filter((item) => item.url !== target.url);
    const choices = mezclar([
      target,
      ...mezclar(distractores).slice(0, 3),
    ]).map((item) => ({ title: item.title, url: item.url, date: item.date }));

    renderizarRonda(target, choices);
  }

  async function manejarEleccion(choice, target) {
    if (!session || !session.active) return;
    const correcto = choice.url === target.url;
    if (correcto) session.score += 1;

    if (window.registrarRespuesta) {
      try {
        await registrarRespuesta({
          user_id: Number(localStorage.getItem('nasa_user_id') || 0),
          nombre_evento: target.title,
          fecha: choice.date,
          foto_url: choice.url,
          acierto: correcto ? 1 : 0,
        });
      } catch (e) {
        console.error('Error guardando respuesta:', e);
      }
    }

    if (gameChoicesEl) gameChoicesEl.innerHTML = '';
    if (gameTituloEl) gameTituloEl.textContent = '—';
    if (gameFeedback) gameFeedback.textContent = correcto ? 'Correcto.' : 'Incorrecto.';

    setTimeout(async () => {
      if (!session || !session.active) return;
      if (session.round >= session.totalRounds) return terminarPartida();
      await siguienteRonda();
    }, 900);
  }

  function terminarPartida() {
    if (gameFeedback) gameFeedback.textContent = `Partida finalizada · Puntuación: ${session.score}/${session.totalRounds}`;
    finalizarSesion();
  }

  function finalizarSesion() {
    if (!session) return;
    session.active = false;
    if (gameStartBtn) {
      gameStartBtn.hidden = false;
      gameStartBtn.disabled = false;
      gameStartBtn.textContent = 'Volver a intentar';
    }
    if (gameTituloEl) gameTituloEl.textContent = '—';
  }

  gameStartBtn?.addEventListener('click', iniciarJuego);

  window.iniciarJuego = iniciarJuego;
})();
