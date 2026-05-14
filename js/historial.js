// Cargar historial del usuario
document.addEventListener("DOMContentLoaded", () => {
    const botonUsuario = document.getElementById("boton-usuario");
    const menuUsuario = document.getElementById("menu-usuario");
    const nombreUsuario = document.getElementById('nombre-usuario');
    const botonCerrarSesion = document.getElementById('boton-cerrar-sesion');
    const infoUsuario = document.getElementById("user-info");
    const listaHistorial = document.getElementById("lista-historial");
    const botonLimpiar = document.getElementById("limpiar-btn");
    const botonesCoberturaGeo = document.querySelectorAll(".grouping-btn");

    let grupoActual = "total";
    const usuarioGuardado = localStorage.getItem("nasa_username");
    const idUsuario = localStorage.getItem("nasa_user_id");

    // Verificar si el usuario está logueado
    if (!usuarioGuardado || !idUsuario) {
        infoUsuario.textContent = 'Inicia sesión para ver tu historial';
        listaHistorial.innerHTML = '<div class="empty-state"><p>Por favor, <a href="login.html" style="color: var(--accent); text-decoration: underline;">inicia sesión</a> para ver tu historial.</p></div>';
        botonLimpiar.disabled = true;
        return;
    }

    // Mostrar usuario logueado
    infoUsuario.textContent = `Usuario: ${usuarioGuardado}`;
    nombreUsuario.textContent = `Hola, ${usuarioGuardado}`;
    botonLimpiar.disabled = false;

    // Cargar historial inicial
    cargarHistorialAgrupado(idUsuario, grupoActual);

    // Eventos de agrupación
    botonesCoberturaGeo.forEach(btn => {
        btn.addEventListener("click", () => {
            botonesCoberturaGeo.forEach(b => b.classList.remove("active"));
            btn.classList.add("active");
            grupoActual = btn.dataset.group;
            cargarHistorialAgrupado(idUsuario, grupoActual);
        });
    });

    // Menú de usuario
    botonUsuario.addEventListener("click", () => {
        const expandido = botonUsuario.getAttribute("aria-expanded") === "true";
        botonUsuario.setAttribute("aria-expanded", !expandido);
        menuUsuario.hidden = expandido;
    });

    function cerrarDropdown() {
        menuUsuario.hidden = true;
        botonUsuario.setAttribute("aria-expanded", "false");
    }

    function cerrarSesion() {
        localStorage.removeItem('nasa_username');
        localStorage.removeItem('nasa_user_id');
        window.location.href = 'login.html';
    }

    botonLimpiar.addEventListener("click", () => {
        if (usuarioGuardado && idUsuario) {
            limpiarHistorial(usuarioGuardado, parseInt(idUsuario));
        }
    });

    // Cerrar dropdown al hacer click fuera
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.user-fab')) {
            cerrarDropdown();
        }
    });

    botonCerrarSesion.addEventListener("click", cerrarSesion);

    async function cargarHistorialAgrupado(idUsuario, agruparPor) {
        listaHistorial.innerHTML = '<div class="empty-state"><p>Cargando historial...</p></div>';
        try {
            const urlParams = new URLSearchParams();
            urlParams.set("user_id", idUsuario);
            urlParams.set("groupBy", agruparPor);
            const resp = await fetch(`php/ObtenerHistorialAgrupado.php?${urlParams.toString()}`);
            const data = await resp.json();
            const hayEventos = data.ok && Array.isArray(data.data) && data.data.some(grupo => Number(grupo.total) > 0);
            if (hayEventos) {
                listaHistorial.innerHTML = "";
                data.data.forEach(grupo => {
                    if (Number(grupo.total) <= 0) return;
                    const item = document.createElement("div");
                    item.className = "historial-group";
                    const etiqueta = grupo.semana || grupo.mes || "Todos los eventos";
                    const eventosTexto = grupo.eventos || "No has guardado nada";
                    item.innerHTML = `<div class="group-header"><h3>${etiqueta}</h3><p>${grupo.total} evento(s)</p></div><div class="group-content"><p>${eventosTexto}</p></div>`;
                    listaHistorial.appendChild(item);
                });
            } else {
                listaHistorial.innerHTML = '<div class="empty-state"><p>No has guardado nada.</p></div>';
            }
        } catch (err) {
            console.error('Error cargando historial:', err);
            listaHistorial.innerHTML = '<div class="empty-state"><p>Error cargando historial: ' + err.message + '</p></div>';
        }
    }

    // Limpiar historial
    async function limpiarHistorial(usuario, idUsuario) {
        const body = { usuario };
        if (idUsuario) body.user_id = idUsuario;
        const resp = await fetch('php/LimpiarHistorial.php', { 
            method: 'POST', 
            headers: { 'Content-Type': 'application/json' }, 
            body: JSON.stringify(body) 
        });
        const data = await resp.json();
        if (data.ok) cargarHistorialAgrupado(idUsuario, grupoActual);
    }
});
