<?php

namespace App\Support;

use App\Models\Enquiry;

/**
 * Read-only figures for the dashboard charts.
 * Uses the same hotel access rules and booking scopes as the dashboard cards.
 */
class DashboardCharts
{
    private const MONTHS_BACK = 3;

    private const MONTHS_SHOWN = 12;

    /**
     * Confirmed bookings by arrival month, from three months ago to eight months ahead.
     * Uses total_revenue, the amount shown on the booking lists.
     *
     * @return array{months: list<array<string, mixed>>, ticks: list<array{value: float, label: string}>, max: float, total: float, bookings: int}
     */
    public static function revenueByMonth(): array
    {
        $start = now()->startOfMonth()->subMonthsNoOverflow(self::MONTHS_BACK);
        $end = $start->copy()->addMonthsNoOverflow(self::MONTHS_SHOWN - 1)->endOfMonth();

        $rows = Enquiry::query()
            ->accessibleBy()
            ->groupBookings()
            ->whereDate('check_in', '>=', $start->toDateString())
            ->whereDate('check_in', '<=', $end->toDateString())
            ->selectRaw('YEAR(check_in) as y, MONTH(check_in) as m, COUNT(*) as bookings, COALESCE(SUM(total_revenue), 0) as revenue')
            ->groupByRaw('YEAR(check_in), MONTH(check_in)')
            ->toBase()
            ->get()
            ->keyBy(fn ($row) => sprintf('%04d-%02d', $row->y, $row->m));

        $months = [];
        for ($i = 0; $i < self::MONTHS_SHOWN; $i++) {
            $month = $start->copy()->addMonthsNoOverflow($i);
            $row = $rows->get($month->format('Y-m'));
            $months[] = [
                'key' => $month->format('Y-m'),
                'short' => $month->format('M'),
                'name' => $month->format('F Y'),
                'year' => $i === 0 || $month->month === 1 ? $month->format('Y') : '',
                'current' => $month->isSameMonth(now()),
                'revenue' => (float) ($row->revenue ?? 0),
                'bookings' => (int) ($row->bookings ?? 0),
            ];
        }

        $highest = (float) collect($months)->max('revenue');
        [$step, $max] = self::scale($highest);

        $ticks = [];
        for ($value = 0.0; $value <= $max + $step / 2; $value += $step) {
            $ticks[] = ['value' => $value, 'label' => self::axisLabel($value, $max)];
        }

        return [
            'months' => $months,
            'ticks' => $ticks,
            'max' => $max,
            'highest' => $highest,
            'total' => (float) collect($months)->sum('revenue'),
            'bookings' => (int) collect($months)->sum('bookings'),
        ];
    }

    /**
     * Every enquiry, split by where it stands now. The four groups do not overlap.
     *
     * @return array{total: int, parts: list<array{key: string, label: string, count: int, percent: float, offset: float}>}
     */
    public static function enquiryOutcomes(): array
    {
        $row = Enquiry::query()
            ->accessibleBy()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COALESCE(SUM(is_confirm = 1 AND is_cancel = 0), 0) as confirmed')
            ->selectRaw('COALESCE(SUM(is_confirm = 0 AND is_cancel = 0), 0) as open_count')
            ->selectRaw('COALESCE(SUM(is_confirm = 0 AND is_cancel = 1), 0) as lost')
            ->selectRaw('COALESCE(SUM(is_confirm = 1 AND is_cancel = 1), 0) as cancelled')
            ->toBase()
            ->first();

        $total = (int) $row->total;
        $parts = [];
        $offset = 0.0;
        foreach ([
            'confirmed' => ['Confirmed groups', $row->confirmed],
            'open' => ['Open enquiries', $row->open_count],
            'lost' => ['Cancelled inquiries', $row->lost],
            'cancelled' => ['Cancelled bookings', $row->cancelled],
        ] as $key => [$label, $count]) {
            $percent = $total > 0 ? (int) $count / $total * 100 : 0.0;
            $parts[] = ['key' => $key, 'label' => $label, 'count' => (int) $count, 'percent' => $percent, 'offset' => $offset];
            $offset += $percent;
        }

        return ['total' => $total, 'parts' => $parts];
    }

    /**
     * @return array{0: float, 1: float} Step and top of a clean axis with about four steps.
     */
    private static function scale(float $highest): array
    {
        if ($highest <= 0) {
            return [1.0, 1.0];
        }

        $rough = $highest / 4;
        $power = 10 ** floor(log10($rough));
        $step = 10 * $power;
        foreach ([1, 2, 2.5, 5] as $multiple) {
            if ($rough <= $multiple * $power) {
                $step = $multiple * $power;
                break;
            }
        }

        return [(float) $step, (float) (ceil($highest / $step) * $step)];
    }

    private static function axisLabel(float $value, float $max): string
    {
        [$divisor, $suffix] = match (true) {
            $max >= 1000000 => [1000000, 'M'],
            $max >= 10000 => [1000, 'K'],
            default => [1, ''],
        };
        if ($value == 0) {
            return '£0';
        }

        $number = number_format($value / $divisor, 2);

        return '£'.rtrim(rtrim($number, '0'), '.').$suffix;
    }
}
