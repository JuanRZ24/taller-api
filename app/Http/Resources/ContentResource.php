<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ContentResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'type' => $this->type,
            'position' => $this->position,
            'body' => $this->body,
            'url' => $this->url,
            // El archivo no se sirve desde /storage sino por un endpoint que
            // revisa el permiso, porque vive en el disco privado.
            'file_url' => $this->file_path
                ? url('api/v1/contents/'.$this->id.'/video')
                : null,
        ];
    }
}