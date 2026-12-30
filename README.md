# Laravel DataTable

Reusable DataTable component for Laravel + Livewire with filters, exports, and column settings.

## Requirements

- PHP 8.2+
- Laravel 11, 12 or 13
- Livewire 4.0+

## Installation

```bash
composer require peteralaxin/laravel-datatable
```

Publish migrations and run them:

```bash
php artisan vendor:publish --tag=datatable-migrations
php artisan migrate
```

> **Upgrading to v1.7.0:** the global search value is now persisted per user and table. Re-publish the migrations (`--force` is not needed, only the new `add_search_to_table_settings_table` file is added) and run `php artisan migrate`.

Optionally publish config, views, or translations:

```bash
php artisan vendor:publish --tag=datatable-config
php artisan vendor:publish --tag=datatable-views
php artisan vendor:publish --tag=datatable-lang
```

## Quick Start

Create a Livewire component that extends `BaseDataTable`:

```php
<?php

namespace App\Livewire;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use PeterAlaxin\DataTable\BaseDataTable;
use PeterAlaxin\DataTable\Columns\TextColumn;
use PeterAlaxin\DataTable\Columns\NumberColumn;
use PeterAlaxin\DataTable\Columns\MoneyColumn;
use PeterAlaxin\DataTable\Columns\BooleanColumn;
use PeterAlaxin\DataTable\Filters\TextFilter;
use PeterAlaxin\DataTable\Filters\BooleanFilter;

class ProductTable extends BaseDataTable
{
    public function getTableIdentifier(): string
    {
        return 'products';
    }

    protected function defineColumns(): array
    {
        return [
            TextColumn::make('name', 'Name')->searchable(),
            TextColumn::make('sku', 'SKU'),
            MoneyColumn::make('price', 'Price')->summable(),
            NumberColumn::make('stock', 'Stock'),
            BooleanColumn::make('is_active', 'Active'),
        ];
    }

    protected function defineFilters(): array
    {
        return [
            TextFilter::make('name', 'Name'),
            BooleanFilter::make('is_active', 'Active'),
        ];
    }

    protected function baseQuery(): Builder
    {
        return Product::query();
    }
}
```

Use the component in a Blade template:

```blade
<livewire:product-table />
```

## Column Types

### TextColumn

Basic text display with optional truncation.

```php
TextColumn::make('name', 'Name')
    ->searchable()
    ->limit(50)
```

### NumberColumn

Formatted numbers. Right-aligned and summable by default.

```php
NumberColumn::make('quantity')
    ->decimals(2)
    ->separators(',', ' ')
```

### MoneyColumn

Currency values. Extends NumberColumn with currency display.

```php
MoneyColumn::make('price', 'Price')
    ->currency('EUR')

// Or dynamic currency per row:
MoneyColumn::make('price')
    ->currencyFromColumn('currency_code')
```

### BooleanColumn

True/false display as icons or labels.

```php
BooleanColumn::make('is_active', 'Active')

// With custom labels:
BooleanColumn::make('is_active')
    ->labels('Enabled', 'Disabled')
    ->useLabels()

// With custom icons:
BooleanColumn::make('verified')
    ->icons('circle-check', 'circle-x')
```

### DateColumn

Formatted dates. Default format from config (`d.m.Y`).

```php
DateColumn::make('created_at')
    ->dateFormat('Y-m-d')
```

### DateTimeColumn

Extends DateColumn. Default format from config (`d.m.Y H:i`).

```php
DateTimeColumn::make('updated_at')
```

### EnumColumn

Color-coded badges for enum/status values.

```php
EnumColumn::make('status', 'Status')
    ->options([
        'draft' => 'Draft',
        'published' => 'Published',
        'archived' => 'Archived',
    ])
    ->colors([
        'draft' => 'secondary',
        'published' => 'success',
        'archived' => 'danger',
    ])
```

### RelationColumn

Related model data using dot notation.

```php
RelationColumn::make('author.name', 'Author')
    ->searchable()
```

