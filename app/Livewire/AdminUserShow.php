<?php

namespace App\Livewire;

use App\Enums\UserRole;
use App\Models\CmsSetting;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\User;
use App\Services\EmailTemplateService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class AdminUserShow extends Component
{
    public User $user;

    public function mount(User $user): void
    {
        abort_unless(auth()->check() && auth()->user()->isAdmin(), 403, 'Unauthorized admin access.');
        $this->user = $user;
    }

    public function sendWholesaleConfirmation(): void
    {
        abort_unless(auth()->check() && auth()->user()->isAdmin(), 403, 'Unauthorized admin access.');

        if ($this->user->role_id !== UserRole::Wholesale) {
            session()->flash('error', 'Wholesale confirmation emails can only be sent to users with the Wholesale role.');
            return;
        }

        $sent = EmailTemplateService::sendEmail(
            'registration_wholesale',
            $this->user->email,
            $this->user->name,
            [
                'customer_name'  => $this->user->name,
                'customer_email' => $this->user->email,
                'app_name'       => CmsSetting::getSiteName(),
                'year'           => date('Y'),
            ]
        );

        if ($sent) {
            session()->flash('status', "Wholesale confirmation email sent to {$this->user->email}.");
        } else {
            session()->flash('error', 'Unable to send wholesale confirmation email. Please confirm an active "Customer Registration (Wholesale)" template exists in Email Templates.');
        }
    }

    public function render(): View
    {
        $tickets = Ticket::where('user_id', $this->user->id)->latest()->get();
        $orders = Order::where('order_user_id', $this->user->id)->latest()->get();

        return view('livewire.admin-user-show', [
            'tickets' => $tickets,
            'orders' => $orders
        ]);
    }
}
