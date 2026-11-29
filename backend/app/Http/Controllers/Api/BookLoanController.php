<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookLoan;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookLoanController extends Controller
{
    private const MAX_ACTIVE_LOANS = 3;

    /**
     * List all loans belonging to the authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $loans = BookLoan::with('book:id,title,author,isbn,stock')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('borrowed_at')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'message' => 'Daftar peminjaman berhasil diambil.',
            'data' => $loans,
        ], 200);
    }

    /**
     * Borrow a single copy of a book while enforcing active quota, duplicate check, and stock.
     */
    public function borrow(Request $request, Book $book): JsonResponse
    {
        $loan = DB::transaction(function () use ($request, $book) {
            // Lock both user and book rows to serialize concurrent quota and stock checks.
            $user = User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $lockedBook = Book::whereKey($book->id)->lockForUpdate()->firstOrFail();

            $hasActiveSameBook = BookLoan::where('user_id', $user->id)
                ->where('book_id', $lockedBook->id)
                ->whereNull('returned_at')
                ->exists();

            if ($hasActiveSameBook) {
                throw ValidationException::withMessages([
                    'book' => ['Anda masih memiliki peminjaman aktif untuk buku ini.'],
                ]);
            }

            $activeLoansCount = BookLoan::where('user_id', $user->id)
                ->whereNull('returned_at')
                ->count();

            if ($activeLoansCount >= self::MAX_ACTIVE_LOANS) {
                throw ValidationException::withMessages([
                    'loan' => ['Maksimal 3 peminjaman aktif per pengguna telah tercapai.'],
                ]);
            }

            if ($lockedBook->stock < 1) {
                throw ValidationException::withMessages([
                    'book' => ['Stok buku sedang habis.'],
                ]);
            }

            $lockedBook->decrement('stock');

            $createdLoan = BookLoan::create([
                'user_id' => $user->id,
                'book_id' => $lockedBook->id,
                'borrowed_at' => now(),
                'returned_at' => null,
            ]);

            return $createdLoan->load('book:id,title,author,isbn,stock');
        });

        return response()->json([
            'message' => 'Buku berhasil dipinjam.',
            'data' => $loan,
        ], 201);
    }

    /**
     * Return an active loan owned by the authenticated user and restore book stock.
     */
    public function returnBook(Request $request, BookLoan $loan): JsonResponse
    {
        if ($loan->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Anda tidak memiliki akses untuk mengembalikan peminjaman ini.',
            ], 403);
        }

        $returnedLoan = DB::transaction(function () use ($request, $loan) {
            $lockedLoan = BookLoan::whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if ($lockedLoan->user_id !== $request->user()->id) {
                abort(403, 'Anda tidak memiliki akses untuk mengembalikan peminjaman ini.');
            }

            if ($lockedLoan->returned_at !== null) {
                throw ValidationException::withMessages([
                    'loan' => ['Peminjaman ini sudah dikembalikan sebelumnya.'],
                ]);
            }

            $lockedBook = Book::whereKey($lockedLoan->book_id)->lockForUpdate()->firstOrFail();

            $lockedLoan->update(['returned_at' => now()]);
            $lockedBook->increment('stock');

            return $lockedLoan->fresh()->load('book:id,title,author,isbn,stock');
        });

        return response()->json([
            'message' => 'Buku berhasil dikembalikan.',
            'data' => $returnedLoan,
        ], 200);
    }
}
