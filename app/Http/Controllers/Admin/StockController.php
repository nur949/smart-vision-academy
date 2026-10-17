<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\StockMovement;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Stock levels, manual adjustments and the movement ledger. */
class StockController extends Controller
{
    public function index(Request $request)
    {
        $query = Book::query();
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($w) => $w->where('title', 'like', "%$q%")->orWhere('sku', 'like', "%$q%")->orWhere('isbn', 'like', "%$q%"));
        }
        $books = $query->orderBy('stock')->get();
        if ($request->get('filter') === 'low') {
            $books = $books->filter->isLowStock();
        }
        if ($request->get('export')) {
            $rows = $books->map(fn ($b) => [$b->sku, $b->isbn, $b->title, $b->stock, $b->lowStockLevel(), $b->sold_count, $b->price()]);
            return Spreadsheet::download('stock-'.now()->format('Y-m-d'), ['SKU', 'ISBN', 'Title', 'Stock', 'Low stock level', 'Sold', 'Price'], $rows, $request->get('export') === 'xlsx' ? 'xlsx' : 'csv');
        }
        $movements = StockMovement::with(['book', 'user'])->latest()->limit(30)->get();
        return view('admin.stock.index', compact('books', 'movements'));
    }

    public function adjust(Request $request)
    {
        $data = $request->validate([
            'book_id' => 'required|exists:books,id',
            'mode' => 'required|in:add,remove,set',
            'quantity' => 'required|integer|min:0|max:100000',
            'reason' => ['required', Rule::in(['purchase', 'adjustment', 'damage', 'return'])],
            'note' => 'nullable|string|max:200',
        ]);
        $book = Book::findOrFail($data['book_id']);
        $change = match ($data['mode']) {
            'add' => $data['quantity'],
            'remove' => -$data['quantity'],
            'set' => $data['quantity'] - $book->stock,
        };
        if ($change === 0) {
            return back()->with('error', 'No change to record.');
        }
        $book->adjustStock($change, $data['reason'], null, $data['note'] ?? null);
        ActivityLog::record('stock.adjust', $book, "Stock of {$book->title} changed by {$change} to {$book->stock} (".StockMovement::REASONS[$data['reason']].')');
        return back()->with('success', "Stock updated: {$book->title} now has {$book->stock}.");
    }
}
