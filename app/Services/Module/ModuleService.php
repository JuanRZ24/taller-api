<?php

namespace App\Services\Module;

use App\Models\Course;
use App\Models\Module;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ModuleService
{
    public function store(Course $course, array $data): Module
    {
        $module = new Module($data);
        $module->position = ($course->modules()->max('position') ?? 0) + 1;

        $course->modules()->save($module);

        return $module;
    }

    public function update(Module $module, array $data): Module
    {
        $module->update($data);

        return $module;
    }

    public function destroy(Module $module): void
    {
        $archivos = $module->contents()->whereNotNull('file_path')->pluck('file_path');

        $module->delete();

        // La cascada de la base borra las filas de contents, pero no los
        // archivos: hay que recogerlos antes y borrarlos a mano.
        Storage::disk('local')->delete($archivos->all());
    }

    /**
     * @param  array<int, int>  $ids
     */
    public function reorder(array $ids): void
    {
        DB::transaction(function () use ($ids) {
            foreach ($ids as $i => $id) {
                Module::whereKey($id)->update(['position' => $i + 1]);
            }
        });
    }
}