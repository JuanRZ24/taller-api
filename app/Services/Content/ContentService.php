<?php

namespace App\Services\Content;

use App\Models\Content;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use App\Models\Module;

class ContentService
{
    public function store(Module $module, array $data): Content
    {
        $content = new Content($this->normalizar($data));
        $content->position = ($module->contents()->max('position') ?? 0) + 1;

        $module->contents()->save($content);

        return $content;
    }

    public function update(Content $content, array $data): Content
    {
        $content->fill($this->normalizar($data));
        $content->save();

        return $content;
    }

    public function destroy(Content $content): void
    {
        $archivo = $content->file_path;

        $content->delete();

        if ($archivo) {
            Storage::disk('local')->delete($archivo);
        }
    }

    /**
     * Guarda el video de un contenido en el disco privado.
     *
     * Privado a proposito: si viviera en el disco publico, nginx lo serviria
     * directo y cualquiera con la direccion se lo bajaria sin estar inscrito.
     * Se entrega por GET /contents/{content}/video, que si revisa el permiso.
     *
     * Un contenido de video tiene o un enlace externo o un archivo, nunca los
     * dos: al subir el archivo se limpia la url.
     */
    public function uploadVideo(Content $content, UploadedFile $video): Content
    {
        $anterior = $content->file_path;

        $content->file_path = $video->store('videos', 'local');
        $content->url = null;
        $content->save();

        if ($anterior) {
            Storage::disk('local')->delete($anterior);
        }

        return $content;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizar(array $data): array
    {
        return [
            'title' => $data['title'],
            'type' => $data['type'],
            'body' => $data['body'] ?? null,
            'url' => $data['url'] ?? null,
        ];
    }


    /**
     * @param  array<int, int>  $ids
     */
    public function reorder(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            foreach ($ids as $i => $id) {
                Content::whereKey($id)->update(['position' => $i + 1]);
            }
        });
    }
}