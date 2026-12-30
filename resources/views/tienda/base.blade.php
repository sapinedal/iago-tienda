@php
    $archivo = fn (string $a) => asset('tienda/'.$a).'?v='.filemtime(public_path('tienda/'.$a));
    $subida = fn (?string $ruta, string $propia) => $ruta ? Storage::disk(config('filesystems.medios'))->url($ruta) : asset('tienda/img/'.$propia);
    $wa = fn (string $texto) => App\Services\MensajeWhatsApp::url(ajuste('whatsapp'), $texto);
    $titulo ??= ajuste('seo_titulo');
    $descripcion ??= ajuste('seo_descripcion');
    $imagen ??= ajuste('seo_imagen') ? url(Storage::disk(config('filesystems.medios'))->url(ajuste('seo_imagen'))) : null;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $titulo }}</title>
<meta name="description" content="{{ $descripcion }}">
<link rel="canonical" href="{{ url()->current() }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="iago">
<meta property="og:title" content="{{ $titulo }}">
<meta property="og:description" content="{{ $descripcion }}">
<meta property="og:url" content="{{ url()->current() }}">
@if ($imagen)<meta property="og:image" content="{{ $imagen }}">@endif

<meta name="theme-color" content="{{ ajuste('color_tinta') }}">
<link rel="icon" href="{{ asset('tienda/img/icono.svg') }}?v=2" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:opsz,wght@6..96,400&family=Cormorant+Garamond:ital,wght@1,400&family=Frank+Ruhl+Libre:wght@400&family=Jost:wght@300;400;500&display=swap">
<link rel="stylesheet" href="{{ $archivo('estilos.css') }}">
<style>:root{--tinta:{{ ajuste('color_tinta') }};--oro:{{ ajuste('color_oro') }};--oro-claro:{{ ajuste('color_oro_claro') }};--marfil:{{ ajuste('color_marfil') }};--arena:{{ ajuste('color_arena') }}}</style>
<script>document.documentElement.classList.add('js')</script>
</head>
<body @isset($producto) data-producto="{{ $producto->id }}" @endisset>
@include('carga', ['logo' => $subida(ajuste('logo'), 'logo.svg'), 'destello' => ! ajuste('logo')])
<a class="saltar" href="#contenido">Ir al contenido</a>
@if (ajuste('aviso'))<p class="aviso">{{ ajuste('aviso') }}</p>@endif

<header class="cabecera">
  <nav aria-label="Principal">
    <a href="/#piezas">Piezas</a>
    @if (ajuste('medida_visible'))<a href="/#medida">A tu medida</a>@endif
    @if (ajuste('historia_visible'))<a href="/#historia">Historia</a>@endif
  </nav>
  <a class="marca" href="/"><img src="{{ $subida(ajuste('logo'), 'logo.svg') }}" alt="iago, inicio"></a>
  <button class="abrir-pedido" type="button" data-abrir-pedido>Tu pedido <span id="contador">0</span></button>
</header>

<main id="contenido">@yield('contenido')</main>

<footer class="pie">
  <img src="{{ $subida(ajuste('logo_claro'), 'logo-claro.svg') }}" alt="iago" loading="lazy">
  <p>
    <a href="{{ $wa('Hola, iago. Tengo una pregunta.') }}" target="_blank" rel="noopener">WhatsApp</a>
    @foreach (['instagram' => 'Instagram', 'facebook' => 'Facebook', 'tiktok' => 'TikTok'] as $red => $nombre)
      @if (ajuste($red))<a href="{{ ajuste($red) }}" target="_blank" rel="noopener">{{ $nombre }}</a>@endif
    @endforeach
    @if (ajuste('correo'))<a href="mailto:{{ ajuste('correo') }}">{{ ajuste('correo') }}</a>@endif
    <a href="{{ route('privacidad') }}">Privacidad</a>
  </p>
</footer>

