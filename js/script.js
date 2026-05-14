// Referencias a elementos del DOM que se actualizan con los datos del APOD.
const formulario = document.getElementById("formulario-apod");
const campoFecha = document.getElementById("fecha-apod");
const botonHoy = document.getElementById("boton-hoy");
const estado = document.getElementById("estado");
const contenedorMedia = document.getElementById("marco-media");
const tipoMedio = document.getElementById("tipo-media");
const etiquetaFecha = document.getElementById("etiqueta-fecha-apod");
const titulo = document.getElementById("titulo-evento");
const explicacion = document.getElementById("explicacion-evento");
const enlaceFuente = document.getElementById("enlace-fuente");
const botonMeGusta = document.getElementById("boton-me-gusta");
const estadoMeGusta = document.getElementById("estado-me-gusta");
const botonUsuario = document.getElementById("boton-usuario");
const menuUsuario = document.getElementById("menu-usuario");
const contadorPuntos = document.getElementById("contador-puntos");

// Clave de acceso para consultar la API de NASA.
const claveApi = "b91D0ZK6U8KZronDvDxDmSgXOvVRPkslzM1HH3LB";
let ultimoApod = null;

// Función para registrar logs
async function registrarLog(accion, evento_nombre = null) {
  const user_id = localStorage.getItem("nasa_user_id");
  if (!user_id) return;
  
  try {
    await fetch("php/RegistrarLog.php", {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify({ user_id: parseInt(user_id), accion, evento_nombre }),
    });
  } catch (err) {
    console.error("Error registrando log:", err);
  }
}

// Se define la fecha de hoy para limitar y precargar el selector de fecha.
const today = new Date();
const todayIso = today.toISOString().slice(0, 10);
campoFecha.max = todayIso;
campoFecha.value = todayIso;

// Actualiza el texto de estado visible para el usuario.
function cambiarEstado(mensaje) {
  estado.textContent = mensaje;
}

// Muestra un marcador temporal mientras carga contenido o en caso de error.
function mostrarMarcador(mensaje) {
  contenedorMedia.innerHTML = `
    <div class="placeholder">
      <div class="placeholder-icon">APOD</div>
      <p>${mensaje}</p>
    </div>
  `;
}

// Convierte una fecha YYYY-MM-DD a formato largo en español.
function formatearFecha(valor) {
  if (!valor) {
    return "Sin fecha";
  }

  return new Intl.DateTimeFormat("es-ES", {
    dateStyle: "long",
  }).format(new Date(`${valor}T00:00:00`));
}

// Renderiza el contenido según el tipo devuelto por la API (video o imagen).
function mostrarMedia(datos) {
  if (datos.media_type === "video") {
    contenedorMedia.innerHTML = `
      <div style="display: grid; place-items: center; min-height: 460px; text-align: center; padding: 20px; gap: 16px;">
        <p>Video no disponible para mostrar aquí</p>
        <a href="${datos.url}" target="_blank" rel="noopener noreferrer" style="color: #7dd3fc; text-decoration: underline; cursor: pointer;">
          Ver video en NASA
        </a>
      </div>
    `;
    return;
  }

  contenedorMedia.innerHTML = `
    <img src="${datos.url}" alt="${datos.title}" />
  `;
}


// SECCION: GUARDAR LIKE EN BD
// Guarda nombre_evento (titulo APOD) y fecha en la tabla eventos.

async function guardarLike() {
  if (!ultimoApod?.title || !ultimoApod?.date) {
    estadoMeGusta.textContent = "Primero carga un evento válido para guardarlo.";
    return;
  }

  const usuario = localStorage.getItem("nasa_username") || "";
    const idUsuario = localStorage.getItem("nasa_user_id");

  botonMeGusta.disabled = true;
  estadoMeGusta.textContent = "Guardando fecha en la base de datos...";

  try {
    const response = await fetch("php/GuardarEvento.php", {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify({
        nombre_evento: ultimoApod.title,
        fecha: ultimoApod.date,
        usuario: usuario,
          user_id: idUsuario ? parseInt(idUsuario) : null,
      }),
    });

    const data = await response.json();

    if (!response.ok || !data.ok) {
      throw new Error(data.message || "No se pudo guardar el like.");
    }

    estadoMeGusta.textContent = "";
    botonMeGusta.classList.add("liked");
    if (data.duplicate) {
      botonMeGusta.textContent = "Ya guardado";
    } else {
      botonMeGusta.textContent = "Guardado";
      registrarLog("like", ultimoApod.title);
      // Actualiza puntos en la interfaz si el servidor devolvió la información.
      if (typeof data.awarded === 'number' && typeof data.new_total === 'number') {
        contadorPuntos.textContent = data.new_total;
        estadoMeGusta.textContent = `Guardado (+${data.awarded} pts)`;
      }
    }
    botonMeGusta.disabled = true;
    return;
  } catch (error) {
    console.error(error);
    estadoMeGusta.textContent = error.message || "Error al guardar el like.";
    botonMeGusta.disabled = false;
  }
}

  // Obtiene los puntos del usuario actual y actualiza la UI
  async function obtenerPuntos() {
    const usuario = localStorage.getItem("nasa_username") || "";
    if (!contadorPuntos) return;
    if (!usuario) {
      contadorPuntos.textContent = '0';
      return;
    }

    try {
      const url = new URL('php/ObtenerPuntos.php', window.location.origin);
      url.searchParams.set('usuario', usuario);
      const resp = await fetch(url.toString());
      const data = await resp.json();
      if (resp.ok && data.ok) {
        contadorPuntos.textContent = data.puntos ?? 0;
      }
    } catch (err) {
      console.error('Error al obtener puntos', err);
    }
  }

