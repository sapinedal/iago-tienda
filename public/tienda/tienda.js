const $ = (s) => document.querySelector(s);
const el = (tag, props = {}, ...hijos) => {
  const n = Object.assign(document.createElement(tag), props);
  n.append(...hijos);
  return n;
};
const guardar = (k, v) => { try { localStorage.setItem(k, JSON.stringify(v)); } catch {} };
const leer = (k, si) => { try { return JSON.parse(localStorage.getItem(k)) ?? si; } catch { return si; } };
const enviar = (url, datos, extra = {}) => fetch(url, {
  method: "POST", headers: { "Content-Type": "application/json", Accept: "application/json" }, body: JSON.stringify(datos), ...extra,
});

/* Repite una animación de CSS aunque ya se haya usado. */
const animar = (n, clase) => {
  n.classList.remove(clase);
  void n.offsetWidth;
  n.classList.add(clase);
};

/* ---------- Estadísticas ---------- */
/* El origen se decide en la primera página de la visita y se conserva hasta el pedido. */
const origen = (() => {
  try {
    const previo = sessionStorage.getItem("iago-origen");
    if (previo) return previo;
  } catch {}
  let o = new URLSearchParams(location.search).get("utm_source");
  if (!o && document.referrer) {
    const host = new URL(document.referrer).hostname.replace(/^(www|l|lm|m)\./, "");
    if (host !== location.hostname) o = ["instagram", "facebook", "whatsapp", "google", "tiktok", "bing"].find((r) => host.includes(r)) || host;
  }
  o = (o || "directo").slice(0, 60);
  try { sessionStorage.setItem("iago-origen", o); } catch {}
  return o;
})();
const evento = (tipo, producto_id) => enviar("/eventos", { tipo, producto_id, origen }, { keepalive: true }).catch(() => {});
const productoId = Number(document.body.dataset.producto) || null;
evento(productoId ? "clic" : "visita", productoId);

/* ---------- Pedido ---------- */
let carrito = leer("iago-carrito", []);
let cupon = leer("iago-cupon", null);
let cotizacion = null;
let turno = 0;

const mostrar = (id) => ["pedido-vacio", "pedido-lleno", "pedido-listo"].forEach((x) => ($("#" + x).hidden = x !== id));
const contar = () => {
  const antes = Number($("#contador").textContent), n = carrito.reduce((t, l) => t + l.cantidad, 0);
  $("#contador").textContent = n;
  if (n > antes) animar($("#contador"), "salta");
};
const aviso = (texto) => {
  $("#pedido-error").textContent = texto || "";
  $("#pedido-error").hidden = !texto;
  if (texto) $("#pedido").scrollTop = 0;
};

function guardarCarrito() {
  guardar("iago-carrito", carrito);
  guardar("iago-cupon", cupon);
  contar();
}

async function cotizar() {
  if (!carrito.length) return mostrar("pedido-vacio");
  const mio = ++turno;
  $("#lineas").classList.add("ocupado");
  try {
    const r = await enviar("/carrito", { items: carrito, cupon });
    if (!r.ok) throw r;
    const c = await r.json();
    if (mio === turno) pintar(c);
  } catch (e) {
    if (mio === turno) aviso(e.status === 429 ? "Hiciste muchos cambios seguidos. Espera un minuto y vuelve a intentar." : "No pudimos cargar tu pedido. Revisa tu conexión y vuelve a abrirlo.");
  } finally {
    if (mio === turno) $("#lineas").classList.remove("ocupado");
  }
}

function cambiar(id, cantidad) {
  carrito = carrito.map((l) => (l.variante_id === id ? { ...l, cantidad } : l)).filter((l) => l.cantidad > 0);
  aviso();
  guardarCarrito();
  cotizar();
}

