<?php

namespace App\Tables;

use App\Models\StorageProvider;
use Forjed\InertiaTable\Column;
use Forjed\InertiaTable\Columns\ActionsColumn;
use Forjed\InertiaTable\Columns\BadgeColumn;
use Forjed\InertiaTable\Columns\DateTimeColumn;
use Forjed\InertiaTable\Columns\TextColumn;
use App\Tables\AbstractTable as Table;

class StorageProviderTable extends Table
{
    protected function query(): void
    {
        $this->perPage = config('web.pagination_size');
        $this->query->with('user:id,name')->latest();
    }

    protected function columns(): array
    {
        return [
            TextColumn::make('provider', 'Provider')->sortable(),
            TextColumn::make('name', 'Name')
                ->value(fn ($m) => $m->profile)
                ->accessor('profile')
                ->sortable(),
            BadgeColumn::make('global_label', 'Global')
                ->value(fn ($m) => $m->project_id === null ? 'Yes' : 'No')
                ->colorField('global_color')
                ->accessor('project_id')
                ->sortable(),
            Column::data('global', fn ($m) => $m->project_id === null),
            Column::data('editable_data', fn ($m) => $m->editableDataFor(user())),
            Column::data('can_manage', fn (StorageProvider $storageProvider): bool => user()->can('update', $storageProvider)),
            Column::data('global_color', fn ($m) => $m->project_id === null ? 'success' : 'danger'),
            TextColumn::make('created_by', 'Created by')
                ->value(fn (StorageProvider $storageProvider): ?string => $storageProvider->user?->name)
                ->fallback('-'),
            DateTimeColumn::make('created_at', 'Created at')->sortable()->toLocal(),
            Column::make('id', 'ID')->sortable(),
            ActionsColumn::make(),
        ];
    }
}
