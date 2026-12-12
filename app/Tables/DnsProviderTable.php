<?php

namespace App\Tables;

use App\Models\DNSProvider;
use Forjed\InertiaTable\Column;
use Forjed\InertiaTable\Columns\ActionsColumn;
use Forjed\InertiaTable\Columns\BadgeColumn;
use Forjed\InertiaTable\Columns\DateTimeColumn;
use Forjed\InertiaTable\Columns\TextColumn;
use App\Tables\AbstractTable as Table;

class DnsProviderTable extends Table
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
            TextColumn::make('name', 'Name')->sortable(),
            BadgeColumn::make('scope_label', 'Scope')
                ->variant('outline')
                ->value(fn ($m) => $m->project_id === null ? 'global' : 'project')
                ->accessor('project_id')
                ->sortable(),
            Column::data('global', fn ($m) => $m->project_id === null),
            Column::data('connected'),
            Column::data('editable_data', fn ($m) => $m->editableDataFor(user())),
            TextColumn::make('created_by', 'Created by')
                ->value(fn (DNSProvider $dnsProvider): ?string => $dnsProvider->user?->name)
                ->fallback('-'),
            DateTimeColumn::make('created_at', 'Created at')->sortable()->toLocal(),
            Column::make('id', 'ID')->sortable(),
            ActionsColumn::make(),
        ];
    }
}
