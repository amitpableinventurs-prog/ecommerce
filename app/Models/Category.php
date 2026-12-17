<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['parent_id', 'name', 'slug', 'description', 'image', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    protected static function booted(): void
    {
        $forget = fn () => app()->forgetInstance(self::TREE);
        static::saved($forget);
        static::deleted($forget);
    }

    private const TREE = 'categories.children';

    /** parent id => child ids for the whole table, loaded once per request. */
    public static function childMap(): array
    {
        if (! app()->bound(self::TREE)) {
            app()->instance(self::TREE, static::query()->whereNotNull('parent_id')->get(['id', 'parent_id'])
                ->groupBy('parent_id')->map(fn ($g) => $g->pluck('id')->all())->all());
        }

        return app(self::TREE);
    }

    /** IDs of this category and all of its descendants. */
    public function descendantIds(): array
    {
        $map = static::childMap();
        $ids = [];
        $todo = [$this->id];
        while ($todo) {
            $id = array_shift($todo);
            if (! in_array($id, $ids, true)) {
                $ids[] = $id;
                array_push($todo, ...($map[$id] ?? []));
            }
        }

        return $ids;
    }

    /** All categories by name, with parents linked in memory so fullName() needs no further queries. */
    public static function allWithParents(): Collection
    {
        $all = static::query()->orderBy('name')->get();
        $byId = $all->keyBy('id');
        foreach ($all as $category) {
            $category->setRelation('parent', $byId->get($category->parent_id));
        }

        return $all;
    }

    public function fullName(): string
    {
        return $this->parent ? $this->parent->fullName().' › '.$this->name : $this->name;
    }
}
