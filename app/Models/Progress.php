<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * Avance de un estudiante dentro de un curso.
 *
 * Vive en MongoDB y no en PostgreSQL porque se escribe cada vez que alguien
 * avanza una leccion, no necesita uniones con otras tablas y su forma va a
 * cambiar conforme se agregue informacion de avance.
 *
 * Un documento por par estudiante-curso:
 *
 *   {
 *     user_id: 7,
 *     course_id: 3,
 *     last_content_id: 12,
 *     completed: [ { content_id: 11, at: ... }, { content_id: 12, at: ... } ],
 *     created_at, updated_at
 *   }
 */
class Progress extends Model
{
    protected $connection = 'mongodb';

    protected $collection = 'progress';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'course_id' => 'integer',
            'last_content_id' => 'integer',
            'completed' => 'array',
        ];
    }

    /**
     * Cuantas lecciones lleva completadas.
     */
    public function totalCompletados(): int
    {
        return count($this->completed ?? []);
    }

    /**
     * Los ids de los contenidos ya vistos, sin la fecha.
     *
     * @return array<int, int>
     */
    public function idsCompletados(): array
    {
        return array_column($this->completed ?? [], 'content_id');
    }
}
