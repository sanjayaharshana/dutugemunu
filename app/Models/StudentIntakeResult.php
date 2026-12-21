<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** One candidate's result in a given year's new-student-intake admission round. */
class StudentIntakeResult extends Model
{
    protected $fillable = ['year', 'cert_no', 'child_name', 'parent_name', 'religion', 'gender', 'marks'];

    protected $casts = [
        'year' => 'integer',
        'marks' => 'integer',
    ];

    public function scopeForYear(Builder $query, int $year): Builder
    {
        return $query->where('year', $year)->orderByDesc('marks')->orderBy('id');
    }

    /** Distinct years with published results, newest first. */
    public static function years(): array
    {
        return static::query()->distinct()->orderByDesc('year')->pluck('year')->all();
    }

    /**
     * One row per year with results, newest first: year, students and last_updated.
     *
     * @return Collection<int, static>
     */
    public static function sheets(): Collection
    {
        return static::query()
            ->selectRaw('year, count(*) as students, max(updated_at) as last_updated')
            ->withCasts(['students' => 'integer', 'last_updated' => 'datetime'])
            ->groupBy('year')
            ->orderByDesc('year')
            ->get();
    }
}
