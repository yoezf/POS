<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PicksOutlet;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Services\SaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Running costs of an outlet by month: add, delete, and the total per category. */
class ExpenseController extends Controller
{
    use PicksOutlet;

    public function index(Request $request)
    {
        $outlet = $this->pickOutlet($request);
        $month = preg_match('/^\d{4}-\d{2}$/', (string) $request->input('bulan')) ? Carbon::createFromFormat('Y-m-d', $request->input('bulan') . '-01')->startOfDay() : today()->startOfMonth();
        $rows = Expense::with('category', 'user')->where('outlet_id', $outlet->id)
            ->whereBetween('spent_on', [$month->copy()->startOfDay(), $month->copy()->endOfMonth()->endOfDay()])
            ->orderByDesc('spent_on')->orderByDesc('id')->get();

        return view('expenses.index', [
            'outlet' => $outlet, 'outlets' => $this->myOutlets($request), 'month' => $month, 'rows' => $rows,
            'byCategory' => $rows->groupBy('category_id')->map(fn ($g) => (object) ['name' => $g->first()->category->name, 'total' => $g->sum('amount')])->sortByDesc('total')->values(),
            'categories' => ExpenseCategory::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, SaleService $sales)
    {
        $outlet = $this->pickOutlet($request);
        $data = $request->validate([
            'category_id' => ['required', Rule::exists('expense_categories', 'id')],
            'spent_on' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'note' => ['nullable', 'string', 'max:255'],
        ], ['amount.gt' => 'Nominal harus lebih dari nol.', 'spent_on.before_or_equal' => 'Tanggal tidak boleh di masa depan.']);

        $shiftId = null;
        if ($request->boolean('from_drawer')) {
            // Cash that left the drawer is part of the open shift: its expected cash drops by this much.
            $shiftId = $sales->openShiftOf($outlet->id)?->id
                ?? throw ValidationException::withMessages(['from_drawer' => 'Tidak ada shift yang sedang buka di outlet ini. Hapus centang "dari laci kasir".']);
        }
        Expense::create($data + ['outlet_id' => $outlet->id, 'user_id' => $request->user()->id, 'shift_id' => $shiftId, 'from_drawer' => $shiftId !== null]);
        return redirect()->route('expenses.index', ['outlet' => $outlet->id, 'bulan' => substr($data['spent_on'], 0, 7)])->with('ok', 'Pengeluaran dicatat.');
    }

    public function destroy(Request $request, Expense $expense)
    {
        abort_unless(in_array($expense->outlet_id, $request->user()->outletIds(), true), 404);
        $expense->delete();
        return back()->with('ok', 'Pengeluaran dihapus.');
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:50', Rule::unique('expense_categories', 'name')]], ['name.unique' => 'Kategori itu sudah ada.']);
        ExpenseCategory::create($data);
        return back()->with('ok', 'Kategori ditambahkan.');
    }
}
