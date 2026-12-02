<?php

namespace App\Http\Controllers\Admin\Traits;

use Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
use Backpack\CRUD\app\Http\Controllers\Operations\UpdateOperation;
use Illuminate\Support\Facades\Gate;

trait AuthorizesCrudRecordWrites
{
    use DeleteOperation;
    use UpdateOperation { edit as private editCrudEntry; update as private updateCrudEntry; }

    public function edit($id)
    {
        $this->authorizeCrudUpdate($id);

        return $this->editCrudEntry($id);
    }

    public function update()
    {
        $id = request()->route('id');
        $this->authorizeCrudUpdate($id);

        // Backpack saves by the form ID. Keep it tied to the authorized route record.
        $this->crud->getRequest()->merge([$this->crud->model->getKeyName() => $id]);

        return $this->updateCrudEntry();
    }

    public function destroy($id)
    {
        $this->crud->hasAccessOrFail('delete');
        Gate::authorize('delete', $this->crud->getEntryWithoutFakes($id));

        return $this->crud->delete($id);
    }

    private function authorizeCrudUpdate($id): void
    {
        $this->crud->entry = null;
        Gate::authorize('update', $this->crud->getEntry($id));
        $this->crud->allowAccess('update');
    }
}
