<?php

namespace App\Livewire;

use App\Enums\UserRole;
use App\Livewire\Forms\UserForm;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

#[Layout('layouts.app')]
class AdminEditUser extends Component
{
    public UserForm $form;

    #[Locked]
    public User $user;

    public int $selectedRole = 1;

    public bool $sendWholesaleConfirmationEmail = false;

    public ?int $preferred_discount_id = null;

    public bool $confirmingDelete = false;

    public function mount(User $user): void
    {
        abort_unless(auth()->check() && auth()->user()->isAdmin(), 403, 'Unauthorized admin access.');

        $this->user = $user->load(['tickets']);
        $this->form->fillFromUser($user);
        $this->selectedRole = $user->role_id->value;
        $this->preferred_discount_id = $user->preferred_discount_id;
    }

    public function save(): void
    {
        abort_unless(auth()->check() && auth()->user()->isAdmin(), 403, 'Unauthorized admin access.');

        $this->form->update($this->user);
        $this->user->forceFill(['preferred_discount_id' => $this->preferred_discount_id])->save();

        $this->user->refresh();

        session()->flash('status', 'User details updated successfully.');
    }

    public function updatedSelectedRole(int $value): void
    {
        if ($value === UserRole::Wholesale->value && $this->user->role_id !== UserRole::Wholesale) {
            $this->sendWholesaleConfirmationEmail = true;
        } elseif ($value !== UserRole::Wholesale->value) {
            $this->sendWholesaleConfirmationEmail = false;
        }
    }

    public function changeRole(): void
    {
        abort_unless(auth()->check() && auth()->user()->isAdmin(), 403, 'Unauthorized admin access.');

        if ($this->user->id === auth()->id()) {
            session()->flash('error', 'You cannot change your own role.');
            return;
        }

        $this->validate(['selectedRole' => ['required', 'in:' . implode(',', array_column(UserRole::cases(), 'value'))]]);

        $this->user->forceFill(['role_id' => $this->selectedRole])->save();
        $this->user->refresh();

        $shouldSendWholesale = $this->sendWholesaleConfirmationEmail
            && $this->user->role_id === UserRole::Wholesale;

        $this->sendWholesaleConfirmationEmail = false;

        if ($shouldSendWholesale) {
            $sent = $this->dispatchWholesaleConfirmationEmail();
            if ($sent) {
                session()->flash('status', "Role updated to {$this->user->role_id->label()} and wholesale confirmation email sent to {$this->user->email}.");
            } else {
                session()->flash('status', "Role updated to {$this->user->role_id->label()}.");
                session()->flash('error', 'Wholesale confirmation email could not be sent. Please confirm an active "Customer Registration (Wholesale)" template exists in Email Templates.');
            }
            return;
        }

        session()->flash('status', "Role updated to {$this->user->role_id->label()}.");
    }

    public function sendWholesaleConfirmation(): void
    {
        abort_unless(auth()->check() && auth()->user()->isAdmin(), 403, 'Unauthorized admin access.');

        if ($this->user->role_id !== UserRole::Wholesale) {
            session()->flash('error', 'Wholesale confirmation emails can only be sent to users with the Wholesale role.');
            return;
        }

        if ($this->dispatchWholesaleConfirmationEmail()) {
            session()->flash('status', "Wholesale confirmation email sent to {$this->user->email}.");
        } else {
            session()->flash('error', 'Unable to send wholesale confirmation email. Please confirm an active "Customer Registration (Wholesale)" template exists in Email Templates.');
        }
    }

    protected function dispatchWholesaleConfirmationEmail(): bool
    {
        return \App\Services\EmailTemplateService::sendEmail(
            'registration_wholesale',
            $this->user->email,
            $this->user->name,
            [
                'customer_name'  => $this->user->name,
                'customer_email' => $this->user->email,
                'app_name'       => \App\Models\CmsSetting::getSiteName(),
                'year'           => date('Y'),
            ]
        );
    }

    public function deleteUser(): void
    {
        abort_unless(auth()->check() && auth()->user()->isAdmin(), 403);

        if ($this->user->id === auth()->id()) {
            session()->flash('error', 'You cannot delete your own account.');
            return;
        }

        $name = $this->user->name;
        $this->user->delete();

        session()->flash('status', "User {$name} has been deleted.");

        $this->redirectRoute('admin.users', navigate: true);
    }

    public function render(): View
    {
        $preferredDiscounts = \App\Models\Discount::where('discount_type_id', 2)
            ->where('is_active', 1)
            ->orderBy('name')
            ->get();

        return view('livewire.admin-edit-user', [
            'roles' => UserRole::cases(),
            'preferredDiscounts' => $preferredDiscounts,
        ]);
    }
}
