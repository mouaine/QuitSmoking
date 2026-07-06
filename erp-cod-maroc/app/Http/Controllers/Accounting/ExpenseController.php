<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\AccountingExpense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function index(Request $request): View
    {
        $expenses = AccountingExpense::with('creator')
            ->when($request->filled('category'), fn ($q) => $q->where('category', $request->category))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('expense_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('expense_date', '<=', $request->date_to))
            ->latest('expense_date')
            ->paginate(20)
            ->withQueryString();

        return view('accounting.expenses.index', compact('expenses'));
    }

    public function create(): View
    {
        return view('accounting.expenses.form', ['expense' => new AccountingExpense]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;

        AccountingExpense::create($data);

        return redirect()->route('accounting.expenses.index')->with('success', 'Dépense enregistrée.');
    }

    public function edit(AccountingExpense $expense): View
    {
        return view('accounting.expenses.form', compact('expense'));
    }

    public function update(Request $request, AccountingExpense $expense): RedirectResponse
    {
        $expense->update($this->validated($request));

        return redirect()->route('accounting.expenses.index')->with('success', 'Dépense mise à jour.');
    }

    public function destroy(AccountingExpense $expense): RedirectResponse
    {
        $expense->delete();

        return redirect()->route('accounting.expenses.index')->with('success', 'Dépense supprimée.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'label' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:produit,publicite,livraison,salaire,autre'],
            'amount' => ['required', 'numeric', 'min:0'],
            'expense_date' => ['required', 'date'],
            'note' => ['nullable', 'string'],
        ]);
    }
}
