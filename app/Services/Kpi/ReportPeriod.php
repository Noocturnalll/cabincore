<?php

namespace App\Services\Kpi;

use Carbon\Carbon;
use Carbon\CarbonInterface;

/** A closed date range [from, to] (both inclusive, start of day) for daily / weekly / monthly reporting. */
class ReportPeriod
{
    public function __construct(public readonly CarbonInterface $from, public readonly CarbonInterface $to, public readonly string $kind) {}

    public static function day(CarbonInterface $date): self
    {
        $d = Carbon::instance($date)->startOfDay();

        return new self($d, $d->copy(), 'day');
    }

    /** Thursday through Wednesday (config kpi.week_starts_on) containing $date. */
    public static function week(CarbonInterface $date, ?int $startsOn = null): self
    {
        $d = Carbon::instance($date)->startOfDay();
        $offset = ($d->dayOfWeek - ($startsOn ?? (int) config('kpi.week_starts_on')) + 7) % 7;
        $from = $d->copy()->subDays($offset);

        return new self($from, $from->copy()->addDays(6), 'week');
    }

    /** 14-day closed rolling range ending on $date. */
    public static function biweekly(CarbonInterface $date): self
    {
        $to = Carbon::instance($date)->startOfDay();
        $from = $to->copy()->subDays(13);

        return new self($from, $to, 'biweekly');
    }

    public static function month(CarbonInterface $date): self
    {
        $d = Carbon::instance($date);

        return new self($d->copy()->startOfMonth(), $d->copy()->endOfMonth()->startOfDay(), 'month');
    }

    public static function quarter(CarbonInterface $date): self
    {
        $d = Carbon::instance($date);

        return new self($d->copy()->startOfQuarter(), $d->copy()->endOfQuarter()->startOfDay(), 'quarter');
    }

    public static function fromQuarter(int $year, int $quarter): self
    {
        $q = max(1, min(4, $quarter));
        $startMonth = (($q - 1) * 3) + 1;

        return self::quarter(Carbon::create($year, $startMonth, 1));
    }

    public static function year(CarbonInterface $date): self
    {
        $d = Carbon::instance($date);

        return new self($d->copy()->startOfYear(), $d->copy()->endOfYear()->startOfDay(), 'year');
    }

    public static function fromYear(int $year): self
    {
        return self::year(Carbon::create($year, 1, 1));
    }

    public static function of(string $kind, CarbonInterface $date, ?int $weekStartsOn = null): self
    {
        return match ($kind) {
            'week', 'weekly' => self::week($date, $weekStartsOn),
            'biweekly' => self::biweekly($date),
            'month', 'monthly' => self::month($date),
            'quarter' => self::quarter($date),
            'year', 'yearly' => self::year($date),
            default => self::day($date),
        };
    }

    /** The period right before this one (yesterday, last week, previous 14 days, last month, last quarter, last year). */
    public function previous(): self
    {
        return match ($this->kind) {
            'week' => self::week($this->from->copy()->subDay()),
            'biweekly' => new self($this->from->copy()->subDays(14), $this->from->copy()->subDay(), 'biweekly'),
            'month' => self::month($this->from->copy()->subDay()),
            'quarter' => self::quarter($this->from->copy()->subDay()),
            'year' => self::year($this->from->copy()->subDay()),
            default => self::day($this->from->copy()->subDay()),
        };
    }

    public function days(): int
    {
        return (int) $this->from->diffInDays($this->to) + 1;
    }

    public function label(): string
    {
        return match ($this->kind) {
            'day' => $this->from->format('d M Y'),
            'week' => $this->from->format('d M').' - '.$this->to->format('d M Y'),
            'biweekly' => $this->from->format('d M').' - '.$this->to->format('d M Y').' (14 Hari)',
            'month' => $this->from->format('F Y'),
            'quarter' => 'Q'.$this->from->quarter.' '.$this->from->year,
            'year' => 'Full Year '.$this->from->year,
            default => $this->from->format('d M').' - '.$this->to->format('d M Y'),
        };
    }
}
