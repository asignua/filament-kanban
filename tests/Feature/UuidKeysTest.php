<?php

declare(strict_types=1);

namespace Asignua\FilamentKanban\Tests\Feature;

use Asignua\FilamentKanban\Support\Keys;
use Asignua\FilamentKanban\Tests\Fixtures\UuidCard;
use Asignua\FilamentKanban\Tests\Fixtures\UuidCardBoard;
use Asignua\FilamentKanban\Tests\TestCase;
use Filament\Notifications\Notification;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Workbench\App\Filament\Pages\TaskBoard;
use Workbench\App\Filament\Pages\TicketBoard;
use Workbench\App\Models\Task;
use Workbench\App\Models\Ticket;
use Workbench\App\Models\User;

/**
 * UUID / ULID keys: the signed-in user (the suite also runs with FILAMENT_KANBAN_TEST_USER_KEY=uuid) and the cards.
 */
class UuidKeysTest extends TestCase
{
    public function test_the_signed_in_user_has_the_key_type_of_the_run(): void
    {
        $key = auth()->id();

        if (User::usesUuidKeys()) {
            $this->assertTrue(Str::isUuid((string) $key));
        } else {
            $this->assertIsInt($key);
        }
    }

    public function test_a_user_of_either_key_type_moves_a_ulid_card(): void
    {
        $a = Ticket::create(['title' => 'A', 'status' => 'new', 'sort' => 1]);
        $b = Ticket::create(['title' => 'B', 'status' => 'open', 'sort' => 1]);

        Livewire::test(TicketBoard::class)
            ->call('statusChanged', (string) $a->id, 'open', [], [(string) $a->id, (string) $b->id]);

        $this->assertSame('open', $a->fresh()->status);
        $this->assertSame([1, 2], [$a->fresh()->sort, $b->fresh()->sort]);
    }

    public function test_a_key_that_is_not_a_number_never_reaches_an_integer_key_column(): void
    {
        $task = Task::create(['title' => 'A', 'status' => 'todo']);

        DB::enableQueryLog();

        Livewire::test(TaskBoard::class)
            ->call('statusChanged', '01JDZ6Y7X8ABCDEFGHJKMNPQRS', 'doing', [], [])
            ->call('sortChanged', 'not-a-key', 'todo', [])
            ->mountAction('kanbanEdit', ['record' => 'nope'])
            ->assertActionNotMounted('kanbanEdit');

        $bindings = collect(DB::getQueryLog())->pluck('bindings')->flatten()->all();

        $this->assertNotContains('01JDZ6Y7X8ABCDEFGHJKMNPQRS', $bindings);
        $this->assertNotContains('not-a-key', $bindings);
        $this->assertNotContains('nope', $bindings);
        Notification::assertNotified(__('filament-kanban::filament-kanban.record_missing'));
        $this->assertSame('todo', $task->fresh()->status->value);
    }

    public function test_a_numeric_string_key_still_finds_an_integer_keyed_card(): void
    {
        $task = Task::create(['title' => 'A', 'status' => 'todo']);

        Livewire::test(TaskBoard::class)->call('statusChanged', (string) $task->id, 'doing', [], [(string) $task->id]);

        $this->assertSame('doing', $task->fresh()->status->value);
    }

    public function test_keys_from_outside(): void
    {
        $uuid = (string) Str::uuid();

        $this->assertSame(42, Keys::normalize('42'));
        $this->assertSame('-5', Keys::normalize('-5'));
        $this->assertNull(Keys::normalize(-3));
        $this->assertSame(42, Keys::normalize(42));
        $this->assertSame($uuid, Keys::normalize(' '.$uuid.' '));
        $this->assertSame('12345678901234567890', Keys::normalize('12345678901234567890'));
        $this->assertSame(PHP_INT_MAX, Keys::normalize((string) PHP_INT_MAX));
        $this->assertSame('000123', Keys::normalize('000123'));
        $this->assertSame(0, Keys::normalize('0'));
        $this->assertSame(0, Keys::normalize(0));
        $this->assertNull(Keys::normalize(''));
        $this->assertNull(Keys::normalize(['1']));
        $this->assertNull(Keys::normalize(str_repeat('a', 65)));

        $this->assertSame(7, Keys::forModel(new Task, '7'));
        $this->assertNull(Keys::forModel(new Task, $uuid));
        $this->assertSame($uuid, Keys::forModel(new UuidCard, $uuid));
        $this->assertSame('7', Keys::forModel(new UuidCard, '7'));
        $this->assertSame('7', Keys::forModel(UuidCard::class, 7));
        $this->assertSame('000123', Keys::forModel(new UuidCard, '000123'));
        $this->assertNull(Keys::forModel(new Task, '000123'));
        $this->assertSame(1_000_000_000_000_000_000, Keys::forModel(Task::class, '1000000000000000000'));
        $this->assertSame(PHP_INT_MAX, Keys::forModel(new Task, (string) PHP_INT_MAX));
        $this->assertNull(Keys::forModel(new Task, '9223372036854775808'));
        $this->assertSame(0, Keys::forModel(new Task, '0'));
        $this->assertNull(Keys::forModel(new Task, '-1'));
        $this->assertNull(Keys::forModel(new Task, -1));
        $this->assertNull(Keys::forModel(new UuidCard, ''));
        $this->assertNull(Keys::forModel(new UuidCard, ['x']));

        $this->assertTrue(Keys::same(42, '42'));
        $this->assertFalse(Keys::same(null, null));
        $this->assertFalse(Keys::same('a', 'b'));
    }

    public function test_a_19_digit_key_finds_an_integer_keyed_card(): void
    {
        $task = Task::query()->forceCreate(['id' => 1_000_000_000_000_000_000, 'title' => 'Snowflake', 'status' => 'todo']);

        Livewire::test(TaskBoard::class)->call('statusChanged', '1000000000000000000', 'doing', [], ['1000000000000000000']);

        $this->assertSame('doing', $task->fresh()->status->value);
    }

    public function test_a_zero_padded_key_of_a_string_keyed_card_stays_a_string(): void
    {
        Schema::create('review_uuid_cards', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('title');
            $table->string('status')->default('a');
            $table->unsignedInteger('sort')->nullable();
            $table->timestamps();
        });

        UuidCard::create(['id' => '123', 'title' => 'One two three', 'status' => 'a']);
        UuidCard::create(['id' => '000123', 'title' => 'Padded', 'status' => 'a']);
        UuidCard::create(['id' => '42', 'title' => 'Forty-two', 'status' => 'a']);

        DB::enableQueryLog();

        Livewire::test(UuidCardBoard::class)
            ->mountAction('kanbanEdit', ['record' => '000123'])
            ->assertSchemaStateSet(['title' => 'Padded']);

        Livewire::test(UuidCardBoard::class)
            ->mountAction('kanbanEdit', ['record' => '42'])
            ->assertSchemaStateSet(['title' => 'Forty-two']);

        $bindings = collect(DB::getQueryLog())->pluck('bindings')->flatten()->all();

        $this->assertContains('000123', $bindings);
        $this->assertContains('42', $bindings);
        $this->assertNotContains(123, $bindings, 'a string key is never bound as an int');
        $this->assertNotContains(42, $bindings, 'a string key is never bound as an int');
    }
}
