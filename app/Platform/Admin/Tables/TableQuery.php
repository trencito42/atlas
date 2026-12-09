<?php

namespace App\Platform\Admin\Tables;

use Closure;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Search, filters and sorting for Admin CP lists, driven by the query string.
 * Every column, filter value and sort key comes from an allow-list, so request
 * input never reaches SQL as an identifier.
 *
 *   TableQuery::for(User::query(), $request)
 *       ->search(['name', 'email'])
 *       ->filter('status', ['banned' => fn ($q) => $q->whereNotNull('site_banned_at')])
 *       ->sort(['name', 'created_at'], 'created_at')
 *       ->paginate();
 */
final class TableQuery
{
    private function __construct(private readonly Builder $query, private readonly Request $request) {}

    public static function for(Builder $query, Request $request): self
    {
        return new self($query, $request);
    }

    /** @param  list<string>  $columns */
    public function search(array $columns, string $param = 'search'): self
    {
        $term = trim((string) $this->request->query($param, ''));
        if ($term !== '' && $columns !== []) {
            $like = '%'.addcslashes(mb_substr($term, 0, 100), '%_\\').'%';
            $this->query->where(function (Builder $q) use ($columns, $like) {
                foreach ($columns as $column) {
                    $q->orWhere($column, 'like', $like);
                }
            });
        }

        return $this;
    }

    /** @param  array<string, Closure(Builder): mixed>  $options  query-string value => constraint */
    public function filter(string $param, array $options): self
    {
        $value = (string) $this->request->query($param, '');
        if (isset($options[$value])) {
            ($options[$value])($this->query);
        }

        return $this;
    }

    /** @param  list<string>  $allowed */
    public function sort(array $allowed, string $default, string $defaultDirection = 'desc'): self
    {
        $field = (string) $this->request->query('sort', $default);
        $direction = strtolower((string) $this->request->query('order', $defaultDirection));

        $this->query->orderBy(
            in_array($field, $allowed, true) ? $field : $default,
            in_array($direction, ['asc', 'desc'], true) ? $direction : $defaultDirection,
        );

        return $this;
    }

    public function builder(): Builder
    {
        return $this->query;
    }

    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return $this->query->paginate($perPage)->withQueryString();
    }
}
