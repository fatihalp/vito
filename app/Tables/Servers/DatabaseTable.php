<?php

namespace App\Tables\Servers;

use Forjed\InertiaTable\Column;
use Forjed\InertiaTable\Columns\DateTimeColumn;
use Forjed\InertiaTable\Columns\EnumColumn;
use Forjed\InertiaTable\Columns\LinkColumn;
use Forjed\InertiaTable\Columns\TextColumn;
use App\Tables\AbstractTable as Table;

class DatabaseTable extends Table
{
    protected function query(): void
    {
        $this->perPage = config('web.pagination_size');
        $this->query->latest();
    }

    protected function columns(): array
    {
        return [
            LinkColumn::make('name', 'Name')
                ->sortable()
                ->route('databases.browse', ['server' => ':server_id', 'database' => ':id']),
            TextColumn::make('size', 'Approx. size')->fallback('Not measured'),
            TextColumn::make('sites', 'Used by')->fallback('-'),
            TextColumn::make('charset', 'Charset')->sortable(),
            TextColumn::make('collation', 'Collation')->sortable(),
            DateTimeColumn::make('created_at', 'Created at')->sortable()->toLocal(),
            EnumColumn::make('status', 'Status')->sortable(),
            Column::data('id'),
            Column::data('server_id'),
        ];
    }
}
