// Inicio de sesión y registro: validación en el navegador + envío por AJAX a api/auth.php.
(() => {
  "use strict";
  const sesion = window.ZENIT_SESION || {};
  const tema = { background: "#17172d", color: "#f0edf8", confirmButtonColor: "#a99ae8" };
  const login = document.querySelector("#formulario-login");
  const registro = document.querySelector("#formulario-registro");
  const formulario = login || registro;
  if (!formulario) { return; }
  const mensaje = formulario.querySelector("#mensaje-formulario");
  const boton = formulario.querySelector('button[type="submit"]');
  const campos = Array.from(formulario.querySelectorAll("input.campo"));

  function ponerError(campo, texto) {
    const aviso = formulario.querySelector(`#error-${campo.id}`);
    if (aviso) { aviso.textContent = texto; }
    campo.classList.toggle("is-invalid", Boolean(texto));
    if (texto) { campo.setAttribute("aria-invalid", "true"); } else { campo.removeAttribute("aria-invalid"); }
  }

  function validar(campo) {
    const valor = campo.value.trim();
    let error = "";
    if (campo.id === "correo" && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(valor)) {
      error = "Escribe un correo válido.";
    } else if (campo.id === "nombre" && (valor.length < 2 || valor.length > 60)) {
      error = "Escribe un nombre de entre 2 y 60 caracteres.";
    } else if (campo.id === "clave") {
      if (registro && (campo.value.length < 8 || !/[A-Za-z]/.test(campo.value) || !/\d/.test(campo.value))) {
        error = "Usa al menos 8 caracteres, con letras y números.";
      } else if (!registro && campo.value === "") {
        error = "Escribe tu contraseña.";
      }
    } else if (campo.id === "confirmar" && campo.value !== formulario.querySelector("#clave").value) {
      error = "Las contraseñas no coinciden.";
    }
    ponerError(campo, error);
    return error === "";
  }

  campos.forEach((campo) => campo.addEventListener("input", () => validar(campo)));

  formulario.addEventListener("submit", async (evento) => {
    evento.preventDefault();
    mensaje.textContent = "";
    const validos = campos.map(validar);
    if (!validos.every(Boolean)) {
      mensaje.textContent = "Revisa los campos marcados antes de continuar.";
      const primero = formulario.querySelector('[aria-invalid="true"]');
      if (primero) { primero.focus(); }
      return;
    }
    const datos = new FormData();
    datos.append("accion", login ? "login" : "registro");
    datos.append("csrf", sesion.csrf);
    campos.forEach((campo) => datos.append(campo.name, campo.value));
    const siguiente = formulario.querySelector('input[name="next"]');
    if (siguiente) { datos.append("next", siguiente.value); }
    boton.disabled = true;
    try {
      const respuesta = await fetch("api/auth.php", { method: "POST", body: datos, credentials: "same-origin" });
      const json = await respuesta.json();
      if (!json.ok) {
        if (json.errores) {
          Object.entries(json.errores).forEach(([nombre, texto]) => {
            const campo = formulario.querySelector(`#${nombre}`);
            if (campo) { ponerError(campo, texto); }
          });
        }
        Swal.fire({ icon: "error", title: login ? "No pudimos iniciar sesión" : "No pudimos crear tu cuenta", text: json.mensaje, ...tema });
        return;
      }
      await Swal.fire({ icon: "success", title: login ? "Bienvenido de vuelta" : "Cuenta creada", timer: 1200, showConfirmButton: false, ...tema });
      window.location.href = json.destino;
    } catch (error) {
      console.error("Error de red en la autenticación.", error);
      Swal.fire({ icon: "error", title: "Sin conexión con el servidor", text: "Revisa que Apache y MySQL estén encendidos e inténtalo de nuevo.", ...tema });
    } finally {
      boton.disabled = false;
    }
  });
})();