## Column Features

All column types share these methods:

```php
Column::make('key', 'Label')
    ->sortable()               // Enable sorting (default: true)
    ->searchable()             // Include in global search
    ->summable()               // Enable sum in footer
    ->hidden()                 // Hidden by default
    ->width(200)               // Column width in px
    ->alignRight()             // Right-align content
    ->alignCenter()            // Center-align content
    ->allowHtml()              // Render HTML in cell
    ->relation('category')     // Eager-load relation
    ->formatUsing(fn($value, $row) => strtoupper($value))
    ->hintUsing(fn($value, $row) => 'Additional info')
    ->linkUsing(fn($row) => route('items.show', $row))
    ->sortUsing(fn($query, $direction) => $query->orderBy('name', $direction))
    ->sumUsing(fn($rows) => $rows->sum('total'))
    ->searchUsing(fn($query, $search) => $query->whereJsonContains('tags', $search))
```

### Custom Search Logic (`searchUsing`)

When the default `LIKE %search%` against the column key isn't enough — for JSON fields, nested or polymorphic relations, fulltext search, or grouping multiple physical columns under one logical column — use `searchUsing` to provide custom search logic.

The closure receives a fresh sub-query builder and the search string. It is automatically wrapped in `orWhere(...)`, so you can freely mix `where` / `orWhere` / `whereHas` / `whereRaw` inside — the whole sub-group is OR-combined with sibling searchable columns. Calling `searchUsing()` also auto-enables `searchable`.

```php
// JSON field
TextColumn::make('meta_bio', 'Bio')
    ->searchUsing(fn($q, $s) => $q->whereRaw("JSON_EXTRACT(meta, '$.bio') LIKE ?", ["%{$s}%"]));

// Nested relation with multi-column match
TextColumn::make('customer_name', 'Customer')
    ->searchUsing(fn($q, $s) => $q->whereHas('customer', fn($r) =>
        $r->where('first_name', 'LIKE', "%{$s}%")
          ->orWhere('last_name', 'LIKE', "%{$s}%")
    ));

// Fulltext (MySQL)
TextColumn::make('content', 'Content')
    ->searchUsing(fn($q, $s) => $q->whereRaw(
        'MATCH(title, body) AGAINST (? IN NATURAL LANGUAGE MODE)', [$s]
    ));
```

## Filter Types

### TextFilter

```php
TextFilter::make('name', 'Name')
```

Operators: contains, starts_with, ends_with, equals, not_equals, not_contains, is_empty, is_not_empty

### NumberFilter

```php
NumberFilter::make('price', 'Price')
    ->approximatePercent(10) // for "approximately" operator
```

Operators: equals, not_equals, greater_than, greater_or_equal, less_than, less_or_equal, between, approximately, is_empty, is_not_empty

### DateFilter

```php
DateFilter::make('created_at', 'Created')
```

Operators: equals, before, after, between, today, yesterday, this_week, last_week, this_month, last_month, this_year, is_empty, is_not_empty

### BooleanFilter

```php
BooleanFilter::make('is_active', 'Active')
```

Operators: is_true, is_false, is_null

### SelectFilter

```php
SelectFilter::make('status', 'Status')
    ->options(['draft' => 'Draft', 'published' => 'Published'])
    ->multiple()
```

Operators: equals, not_equals, in, not_in

### TagFilter

For many-to-many relationships.

```php
TagFilter::make('tags', 'Tags')
    ->options($tagOptions)
    ->tagRelation('tags')
    ->tagKey('tags.id')
```

Operators: in, not_in

### Relation Filtering

Any filter can target a related model:

```php
TextFilter::make('author_name', 'Author')
    ->relation('author')
```

### Custom Query Logic (`queryUsing`)

Every filter type accepts `queryUsing` for cases where the default column-based condition isn't sufficient — relations,
aggregates, computed columns or derived values. The callback receives the query, the selected operator and the raw value.