// Orquesta la consulta del APOD y actualiza toda la interfaz con la respuesta.
async function cargarApod() {
  const fecha = campoFecha.value;
  const url = new URL("https://api.nasa.gov/planetary/apod");

  url.searchParams.set("api_key", claveApi);
  if (fecha) {
    url.searchParams.set("date", fecha);
  }

  cambiarEstado("Cargando contenido...");
  mostrarMarcador("Buscando la imagen en la NASA API...");
  titulo.textContent = "Cargando...";
  explicacion.textContent = "Estamos consultando los datos más recientes.";
  etiquetaFecha.textContent = fecha ? formatearFecha(fecha) : "Sin fecha";
  tipoMedio.textContent = "Tipo de medio";
  enlaceFuente.hidden = true;

  try {
    const response = await fetch(url);

    if (!response.ok) {
      const errorData = await response.json().catch(() => null);
      throw new Error(errorData?.msg || `Error HTTP ${response.status}`);
    }

    const data = await response.json();
    mostrarMedia(data);
    ultimoApod = {
      title: data.title,
      date: data.date,
    };

    titulo.textContent = data.title;
    explicacion.textContent = data.explanation;
    etiquetaFecha.textContent = formatearFecha(data.date);
    tipoMedio.textContent = data.media_type === "video" ? "Video" : "Imagen";
    cambiarEstado("");
    botonMeGusta.disabled = false;
    estadoMeGusta.textContent = "Puedes guardar esta fecha con el botón de Me gusta.";

    if (data.hdurl || data.url) {
      enlaceFuente.href = data.hdurl || data.url;
      enlaceFuente.hidden = false;
    }
  } catch (error) {
    console.error(error);
    cambiarEstado("No se pudo cargar la información.");
    mostrarMarcador("No fue posible obtener los datos de la NASA API.");
    titulo.textContent = "Hubo un problema";
    explicacion.textContent = error.message || "Intenta otra fecha o revisa tu clave API.";
    etiquetaFecha.textContent = fecha ? formatearFecha(fecha) : "Sin fecha";
    tipoMedio.textContent = "Error";
    enlaceFuente.hidden = true;
    ultimoApod = null;
    botonMeGusta.disabled = true;
    estadoMeGusta.textContent = "No hay evento cargado para guardar.";
  }
}

// Al enviar el formulario, evita recargar la pagina y consulta APOD para la fecha elegida.
formulario.addEventListener("submit", (event) => {
  event.preventDefault();
  cargarApod();
});

// Boton rapido para volver a hoy y cargar el contenido actual.
botonHoy.addEventListener("click", () => {
  campoFecha.value = todayIso;
  cargarApod();
});

// Boton para guardar en BD la fecha y el nombre del evento mostrado.
botonMeGusta.addEventListener("click", guardarLike);

// Estado inicial de la vista y primera carga automatica.
mostrarMarcador('Selecciona una fecha y pulsa "Cargar contenido".');
cargarApod();

// --- Gestión de usuario y menú ---
const usuarioNoLogueado = document.getElementById('usuario-no-logueado');
const usuarioLogueado = document.getElementById('usuario-logueado');
const nombreUsuario = document.getElementById('nombre-usuario');
const botonCerrarSesion = document.getElementById('boton-cerrar-sesion');

function actualizarMenuUsuario() {
  const username = localStorage.getItem('nasa_username');
  
  if (username) {
    // Usuario logueado
    usuarioNoLogueado.hidden = true;
    usuarioLogueado.hidden = false;
    nombreUsuario.textContent = `Hola, ${username}`;
    obtenerPuntos();
  } else {
    // Usuario no logueado
    usuarioNoLogueado.hidden = false;
    usuarioLogueado.hidden = true;
    contadorPuntos.textContent = '0';
  }
}

function cerrarDropdown() {
  menuUsuario.hidden = true;
  botonUsuario.setAttribute('aria-expanded', 'false');
}

function cerrarSesion() {
  localStorage.removeItem('nasa_username');
  localStorage.removeItem('nasa_user_id');
  actualizarMenuUsuario();
  cerrarDropdown();
  contadorPuntos.textContent = '0';
}

// Eventos del menú
botonUsuario.addEventListener('click', () => {
  if (menuUsuario.hidden) {
    menuUsuario.hidden = false;
    botonUsuario.setAttribute('aria-expanded', 'true');
  } else {
    cerrarDropdown();
  }
});

botonCerrarSesion.addEventListener('click', cerrarSesion);

// Cerrar dropdown al hacer click fuera
document.addEventListener('click', (e) => {
  if (!e.target.closest('.user-fab')) {
    cerrarDropdown();
  }
});

// Inicializar
actualizarMenuUsuario();
