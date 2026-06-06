<?php

namespace App\Http\Controllers;

use App\Models\CashRegistry;
use App\Models\CashRegistryDenomination;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CashRegistryController extends Controller
{
    /** Query string to keep cash registry iframe (POS dialog) chrome-free across redirects. */
    protected function embedRedirectQuery(Request $request): array
    {
        return $request->boolean('embed') ? ['embed' => 1] : [];
    }

    // Sri Lankan Rupee denominations
    const DENOMINATIONS = [
        'note' => [5000, 2000, 1000, 500, 100, 50, 20],
        'coin' => [10, 5, 2, 1],
    ];

    /**
     * Auto-close any open registries from previous days for the given user.
     * Returns true if any registry was auto-closed.
     */
    private function autoCloseStaleRegistries(User $user): bool
    {
        $stale = $user->cashRegistries()
            ->where('status', 'open')
            ->whereDate('registry_date', '<', today())
            ->get();

        if ($stale->isEmpty()) {
            return false;
        }

        foreach ($stale as $registry) {
            $registry->update([
                'closing_balance' => $registry->expectedClosingBalance(),
                'status'          => 'closed',
                'note'            => trim(($registry->note ? $registry->note . "\n" : '') . 'Auto-closed by system (not closed before next day).'),
                'closed_at'       => $registry->registry_date->endOfDay(),
            ]);
        }

        return true;
    }

    public function index()
    {
        $user = auth()->user();

        if ($this->autoCloseStaleRegistries($user)) {
            return redirect()->route('cash-registry.create', $this->embedRedirectQuery(request()))
                ->with('warning', 'Your previous cash registry was not closed and has been automatically closed by the system. Please open a new registry for today.');
        }

        $registry = $user->todayRegistry();

        if (! $registry) {
            return redirect()->route('cash-registry.create', $this->embedRedirectQuery(request()));
        }

        $cashSales = $registry->cashSalesTotal();
        $expected = $registry->expectedClosingBalance();

        return view('cash-registry.index', compact('registry', 'cashSales', 'expected'));
    }

    public function create()
    {
        $user = auth()->user();

        $this->autoCloseStaleRegistries($user);

        // Redirect if already opened today
        if ($user->todayRegistry()) {
            return redirect()->route('cash-registry.index', $this->embedRedirectQuery(request()));
        }

        return view('cash-registry.create');
    }

    public function store(Request $request)
    {
        $user = auth()->user();

        if ($user->todayRegistry()) {
            return redirect()->route('cash-registry.index', $this->embedRedirectQuery($request))
                ->with('warning', 'Cash registry already opened for today.');
        }

        $request->validate([
            'opening_balance' => 'required|numeric|min:0',
        ]);

        CashRegistry::create([
            'user_id' => $user->id,
            'registry_date' => today(),
            'opening_balance' => $request->opening_balance,
            'status' => 'open',
            'opened_at' => now(),
        ]);

        return redirect()->route('cash-registry.index', $this->embedRedirectQuery($request))
            ->with('success', 'Cash registry opened successfully. You can now create invoices.');
    }

    public function close(CashRegistry $registry)
    {
        abort_unless($registry->user_id === auth()->id(), 403);
        abort_if($registry->isClosed(), 403, 'Registry is already closed.');

        $cashSales = $registry->cashSalesTotal();
        $expected = $registry->expectedClosingBalance();

        return view('cash-registry.close', compact('registry', 'cashSales', 'expected'));
    }

    public function update(Request $request, CashRegistry $registry)
    {
        abort_unless($registry->user_id === auth()->id(), 403);
        abort_if($registry->isClosed(), 403, 'Registry is already closed.');

        $request->validate([
            'denominations' => 'required|array',
            'denominations.*.type' => 'required|in:note,coin',
            'denominations.*.value' => 'required|numeric',
            'denominations.*.count' => 'required|integer|min:0',
            'note' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($request, $registry) {
            $closingBalance = 0;

            $registry->denominations()->delete();

            foreach ($request->denominations as $denom) {
                $count = (int) $denom['count'];
                $value = (float) $denom['value'];
                $amount = $count * $value;

                if ($count === 0) {
                    continue;
                }

                CashRegistryDenomination::create([
                    'cash_registry_id' => $registry->id,
                    'denomination' => $value,
                    'denomination_type' => $denom['type'],
                    'count' => $count,
                    'amount' => $amount,
                ]);

                $closingBalance += $amount;
            }

            $registry->update([
                'closing_balance' => $closingBalance,
                'status' => 'closed',
                'note' => $request->note,
                'closed_at' => now(),
            ]);
        });

        return redirect()->route('cash-registry.show', [
            'registry' => $registry,
            'embed' => $request->query('embed'),
        ])
            ->with('success', 'Cash registry closed successfully.');
    }

    public function show(CashRegistry $registry)
    {
        $user = auth()->user();

        // Cashiers can only see their own registry; admins can see all
        if ($user->isCashier()) {
            abort_unless($registry->user_id === $user->id, 403);
        }

        $registry->load(['denominations', 'user']);

        $notes = $registry->denominations->where('denomination_type', 'note')->sortByDesc('denomination');
        $coins = $registry->denominations->where('denomination_type', 'coin')->sortByDesc('denomination');

        $cashSales = $registry->cashSalesTotal();
        $expected = $registry->expectedClosingBalance();
        $discrepancy = $registry->isClosed() ? $registry->discrepancy() : null;

        return view('cash-registry.show', compact(
            'registry', 'notes', 'coins', 'cashSales', 'expected', 'discrepancy'
        ));
    }
}