function pintar(c) {
  cotizacion = c;
  /* El servidor manda: si quitó o ajustó algo, el carrito queda igual que su respuesta. */
  carrito = c.lineas.map(({ variante_id, cantidad }) => ({ variante_id, cantidad }));
  if (c.cupon_error) cupon = null;
  guardarCarrito();
  if (c.avisos.length) aviso(c.avisos.join(" "));
  if (!carrito.length) return mostrar("pedido-vacio");
  mostrar("pedido-lleno");

  const foco = document.activeElement?.dataset?.foco;
  $("#lineas").replaceChildren(...c.lineas.map((l) => {
    const boton = (texto, accion, nombre, cantidad, clase = "") => {
      const b = el("button", { type: "button", textContent: texto, className: clase, onclick: () => cambiar(l.variante_id, cantidad) });
      b.setAttribute("aria-label", `${nombre} ${l.nombre}`);
      b.dataset.foco = accion + l.variante_id;
      return b;
    };
    const mas = boton("+", "mas", "Agregar una unidad de", l.cantidad + 1);
    mas.disabled = l.cantidad >= l.maximo;
    return el("li", { className: "linea" },
      el("div", { className: "foto" }, ...(l.foto ? [el("img", { src: l.foto, alt: "" })] : [])),
      el("h3", {}, el("a", { href: l.url, textContent: l.nombre }), el("small", { textContent: l.detalle })),
      el("span", { className: "valor", textContent: l.valor }),
      el("div", { className: "cantidad" },
        boton("−", "menos", "Quitar una unidad de", l.cantidad - 1), el("output", { textContent: l.cantidad }), mas,
        boton("Quitar", "quitar", "Eliminar", 0, "quitar")));
  }));
  if (foco) (document.querySelector(`[data-foco="${foco}"]`) || $("#pedido .cerrar")).focus();

  $("#cupon-ok").hidden = !c.cupon;
  $("#cupon-form div").hidden = !!c.cupon;
  $("#cupon-form label").hidden = !!c.cupon;
  if (c.cupon || c.cupon_error) $("#cupon-caja").open = true;
  $("#cupon-ok span").textContent = c.cupon ? `${c.cupon.codigo}: ${c.cupon.resumen}` : "";
  $("#cupon-error").hidden = !c.cupon_error;
  $("#cupon-error").textContent = c.cupon_error || "";

  const fila = (t, v, clase = "") => el("div", { className: clase }, el("dt", { textContent: t }), el("dd", { textContent: v }));
  $("#cuentas").replaceChildren(
    fila("Subtotal", c.subtotal), ...(c.descuento ? [fila("Descuento", c.descuento)] : []), fila("Envío", c.envio), fila("Total", c.total, "total"));
}

function abrirPedido() {
  aviso();
  if (!carrito.length) mostrar("pedido-vacio");
  else if (!cotizacion) mostrar("pedido-lleno");
  const cliente = leer("iago-cliente", {});
  for (const campo of ["nombre", "telefono", "ciudad"]) {
    const entrada = $("#pedido-form").elements[campo];
    if (!entrada.value && cliente[campo]) entrada.value = cliente[campo];
  }
  const pagos = [...document.querySelectorAll("[name=medio_pago]")];
  if (!pagos.some((p) => p.checked)) pagos.filter((p) => p.value === cliente.medio_pago).forEach((p) => (p.checked = true));
  if (!$("#pedido").open) $("#pedido").showModal();
  cotizar();
}

$("[data-abrir-pedido]").onclick = abrirPedido;
$("#cupon-form").onsubmit = (e) => {
  e.preventDefault();
  cupon = $("#cupon").value.trim() || null;
  if (cupon) cotizar();
};
$("#cupon-quitar").onclick = () => {
  cupon = null;
  $("#cupon").value = "";
  guardarCarrito();
  cotizar();
};

/* La misma clave acompaña los reintentos del mismo pedido, para no crearlo dos veces. */
let intento = { firma: "", clave: "" };
function uuid() {
  const b = crypto.getRandomValues(new Uint8Array(16));
  b[6] = (b[6] & 15) | 64;
  b[8] = (b[8] & 63) | 128;
  return [...b].map((x, i) => ([4, 6, 8, 10].includes(i) ? "-" : "") + x.toString(16).padStart(2, "0")).join("");
}

$("#pedido-form").onsubmit = async (e) => {
  e.preventDefault();
  if (!cotizacion) return;
  const datos = { ...Object.fromEntries(new FormData(e.target)), items: carrito, cupon, total_visto: cotizacion.total_numero, origen };
  const firma = JSON.stringify(datos);
  if (intento.firma !== firma) intento = { firma, clave: uuid() };
  const boton = $("#enviar");
  boton.disabled = true;
  boton.textContent = "Guardando tu pedido…";
  aviso();
  try {
    const r = await enviar("/pedidos", { ...datos, clave: intento.clave });
    const c = await r.json().catch(() => ({}));
    if (r.ok) {
      guardar("iago-cliente", { nombre: datos.nombre, telefono: datos.telefono, ciudad: datos.ciudad, medio_pago: datos.medio_pago });
      $("#listo-numero").textContent = c.numero;
      $("#listo-wa").href = c.whatsapp;
      mostrar("pedido-listo");
      carrito = [];
      cupon = null;
      cotizacion = null;
      guardarCarrito();
      e.target.reset();
      $("#listo-wa").focus();
      /* Si el navegador bloquea la pestaña nueva, WhatsApp se abre en esta. */
      if (!window.open(c.whatsapp, "_blank")) location.href = c.whatsapp;
    } else if (r.status === 409) {
      pintar(c.carrito);
      aviso(c.mensaje);
    } else if (r.status === 422) aviso(Object.values(c.errors || {}).flat()[0] || "Revisa los datos del pedido.");
    else aviso(r.status === 429 ? "Enviaste varios pedidos seguidos. Espera un minuto y vuelve a intentar." : "No pudimos guardar tu pedido. Vuelve a intentarlo.");
  } catch {
    aviso("No hay conexión. Tu pedido sigue aquí: vuelve a intentarlo.");
  } finally {
    boton.disabled = false;
    boton.textContent = "Pedir por WhatsApp";
  }
};

