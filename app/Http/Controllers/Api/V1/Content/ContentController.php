<?php

namespace App\Http\Controllers\Api\V1\Content;

use App\Http\Controllers\Controller;
use App\Http\Requests\Content\StoreContentRequest;
use App\Http\Requests\Content\UpdateContentRequest;
use App\Http\Requests\Content\UploadContentVideoRequest;
use App\Http\Resources\ContentResource;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use App\Models\Content;
use App\Http\Requests\Content\ReorderContentsRequest;
use App\Models\Module;
use App\Services\Content\ContentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class ContentController extends Controller
{
    public function __construct(
        private readonly ContentService $contentService,
    ) {}

    /**
     * Agregar un contenido
     *
     * Crea un contenido al final del módulo. Según el tipo, se exige `body`
     * (texto) o `url` (enlace y video). La posición la calcula el servidor.
     */
    public function store(StoreContentRequest $request, Module $module): JsonResponse
    {
        $content = $this->contentService->store($module, $request->validated());

        return response()->json([
            'content' => new ContentResource($content),
        ], 201);
    }

    /**
     * Modificar un contenido
     *
     * Reemplaza el contenido completo. Si cambia el tipo, los campos que ya no
     * aplican se limpian.
     */
    public function update(UpdateContentRequest $request, Content $content): JsonResponse
    {
        $content = $this->contentService->update($content, $request->validated());

        return response()->json([
            'content' => new ContentResource($content),
        ]);
    }

    /**
     * Eliminar un contenido
     */
    public function destroy(Content $content): Response
    {
        Gate::authorize('update', $content->module->course);

        $this->contentService->destroy($content);

        return response()->noContent();
    }

    /**
     * Reordenar los contenidos de un módulo
     */
    public function reorder(ReorderContentsRequest $request, Module $module): JsonResponse
    {
        $this->contentService->reorder($request->validated()['contents']);

        return response()->json([
            'contents' => ContentResource::collection($module->contents()->get()),
        ]);
    }

    /**
     * Subir el video de un contenido
     *
     * Reemplaza el video de un contenido de tipo video. La peticion es
     * multipart: no establezcas el Content-Type a mano. Al subir el archivo
     * se limpia la url externa, porque un contenido tiene uno o el otro.
     */
    public function uploadVideo(UploadContentVideoRequest $request, Content $content): JsonResponse
    {
        $content = $this->contentService->uploadVideo(
            $content,
            $request->file('video'),
        );

        return response()->json([
            'content' => new ContentResource($content),
        ]);
    }

    /**
     * Ver el video de un contenido
     *
     * Entrega el archivo solo a quien tiene acceso al material del curso: su
     * dueno o alguien inscrito. Soporta peticiones por rango, asi que el
     * reproductor del navegador puede adelantar sin descargar todo.
     *
     * @tokenOpcional
     */
    public function video(Content $content): BinaryFileResponse
    {
        Gate::authorize('viewContent', $content->module->course);

        abort_if($content->file_path === null, 404, 'Este contenido no tiene video.');

        return response()->file(Storage::disk('local')->path($content->file_path));
    }
}
