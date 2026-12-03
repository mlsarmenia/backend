<?php

namespace App\Http\Controllers\Admin\Traits;

use App\Models\Estate;
use App\Scopes\EstateScope;
use App\Services\PublicEstateDetailsService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

trait SetsEstateCrudPermissions
{
    private function setEstateCrudPermissions(): void
    {
        $this->crud->denyAccess(['list', 'show', 'create', 'update']);

        if (Gate::allows('view', Estate::class)) {
            $this->crud->allowAccess(['show', 'list']);
        }

        if ($this->crud->getCurrentOperation() === 'list' && Gate::allows('browseBrokerCatalog', Estate::class)) {
            $this->crud->addBaseClause(fn (Builder $query) => $query->withoutGlobalScope(EstateScope::class));
        }

        if (Gate::allows('create', Estate::class)) {
            $this->crud->allowAccess('create');
        }
    }

    private function setupBrokerCatalogPreview(): bool
    {
        $this->crud->hasAccessOrFail('show');

        if (Gate::denies('browseBrokerCatalog', Estate::class)) {
            return false;
        }

        // Only this read path widens the lookup. Edit, delete and related queries stay scoped.
        $estate = Estate::withoutGlobalScope(EstateScope::class)->findOrFail(request()->route('id'));
        if (Gate::allows('viewInternal', $estate)) {
            return false;
        }

        $this->crud->entry = $estate;
        $this->crud->setShowView('estates.show');
        $this->data = app(PublicEstateDetailsService::class)->viewData($estate);
        $this->data['brokerBackUrl'] = url($this->crud->route);

        return true;
    }
}
