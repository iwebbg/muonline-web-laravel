<?php

namespace App\Console\Commands;

use App\Game\Contracts\ItemCodec;
use App\Models\CreditItemExchange;
use App\Models\MarketListing;
use App\Models\WebStorageItem;
use App\WebStorage\ItemStorageLocation;
use App\WebStorage\WebStorageItemStatus;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

#[Signature('web-storage:restore-overwritten-inventory-withdrawals
    {--apply : Return the lost items to the website; without it the command only reports}
    {--batch-gap=60 : Seconds between two withdrawals of one character that still count as one batch}')]
#[Description('Return web storage items that an inventory withdrawal overwrote in bag slot 0')]
/**
 * Returns items lost by the bag slot 0 overwrite of the 97d+99i, 1.0M and MuEMU inventory deposit.
 *
 * Every 1x1 withdrawal into a character inventory was written over bag slot 0, so of one batch
 * only the newest item reached the game. A withdrawn record whose serial exists nowhere in the
 * game's inventories and warehouses, nor on the website, never arrived and is made available again.
 * The newest record of each batch stays withdrawn: its item did arrive, and a later batch or the
 * player may have removed it since. Items overwritten in bag slot 0 cannot be told apart from items
 * the player used, so they are only reported.
 */
final class RestoreOverwrittenInventoryWithdrawals extends Command
{
    /**
     * Serial values the games use for items without a unique serial.
     */
    private const UNUSABLE_SERIALS = ['', '00000000', 'FFFFFFFF'];

    /**
     * Reports, and with --apply restores, every lost inventory withdrawal.
     */
    public function handle(DatabaseManager $database, ItemCodec $codec): int
    {
        $withdrawals = WebStorageItem::query()
            ->where('status', WebStorageItemStatus::Withdrawn)
            ->where('withdrawal_location', ItemStorageLocation::Inventory)
            ->orderBy('account_id')
            ->orderBy('withdrawal_character_name')
            ->orderBy('id')
            ->get();

        if ($withdrawals->isEmpty()) {
            $this->components->info('No inventory withdrawals were found.');

            return self::SUCCESS;
        }

        $slotBytes = strlen((string) $withdrawals->first()->item_binary);
        $knownSerials = $this->gameSerials($database->connection('game'), $codec, $slotBytes)
            + $this->websiteSerials($codec);
        $apply = (bool) $this->option('apply');
        $rows = [];
        $restored = 0;

        foreach ($this->batches($withdrawals, max(0, (int) $this->option('batch-gap'))) as $batch) {
            $newestId = $batch->max('id');

            foreach ($batch as $withdrawal) {
                $serial = $this->serialOf($codec, (string) $withdrawal->item_binary);
                $decision = $this->decisionFor($withdrawal, $serial, $knownSerials, $newestId);

                if ($decision === 'restore' && $apply) {
                    $decision = $this->restore($withdrawal) ? 'restored' : 'conflict';
                    $restored += $decision === 'restored' ? 1 : 0;
                }

                $rows[] = [
                    $withdrawal->id,
                    $withdrawal->account_id,
                    $withdrawal->withdrawal_character_name,
                    $withdrawal->item_snapshot['name'] ?? '?',
                    $serial ?? '-',
                    $withdrawal->withdrawn_at?->format('Y-m-d H:i:s'),
                    $decision,
                ];
            }
        }

        $this->table(['ID', 'Account', 'Character', 'Item', 'Serial', 'Withdrawn at', 'Decision'], $rows);
        $toRestore = count(array_filter($rows, static fn (array $row): bool => $row[6] === 'restore'));

        if ($apply) {
            $this->components->info("Restored {$restored} items to the website.");
        } else {
            $this->components->warn("{$toRestore} items can be restored. Run again with --apply to restore them.");
        }

        return self::SUCCESS;
    }

    /**
     * Groups withdrawals of one character into batches separated by more than the gap.
     *
     * @param  Collection<int, WebStorageItem>  $withdrawals
     * @return list<Collection<int, WebStorageItem>>
     */
    private function batches(Collection $withdrawals, int $gapSeconds): array
    {
        $batches = [];
        $current = null;
        $previous = null;

        foreach ($withdrawals as $withdrawal) {
            $sameCharacter = $previous !== null
                && $previous->account_id === $withdrawal->account_id
                && $previous->withdrawal_character_name === $withdrawal->withdrawal_character_name;
            $withinGap = $sameCharacter
                && $previous->withdrawn_at !== null
                && $withdrawal->withdrawn_at !== null
                && abs($withdrawal->withdrawn_at->getTimestamp() - $previous->withdrawn_at->getTimestamp()) <= $gapSeconds;

            if (! $withinGap) {
                $current = collect();
                $batches[] = $current;
            }

            $current->push($withdrawal);
            $previous = $withdrawal;
        }

        return $batches;
    }

