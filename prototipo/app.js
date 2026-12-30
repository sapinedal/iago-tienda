const $ = (s) => document.querySelector(s);
const CLAVE = "iago-pedido";
const pesos = new Intl.NumberFormat("es-CO", { maximumFractionDigits: 0 });
const precio = (n) => (n == null ? "Precio a consultar" : "$" + pesos.format(n));
const buscar = (id) => PRODUCTOS.find((p) => p.id === id);

/* Crea un elemento; el texto nunca se interpreta como HTML. */
function el(etiqueta, props = {}, ...hijos) {
  const n = Object.assign(document.createElement(etiqueta), props);
  n.append(...hijos);
  return n;
}

function enlaceWhatsApp(texto) {
  return "https://wa.me/" + TIENDA.whatsapp.replace(/\D/g, "") + "?text=" + encodeURIComponent(texto);
}

/* ---------- Catálogo ---------- */
function desde(p) {
  const con = p.materiales.map((m) => m.precio).filter((n) => n != null);
  if (p.agotada) return "Agotada";
  if (!con.length) return precio(null);
  return (p.materiales.length > 1 ? "Desde " : "") + precio(Math.min(...con));
}

function pintarCatalogo(categoria = "Todas") {
  $("#filtros").replaceChildren(
    ...["Todas", ...new Set(PRODUCTOS.map((p) => p.categoria))].map((c) => {
      const b = el("button", { type: "button", textContent: c });
      b.setAttribute("aria-pressed", c === categoria);
      b.onclick = () => {
        pintarCatalogo(c);
        $('#filtros [aria-pressed="true"]').focus();
      };
      return b;
    })
  );
  $("#rejilla").replaceChildren(
    ...PRODUCTOS.filter((p) => categoria === "Todas" || p.categoria === categoria).map((p) =>
      el("a", { className: "pieza", href: "#pieza/" + p.id },
        el("div", { className: "foto" }, el("img", { src: p.materiales[0].foto, alt: "", loading: "lazy" })),
        el("h3", { textContent: p.nombre }),
        el("p", { textContent: desde(p) }))
    )
  );
}

/* ---------- Ficha de la pieza (cada una tiene su enlace: #pieza/...) ---------- */
let actual = null;

function grupo(titulo, nombre, valores, marcado) {
  return el("fieldset", {}, el("legend", { textContent: titulo }),
    el("div", { className: "valores" }, ...valores.map((v) =>
      el("label", {}, el("input", { type: "radio", name: nombre, value: v, required: true, checked: v === marcado }), el("span", { textContent: v })))));
}

function materialElegido() {
  const v = new FormData($("#ficha-form")).get("material");
  return actual.materiales.find((m) => m.nombre === v);
}

function actualizarFicha() {
  const m = materialElegido();
  $("#ficha-foto").src = m.foto;
  $("#ficha-foto").alt = `${actual.nombre} en ${m.nombre}`;
  $("#ficha-precio").textContent = precio(m.precio);
}

function abrirSegunEnlace() {
  const id = location.hash.startsWith("#pieza/") && location.hash.slice(7);
  const p = id && buscar(id);
  if (!p) return $("#ficha").close();
  actual = p;
  $("#ficha-nombre").textContent = p.nombre;
  $("#ficha-desc").textContent = p.descripcion;
  $("#ficha-opciones").replaceChildren(
    grupo("Material", "material", p.materiales.map((m) => m.nombre), p.materiales[0].nombre),
    ...(p.opcion ? [grupo(p.opcion.nombre, "opcion", p.opcion.valores)] : [])
  );
  $("#ficha-agregar").disabled = !!p.agotada;
  $("#ficha-agregar").textContent = p.agotada ? "Agotada" : "Agregar al pedido";
  actualizarFicha();
  if ($("#pedido").open) $("#pedido").close();
  if (!$("#ficha").open) $("#ficha").showModal();
  $("#ficha").scrollTop = 0;
}

$("#ficha-opciones").addEventListener("change", actualizarFicha);
$("#ficha").addEventListener("close", () => {
  if (location.hash.startsWith("#pieza/")) history.replaceState(null, "", location.pathname + location.search);
});
$("#ficha-form").addEventListener("submit", (e) => {
  e.preventDefault();
  const material = materialElegido().nombre;
  const opcion = new FormData(e.target).get("opcion") || "";
  const igual = pedido.find((l) => l.id === actual.id && l.material === material && l.opcion === opcion);
  if (igual) igual.cantidad++;
  else pedido.push({ id: actual.id, material, opcion, cantidad: 1 });
  $("#ficha").close();
  cambioPedido();
  $("#pedido").showModal();
});

/* ---------- Pedido ---------- */
function leerPedido() {
  try {
    /* Se descartan piezas u opciones que ya no estén en productos.js */
    return JSON.parse(localStorage.getItem(CLAVE) || "[]").filter((l) => {
      const p = buscar(l.id);
      return p && !p.agotada && l.cantidad > 0 && p.materiales.some((m) => m.nombre === l.material) &&
        (p.opcion ? p.opcion.valores.includes(l.opcion) : !l.opcion);
    });
  } catch { return []; }
}
let pedido = leerPedido();

