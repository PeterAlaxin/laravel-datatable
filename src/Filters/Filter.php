<?php

namespace PeterAlaxin\DataTable\Filters;

use Closure;
use Illuminate\Database\Eloquent\Builder;

abstract class Filter
{
    protected string $column;

    protected string $label;

    protected string $type;

    protected ?string $relation = null;

    /** @var (Closure(Builder<covariant \Illuminate\Database\Eloquent\Model>, string, mixed): (Builder<covariant \Illuminate\Database\Eloquent\Model>|null))|null */
    protected ?Closure $queryUsing = null;

    /** @var array<string, string|null> Operator keys mapped to their translation keys or static labels */
    protected array $operatorKeys = [];

    public function __construct(string $column, ?string $label = null)
    {
        $this->column = $column;
        $this->label = $label ?? ucfirst(str_replace('_', ' ', $column));
    }

    public static function make(string $column, ?string $label = null): static
    {
        /** @phpstan-ignore new.static */
        return new static($column, $label);
    }

    public function relation(string $relation): static
    {
        $this->relation = $relation;

        return $this;
    }

    /**
     * Replace the default filter query with custom logic.
     *
     * The callback receives the query, the selected operator and the raw value. It should return the query;
     * when it returns null (e.g. it only modifies the query in place), the original query is used.
     * It completely replaces the built-in condition, including the `relation()` handling, and has to handle
     * every operator offered by the filter type.
     *
     * @param Closure(Builder<covariant \Illuminate\Database\Eloquent\Model>, string, mixed): (Builder<covariant \Illuminate\Database\Eloquent\Model>|null) $callback
     */
    public function queryUsing(Closure $callback): static
    {
        $this->queryUsing = $callback;

        return $this;
    }

    public function hasCustomQuery(): bool
    {
        return $this->queryUsing !== null;
    }

    public function getColumn(): string
    {
        return $this->column;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getType(): string
    {
        return $this->type;
    }

    /**
     * @return array<string, string>
     */
    public function getOperators(): array
    {
        $operators = [];
        foreach ($this->operatorKeys as $key => $translationKey) {
            // If translationKey is null, use the key itself as translation key
            // If translationKey doesn't start with 'datatable::', it's a static label (like '=' or '≠')
            if ($translationKey === null) {
                $operators[$key] = __('datatable::datatable.'.$key);
            } elseif (! str_starts_with($translationKey, 'datatable::')) {
                $operators[$key] = $translationKey;
            } else {
                $operators[$key] = __($translationKey);
            }
        }

        return $operators;
    }

    public function getRelation(): ?string
    {
        return $this->relation;
    }

    /**
     * @param Builder<covariant \Illuminate\Database\Eloquent\Model> $query
     *
     * @return Builder<covariant \Illuminate\Database\Eloquent\Model>
     */
    abstract public function apply(Builder $query, string $operator, mixed $value): Builder;

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'column' => $this->column,
            'label' => $this->label,
            'type' => $this->type,
            'operators' => $this->getOperators(),
            'relation' => $this->relation,
        ];
    }
}
