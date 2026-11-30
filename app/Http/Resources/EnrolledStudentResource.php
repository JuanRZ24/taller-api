<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Un inscrito visto por el instructor del curso: quien es, cuando entro y
 * como va. Envuelve una Enrollment, y el avance se inyecta desde fuera
 * porque vive en MongoDB, no en la misma consulta.
 *
 * No incluye el correo: el instructor necesita saber quien se inscribio y
 * si avanza, no como contactarlo fuera de la plataforma.
 */
class EnrolledStudentResource extends JsonResource
{
    public function __construct(
        $resource,
        private readonly int $completados = 0,
        private readonly ?int $ultimoContenido = null,
    ) {
        parent::__construct($resource);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->user_id,
            'name' => $this->whenLoaded('user', fn () => $this->user->name),
            'enrolled_at' => $this->enrolled_at,
            'completed_count' => $this->completados,
            'last_content_id' => $this->ultimoContenido,
        ];
    }
}
