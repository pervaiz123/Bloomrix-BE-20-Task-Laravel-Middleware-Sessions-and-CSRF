<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'employee_code',
        'first_name',
        'last_name',
        'email',
        'phone',
        'department_id',
        'designation_id',
        'date_of_joining',
        'employment_type',
        'salary',
        'status',
        'address',
    ];

    protected function casts(): array
    {
        return [
            'date_of_joining' => 'date',
            'salary' => 'decimal:2',
        ];
    }

    protected function fullName(): Attribute
    {
        return Attribute::get(
            fn () => trim($this->first_name.' '.$this->last_name)
        );
    }

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (string $value) => strtolower(trim($value))
        );
    }

    protected static function booted(): void
    {
        static::creating(function (Employee $employee): void {
            if (blank($employee->employee_code)) {
                do {
                    $code = 'EMP-'.strtoupper(Str::random(10));
                } while (
                    static::withTrashed()
                        ->where('employee_code', $code)
                        ->exists()
                );

                $employee->employee_code = $code;
            }
        });
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class);
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class)
            ->withPivot([
                'assigned_date',
                'project_role',
                'assignment_status',
            ]);
    }

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        $search = trim((string) $search);

        if ($search === '') {
            return $query;
        }

        $nameTerms = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return $query->where(function (Builder $query) use ($search, $nameTerms) {
            $query->where(function (Builder $nameQuery) use ($nameTerms) {
                foreach ($nameTerms as $term) {
                    $nameQuery->where(function (Builder $termQuery) use ($term) {
                        $termQuery->where('first_name', 'like', "%{$term}%")
                            ->orWhere('last_name', 'like', "%{$term}%");
                    });
                }
            })
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('employee_code', 'like', "%{$search}%");
        });
    }

    public function scopeFilterDepartments(Builder $query, array $departmentIds): Builder
    {
        return $query->whereIn('department_id', $departmentIds);
    }

    public function scopeFilterDesignations(Builder $query, array $designationIds): Builder
    {
        return $query->whereIn('designation_id', $designationIds);
    }

    public function scopeFilterStatuses(Builder $query, array $statuses): Builder
    {
        return $query->whereIn('status', $statuses);
    }

    public function scopeJoiningDateRange(
        Builder $query,
        ?string $dateFrom,
        ?string $dateTo
    ): Builder {
        return $query
            ->when(
                $dateFrom,
                fn (Builder $query) => $query->where('date_of_joining', '>=', $dateFrom)
            )
            ->when(
                $dateTo,
                fn (Builder $query) => $query->where('date_of_joining', '<=', $dateTo)
            );
    }

    public function scopeSortBy(
        Builder $query,
        string $sortBy,
        string $direction = 'asc'
    ): Builder {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        $query = match ($sortBy) {
            'name' => $query
                ->orderBy('employees.first_name', $direction)
                ->orderBy('employees.last_name', $direction),
            'department' => $query->orderBy(
                Department::query()
                    ->select('name')
                    ->whereColumn('departments.id', 'employees.department_id'),
                $direction
            ),
            default => $query->orderBy('employees.date_of_joining', $direction),
        };

        return $query->orderBy('employees.id', $direction);
    }
}