    /**
     * Decides what happens to one withdrawn record.
     *
     * @param  array<string, true>  $knownSerials
     */
    private function decisionFor(WebStorageItem $withdrawal, ?string $serial, array $knownSerials, int $newestId): string
    {
        $present = $serial !== null && isset($knownSerials[$serial]);

        if ($withdrawal->id === $newestId) {
            return $present ? 'newest_in_batch' : 'newest_in_batch_missing';
        }

        if ($serial === null) {
            return 'no_unique_serial';
        }

        return $present ? 'present' : 'restore';
    }

    /**
     * Returns the record to the website when it is still withdrawn and no other record holds its item.
     */
    private function restore(WebStorageItem $withdrawal): bool
    {
        return DB::transaction(function () use ($withdrawal): bool {
            $locked = WebStorageItem::query()->lockForUpdate()->find($withdrawal->getKey());

            if ($locked === null
                || $locked->status !== WebStorageItemStatus::Withdrawn
                || WebStorageItem::query()->where('escrow_key', $locked->item_fingerprint)->exists()) {
                return false;
            }

            $locked->forceFill([
                'status' => WebStorageItemStatus::Available,
                'escrow_key' => $locked->item_fingerprint,
                'withdrawal_location' => null,
                'withdrawal_character_name' => null,
                'withdrawn_at' => null,
                'last_sync_error' => null,
            ])->save();

            Log::warning('A web storage item lost by the inventory slot 0 overwrite was restored.', [
                'web_storage_item_id' => $locked->getKey(),
                'account_id' => $locked->account_id,
            ]);

            return true;
        });
    }

    /**
     * Collects the serial of every item in the game's character inventories and warehouses.
     *
     * @return array<string, true>
     */
    private function gameSerials(Connection $connection, ItemCodec $codec, int $slotBytes): array
    {
        $schema = $connection->getSchemaBuilder();
        $serials = [];
        $sources = [];

        foreach (['Character', 'warehouse', 'ExtWarehouse'] as $table) {
            if (! $schema->hasTable($table)) {
                continue;
            }

            $columns = array_values(array_filter(
                $schema->getColumnListing($table),
                static fn (string $column): bool => $table === 'Character'
                    ? strtolower($column) === 'inventory'
                    : str_starts_with(strtolower($column), 'items'),
            ));

            if ($columns !== []) {
                $sources[$table] = $columns;
            }
        }

        foreach ($sources as $table => $columns) {
            foreach ($connection->table($table)->select($columns)->cursor() as $row) {
                foreach ($columns as $column) {
                    $blob = $this->bytes($row->{$column} ?? null);

                    for ($offset = 0; $offset + $slotBytes <= strlen($blob); $offset += $slotBytes) {
                        $serial = $this->serialOf($codec, substr($blob, $offset, $slotBytes));

                        if ($serial !== null) {
                            $serials[$serial] = true;
                        }
                    }
                }
            }
        }

        return $serials;
    }

    /**
     * Collects serials the website still holds or that an item exchange consumed in the game.
     *
     * @return array<string, true>
     */
    private function websiteSerials(ItemCodec $codec): array
    {
        $serials = [];
        $binaries = WebStorageItem::query()
            ->whereIn('status', [
                WebStorageItemStatus::Storing,
                WebStorageItemStatus::Available,
                WebStorageItemStatus::WithdrawalPending,
            ])
            ->get(['id', 'item_binary'])
            ->pluck('item_binary')
            ->merge(MarketListing::query()->whereNotNull('escrow_key')->get(['id', 'item_binary'])->pluck('item_binary'));

        foreach ($binaries as $binary) {
            $serial = $this->serialOf($codec, (string) $binary);

            if ($serial !== null) {
                $serials[$serial] = true;
            }
        }

        foreach (CreditItemExchange::query()->get(['id', 'items_snapshot']) as $exchange) {
            foreach ($exchange->items_snapshot ?? [] as $item) {
                $serial = strtoupper((string) ($item['serial'] ?? ''));

                if (! in_array($serial, self::UNUSABLE_SERIALS, true)) {
                    $serials[$serial] = true;
                }
            }
        }

        return $serials;
    }

    /**
     * Returns the unique serial of one item slot, or null for an empty, unreadable or shared serial.
     */
    private function serialOf(ItemCodec $codec, string $itemBinary): ?string
    {
        if ($itemBinary === '' || $itemBinary === str_repeat("\xFF", strlen($itemBinary))) {
            return null;
        }

        try {
            $serial = strtoupper((string) ($codec->decode($itemBinary, 1)[0]->serial ?? ''));
        } catch (Throwable) {
            return null;
        }

        return in_array($serial, self::UNUSABLE_SERIALS, true) ? null : $serial;
    }

    /**
     * Reads a binary column that the driver returned as a string or a stream.
     */
    private function bytes(mixed $value): string
    {
        if (is_resource($value)) {
            return (string) stream_get_contents($value);
        }

        return is_string($value) ? $value : '';
    }
}
