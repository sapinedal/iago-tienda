{{-- Pantalla de carga con el logo. Sin JavaScript no aparece. $logo, $logoOscuro (panel), $destello, $enlaces (selector de menús) --}}
<div id="carga" hidden aria-hidden="true">
  <div class="carga-logo">
    <img src="{{ $logo }}" alt="" @isset($logoOscuro) class="carga-claro" @endisset>
    @isset($logoOscuro)<img src="{{ $logoOscuro }}" alt="" class="carga-oscuro">@endisset
    @if ($destello ?? true)<svg viewBox="20 20 200 200"><path d="M120 20C136 104 136 104 220 120C136 136 136 136 120 220C104 136 104 136 20 120C104 104 104 104 120 20Z"/></svg>@endif
  </div>
</div>
<style>
#carga{position:fixed;inset:0;z-index:9999;display:grid;place-items:center;background:var(--marfil,#F7F3EC);transition:opacity .35s}
#carga[hidden]{display:none}#carga.sale{opacity:0;pointer-events:none}#carga.espera{animation:carga-entra .25s both}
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
  let tope, espera;
  const ocultar = () => {
    clearTimeout(tope); clearTimeout(espera);
    c.classList.add("sale");
    setTimeout(() => { c.hidden = true; c.classList.remove("sale", "espera"); }, 350);
  };
  const mostrar = (maximo) => { c.hidden = false; tope = setTimeout(ocultar, maximo); };
  /* Una vez por visita: al menos 0,8 s para ver el logo y nunca más de 2 s. */
  let vista = true;
  try { vista = sessionStorage.getItem("iago-carga"); sessionStorage.setItem("iago-carga", "1"); } catch {}
  if (!vista && !quieto) {
    mostrar(2000);
    const minimo = new Promise((r) => setTimeout(r, 800));
    const listo = new Promise((r) => addEventListener("DOMContentLoaded", r, { once: true }));
    Promise.all([minimo, listo.then(() => document.fonts?.ready)]).then(() => { if (!c.classList.contains("sale")) ocultar(); });
  }
  addEventListener("pageshow", (e) => { if (e.persisted) { c.hidden = true; clearTimeout(tope); clearTimeout(espera); } });
  @isset($enlaces)
  /* Al cambiar de módulo solo aparece si la página tarda. */
  document.addEventListener("click", (e) => {
    const a = e.target.closest?.(@js($enlaces));
    if (!a?.href || a.target || e.defaultPrevented || e.button || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    clearTimeout(espera);
    espera = setTimeout(() => { document.querySelector("dialog[open]")?.close(); c.classList.add("espera"); mostrar(8000); }, 400);
  });
  @endisset
})();
</script>
