const formulario = document.getElementById("apod-form");
const campoFecha = document.getElementById("apod-date");
const botonHoy = document.getElementById("today-btn");
const estado = document.getElementById("status");
const contenedorMedia = document.getElementById("media-frame");
const tipoMedio = document.getElementById("media-type");
const etiquetaFecha = document.getElementById("apod-date-label");
const titulo = document.getElementById("title");
const explicacion = document.getElementById("explanation");
const enlaceFuente = document.getElementById("source-link");
const claveApi = "b91D0ZK6U8KZronDvDxDmSgXOvVRPkslzM1HH3LB";

const today = new Date();
const todayIso = today.toISOString().slice(0, 10);
campoFecha.max = todayIso;
campoFecha.value = todayIso;

function cambiarEstado(mensaje) {
  estado.textContent = mensaje;
}

function mostrarMarcador(mensaje) {
  contenedorMedia.innerHTML = `
    <div class="placeholder">
      <div class="placeholder-icon">✦</div>
      <p>${mensaje}</p>
    </div>
  `;
}

function formatearFecha(valor) {
  if (!valor) {
    return "Sin fecha";
  }

  return new Intl.DateTimeFormat("es-ES", {
    dateStyle: "long",
  }).format(new Date(`${valor}T00:00:00`));
}

function mostrarMedia(datos) {
  if (datos.media_type === "video") {
    contenedorMedia.innerHTML = `
      <iframe
        src="${datos.url}"
        title="${datos.title}"
        allowfullscreen
        loading="lazy"
      ></iframe>
    `;
    return;
  }

  contenedorMedia.innerHTML = `
    <img src="${datos.url}" alt="${datos.title}" />
  `;
}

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

    titulo.textContent = data.title;
    explicacion.textContent = data.explanation;
    etiquetaFecha.textContent = formatearFecha(data.date);
    tipoMedio.textContent = data.media_type === "video" ? "Video" : "Imagen";
    cambiarEstado("Contenido cargado correctamente.");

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
  }
}

formulario.addEventListener("submit", (event) => {
  event.preventDefault();
  cargarApod();
});

botonHoy.addEventListener("click", () => {
  campoFecha.value = todayIso;
  cargarApod();
});

mostrarMarcador("Selecciona una fecha y pulsa “Cargar contenido”.");
cargarApod();