{{-- Pantalla de carga con el logo. Sin JavaScript no aparece. $logo, $logoOscuro (panel), $destello --}}
<div id="carga" hidden aria-hidden="true">
  <div class="carga-logo">
    <img src="{{ $logo }}" alt="" @isset($logoOscuro) class="carga-claro" @endisset>
    @isset($logoOscuro)<img src="{{ $logoOscuro }}" alt="" class="carga-oscuro">@endisset
    @if ($destello ?? true)<svg viewBox="20 20 200 200"><path d="M120 20C136 104 136 104 220 120C136 136 136 136 120 220C104 136 104 136 20 120C104 104 104 104 120 20Z"/></svg>@endif
  </div>
</div>
<style>
#carga{position:fixed;inset:0;z-index:9999;display:grid;place-items:center;background:var(--marfil,#F7F3EC);transition:opacity .35s}
#carga[hidden]{display:none}#carga.sale{opacity:0;pointer-events:none}#carga.espera{animation:carga-entra .18s both}#carga.velo{background:color-mix(in srgb,var(--marfil,#F7F3EC) 82%,transparent)}.dark #carga.velo{background:rgba(23,21,18,.82)}#carga.sigue .carga-logo img{animation:none}
.dark #carga{background:#171512}.carga-oscuro,.dark .carga-claro{display:none}.dark .carga-oscuro{display:block}
.carga-logo{position:relative;width:168px}.carga-logo img{width:100%;height:auto;animation:carga-logo .7s cubic-bezier(.3,.7,.2,1) both}.dark .carga-claro,.carga-oscuro{animation:none}
.carga-logo svg{position:absolute;left:14.4%;top:11.1%;width:12%;margin:-6% 0 0 -6%;fill:var(--oro,#B08D57);animation:carga-estrella 1.1s .25s cubic-bezier(.3,.7,.2,1) infinite}
@keyframes carga-logo{from{clip-path:inset(0 100% 0 0);opacity:0}to{clip-path:inset(0);opacity:1}}
@keyframes carga-estrella{0%,100%{transform:none}50%{transform:scale(2) rotate(90deg)}}
@keyframes carga-entra{from{opacity:0}}
@media(prefers-reduced-motion:reduce){#carga *{animation:none}}
</style>
<script>
(() => {
  const c = document.getElementById("carga"), quieto = matchMedia("(prefers-reduced-motion:reduce)").matches;
  let tope, espera, fin;
  const memoria = (clave, valor) => {
    try {
      const antes = sessionStorage.getItem(clave);
      valor ? sessionStorage.setItem(clave, valor) : sessionStorage.removeItem(clave);
      return antes;
    } catch { return "1"; }
  };
  const parar = () => { clearTimeout(tope); clearTimeout(espera); clearTimeout(fin); };
  const limpiar = () => { c.hidden = true; c.className = ""; };
  const ocultar = () => {
    parar();
    if (c.hidden) return;
    c.classList.add("sale");
    fin = setTimeout(limpiar, 350);
  };
  const mostrar = (clase, maximo) => { parar(); c.className = clase; c.hidden = false; tope = setTimeout(ocultar, maximo); };
  const alCargar = (minimo) => Promise.all([
    new Promise((r) => setTimeout(r, minimo)),
    new Promise((r) => addEventListener("DOMContentLoaded", r, { once: true })).then(() => document.fonts?.ready),
  ]).then(() => { if (!c.classList.contains("sale")) ocultar(); });

  /* Al entrar por primera vez se ve completo; si ya venía de la página anterior, sigue y se despide. */
  const nueva = !memoria("iago-carga", "1"), sigue = memoria("iago-sigue") === "1";
  if (nueva && !quieto) { mostrar("", 2000); alCargar(800); }
  else if (sigue && !nueva) { mostrar("sigue", 2000); alCargar(250); }
  addEventListener("pageshow", (e) => { if (e.persisted) { parar(); limpiar(); memoria("iago-sigue"); } });

  /* Al cambiar de página: aparece si la respuesta no es inmediata. */
  document.addEventListener("click", (e) => {
    const a = e.target.closest?.("a[href]");
    if (!a || a.target === "_blank" || a.hasAttribute("download") || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    if (a.origin !== location.origin || (a.hash && a.pathname === location.pathname && a.search === location.search)) return;
    clearTimeout(espera);
    espera = setTimeout(() => {
      document.querySelector("dialog[open]")?.close();
      mostrar("espera", 8000);
      memoria("iago-sigue", "1");
    }, 60);
  });

  /* Al guardar en el panel: velo con el logo mientras responde el servidor. */
  let enviado = 0;
  document.addEventListener("submit", () => { enviado = Date.now(); }, true);
  document.addEventListener("livewire:init", () => Livewire.hook("request", ({ respond, fail }) => {
    if (Date.now() - enviado > 1000) return;
    enviado = 0;
    clearTimeout(espera);
    espera = setTimeout(() => mostrar("espera velo", 15000), 250);
    respond(ocultar);
    fail(ocultar);
  }));
})();
</script>
