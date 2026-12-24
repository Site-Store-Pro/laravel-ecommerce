<?php

namespace App\Livewire;

use Livewire\Component;
use App\Traits\HasDateRangeFilters;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\View\View;

class ReportCustomerSpend extends Component
{
    use HasDateRangeFilters;

    public string $viewMode = 'highest'; // 'highest' or 'lowest'

    public function mount(): void
    {
        abort_unless(auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isOrderProcessor()), 403);

        $this->initializeHasDateRangeFilters();
    }

    public function setViewMode(string $mode): void
    {
        abort_unless(auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isOrderProcessor()), 403);

        $this->viewMode = $mode;
    }

    public function render(): View
    {
        abort_unless(auth()->check() && (auth()->user()->isAdmin() || auth()->user()->isOrderProcessor()), 403);
        [$start, $end] = $this->getRangeDates();

        $query = DB::table('users')
            ->join('orders', 'orders.order_user_id', '=', 'users.id')
            ->whereBetween('orders.order_date', [$start, $end])
            ->select(
                'users.id',
                'users.name',
                'users.email',
                DB::raw('count(orders.id) as orders_count'),
                DB::raw('sum(orders.order_total) as total_spend')
            )
            ->groupBy('users.id', 'users.name', 'users.email');

        if ($this->viewMode === 'highest') {
            $customers = $query->orderBy('total_spend', 'desc')->take(5)->get();
        } else {
            $customers = $query->orderBy('total_spend', 'asc')->take(5)->get();
        }

        return view('livewire.report-customer-spend', [
            'customers' => $customers,
        ]);
    }
}