- It **completely replaces** the built-in condition, including `relation()` handling.
- It must handle **every operator** the filter type offers (see the operator lists above) — the UI shows all of them.
  Return `$query` unchanged for operators you don't support, never fall back to a different condition.
- The value shape depends on the operator: `between` passes an array `[from, to]`, `is_empty` / `is_not_empty` pass no
  meaningful value, `in` / `not_in` pass an array.
- It should return the query. If it returns `null` (e.g. it only modifies the query in place), the original query is used.

```php
// Relation-based select
SelectFilter::make('category', 'Category')
    ->options(['electronics' => 'Electronics', 'books' => 'Books'])
    ->queryUsing(fn (Builder $query, string $operator, mixed $value) => match ($operator) {
        'equals' => $query->whereHas('categories', fn ($q) => $q->where('slug', $value)),
        'not_equals' => $query->whereDoesntHave('categories', fn ($q) => $q->where('slug', $value)),
        'in' => $query->whereHas('categories', fn ($q) => $q->whereIn('slug', (array) $value)),
        'not_in' => $query->whereDoesntHave('categories', fn ($q) => $q->whereIn('slug', (array) $value)),
        default => $query,
    });

// Aggregate: filter by the number of related rows
NumberFilter::make('orders_count', 'Orders')
    ->queryUsing(fn (Builder $query, string $operator, mixed $value) => match ($operator) {
        'equals' => $query->has('orders', '=', (int) $value),
        'not_equals' => $query->has('orders', '!=', (int) $value),
        'greater_than' => $query->has('orders', '>', (int) $value),
        'greater_or_equal' => $query->has('orders', '>=', (int) $value),
        'less_than' => $query->has('orders', '<', (int) $value),
        'less_or_equal' => $query->has('orders', '<=', (int) $value),
        'between' => $query->has('orders', '>=', (int) ($value[0] ?? 0))
            ->has('orders', '<=', (int) ($value[1] ?? PHP_INT_MAX)),
        'is_empty' => $query->doesntHave('orders'),
        'is_not_empty' => $query->has('orders'),
        default => $query, // "approximately" is not supported here
    });
```

Several conditions on the same filter are combined inside a nested `where(...)` group, so the callback must not rely on
`having` — use `has()` / `whereHas()` or a sub-query instead.

## Features

### Saved Filters

Users can save their active filter combinations and reload them later. Saved filters are stored per user and per table.

### Column Settings

Users can toggle column visibility, reorder columns via drag-and-drop, and toggle sum display for numeric columns. Settings are persisted per user.

### CSV Export

Export the current view (respecting active filters and search) as a CSV file:

```php
// Available automatically via the export button in the UI
// Or override the filename:
public function getExportFilename(): string
{
    return 'my-products';
}
```

Rows are streamed in chunks of 500 using `lazy()`, so relations used by columns (e.g. `RelationColumn`) are eager loaded once per chunk rather than per row. The export keeps the current table sort and appends the primary key as a tiebreaker, so rows are not duplicated or skipped between chunks. Because the export paginates on its own, any `limit()` or `offset()` set in `baseQuery()` is ignored during export.

### Toolbar Actions

Add custom global buttons to the header toolbar (independent of row selection),
e.g. "Create", "Import" or a bulk sync. Override `toolbarActions()`:

```php
public function toolbarActions(): array
{
    return [
        // Link to another page
        [
            'url' => route('users.create'),
            'label' => 'New User',
            'icon' => 'plus',
            'color' => 'primary',
        ],
        // Livewire method call
        [
            'method' => 'openImportModal',
            'label' => 'Import',
            'icon' => 'file-import',
        ],
        // With confirmation — on confirm calls syncAllConfirmed()
        [
            'method' => 'syncAll',
            'label' => 'Sync',
            'icon' => 'refresh',
            'color' => 'warning',
            'confirm' => 'Run synchronization of all records?',
        ],
    ];
}
```

Each action supports:

