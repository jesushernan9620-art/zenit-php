// Gestión de usuarios (solo admin): lista, cambio de rol y eliminación por AJAX.
(() => {
  "use strict";
  const sesion = window.ZENIT_SESION || {};
  const tema = { background: "#17172d", color: "#f0edf8", confirmButtonColor: "#a99ae8" };
  const tabla = document.querySelector("#tabla-usuarios");
  if (!tabla) { return; }
  let usuarios = [];
  let yo = 0;

  const esc = (texto) => {
    const nodo = document.createElement("span");
    nodo.textContent = texto == null ? "" : String(texto);
    return nodo.innerHTML.replace(/"/g, "&quot;");
  };
  const aviso = (icono, titulo) => Swal.fire({ toast: true, position: "top-end", icon: icono, title: titulo, showConfirmButton: false, timer: 2600, ...tema });

  function dibujar() {
    tabla.innerHTML = usuarios.map((u) => {
      const propio = Number(u.id) === yo;
      return `<tr>
        <td>${esc(u.nombre)}${propio ? ' <span class="insignia insignia-ok">Tú</span>' : ""}</td>
        <td>${esc(u.correo)}</td>
        <td><select class="form-select form-select-sm campo select-rol" data-id="${u.id}" aria-label="Rol de ${esc(u.nombre)}" ${propio ? "disabled" : ""}>
          <option value="usuario" ${u.rol === "usuario" ? "selected" : ""}>Usuario</option>
          <option value="admin" ${u.rol === "admin" ? "selected" : ""}>Administrador</option>
        </select></td>
        <td>${u.total_frases}</td>
        <td class="text-end">${propio ? "—" : `<button type="button" class="btn btn-sm boton-accion" data-op="eliminar" data-id="${u.id}">Eliminar</button>`}</td>
      </tr>`;
    }).join("");
  }

  async function cargar() {
    try {
      const respuesta = await fetch("api/usuarios.php", { credentials: "same-origin" });
      const json = await respuesta.json();
      if (!json.ok) { throw new Error(json.mensaje); }
      usuarios = json.usuarios;
      yo = json.yo;
      dibujar();
    } catch (error) {
      console.error("No se pudieron cargar los usuarios.", error);
      tabla.innerHTML = `<tr><td colspan="5" class="vacio">${esc(error.message || "No se pudieron cargar los usuarios.")}</td></tr>`;
    }
  }

  async function enviar(datos) {
    datos.append("csrf", sesion.csrf);
    const respuesta = await fetch("api/usuarios.php", { method: "POST", body: datos, credentials: "same-origin" });
    return respuesta.json();
  }

  tabla.addEventListener("change", async (evento) => {
    const select = evento.target.closest(".select-rol");
    if (!select) { return; }
    const datos = new FormData();
    datos.append("accion", "cambiar_rol");
    datos.append("id", select.dataset.id);
    datos.append("rol", select.value);
    try {
      const json = await enviar(datos);
      if (json.ok) { aviso("success", json.mensaje); } else { Swal.fire({ icon: "error", title: "No se pudo cambiar el rol", text: json.mensaje, ...tema }); }
    } catch (error) {
      console.error("Error de red.", error);
    }
    await cargar();
  });

  tabla.addEventListener("click", async (evento) => {
    const boton = evento.target.closest('[data-op="eliminar"]');
    if (!boton) { return; }
    const decision = await Swal.fire({
      icon: "warning", title: "¿Eliminar este usuario?", text: "También se borrarán las frases y archivos que subió.",
      showCancelButton: true, confirmButtonText: "Sí, eliminar", cancelButtonText: "Cancelar", ...tema
    });
    if (!decision.isConfirmed) { return; }
    const datos = new FormData();
    datos.append("accion", "eliminar");
    datos.append("id", boton.dataset.id);
    try {
      const json = await enviar(datos);
      if (json.ok) { aviso("success", json.mensaje); } else { Swal.fire({ icon: "error", title: "No se pudo eliminar", text: json.mensaje, ...tema }); }
    } catch (error) {
      console.error("Error de red.", error);
    }
    await cargar();
  });

  cargar();
})();
