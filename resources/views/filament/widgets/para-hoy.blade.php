@use('Filament\Support\Icons\Heroicon')
<x-filament-widgets::widget>
  <section class="hoy" aria-label="Pendientes">
    @forelse ($pendientes as $p)
      <a href="{{ $p['url'] }}">
        <span><strong>{{ $p['texto'] }}</strong><small>{{ $p['detalle'] }}</small></span>
        <x-filament::icon :icon="Heroicon::ArrowRight" />
      </a>
    @empty
      <p>Todo al día: no hay pedidos por confirmar ni cuotas vencidas.</p>
    @endforelse
  </section>
</x-filament-widgets::widget>
