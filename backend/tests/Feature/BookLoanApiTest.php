<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookLoan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookLoanApiTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->token = $this->user->createToken('test-token')->plainTextToken;
    }

    public function test_unauthenticated_requests_to_loan_endpoints_return_401(): void
    {
        $book = Book::factory()->create(['stock' => 2]);
        $loan = BookLoan::create([
            'user_id' => $this->user->id,
            'book_id' => $book->id,
            'borrowed_at' => now(),
            'returned_at' => null,
        ]);

        $this->getJson('/api/loans')->assertStatus(401);
        $this->postJson("/api/books/{$book->id}/borrow")->assertStatus(401);
        $this->postJson("/api/loans/{$loan->id}/return")->assertStatus(401);
    }

    public function test_authenticated_user_can_borrow_available_book_and_decrements_stock(): void
    {
        $book = Book::factory()->create(['stock' => 3]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->token,
        ])->postJson("/api/books/{$book->id}/borrow");

        $response->assertStatus(201)
            ->assertJsonStructure([
                'message',
                'data' => [
                    'id',
                    'user_id',
                    'book_id',
                    'borrowed_at',
                    'returned_at',
                    'book' => ['id', 'title', 'author', 'isbn', 'stock'],
                ],
            ])
            ->assertJsonPath('data.user_id', $this->user->id)
            ->assertJsonPath('data.book_id', $book->id)
            ->assertJsonPath('data.returned_at', null)
            ->assertJsonPath('data.book.stock', 2);

        $this->assertDatabaseHas('book_loans', [
            'user_id' => $this->user->id,
            'book_id' => $book->id,
            'returned_at' => null,
        ]);
        $this->assertSame(2, $book->fresh()->stock);
    }

    public function test_fourth_active_borrow_request_by_same_user_is_rejected_with_422(): void
    {
        $books = Book::factory()->count(4)->create(['stock' => 5]);

        foreach ($books->take(3) as $book) {
            BookLoan::create([
                'user_id' => $this->user->id,
                'book_id' => $book->id,
                'borrowed_at' => now(),
                'returned_at' => null,
            ]);
        }

        $fourthBook = $books->last();

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->token,
        ])->postJson("/api/books/{$fourthBook->id}/borrow");

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);

        $this->assertDatabaseMissing('book_loans', [
            'user_id' => $this->user->id,
            'book_id' => $fourthBook->id,
        ]);
        $this->assertSame(5, $fourthBook->fresh()->stock);
    }

    public function test_borrowing_out_of_stock_book_is_rejected_with_422(): void
    {
        $book = Book::factory()->create(['stock' => 0]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->token,
        ])->postJson("/api/books/{$book->id}/borrow");

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);

        $this->assertDatabaseMissing('book_loans', [
            'user_id' => $this->user->id,
            'book_id' => $book->id,
        ]);
        $this->assertSame(0, $book->fresh()->stock);
    }

    public function test_borrowing_same_book_twice_while_still_active_is_rejected_with_422(): void
    {
        $book = Book::factory()->create(['stock' => 4]);

        BookLoan::create([
            'user_id' => $this->user->id,
            'book_id' => $book->id,
            'borrowed_at' => now(),
            'returned_at' => null,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->token,
        ])->postJson("/api/books/{$book->id}/borrow");

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);

        $this->assertSame(
            1,
            BookLoan::where('user_id', $this->user->id)
                ->where('book_id', $book->id)
                ->whereNull('returned_at')
                ->count()
        );
        $this->assertSame(4, $book->fresh()->stock);
    }

    public function test_authenticated_user_can_list_own_loans(): void
    {
        $otherUser = User::factory()->create();
        $book1 = Book::factory()->create(['stock' => 2]);
        $book2 = Book::factory()->create(['stock' => 2]);

        BookLoan::create([
            'user_id' => $this->user->id,
            'book_id' => $book1->id,
            'borrowed_at' => now(),
            'returned_at' => null,
        ]);
        BookLoan::create([
            'user_id' => $otherUser->id,
            'book_id' => $book2->id,
            'borrowed_at' => now(),
            'returned_at' => null,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->token,
        ])->getJson('/api/loans');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.book_id', $book1->id);
    }

    public function test_authenticated_user_can_return_active_loan_and_increments_stock(): void
    {
        $book = Book::factory()->create(['stock' => 2]);
        $loan = BookLoan::create([
            'user_id' => $this->user->id,
            'book_id' => $book->id,
            'borrowed_at' => now()->subDay(),
            'returned_at' => null,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->token,
        ])->postJson("/api/loans/{$loan->id}/return");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $loan->id)
            ->assertJsonPath('data.book.stock', 3);

        $this->assertNotNull($loan->fresh()->returned_at);
        $this->assertSame(3, $book->fresh()->stock);
    }

    public function test_returning_already_returned_loan_is_rejected_with_422(): void
    {
        $book = Book::factory()->create(['stock' => 3]);
        $loan = BookLoan::create([
            'user_id' => $this->user->id,
            'book_id' => $book->id,
            'borrowed_at' => now()->subDays(2),
            'returned_at' => now()->subDay(),
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->token,
        ])->postJson("/api/loans/{$loan->id}/return");

        $response->assertStatus(422)
            ->assertJsonStructure(['message', 'errors']);

        $this->assertSame(3, $book->fresh()->stock);
    }

    public function test_returning_another_users_loan_is_rejected_with_403(): void
    {
        $otherUser = User::factory()->create();
        $book = Book::factory()->create(['stock' => 2]);
        $loan = BookLoan::create([
            'user_id' => $otherUser->id,
            'book_id' => $book->id,
            'borrowed_at' => now(),
            'returned_at' => null,
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer '.$this->token,
        ])->postJson("/api/loans/{$loan->id}/return");

        $response->assertStatus(403);
        $this->assertNull($loan->fresh()->returned_at);
        $this->assertSame(2, $book->fresh()->stock);
    }
}
