<x-filament-panels::page>
@php($r = $this->resultado())
<div class="calc" x-data="{
    c: $wire.entangle('cantidades').live,
    tejido: $wire.entangle('tejido').live,
    p: $wire.entangle('porcentaje').live,
    habitual: {{ (int) ajuste('tejido_valor') }},
    miles: (n) => Number(n || 0).toLocaleString('es-CO'),
    numero: (t, max) => Math.min(max, Number(String(t).replace(/\D/g, '')) || 0),
    sumar(id, n) { this.c[id] = Math.min(9999, Math.max(0, (Number(this.c[id]) || 0) + n)) },
    tejer(n) { this.tejido = n > 0 && !Number(this.tejido) && this.habitual ? this.habitual : Math.max(0, Number(this.tejido || 0) + n) },
    limpiar() { Object.keys(this.c).forEach((id) => this.c[id] = 0); this.tejido = 0 },
}">
  <div>
    <div class="calc-caja">
      @forelse ($this->componentes() as $c)
        <div class="calc-fila" wire:key="insumo-{{ $c->id }}">
          <div><strong>{{ $c->nombre }}</strong><small>{{ pesos($c->costo()) }} cada uno</small></div>
          <div class="calc-pasos">
            <button type="button" x-on:click="sumar({{ $c->id }}, -1)" x-bind:disabled="!Number(c[{{ $c->id }}])" aria-label="Quitar {{ $c->nombre }}">−</button>
            <input type="text" inputmode="numeric" aria-label="Cantidad de {{ $c->nombre }}" x-bind:value="c[{{ $c->id }}] || 0" x-on:focus="$el.select()" x-on:change="c[{{ $c->id }}] = numero($el.value, 9999); $el.value = c[{{ $c->id }}]">
            <button type="button" x-on:click="sumar({{ $c->id }}, 1)" aria-label="Agregar {{ $c->nombre }}">+</button>
          </div>
        </div>
      @empty
        <p class="calc-nota" style="padding:20px 0">Agrega tus balines en <a href="{{ url('/admin/insumos') }}" style="text-decoration:underline">Insumos</a> para empezar.</p>
      @endforelse
      <div class="calc-fila">
        <div><strong>Tejido</strong><small>Tócalo para escribirlo</small></div>
        <div class="calc-pasos">
          <button type="button" x-on:click="tejer(-5000)" x-bind:disabled="!Number(tejido)" aria-label="Bajar el valor del tejido">−</button>
          <input class="ancho" type="text" inputmode="numeric" aria-label="Valor del tejido" x-bind:value="miles(tejido)" x-on:focus="$el.select()" x-on:change="tejido = numero($el.value, 9999999999); $el.value = miles(tejido)">
          <button type="button" x-on:click="tejer(5000)" aria-label="Subir el valor del tejido">+</button>
        </div>
      </div>
    </div>
    <button type="button" class="calc-limpiar" x-on:click="limpiar()">Empezar de nuevo</button>
  </div>

  <div class="calc-caja calc-resultado">
    <h2>¿Cuánto quieres ganar?</h2>
    <div class="calc-ganancias">
      @foreach ($this->ganancias() as $g => $uso)
        <button type="button" x-on:click="p = {{ $g }}" x-bind:aria-pressed="Number(p) === {{ $g }}">{{ $g }} %<span>{{ pesos($this->resultado($g)['precio']) }}</span>@if ($uso)<small>{{ $uso }}</small>@endif</button>
      @endforeach
    </div>
    <label class="calc-otra">Otra ganancia (%)<input type="text" inputmode="numeric" x-bind:value="p" x-on:focus="$el.select()" x-on:change="p = numero($el.value, 1000); $el.value = p"></label>
    <dl aria-live="polite">
      <div><dt>Balines e insumos</dt><dd>{{ pesos($r['materiales']) }}</dd></div>
      <div><dt>Tejido</dt><dd>{{ pesos($r['tejido']) }}</dd></div>
      <div><dt>Te cuesta</dt><dd>{{ pesos($r['costo']) }}</dd></div>
      <div><dt>Ganas</dt><dd>{{ pesos($r['ganancia']) }}</dd></div>
    </dl>
    <div class="calc-total"><span>Precio de venta</span><b>{{ pesos($r['precio']) }}</b></div>
  </div>
  <div class="calc-fijo" aria-hidden="true"><span>Precio de venta</span><b>{{ pesos($r['precio']) }}</b></div>
</div>
</x-filament-panels::page>