<dialog class="pedido" id="pedido" aria-labelledby="t-pedido">
  <button class="cerrar" type="button" data-cerrar aria-label="Cerrar">×</button>
  <h2 id="t-pedido">Tu pedido</h2>
  <p id="pedido-error" class="error" role="alert" hidden></p>
  <div id="pedido-vacio" hidden><p>Todavía no has elegido ninguna pieza.</p><a class="boton" href="/#piezas" data-cerrar>Ver las piezas</a></div>
  <div id="pedido-listo" role="status" hidden>
    <p>Guardamos tu pedido <strong id="listo-numero"></strong>. Falta un paso: pulsa enviar en WhatsApp para que nos llegue.</p>
    <a class="boton" id="listo-wa" target="_blank" rel="noopener">Abrir WhatsApp</a>
  </div>
  <div id="pedido-lleno" hidden>
    <ul id="lineas"></ul>
    <dl class="cuentas" id="cuentas"></dl>
    <details class="mas" id="cupon-caja"><summary>¿Tienes un cupón?</summary>
      <form id="cupon-form" class="cupon">
        <label for="cupon">Código</label>
        <div><input id="cupon" name="cupon" maxlength="40" autocomplete="off" autocapitalize="characters" spellcheck="false"><button class="boton linea-boton">Aplicar</button></div>
        <p id="cupon-ok" role="status" hidden><span></span> <button type="button" id="cupon-quitar">Quitar</button></p>
        <p id="cupon-error" class="error" role="alert" hidden></p>
      </form>
    </details>
    <form id="pedido-form">
      <label>Tu nombre<input name="nombre" autocomplete="name" autocapitalize="words" enterkeyhint="next" required maxlength="80"></label>
      <label>Tu WhatsApp<input name="telefono" type="tel" autocomplete="tel" inputmode="tel" enterkeyhint="send" placeholder="300 123 4567" required maxlength="25"></label>
      @if (ajuste('medios_pago'))
      <fieldset class="pagar"><legend>¿Cómo quieres pagar?</legend><div class="valores">
        @foreach (ajuste('medios_pago') as $m)<label><input type="radio" name="medio_pago" value="{{ $m['nombre'] }}" required><span>@include('tienda._marca_pago', ['nombre' => $m['nombre']]){{ $m['nombre'] }}</span></label>@endforeach
      </div></fieldset>
      @endif
      <details class="mas" id="extras"><summary>Agregar ciudad o una nota</summary>
        <label>Ciudad<input name="ciudad" autocomplete="address-level2" maxlength="80"></label>
        <label>Nota<textarea name="nota" rows="2" maxlength="400" placeholder="Grabado, fecha, si es un regalo…"></textarea></label>
      </details>
      <input type="hidden" name="acepta" value="1">
      <div class="enviar"><button class="boton" id="enviar">Pedir por WhatsApp</button>
      <p>Al pulsar el botón aceptas el <a href="{{ route('privacidad') }}" target="_blank">tratamiento de tus datos</a> para gestionar este pedido. No pagas nada en esta página.</p></div>
    </form>
  </div>
</dialog>
@if (ajuste('whatsapp'))
<a class="flotante" href="{{ $wa($mensajeWa ?? 'Hola, iago. Quiero información sobre sus joyas.') }}" target="_blank" rel="noopener" aria-label="Escribirnos por WhatsApp">
  <svg viewBox="0 0 32 32" aria-hidden="true"><path fill="currentColor" d="M16 3A13 13 0 0 0 4.7 22.4L3 29l6.8-1.8A13 13 0 1 0 16 3Zm0 23.7c-2 0-3.9-.6-5.5-1.5l-.4-.2-4 1 1-3.9-.2-.4A10.7 10.7 0 1 1 16 26.7Zm5.9-8c-.3-.2-1.9-1-2.2-1-.3-.2-.5-.2-.7.1l-1 1.200c-.2.2-.4.3-.7.1a8.800 8.800 0 0 1-4.400-3.800c-.300-.600.300-.500.900-1.700.1-.2 0-.4 0-.6l-1-2.400c-.3-.600-.500-.5-.700-.5h-.600c-.2 0-.6 0-.9.400-.3.300-1.100 1.100-1.100 2.700s1.200 3.100 1.300 3.400c.200.200 2.300 3.500 5.600 4.900 2 .900 2.800.900 3.900.800.600-.1 1.900-.800 2.200-1.600.300-.700.300-1.400.200-1.500-.1-.2-.3-.3-.800-.500Z"/></svg>
</a>
@endif
<noscript><p class="aviso">Activa JavaScript para armar tu pedido.</p></noscript>
<script src="{{ $archivo('tienda.js') }}" defer></script>
</body>
</html>
