@use('Filament\Support\Icons\Heroicon')
@if (filament()->auth()->check())
@php
    $botones = [
        ['Inicio', '/admin', Heroicon::OutlinedHome, request()->is('admin')],
        ['Pedidos', '/admin/pedidos', Heroicon::OutlinedShoppingBag, request()->is('admin/pedidos*') && ! request()->is('admin/pedidos/crear')],
        ['Vender', '/admin/pedidos/crear', Heroicon::Plus, request()->is('admin/pedidos/crear')],
        ['Pagos', '/admin/pagos', Heroicon::OutlinedBanknotes, request()->is('admin/pagos')],
    ];
    $enBarra = collect($botones)->contains(fn ($b) => $b[3]);
@endphp
<nav class="app-barra" aria-label="Menú principal">
  @foreach ($botones as [$texto, $url, $icono, $activo])
    <a href="{{ url($url) }}" @class(['app-vender' => $texto === 'Vender']) @if ($activo) aria-current="page" @endif>
      <span><x-filament::icon :icon="$icono" /></span>{{ $texto }}
    </a>
  @endforeach
  <button type="button" onclick="document.getElementById('app-mas').showModal()" aria-haspopup="dialog" @if (! $enBarra) aria-current="true" @endif>
    <span><x-filament::icon :icon="Heroicon::OutlinedSquares2x2" /></span>Más
  </button>
</nav>
<dialog id="app-mas" class="app-mas" aria-label="Todos los módulos" onclick="if (event.target === this) this.close()">
  <div>
    @foreach (filament()->getNavigation() as $grupo)
      @if ($grupo->getLabel())<h2>{{ $grupo->getLabel() }}</h2>@endif
      <div class="app-modulos">
        @foreach ($grupo->getItems() as $item)
          <a href="{{ $item->getUrl() }}" @if ($item->shouldOpenUrlInNewTab()) target="_blank" @endif @if ($item->isActive()) aria-current="page" @endif>
            <span><x-filament::icon :icon="$item->getIcon()" /></span>{{ $item->getLabel() }}
          </a>
        @endforeach
      </div>
    @endforeach
    <button type="button" class="app-cerrar" onclick="document.getElementById('app-mas').close()">Cerrar</button>
  </div>
</dialog>
@endif
