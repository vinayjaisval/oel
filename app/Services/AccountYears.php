<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Cache;

class AccountYears
{
    public int $first;
    public int $last;
    public int $selected;

    public function __construct($year = null)
    {
        $current = now()->year;
        $this->last = max($current, (int) config('oel.accounts_year_max', 2030));
        $this->first = min($current, (int) Cache::remember('accounts.first-payment-year', 3600,
            fn () => Payment::selectRaw('YEAR(MIN(created_at)) AS first_year')->first()->first_year ?: 2020
        ));
        $this->selected = $this->valid($year) ? (int) $year : $current;
    }

    public function valid($year): bool
    {
        return (is_int($year) || is_string($year)) && preg_match('/^[0-9]{4}$/D', (string) $year)
            && $year >= $this->first && $year <= $this->last;
    }

    public function options(): array
    {
        return range($this->last, $this->first);
    }
}