$("#pedido").addEventListener("click", (e) => {
  const d = e.currentTarget, r = d.getBoundingClientRect();
  const fuera = e.target === d && (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom);
  if (fuera || e.target.closest("[data-cerrar]")) d.close();
});
/* Otra pestaña cambió el pedido, o se volvió con el botón Atrás. */
const releer = () => {
  carrito = leer("iago-carrito", []);
  cupon = leer("iago-cupon", null);
  contar();
};
addEventListener("storage", releer);
addEventListener("pageshow", (e) => e.persisted && releer());
contar();

/* ---------- Página de la joya ---------- */
if ($("#joya-form")) {
  const form = $("#joya-form");
  const { variantes, fotos, videos } = JSON.parse($("#datos-joya").textContent);
  const valor = (n) => new FormData(form).get(n);
  const elegida = () => variantes.find((v) => v.material === valor("material") && (!form.elements.opcion || v.opcion === valor("opcion")));

  const verFoto = (f) => {
    const video = $("#video");
    video.pause();
    video.hidden = !f.video;
    $("#foto").hidden = !!f.video;
    if (f.video) {
      if (video.getAttribute("src") !== f.url) video.src = f.url;
    } else if ($("#foto").getAttribute("src") !== f.url) {
      $("#foto").src = f.url;
      animar($("#foto"), "entra");
    }
    document.querySelectorAll("#miniaturas button").forEach((b) => b.setAttribute("aria-pressed", b.dataset.url === f.url));
  };
  const cambiarMaterial = () => {
    const m = valor("material");
    const propias = fotos.filter((f) => f.material === m);
    const visibles = [...propias, ...fotos.filter((f) => !f.material)];
    const lista = [...(visibles.length ? visibles : fotos), ...videos];
    $("#miniaturas").replaceChildren(...(lista.length > 1 ? lista.map((f, i) => {
      const b = el("button", { type: "button", onclick: () => verFoto(f) }, el("div", { className: f.video ? "foto es-video" : "foto" }, ...(f.video ? (lista[0].video ? [] : [el("img", { src: lista[0].url, alt: "" })]) : [el("img", { src: f.url, alt: "" })])));
      b.dataset.url = f.url;
      b.setAttribute("aria-label", f.video ? "Ver video" : `Foto ${i + 1}`);
      return b;
    }) : []));
    if (lista[0]) verFoto(lista[0]);
    $("#foto").alt = `${form.dataset.nombre} en ${m}`;
    form.querySelectorAll('[name="opcion"]').forEach((r) => {
      r.disabled = !variantes.some((v) => v.material === m && v.opcion === r.value && v.disponible);
      if (r.disabled) r.checked = false;
    });
  };
  const actualizar = () => {
    const v = elegida();
    /* Sin talla elegida se muestra el precio si es igual para todas. */
    const delMaterial = variantes.filter((x) => x.material === valor("material") && x.disponible);
    const ref = v || (new Set(delMaterial.map((x) => x.precio)).size === 1 ? delMaterial[0] : null);
    if (ref) $("#precio").textContent = ref.precio;
    $("#barra-precio").textContent = $("#precio").textContent;
    $("#antes").hidden = !ref?.antes;
    $("#antes").textContent = ref?.antes || "";
    $("#quedan").textContent = v?.quedan ? (v.quedan === 1 ? "Queda una." : `Quedan ${v.quedan}.`) : "";
    const agotado = !delMaterial.length || (v && !v.disponible);
    $("#agregar").disabled = !!agotado;
    $("#agregar").textContent = agotado ? "Agotada" : "Agregar al pedido";
    $("#barra-compra button").disabled = !!agotado;
  };
  form.onchange = (e) => {
    if (e.target.name === "material") cambiarMaterial();
    actualizar();
  };
  form.onsubmit = (e) => {
    e.preventDefault();
    const v = elegida();
    if (!v?.disponible) return;
    releer();
    const ya = carrito.find((l) => l.variante_id === v.id);
    if (ya) ya.cantidad++;
    else carrito.push({ variante_id: v.id, cantidad: 1 });
    guardarCarrito();
    evento("agregado", productoId);
    abrirPedido();
  };
  cambiarMaterial();
  actualizar();

  /* En el celular, el botón de compra sigue a mano cuando el principal sale de la pantalla. */
  new IntersectionObserver(([e]) => {
    $("#barra-compra").hidden = e.isIntersecting || e.boundingClientRect.top > 0;
    document.body.classList.toggle("con-barra", !$("#barra-compra").hidden);
  }).observe($("#agregar"));
  $("#barra-compra button").onclick = () => {
    if (form.checkValidity()) form.requestSubmit();
    else {
      form.scrollIntoView();
      form.reportValidity();
    }
  };

  /* Ampliar: solo si la foto tiene más detalle del que ya se ve. */
  const foto = $("#foto"), visor = $("#visor");
  const ampliable = () => foto.naturalWidth > foto.clientWidth * 1.3;
  const revisar = () => foto.classList.toggle("ampliable", ampliable());
  foto.addEventListener("load", revisar);
  if (foto.complete) revisar();
  foto.onpointermove = (e) => {
    if (e.pointerType !== "mouse" || !ampliable()) return;
    const r = $("#marco").getBoundingClientRect();
    foto.style.transformOrigin = `${((e.clientX - r.left) / r.width) * 100}% ${((e.clientY - r.top) / r.height) * 100}%`;
  };
  foto.onclick = () => {
    if (!ampliable()) return;
    visor.querySelector("img").src = foto.src;
    visor.querySelector("img").alt = foto.alt;
    visor.showModal();
  };
  visor.onclick = () => visor.close();
}

