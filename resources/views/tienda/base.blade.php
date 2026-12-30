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
<link rel="icon" href="{{ asset('tienda/img/icono.svg') }}" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bodoni+Moda:opsz,wght@6..96,400&family=Cormorant+Garamond:ital,wght@1,400&family=Frank+Ruhl+Libre:wght@400&family=Jost:wght@300;400;500&display=swap">
<link rel="stylesheet" href="{{ $archivo('estilos.css') }}">
<style>:root{--tinta:{{ ajuste('color_tinta') }};--oro:{{ ajuste('color_oro') }};--oro-claro:{{ ajuste('color_oro_claro') }};--marfil:{{ ajuste('color_marfil') }};--arena:{{ ajuste('color_arena') }}}</style>
</head>
<body @isset($producto) data-producto="{{ $producto->id }}" @endisset>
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
    <form id="cupon-form" class="cupon">
      <label for="cupon">Cupón</label>
      <div><input id="cupon" name="cupon" maxlength="40" autocomplete="off" autocapitalize="characters" spellcheck="false"><button class="boton linea-boton">Aplicar</button></div>
      <p id="cupon-ok" role="status" hidden><span></span> <button type="button" id="cupon-quitar">Quitar</button></p>
      <p id="cupon-error" class="error" role="alert" hidden></p>
    </form>
    <dl class="cuentas" id="cuentas"></dl>
    <form id="pedido-form">
      <label>Nombre<input name="nombre" autocomplete="name" required maxlength="80"></label>
      <label>Tu WhatsApp<input name="telefono" type="tel" autocomplete="tel" inputmode="tel" required maxlength="25"></label>
      <label>Ciudad<input name="ciudad" autocomplete="address-level2" required maxlength="80"></label>
      <label>Nota <small>(opcional)</small><textarea name="nota" rows="2" maxlength="400" placeholder="Grabado, fecha, si es un regalo…"></textarea></label>
      <label class="acepta"><input type="checkbox" name="acepta" value="1" required><span>Acepto el <a href="{{ route('privacidad') }}" target="_blank">tratamiento de mis datos</a> para gestionar este pedido.</span></label>
      <button class="boton" id="enviar">Enviar pedido por WhatsApp</button>
    </form>
  </div>
</dialog>
<noscript><p class="aviso">Activa JavaScript para armar tu pedido.</p></noscript>
<script src="{{ $archivo('tienda.js') }}" defer></script>
</body>
</html>
