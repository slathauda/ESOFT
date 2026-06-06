<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;

class InvoicePolicy
{
    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->isCashier()) {
            return (int) $invoice->user_id === $user->id;
        }

        return true;
    }

    public function pay(User $user, Invoice $invoice): bool
    {
        if ($user->isCashier()) {
            return (int) $invoice->user_id === $user->id;
        }

        return true;
    }

    public function cancel(User $user, Invoice $invoice): bool
    {
        return $user->isSuperAdmin() || $user->isAdmin();
    }
}
