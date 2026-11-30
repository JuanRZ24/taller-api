<?php

namespace App\Http\Controllers\Api\V1\Enrollment;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Services\Enrollment\EnrollmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use App\Http\Resources\CourseCatalogResource;
use App\Http\Resources\EnrolledStudentResource;
use App\Services\Progress\ProgressService;

class EnrollmentController extends Controller
{
    public function __construct(
        private readonly EnrollmentService $enrollmentService,
        private readonly ProgressService $progressService,
    ) {}

    /**
     * Inscribirse a un curso
     *
     * Inscribe al usuario autenticado en un curso publicado. No se puede
     * uno inscribir a su propio curso ni dos veces al mismo.
     */
    public function store(Request $request, Course $course): JsonResponse
    {
        Gate::authorize('enroll', $course);

        $user = $request->user();

        abort_if(
            $this->enrollmentService->isEnrolled($user, $course),
            409,
            'Ya estas inscrito en este curso.',
        );

        $this->enrollmentService->store($user, $course);

        return response()->json([
            'message' => 'Inscripcion realizada.',
        ], 201);
    }

    /**
     * Darse de baja de un curso
     *
     * Elimina la inscripcion del usuario autenticado. Si no estaba
     * inscrito, responde igual: el resultado final es el mismo.
     */
    public function destroy(Request $request, Course $course): Response
    {
        $this->enrollmentService->destroy($request->user(), $course);

        return response()->noContent();
    }


        /**
     * Mis cursos inscritos
     *
     * Lista los cursos en los que esta inscrito el usuario autenticado,
     * del mas reciente al mas antiguo.
     */
    public function index(Request $request): JsonResponse
    {
        $courses = $this->enrollmentService->paginateByStudent($request->user());

        return response()->json([
            'courses' => CourseCatalogResource::collection($courses->items()),
            'pagination' => [
                'current_page' => $courses->currentPage(),
                'last_page' => $courses->lastPage(),
                'per_page' => $courses->perPage(),
                'total' => $courses->total(),
            ],
        ]);
    }

    /**
     * Inscritos de un curso con su avance
     *
     * Para que el instructor sepa quien entro a su curso y que tanto lleva
     * visto. Solo el dueno del curso.
     */
    public function byCourse(Course $course): JsonResponse
    {
        Gate::authorize('viewEnrollments', $course);

        $inscripciones = $this->enrollmentService->paginateByCourse($course);
        $avances = $this->progressService->forCourseByUser($course);

        $estudiantes = collect($inscripciones->items())->map(
            function ($inscripcion) use ($avances) {
                $avance = $avances[$inscripcion->user_id] ?? null;

                return new EnrolledStudentResource(
                    $inscripcion,
                    $avance?->totalCompletados() ?? 0,
                    $avance?->last_content_id,
                );
            },
        );

        return response()->json([
            'course' => [
                'id' => $course->id,
                'title' => $course->title,
                'total_contents' => $course->modules()
                    ->withCount('contents')
                    ->get()
                    ->sum('contents_count'),
            ],
            'students' => $estudiantes,
            'pagination' => [
                'current_page' => $inscripciones->currentPage(),
                'last_page' => $inscripciones->lastPage(),
                'per_page' => $inscripciones->perPage(),
                'total' => $inscripciones->total(),
            ],
        ]);
    }
}
