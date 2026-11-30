// Formulario "Deja una frase en tu universo": validación en el navegador y envío por AJAX a la base de datos.
(() => {
  "use strict";
  const formulario = document.querySelector("#formulario-frase");
  if (!formulario) { return; }
  const sesion = window.ZENIT_SESION || {};
  const tema = { background: "#17172d", color: "#f0edf8", confirmButtonColor: "#a99ae8" };
  const campoNombre = formulario.querySelector("#nombre-propuesta");
  const campoCategoria = formulario.querySelector("#categoria-propuesta");
  const campoFrase = formulario.querySelector("#texto-propuesta");
  const campoAceptacion = formulario.querySelector("#aceptar-local");
  const mensajeFormulario = formulario.querySelector("#mensaje-formulario");
  const botonEnviar = formulario.querySelector('button[type="submit"]');
  const categoriasPermitidas = ["amor", "orgullo", "renacer"];
  // Relaciona el nombre del campo en la API con su caja de error en el formulario.
  const camposApi = {
    autor: [campoNombre, "error-nombre"],
    categoria: [campoCategoria, "error-categoria"],
    texto: [campoFrase, "error-frase"]
  };

  function mostrarError(campo, idMensaje, texto) {
    const mensaje = formulario.querySelector(`#${idMensaje}`);
    mensaje.textContent = texto;
    campo.classList.toggle("is-invalid", Boolean(texto));
    if (texto) {
      campo.setAttribute("aria-invalid", "true");
    } else {
      campo.removeAttribute("aria-invalid");
    }
  }

  function validarCampo(campo) {
    let textoError = "";
    if (campo === campoNombre) {
      const nombre = campoNombre.value.trim();
      if (!campoNombre.validity.valid || nombre.length < 2 || nombre.length > 30) {
        textoError = "Escribe un nombre de al menos 2 caracteres.";
      }
      mostrarError(campoNombre, "error-nombre", textoError);
    } else if (campo === campoCategoria) {
      if (!campoCategoria.validity.valid || !categoriasPermitidas.includes(campoCategoria.value)) {
        textoError = "Elige una de las categorías disponibles.";
      }
      mostrarError(campoCategoria, "error-categoria", textoError);
    } else if (campo === campoFrase) {
      const texto = campoFrase.value.trim();
      if (!campoFrase.validity.valid || texto.length < 10 || texto.length > 240) {
        textoError = "Escribe una frase de entre 10 y 240 caracteres.";
      }
      mostrarError(campoFrase, "error-frase", textoError);
    } else if (campo === campoAceptacion) {
      if (!campoAceptacion.validity.valid || !campoAceptacion.checked) {
        textoError = "Confirma que entiendes que la frase será revisada antes de publicarse.";
      }
      mostrarError(campoAceptacion, "error-aceptar", textoError);
    }
    return textoError === "";
  }

  function validarFormulario() {
    return [campoNombre, campoCategoria, campoFrase, campoAceptacion].map(validarCampo).every(Boolean);
  }

  [campoNombre, campoCategoria, campoFrase, campoAceptacion].forEach((campo) => {
    const evento = campo === campoCategoria || campo === campoAceptacion ? "change" : "input";
    campo.addEventListener(evento, () => {
      validarCampo(campo);
      if (!formulario.querySelector('[aria-invalid="true"]')) {
        mensajeFormulario.textContent = "";
      }
    });
  });

  function limpiarFormulario() {
    formulario.reset();
    formulario.querySelectorAll("[aria-invalid]").forEach((campo) => campo.removeAttribute("aria-invalid"));
    formulario.querySelectorAll(".is-invalid").forEach((campo) => campo.classList.remove("is-invalid"));
    formulario.querySelectorAll(".error").forEach((mensaje) => { mensaje.textContent = ""; });
  }

  formulario.addEventListener("submit", async (evento) => {
    evento.preventDefault();
    mensajeFormulario.textContent = "";
    if (!validarFormulario()) {
      mensajeFormulario.textContent = "Revisa los campos marcados antes de guardar tu frase.";
      const invalido = formulario.querySelector('[aria-invalid="true"]');
      if (invalido) { invalido.focus(); }
      return;
    }
    // Solo los usuarios con sesión pueden proponer frases.
    if (!sesion.logueado) {
      if (window.Swal) {
        const decision = await window.Swal.fire({
          icon: "info", title: "Inicia sesión para continuar", text: "Necesitas una cuenta para enviar tu frase.",
          showCancelButton: true, confirmButtonText: "Ir a iniciar sesión", cancelButtonText: "Ahora no", ...tema
        });
        if (decision.isConfirmed) { window.location.href = "login.php?next=constelacion.php"; }
      } else {
        mensajeFormulario.textContent = "Inicia sesión para enviar tu frase.";
      }
      return;
    }
    const datos = new FormData();
    datos.append("accion", "crear");
    datos.append("csrf", sesion.csrf);
    datos.append("autor", campoNombre.value.trim());
    datos.append("categoria", campoCategoria.value);
    datos.append("texto", campoFrase.value.trim());
    botonEnviar.disabled = true;
    try {
      const respuesta = await fetch("api/frases.php", { method: "POST", body: datos, credentials: "same-origin" });
      const json = await respuesta.json();
      if (!json.ok) {
        if (json.errores) {
          Object.entries(json.errores).forEach(([nombre, texto]) => {
            if (camposApi[nombre]) { mostrarError(camposApi[nombre][0], camposApi[nombre][1], texto); }
          });
        }
        mensajeFormulario.textContent = json.mensaje;
        return;
      }
      limpiarFormulario();
      mensajeFormulario.textContent = json.mensaje;
      if (window.Swal) {
        window.Swal.fire({ icon: "success", title: "Guardada en tu universo", text: json.mensaje, confirmButtonText: "Seguir explorando", ...tema });
      }
    } catch (error) {
      console.error("No se pudo enviar la frase.", error);
      mensajeFormulario.textContent = "No se pudo conectar con el servidor. Inténtalo otra vez.";
    } finally {
      botonEnviar.disabled = false;
    }
  });
})();
