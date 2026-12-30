{{-- El panel guardaba el tema del equipo desde la primera visita. Se pasa una sola vez al claro de iago; luego manda lo que la persona elija. --}}
<script>
try { if (!localStorage.getItem("iago-tema")) { localStorage.removeItem("filament:theme:mode"); localStorage.setItem("iago-tema", "1"); } } catch {}
</script>
