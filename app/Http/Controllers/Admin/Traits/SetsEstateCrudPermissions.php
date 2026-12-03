<?php

namespace App\Http\Controllers\Admin\Traits;

use App\Models\Estate;
use Illuminate\Support\Facades\Gate;

trait SetsEstateCrudPermissions
{
    private function setEstateCrudPermissions(): void
    {
        $this->crud->denyAccess(['list', 'show', 'create', 'update']);

        if (Gate::allows('view', Estate::class)) {
            $this->crud->allowAccess(['show', 'list']);
        }

        if (Gate::allows('create', Estate::class)) {
            $this->crud->allowAccess('create');
        }
    }
}
