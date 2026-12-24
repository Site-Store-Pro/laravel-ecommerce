<?php

namespace App\Livewire;

use App\Models\Order;
use App\Services\CurrencyService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.public')]
class CheckoutSuccess extends Component
{
    public Order $order;

    public function mount(string $external_id): void
    {
        $this->order = Order::with(['details', 'user', 'statusList'])
            ->where('order_external_id', $external_id)
            ->firstOrFail();
    }

    public function render(): View
    {
        $customerCountry = $this->order->user?->shipping_countrycode ?? 'US';

        $gaEcommerceData = null;
        if (\App\Services\GoogleAnalyticsService::isEnabled()) {
            $gaEcommerceData = \App\Services\GoogleAnalyticsService::formatOrder($this->order);
        }

        $user = auth()->user();
        $canViewCustomerPii = ($user && ($user->id === $this->order->order_user_id || $user->isAdmin() || $user->isOrderProcessor()))
            || in_array($this->order->order_external_id, session('recent_checkout_orders', []), true);

        return view('livewire.checkout-success', [
            'currencySymbol'     => CurrencyService::symbol(),
            'taxLabel'           => CurrencyService::taxLabel($customerCountry),
            'vatInclusive'       => CurrencyService::isVatInclusive(),
            'crossBorder'        => CurrencyService::isCrossBorderExport($customerCountry),
            'vatEmbed'           => CurrencyService::isVatInclusive() && !CurrencyService::isCrossBorderExport($customerCountry)
                ? CurrencyService::extractVat(
                    (float)$this->order->order_subtotal,
                    CurrencyService::merchantVatRate()
                )
                : 0.0,
            'gaEcommerceData'    => $gaEcommerceData,
            'canViewCustomerPii' => $canViewCustomerPii,
        ]);
    }
}