- `url` — renders a link (takes precedence over `method`).
- `method` — Livewire method invoked on click.
- `confirm` — shows a confirmation modal; on confirm emits `{method}Confirmed` (no parameters, since the action is global).
- `label` — button text and tooltip.
- `icon` — optional icon preset key resolved via `dticon()`.
- `color` — Tabler color; renders a solid `btn-{color}` when set, a ghost button otherwise.

### Row Actions

```php
public function rowActions($row = null): array
{
    return [
        [
            'method' => 'edit',
            'label' => 'Edit',
            'icon' => 'pencil',
            'color' => 'primary',
        ],
        [
            'method' => 'delete',
            'label' => 'Delete',
            'icon' => 'trash',
            'color' => 'danger',
        ],
    ];
}
```

### Bulk Actions

```php
public function bulkActions(): array
{
    return [
        [
            'method' => 'bulkDelete',
            'label' => 'Delete Selected',
            'icon' => 'trash',
        ],
    ];
}
```

Selected row IDs are available in `$this->selectedRows`.

### Row Click URL

```php
public function getRowUrl(\Illuminate\Database\Eloquent\Model $row): ?string
{
    return route('products.show', $row);
}
```

### Settings Identifier

If multiple tables share column settings (e.g., same model, different filter context), override `getSettingsIdentifier()`:

```php
public function getSettingsIdentifier(): string
{
    return 'products'; // shared column settings
}

public function getTableIdentifier(): string
{
    return 'products-archived'; // unique filter settings
}
```

## Configuration

Publish the config file and adjust defaults:

```php
// config/datatable.php
return [
    'per_page_options' => [10, 25, 50, 100],
    'default_per_page' => 25,
    'pagination_view' => 'livewire::bootstrap',
    'date_format' => 'd.m.Y',
    'datetime_format' => 'd.m.Y H:i',
    'csv_separator' => ';',
    'number_decimal_separator' => ',',
    'number_thousands_separator' => ' ',
    'default_currency' => 'EUR',

    // UI theme: 'tabler' (native look) or 'adminlte' (Bootstrap 5 compatibility layer)
    'ui' => env('DATATABLE_UI', 'tabler'),

    // Icon preset used to resolve logical icon names via the dticon() helper
    'icons' => env('DATATABLE_ICONS', 'tabler'),
];
```

## Theming & Icons

The package renders [Tabler](https://tabler.io) markup and icons by default.

### UI theme (`ui`)

Set `ui` to `adminlte` when integrating into an AdminLTE / Bootstrap 5 project. This loads a CSS compatibility layer that maps the Tabler classes used by the package onto their Bootstrap 5 equivalents, and switches confirmation dialogs to a self-contained Bootstrap 5 modal — no extra assets required.

```dotenv
DATATABLE_UI=adminlte
```

### Icons (`icons`)

Logical icon names used across the views (`search`, `trash`, `settings`, …) are resolved to CSS classes through the configured preset by the `dticon()` helper. Two presets ship out of the box:

- `tabler` — Tabler Icons (`ti ti-*`), the default
- `fontawesome` — Font Awesome (`fas fa-*`), with a name map for icons that differ from their Tabler counterparts

```dotenv
DATATABLE_ICONS=fontawesome
```

Add or override presets under `icon_presets` in the config. Each preset defines a `base` class, a `name_prefix`, and an optional `map` translating logical names to preset-specific icon names:

```php
'icon_presets' => [
    'fontawesome' => [
        'base' => 'fas',
        'name_prefix' => 'fa-',
        'map' => [
            'search' => 'magnifying-glass',
            'trash' => 'trash',
            // keys not listed here fall back to fas fa-<name>
        ],
    ],
],
```

## Translations

Available locales: `cs`, `da`, `de`, `el`, `en`, `es`, `fi`, `fr`, `hu`, `it`, `nl`, `no`, `pl`, `pt`, `ro`, `sk`, `sv`, `tr`, `uk`.

Publish and customize:

```bash
php artisan vendor:publish --tag=datatable-lang
```

## License

MIT
