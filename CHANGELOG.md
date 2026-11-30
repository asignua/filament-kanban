# Changelog

All notable changes to `asignua/filament-kanban` are documented here.

## v1.4.0 - 2026-11-30

- UUID / ULID keys: a card key from the browser that cannot belong to the board's model (a non-numeric string on an integer-keyed model) now finds no card instead of being sent to the integer column (PostgreSQL failed such a query). Numeric strings still find integer-keyed cards (also 19-digit ones up to PHP_INT_MAX); a string-keyed card's key is never cast to int, so "000123" and "42" find exactly that card (PostgreSQL would fail an int against a varchar / uuid column); UUID / ULID cards work as before.
- New `Support\Keys` (`same()`, `normalize()`, `forModel()`) for comparing and validating record keys in your own hooks: `forModel()` gives a key that fits the model (an int only for an integer key), `normalize()` reads a stored key back (an int only for the canonical form of an integer: "42" and "0", not "000123").
- The test suite also runs with a UUID-keyed user model (`FILAMENT_KANBAN_TEST_USER_KEY=uuid`, an extra CI job). No migration, nothing to change in an existing install.

## v1.3.0 - 2026-11-10

- Requires Filament ^5.11.2; no deprecated Filament API was in use, so no code changes.
- Laravel 13 deprecations: the workbench panel uses `PreventRequestForgery` (with a `VerifyCsrfToken` fallback for Laravel 12). Laravel 12 is still supported.

## v1.2.0 - 2026-11-03
- Real-time board updates (opt-in, `FILAMENT_KANBAN_REALTIME`; `null` = on when the broadcaster is reverb / pusher / ably). A move, reorder or edit broadcasts `Events\KanbanBoardChanged` (ids and change type only, `ShouldBroadcastNow` + after commit) on a private channel per board; other open copies refresh once per burst (500 ms debounce). The author's own copy ignores its echo. During a drag or while a modal is open the board is not re-rendered: a translatable "Board changed" notice with a Refresh button appears instead. The channel is authorised by the board's `canAccess()` plus an optional `Realtime::authorizeUsing()` rule. Echo can come from the plugin, Filament or the host (`realtime.echo`). Off, nothing changes: no event, no listener, no extra markup, no polling.
- The browser's websocket address resolves per field: `FILAMENT_KANBAN_WS_HOST` / `_PORT` / `_SCHEME`, then Laravel's `VITE_REVERB_HOST` / `_PORT` / `_SCHEME`, then Filament's `filament.broadcasting.echo` (`wsHost`, `wsPort` / `wssPort`, `forceTLS`), then the page itself. Fixes Echo connecting to `localhost:80` when another asign plugin's hook ran first and this one had no client address.
- Weak polling fallback: pusher-js can end up `failed` for good after a couple of abrupt drops (a Reverb restart), and the board silently stopped updating. While the connection is `failed` / `unavailable` the board refreshes every `realtime.fallback_poll` seconds (`FILAMENT_KANBAN_FALLBACK_POLL`, default 60, `0` = off; hidden tabs skipped), and does one catch-up refresh when the connection is back. The initial connect triggers nothing. The board also removes its `kanban-board-changed` listener when it leaves the page.
- New config file `config/filament-kanban.php`; translation keys `board_changed`, `board_refresh`; `broadcastKanbanChange()` for your own create / delete actions.

## v1.1.1 - 2026-11-01
- Lighter cards: a card no longer renders a pair of Livewire morph markers for every optional part it does not use (one dynamic title tag instead of an `@if` chain, the lock hint and `data-locked` as echoes, description / badges / extras behind one condition). A 125-card board went from 89 KB to 66 KB of HTML (500 cards: 312 KB to 218 KB), and so did every Livewire update after a drag. The markup a card produces is the same. The snapshot never held the cards (about 1 KB at any size); `PageWeightTest` keeps it that way.
- Docs: the migration section from `mokhosh/filament-kanban` now has a full API mapping table; `MokhoshMigrationTest` runs a board written as their README shows it (public hooks, hand-built `records()` / `statuses()`).
- Docs: the Free-vs-Pro table leads with the workflow designer, transition rules, WIP limits, totals and several boards.
- Fix: the "Show more" spinner of a lazy column sent `loadMoreRecords(@js(...))` to the browser uncompiled, so Alpine logged an expression error on every click. Verified on Filament 5.11.0.

## v1.1.0 - 2026-10-25
- Lazy columns (opt-in): `protected ?int $recordsPerColumn` or `recordsPerColumn(KanbanColumn)` makes a column load one page of cards with a "Show more" button (`loadMoreRecords()`). The header badge shows the column's total (search applied). Default `null` loads everything as before; a board that overrides `records()` is never paged.
- Dropping a card into a lazy column places it right behind the last loaded card (works with tied / NULL positions and custom write hooks) and widens the page by one. `PositionWriter` renumbers with bulk CASE updates and orders NULL positions first on every database.
- New seams: `filteredRecordsQuery()`, `columnRecordsQuery()`, `KanbanColumn::total()` / `hiddenCount()` / `withTotal()`. Translation keys `show_more`, `hidden_count`.

## v1.0.1 - 2026-10-12

- Docs: screenshots, cover and a workbench demo.

## v1.0.0 - 2026-10-09

First release.

- `Pages\KanbanBoard` and `Pages\KanbanResourcePage`, both built from the trait `Concerns\InteractsWithKanban`.
- Columns from an enum (`Concerns\IsKanbanStatus`, `HasLabel` / `HasColor` / `HasIcon` honoured) or from an overridden `statuses()`.
- Drag and drop with the SortableJS that Filament already ships; hooks `onStatusChanged()` / `onSortChanged()` with mokhosh-compatible signatures, writing status and order in a transaction.
- Order is saved for the visible cards only; cards hidden by search or filters keep their slots.
- `onRecordTransitioned()` single write hook (receives the transition modal's answers; default = `onStatusChanged()` + `onTransitionConfirmed()`) and `currentTransitionData()`.
- Transition modal (`columnTransitionSchema()`), authorization (`canMove()`, policy `update` by default), per-card lock (`isRecordDraggable()`), before-move validation (`validateMove()`).
- Collapsible columns that still accept drops, empty-column hint, recently-updated flash, debounced search, mobile scroll-snap.
- Edit modal / slide-over (`getEditModalFormSchema()`, `editRecord()`) or a card that links (`recordUrl()`).
- Int, UUID and ULID keys; spatie/eloquent-sortable style models (`ordered()` / `setNewOrder()`) still work.
- Slots for add-ons: toolbar, column header, card badges, card footer, card classes, column meta, query modification.
- `make:kanban`, `filament-kanban:install`.
- Translations: English, Ukrainian, German, Spanish, French, Italian, Dutch, Polish, Brazilian Portuguese, Turkish. Laravel Boost guidelines.