/* El precio siempre sale de productos.js, nunca de lo guardado. */
const detalle = (l) => {
  const p = buscar(l.id);
  return { p, m: p.materiales.find((m) => m.nombre === l.material) };
};

function textoTotal() {
  let suma = 0, porCotizar = false;
  for (const l of pedido) {
    const { m } = detalle(l);
    if (m.precio == null) porCotizar = true;
    else suma += m.precio * l.cantidad;
  }
  if (!porCotizar) return precio(suma);
  return suma ? precio(suma) + " + piezas a consultar" : "A consultar";
}

function cambioPedido() {
  try { localStorage.setItem(CLAVE, JSON.stringify(pedido)); } catch {}
  $("#enviado").hidden = true;
  pintarPedido();
}

function pintarPedido() {
  $("#contador").textContent = pedido.reduce((n, l) => n + l.cantidad, 0);
  $("#pedido-vacio").hidden = pedido.length > 0;
  $("#pedido-form").hidden = !pedido.length;
  $("#total").textContent = textoTotal();
  $("#lineas").replaceChildren(...pedido.map((l, i) => {
    const { p, m } = detalle(l);
    const boton = (texto, nombre, accion, clase = "") => {
      const b = el("button", { type: "button", textContent: texto, className: clase });
      b.setAttribute("aria-label", `${nombre} ${p.nombre}`);
      b.onclick = () => {
        accion();
        cambioPedido();
        ($("#lineas").children[i]?.querySelector(`[aria-label="${nombre} ${p.nombre}"]`) || $("#pedido .cerrar")).focus();
      };
      return b;
    };
    const quitar = () => pedido.splice(i, 1);
    return el("li", { className: "linea" },
      el("div", { className: "foto" }, el("img", { src: m.foto, alt: "" })),
      el("h3", { textContent: p.nombre }, el("small", { textContent: [l.material, p.opcion && `${p.opcion.nombre}: ${l.opcion}`].filter(Boolean).join(" · ") })),
      el("span", { className: "valor", textContent: m.precio == null ? "A consultar" : precio(m.precio * l.cantidad) }),
      el("div", { className: "cantidad" },
        boton("−", "Quitar una unidad de", () => (l.cantidad > 1 ? l.cantidad-- : quitar())),
        el("output", { textContent: l.cantidad }),
        boton("+", "Agregar una unidad de", () => l.cantidad++),
        boton("Quitar", "Eliminar", quitar, "quitar")));
  }));
}

function mensajePedido({ nombre, ciudad, nota }) {
  const lineas = pedido.map((l) => {
    const { p, m } = detalle(l);
    const partes = [p.nombre, l.material, p.opcion && `${p.opcion.nombre.toLowerCase()}: ${l.opcion}`].filter(Boolean).join(", ");
    return `${l.cantidad} × ${partes} — ${m.precio == null ? "precio a consultar" : precio(m.precio * l.cantidad)}`;
  });
  return ["Hola, iago. Quiero hacer este pedido:", "", ...lineas, "", `Total: ${textoTotal()} (sin envío)`, "",
    `Nombre: ${nombre.trim()}`, `Ciudad: ${ciudad.trim()}`, ...(nota.trim() ? [`Nota: ${nota.trim()}`] : [])].join("\n");
}

$("#pedido-form").addEventListener("submit", (e) => {
  e.preventDefault();
  const url = enlaceWhatsApp(mensajePedido(Object.fromEntries(new FormData(e.target))));
  $("#reabrir").href = url;
  $("#enviado").hidden = false;
  $("#enviado").scrollIntoView({ block: "nearest" });
  window.open(url, "_blank", "noopener");
});
$("#vaciar").onclick = () => { pedido = []; cambioPedido(); };

/* ---------- Ventanas y arranque ---------- */
$("[data-abrir-pedido]").onclick = () => $("#pedido").showModal();
document.querySelectorAll("dialog").forEach((d) =>
  d.addEventListener("click", (e) => {
    const r = d.getBoundingClientRect();
    const fuera = e.target === d && (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom);
    if (fuera || e.target.closest("[data-cerrar]")) d.close();
  }));
addEventListener("hashchange", abrirSegunEnlace);

$("#cta-medida").href = enlaceWhatsApp("Hola, iago. Quiero una pieza a medida. Mi idea es: ");
$("#pie-wa").href = enlaceWhatsApp("Hola, iago. Tengo una pregunta.");
$("#pie-ig").href = TIENDA.instagram;
const avisos = [
  TIENDA.avisoEjemplo && "Piezas, imágenes y precios de ejemplo.",
  !TIENDA.whatsapp && "Falta el número de WhatsApp de la tienda.",
].filter(Boolean);
$("#aviso").textContent = avisos.join(" ");
$("#aviso").hidden = !avisos.length;

pintarCatalogo();
pintarPedido();
abrirSegunEnlace();