/* ---------- Filtrar piezas sin recargar ---------- */
/* Los enlaces siguen funcionando solos; aquí solo se cambia la sección #piezas. */
const piezas = $("#piezas");
if (piezas) {
  const listas = new Map();
  const pedirPiezas = (url) => {
    const clave = new URL(url, location.href).search;
    if (!listas.has(clave)) {
      const p = fetch("/" + clave).then((r) => (r.ok ? r.text() : Promise.reject(r))).then((t) => {
        const nueva = new DOMParser().parseFromString(t, "text/html").querySelector("#piezas");
        return nueva ? nueva.innerHTML : Promise.reject();
      });
      p.catch(() => listas.delete(clave));
      listas.set(clave, p);
    }
    return listas.get(clave);
  };
  let turno = 0, actual = location.search;
  const mostrarPiezas = async (url, enlace) => {
    const mio = ++turno;
    piezas.setAttribute("aria-busy", "true");
    if (enlace?.closest(".filtros")) {
      piezas.querySelectorAll(".filtros a").forEach((a) => a.toggleAttribute("aria-current", a === enlace));
    }
    try {
      const html = await pedirPiezas(url);
      if (mio !== turno) return;
      piezas.innerHTML = html;
      piezas.classList.add("cambio");
      piezas.querySelectorAll(".pieza").forEach((n, i) => { n.style.animationDelay = `${Math.min(i, 7) * 45}ms`; });
      actual = new URL(url, location.href).search;
      if (enlace?.closest(".filtros") || !enlace) {
        if (enlace) [...piezas.querySelectorAll(".filtros a")].find((n) => n.href === enlace.href)?.focus({ preventScroll: true });
      } else piezas.scrollIntoView();
      return true;
    } catch {
      if (mio === turno) location.href = url;
    } finally {
      if (mio === turno) piezas.removeAttribute("aria-busy");
    }
  };
  const enlaceDe = (e) => e.target.closest?.(".filtros a, .paginas a");
  piezas.addEventListener("click", async (e) => {
    const a = enlaceDe(e);
    if (!a || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    e.preventDefault();
    const url = a.href;
    if (await mostrarPiezas(url, a)) history.pushState(null, "", url);
  });
  /* Se adelanta la consulta al acercar el cursor, para que el cambio sea inmediato. */
  piezas.addEventListener("pointerover", (e) => {
    const a = e.pointerType === "mouse" && enlaceDe(e);
    if (a) pedirPiezas(a.href).catch(() => {});
  });
  addEventListener("popstate", () => { if (location.search !== actual) mostrarPiezas(location.href); });
}

/* ---------- Animaciones al bajar ---------- */
if (matchMedia("(prefers-reduced-motion:no-preference)").matches && "IntersectionObserver" in window) {
  const alVer = new IntersectionObserver((vistas) => {
    vistas.filter((v) => v.isIntersecting).forEach((v, i) => {
      v.target.style.transitionDelay = v.target.style.animationDelay = `${Math.min(i, 5) * 70}ms`;
      v.target.classList.add("visto");
      alVer.unobserve(v.target);
    });
  }, { rootMargin: "0px 0px -8% 0px" });
  document.querySelectorAll(".pieza,.comprar li,.confianza>*,.medida>*,.historia>*").forEach((n) => {
    /* Lo que ya está en pantalla no se esconde: evita un parpadeo al cargar. */
    if (n.getBoundingClientRect().top > innerHeight) n.classList.add("aparece");
    alVer.observe(n);
  });
}
