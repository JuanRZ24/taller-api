<?php

namespace App\Http\Controllers\Api\V1\Progress;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProgressResource;
use App\Models\Content;
use App\Models\Course;
use App\Services\Progress\ProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ProgressController extends Controller
{
    public function __construct(
        private readonly ProgressService $progressService,
    ) {}

    /**
     * Marcar un contenido como visto
     *
     * Registra el avance del estudiante autenticado. Es idempotente: marcarlo
     * dos veces no lo duplica, solo actualiza donde se quedo.
     */
    public function complete(Request $request, Content $content): JsonResponse
    {
        Gate::authorize('viewContent', $content->module->course);

        $progreso = $this->progressService->complete($request->user(), $content);

        return response()->json([
            'progress' => new ProgressResource($progreso),
        ]);
    }

    /**
     * Desmarcar un contenido
     *
     * Quita el contenido de los completados, por si se marco por error.
     */
    public function uncomplete(Request $request, Content $content): JsonResponse
    {
        Gate::authorize('viewContent', $content->module->course);

        $progreso = $this->progressService->uncomplete($request->user(), $content);

        return response()->json([
            'progress' => new ProgressResource($progreso),
        ]);
    }

    /**
     * Mi progreso en un curso
     *
     * Devuelve que contenidos lleva completados el estudiante autenticado y
     * cual fue el ultimo que abrio, para retomar donde se quedo.
     */
    public function show(Request $request, Course $course): JsonResponse
    {
        Gate::authorize('viewContent', $course);

        $progreso = $this->progressService->forCourse($request->user(), $course);

        if ($progreso === null) {
            return response()->json([
                'progress' => [
                    'course_id' => $course->id,
                    'last_content_id' => null,
                    'completed_content_ids' => [],
                    'completed_count' => 0,
                    'updated_at' => null,
                ],
            ]);
        }

        return response()->json([
            'progress' => new ProgressResource($progreso),
        ]);
    }
}
