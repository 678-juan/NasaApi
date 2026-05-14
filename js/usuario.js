/* Menú de usuario y helpers de sesión */
(function () {
  const botonUsuario = document.getElementById('boton-usuario');
  const menuUsuario = document.getElementById('menu-usuario');
  const usuarioNoLogueado = document.getElementById('usuario-no-logueado');
  const usuarioLogueado = document.getElementById('usuario-logueado');
  const nombreUsuario = document.getElementById('nombre-usuario');
  const botonCerrarSesion = document.getElementById('boton-cerrar-sesion');

  function actualizarMenuUsuario() {
    const username = localStorage.getItem('nasa_username');
    if (usuarioNoLogueado) usuarioNoLogueado.hidden = !!username;
    if (usuarioLogueado) usuarioLogueado.hidden = !username;
    if (nombreUsuario && username) nombreUsuario.textContent = `Hola, ${username}`;
  }

  if (botonUsuario) {
    botonUsuario.addEventListener('click', () => {
      if (!menuUsuario) return;
      menuUsuario.hidden = !menuUsuario.hidden;
      botonUsuario.setAttribute('aria-expanded', String(!menuUsuario.hidden));
    });
  }

  if (botonCerrarSesion) {
    botonCerrarSesion.addEventListener('click', () => {
      localStorage.removeItem('nasa_username');
      localStorage.removeItem('nasa_user_id');
      actualizarMenuUsuario();
      if (menuUsuario) menuUsuario.hidden = true;
      if (window.location.pathname.endsWith('historial.html')) window.location.href = 'login.html';
    });
  }

  document.addEventListener('click', (e) => {
    if (!e.target.closest || !botonUsuario) return;
    if (!e.target.closest('.user-fab') && menuUsuario) menuUsuario.hidden = true;
  });

  window.actualizarMenuUsuario = actualizarMenuUsuario;
  actualizarMenuUsuario();
})();
