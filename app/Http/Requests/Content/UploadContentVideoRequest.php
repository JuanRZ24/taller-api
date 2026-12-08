<?php

namespace App\Http\Requests\Content;

use App\Enums\ContentType;
use Illuminate\Foundation\Http\FormRequest;

class UploadContentVideoRequest extends FormRequest
{
    /**
     * Subir un video es modificar la estructura del curso, asi que aplica la
     * misma regla que editar: el dueno, y solo en borrador o rechazado.
     */
    public function authorize(): bool
    {
        $content = $this->route('content');

        return $content->type === ContentType::Video
            && $this->user()->can('update', $content->module->course);
    }

    /**
     * @return array<string, array<mixed>>
     */
    public function rules(): array
    {
        return [
            'video' => [
                'required',
                'file',
                'mimetypes:video/mp4,video/webm',
                'max:20480',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'video.mimetypes' => 'El video tiene que ser mp4 o webm.',
            'video.max' => 'El video no puede pasar de 20 MB.',
        ];
    }

    protected function failedAuthorization(): void
    {
        abort(403, 'Solo puedes subir el video de un contenido de tipo video en un curso tuyo que este en borrador o rechazado.');
    }
}
