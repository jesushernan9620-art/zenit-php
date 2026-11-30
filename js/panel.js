// Panel de frases: CRUD por AJAX, editor de texto enriquecido (Quill) y subida de imagen/PDF.
(() => {
  "use strict";
  const sesion = window.ZENIT_SESION || {};
  const tema = { background: "#17172d", color: "#f0edf8", confirmButtonColor: "#a99ae8" };
  const form = document.querySelector("#formulario-panel");
  if (!form) { return; }
  const el = (id) => document.querySelector(`#${id}`);
  const campos = { categoria: el("categoria"), tema: el("tema"), texto: el("texto"), autor: el("autor"), archivo: el("archivo") };
  const campoId = el("frase-id");
  const tabla = el("tabla-frases");
  const mensaje = el("mensaje-formulario");
  const botonGuardar = el("boton-guardar");
  const botonCancelar = el("boton-cancelar");
  const bloqueQuitar = el("bloque-quitar");
  const quitar = el("quitar-archivo");
  const nombreActual = el("nombre-archivo-actual");
  const TIPOS = ["image/jpeg", "image/png", "image/webp", "application/pdf"];
  const MAXIMO = 2 * 1024 * 1024;
  let frases = [];
  let esAdmin = false;

  // Editor de texto enriquecido (Quill). Si no carga por falta de internet, el panel sigue funcionando sin él.
  const quill = window.Quill ? new window.Quill("#editor", {
    theme: "snow",
    placeholder: "Escribe aquí una reflexión sobre tu frase…",
    modules: { toolbar: [["bold", "italic", "underline"], ["blockquote", { list: "ordered" }], ["link", "clean"]] }
  }) : null;

  const esc = (texto) => {
    const nodo = document.createElement("span");
    nodo.textContent = texto == null ? "" : String(texto);
    return nodo.innerHTML.replace(/"/g, "&quot;");
  };
  const aviso = (icono, titulo) => Swal.fire({ toast: true, position: "top-end", icon: icono, title: titulo, showConfirmButton: false, timer: 2600, ...tema });
  const obtenerReflexion = () => (quill && quill.getText().trim() !== "" ? quill.root.innerHTML : "");

  function ponerError(id, texto) {
    const nodo = el(`error-${id}`);
    if (nodo) { nodo.textContent = texto; }
    const campo = campos[id];
    if (campo) {
      campo.classList.toggle("is-invalid", Boolean(texto));
      if (texto) { campo.setAttribute("aria-invalid", "true"); } else { campo.removeAttribute("aria-invalid"); }
    }
    return texto === "";
  }

  function validar() {
    const texto = campos.texto.value.trim();
    const autor = campos.autor.value.trim();
    const archivo = campos.archivo.files[0];
    let errorArchivo = "";
    if (archivo && !TIPOS.includes(archivo.type)) { errorArchivo = "Solo se permiten imágenes JPG, PNG, WEBP o PDF."; }
    else if (archivo && archivo.size > MAXIMO) { errorArchivo = "El archivo supera los 2 MB."; }
    const resultados = [
      ponerError("categoria", campos.categoria.value ? "" : "Elige una categoría."),
      ponerError("texto", texto.length >= 10 && texto.length <= 240 ? "" : "Escribe una frase de entre 10 y 240 caracteres."),
      ponerError("autor", autor.length >= 2 && autor.length <= 30 ? "" : "Escribe un nombre de entre 2 y 30 caracteres."),
      ponerError("tema", campos.tema.value.trim().length <= 80 ? "" : "El tema no puede pasar de 80 caracteres."),
      ponerError("archivo", errorArchivo)
    ];
    return resultados.every(Boolean);
  }

  function dibujar() {
    const columnas = esAdmin ? 6 : 5;
    if (frases.length === 0) {
      tabla.innerHTML = `<tr><td colspan="${columnas}" class="vacio">Todavía no hay frases. Crea la primera con el formulario.</td></tr>`;
      return;
    }
    tabla.innerHTML = frases.map((f) => {
      const archivo = f.archivo
        ? `<a class="enlace" href="${esc(f.archivo)}" target="_blank" rel="noopener">${f.archivo_tipo === "pdf" ? "Ver PDF" : "Ver imagen"}</a>`
        : "—";
      const pendiente = f.estado === "pendiente";
      const aprobar = esAdmin && pendiente
        ? `<button type="button" class="btn btn-sm boton-accion" data-op="aprobar" data-id="${f.id}">Aprobar</button> ` : "";
      return `<tr>
        <td class="celda-frase">${esc(f.texto)}<small class="d-block">${esc(f.tema)}${f.reflexion ? " · con reflexión" : ""}</small></td>
        <td>${esc(f.categoria)}</td>
        <td><span class="insignia ${pendiente ? "insignia-pendiente" : "insignia-ok"}">${pendiente ? "En revisión" : "Publicada"}</span></td>
        <td>${archivo}</td>
        ${esAdmin ? `<td>${esc(f.propietario || "Catálogo ZENIT")}</td>` : ""}
        <td class="text-end text-nowrap">${aprobar}<button type="button" class="btn btn-sm boton-accion" data-op="editar" data-id="${f.id}">Editar</button> <button type="button" class="btn btn-sm boton-accion" data-op="eliminar" data-id="${f.id}">Eliminar</button></td>
      </tr>`;
    }).join("");
  }

  async function cargar() {
    try {
      const respuesta = await fetch("api/frases.php?accion=panel", { credentials: "same-origin" });
      const json = await respuesta.json();
      if (!json.ok) { throw new Error(json.mensaje); }
      frases = json.frases;
      esAdmin = json.admin;
      dibujar();
    } catch (error) {
      console.error("No se pudieron cargar las frases.", error);
      tabla.innerHTML = `<tr><td colspan="6" class="vacio">${esc(error.message || "No se pudieron cargar las frases.")}</td></tr>`;
    }
  }

  function reiniciar() {
    form.reset();
    campoId.value = "";
    if (quill) { quill.setContents([]); }
    bloqueQuitar.classList.add("d-none");
    botonCancelar.classList.add("d-none");
    el("etiqueta-modo").textContent = "Crear";
    el("titulo-editor").innerHTML = "Una estrella <em>nueva</em>";
    ["categoria", "texto", "autor", "tema", "archivo", "reflexion"].forEach((id) => ponerError(id, ""));
    mensaje.textContent = "";
  }

  function editar(f) {
    reiniciar();
    campoId.value = f.id;
    campos.categoria.value = f.categoria_id;
    campos.tema.value = f.tema;
    campos.texto.value = f.texto;
    campos.autor.value = f.autor;
    if (quill) { quill.clipboard.dangerouslyPasteHTML(f.reflexion || ""); }
    if (f.archivo) {
      nombreActual.textContent = f.archivo_tipo === "pdf" ? "PDF" : "imagen";
      bloqueQuitar.classList.remove("d-none");
    }
    el("etiqueta-modo").textContent = "Editar";
    el("titulo-editor").innerHTML = "Ajusta <em>tu frase</em>";
    botonCancelar.classList.remove("d-none");
    form.scrollIntoView({ behavior: "smooth", block: "start" });
  }

  async function enviar(datos) {
    const respuesta = await fetch("api/frases.php", { method: "POST", body: datos, credentials: "same-origin" });
    return respuesta.json();
  }

  async function operacion(accion, id) {
    const datos = new FormData();
    datos.append("accion", accion);
    datos.append("id", id);
    datos.append("csrf", sesion.csrf);
    try {
      const json = await enviar(datos);
      if (!json.ok) { Swal.fire({ icon: "error", title: "No se pudo completar", text: json.mensaje, ...tema }); return; }
      aviso("success", json.mensaje);
      if (campoId.value === String(id)) { reiniciar(); }
      await cargar();
    } catch (error) {
      console.error("Error de red.", error);
      Swal.fire({ icon: "error", title: "Sin conexión con el servidor", ...tema });
    }
  }

  tabla.addEventListener("click", async (evento) => {
    const boton = evento.target.closest("[data-op]");
    if (!boton) { return; }
    const id = boton.dataset.id;
    if (boton.dataset.op === "editar") {
      const frase = frases.find((f) => String(f.id) === id);
      if (frase) { editar(frase); }
    } else if (boton.dataset.op === "eliminar") {
      const decision = await Swal.fire({
        icon: "warning", title: "¿Eliminar esta frase?", text: "Esta acción no se puede deshacer.",
        showCancelButton: true, confirmButtonText: "Sí, eliminar", cancelButtonText: "Cancelar", ...tema
      });
      if (decision.isConfirmed) { operacion("eliminar", id); }
    } else if (boton.dataset.op === "aprobar") {
      operacion("aprobar", id);
    }
  });

  botonCancelar.addEventListener("click", reiniciar);
  campos.archivo.addEventListener("change", validar);

  form.addEventListener("submit", async (evento) => {
    evento.preventDefault();
    mensaje.textContent = "";
    if (!validar()) {
      mensaje.textContent = "Revisa los campos marcados antes de guardar.";
      return;
    }
    const editando = campoId.value !== "";
    const datos = new FormData();
    datos.append("accion", editando ? "actualizar" : "crear");
    datos.append("csrf", sesion.csrf);
    if (editando) { datos.append("id", campoId.value); }
    datos.append("categoria_id", campos.categoria.value);
    datos.append("tema", campos.tema.value.trim());
    datos.append("texto", campos.texto.value.trim());
    datos.append("autor", campos.autor.value.trim());
    datos.append("reflexion", obtenerReflexion());
    if (campos.archivo.files[0]) { datos.append("archivo", campos.archivo.files[0]); }
    if (quitar.checked) { datos.append("quitar_archivo", "1"); }
    botonGuardar.disabled = true;
    try {
      const json = await enviar(datos);
      if (!json.ok) {
        if (json.errores) { Object.entries(json.errores).forEach(([id, texto]) => ponerError(id, texto)); }
        Swal.fire({ icon: "error", title: "No se pudo guardar", text: json.mensaje, ...tema });
        return;
      }
      await Swal.fire({ icon: "success", title: "Listo", text: json.mensaje, ...tema });
      reiniciar();
      await cargar();
    } catch (error) {
      console.error("Error de red al guardar.", error);
      Swal.fire({ icon: "error", title: "Sin conexión con el servidor", text: "Inténtalo de nuevo en unos segundos.", ...tema });
    } finally {
      botonGuardar.disabled = false;
    }
  });

  cargar();
})();
