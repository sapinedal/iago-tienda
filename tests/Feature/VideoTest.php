<?php

namespace Tests\Feature;

use App\Filament\Resources\Productos\Pages\EditProducto;
use App\Filament\Resources\Productos\RelationManagers\VideosRelationManager;
use App\Models\Producto;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class VideoTest extends TestCase
{
    private function subir(Producto $producto, UploadedFile $archivo)
    {
        return Livewire::test(VideosRelationManager::class, ['ownerRecord' => $producto, 'pageClass' => EditProducto::class])
            ->callAction(TestAction::make('subir')->table(), ['rutas' => [$archivo]]);
    }

    public function test_un_video_se_sube_se_ve_en_la_tienda_y_al_borrarlo_se_elimina_el_archivo(): void
    {
        Storage::fake('public');
        $producto = $this->variante()->producto;
        $this->actingAs($this->usuario());

        $this->subir($producto, UploadedFile::fake()->create('joya.mp4', 20000, 'video/mp4'))->assertHasNoFormErrors();

        $video = $producto->videos()->sole();
        Storage::disk('public')->assertExists($video->ruta);
        $this->assertStringContainsString(basename($video->ruta), $this->get("/joyas/{$producto->slug}")->assertOk()->getContent());

        $video->delete();
        Storage::disk('public')->assertMissing($video->ruta);
    }

    public function test_rechaza_archivos_que_no_son_video_web(): void
    {
        Storage::fake('public');
        $producto = $this->variante()->producto;
        $this->actingAs($this->usuario());

        $this->subir($producto, UploadedFile::fake()->create('pagina.html', 10, 'text/html'))->assertHasFormErrors();

        $this->assertSame(0, $producto->videos()->count());
    }
}
