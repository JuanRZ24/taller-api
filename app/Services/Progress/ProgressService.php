<?php

namespace App\Services\Progress;

use App\Models\Content;
use App\Models\Course;
use App\Models\Progress;
use App\Models\User;

class ProgressService
{
    /**
     * Marca un contenido como visto. Es idempotente: repetirlo no duplica el
     * contenido en la lista, solo mueve el puntero de "donde me quede".
     */
    public function complete(User $user, Content $content): Progress
    {
        $course = $content->module->course;

        $progreso = $this->findOrNew($user, $course);

        $completados = $progreso->completed ?? [];

        if (! in_array($content->id, array_column($completados, 'content_id'), true)) {
            $completados[] = [
                'content_id' => $content->id,
                'at' => now()->toIso8601String(),
            ];
        }

        $progreso->completed = $completados;
        $progreso->last_content_id = $content->id;
        $progreso->save();

        return $progreso;
    }

    /**
     * Quita un contenido de los completados, por si alguien lo marco por error.
     */
    public function uncomplete(User $user, Content $content): Progress
    {
        $course = $content->module->course;

        $progreso = $this->findOrNew($user, $course);

        $progreso->completed = array_values(array_filter(
            $progreso->completed ?? [],
            fn (array $c) => $c['content_id'] !== $content->id,
        ));

        $progreso->save();

        return $progreso;
    }

    public function forCourse(User $user, Course $course): ?Progress
    {
        return Progress::where('user_id', $user->id)
            ->where('course_id', $course->id)
            ->first();
    }

    /**
     * El avance de todos los inscritos de un curso, indexado por user_id.
     *
     * @return array<int, Progress>
     */
    public function forCourseByUser(Course $course): array
    {
        return Progress::where('course_id', $course->id)
            ->get()
            ->keyBy('user_id')
            ->all();
    }

    private function findOrNew(User $user, Course $course): Progress
    {
        $progreso = $this->forCourse($user, $course);

        if ($progreso === null) {
            $progreso = new Progress();
            $progreso->user_id = $user->id;
            $progreso->course_id = $course->id;
            $progreso->completed = [];
        }

        return $progreso;
    }
}
