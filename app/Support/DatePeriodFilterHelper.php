<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class DatePeriodFilterHelper
{
    /**
     * Resolve start and end dates from period preset or custom inputs.
     *
     * @return array{0: string|null, 1: string|null}|null Returns [startDate, endDate] in 'Y-m-d' format or null if no valid filter.
     */
    public static function resolveDateRange(?string $period, ?string $startDate = null, ?string $endDate = null): ?array
    {
        $period = trim((string) $period);
        $startDate = trim((string) $startDate) ?: null;
        $endDate = trim((string) $endDate) ?: null;

        if ($period === '' || $period === 'all') {
            return null;
        }

        $today = Carbon::today();

        switch ($period) {
            case 'today':
                $t = $today->toDateString();
                return [$t, $t];

            case '7_days':
                return [$today->copy()->subDays(7)->toDateString(), $today->toDateString()];

            case '30_days':
                return [$today->copy()->subDays(30)->toDateString(), $today->toDateString()];

            case 'this_month':
                return [$today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString()];

            case 'last_month':
                $lastMonth = $today->copy()->subMonthNoOverflow();
                return [$lastMonth->startOfMonth()->toDateString(), $lastMonth->endOfMonth()->toDateString()];

            case 'custom':
                // Rule 11: Jika start_date > end_date: jangan menjalankan filter invalid
                if ($startDate !== null && $endDate !== null && $startDate > $endDate) {
                    return null;
                }
                if ($startDate === null && $endDate === null) {
                    return null;
                }
                return [$startDate, $endDate];

            default:
                return null;
        }
    }

    /**
     * Apply date period filter to an Eloquent or Query Builder query before pagination.
     */
    public static function applyToQuery(
        Builder|\Illuminate\Database\Query\Builder $query,
        string $column,
        ?string $period,
        ?string $startDate = null,
        ?string $endDate = null
    ): Builder|\Illuminate\Database\Query\Builder {
        $range = self::resolveDateRange($period, $startDate, $endDate);
        if (! $range) {
            return $query;
        }

        [$start, $end] = $range;
        $isComplexColumn = str_contains($column, '(') || str_contains($column, ' ');

        if ($start !== null && $end !== null) {
            if ($start === $end) {
                if ($isComplexColumn) {
                    $query->whereRaw("DATE({$column}) = ?", [$start]);
                } else {
                    $query->whereDate($column, $start);
                }
            } else {
                if ($isComplexColumn) {
                    $query->whereRaw("DATE({$column}) >= ?", [$start])
                          ->whereRaw("DATE({$column}) <= ?", [$end]);
                } else {
                    $query->whereDate($column, '>=', $start)
                          ->whereDate($column, '<=', $end);
                }
            }
        } elseif ($start !== null) {
            if ($isComplexColumn) {
                $query->whereRaw("DATE({$column}) >= ?", [$start]);
            } else {
                $query->whereDate($column, '>=', $start);
            }
        } elseif ($end !== null) {
            if ($isComplexColumn) {
                $query->whereRaw("DATE({$column}) <= ?", [$end]);
            } else {
                $query->whereDate($column, '<=', $end);
            }
        }

        return $query;
    }

    /**
     * Apply date period filter to a Laravel Collection before pagination/slicing.
     *
     * @param callable $dateAccessor Function taking item and returning string|Carbon|null
     */
    public static function applyToCollection(
        Collection $collection,
        callable $dateAccessor,
        ?string $period,
        ?string $startDate = null,
        ?string $endDate = null
    ): Collection {
        $range = self::resolveDateRange($period, $startDate, $endDate);
        if (! $range) {
            return $collection;
        }

        [$start, $end] = $range;

        return $collection->filter(function ($item) use ($dateAccessor, $start, $end): bool {
            $rawDate = $dateAccessor($item);
            if (! $rawDate) {
                return false;
            }

            if ($rawDate instanceof Carbon) {
                $dateStr = $rawDate->toDateString();
            } elseif (is_string($rawDate)) {
                $dateStr = substr($rawDate, 0, 10);
            } else {
                try {
                    $dateStr = Carbon::parse($rawDate)->toDateString();
                } catch (\Throwable $e) {
                    return false;
                }
            }

            if ($start !== null && $dateStr < $start) {
                return false;
            }
            if ($end !== null && $dateStr > $end) {
                return false;
            }

            return true;
        });
    }
}
