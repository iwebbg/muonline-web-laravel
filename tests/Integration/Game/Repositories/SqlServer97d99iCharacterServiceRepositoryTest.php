<?php

namespace Tests\Integration\Game\Repositories;

use App\CharacterServices\Exceptions\CharacterServiceRejected;
use App\CharacterServices\PurchasedResetPolicy;
use App\Game\Repositories\SqlServer97d99iCharacterServiceRepository;
use App\Game\Versions\Version97d99i\Version97d99iProfile;
use App\Reset\ResetProfileSettings;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Database\DatabaseManager;
use Tests\Integration\TestCase;

/**
 * Verifies paid identity mutations against the disposable 97d+99i SQL Server schema.
 */
final class SqlServer97d99iCharacterServiceRepositoryTest extends TestCase
{
    private const ACCOUNT_ID = 'svc97test';

    /**
     * Removes only records owned by this integration test.
     */
    protected function tearDown(): void
    {
        if ($this->app !== null) {
            $connection = $this->gameConnection();
            $connection->table('GuildMember')->whereIn('Name', ['Old97Hero', 'New97Hero'])->delete();
            $connection->table('OptionData')->whereIn('Name', ['Old97Hero', 'New97Hero'])->delete();
            $connection->table('Guild')->where('G_Name', 'Svc97')->delete();
            $connection->table('AccountCharacter')->where('Id', self::ACCOUNT_ID)->delete();
            $connection->table('Character')->where('AccountID', self::ACCOUNT_ID)->delete();
            $connection->table('MEMB_STAT')->where('memb___id', self::ACCOUNT_ID)->delete();
        }

        parent::tearDown();
    }

    /**
     * Confirms rename references and class codes mutate inside real SQL Server transactions.
     */
    public function test_renames_character_references_and_changes_class(): void
    {
        $connection = $this->gameConnection();
        $connection->table('MEMB_STAT')->insert(['memb___id' => self::ACCOUNT_ID, 'ConnectStat' => 0]);
        $connection->table('Character')->insert([
            'AccountID' => self::ACCOUNT_ID,
            'Name' => 'Old97Hero',
            'Class' => 17,
            'Resets' => 0,
            'GrandResets' => 0,
        ]);
        $connection->table('AccountCharacter')->insert([
            'Id' => self::ACCOUNT_ID,
            'GameID1' => 'Old97Hero',
            'GameIDC' => 'Old97Hero',
        ]);
        $connection->table('Guild')->insert(['G_Name' => 'Svc97', 'G_Master' => 'Old97Hero']);
        $connection->table('GuildMember')->insert(['Name' => 'Old97Hero', 'G_Name' => 'Svc97']);
        $connection->table('OptionData')->insert(['Name' => 'Old97Hero']);
        $repository = new SqlServer97d99iCharacterServiceRepository(
            $this->app->make(DatabaseManager::class),
            new Version97d99iProfile,
        );

        $rename = $repository->rename(self::ACCOUNT_ID, 'Old97Hero', 'New97Hero');
        $classChange = $repository->changeClass(self::ACCOUNT_ID, 'New97Hero', 33);
        $resetPurchase = $repository->purchaseResets(
            self::ACCOUNT_ID,
            'New97Hero',
            5,
            PurchasedResetPolicy::fromResetSettings(ResetProfileSettings::defaults()),
        );
        $pointsPurchase = $repository->purchaseLevelUpPoints(self::ACCOUNT_ID, 'New97Hero', 1_000);

        $this->assertSame('New97Hero', $rename->after['name']);
        $this->assertSame(33, $classChange->after['class_code']);
        $this->assertSame(5, $resetPurchase->after['resets']);
        $this->assertSame(3_500, $pointsPurchase->after['points']);
        $this->assertSame('New97Hero', $connection->table('AccountCharacter')->where('Id', self::ACCOUNT_ID)->value('GameID1'));
        $this->assertSame('New97Hero', $connection->table('Guild')->where('G_Name', 'Svc97')->value('G_Master'));
        $this->assertTrue($connection->table('GuildMember')->where('Name', 'New97Hero')->exists());
        $this->assertTrue($connection->table('OptionData')->where('Name', 'New97Hero')->exists());
        $this->assertSame(33, (int) $connection->table('Character')->where('Name', 'New97Hero')->value('Class'));
        $this->assertSame(5, (int) $connection->table('Character')->where('Name', 'New97Hero')->value('Resets'));
        $this->assertSame(3_500, (int) $connection->table('Character')->where('Name', 'New97Hero')->value('LevelUpPoint'));
    }

    /**
     * Confirms native varbinary equipment blocks the class change, and an item in the bag does not.
     */
    public function test_class_change_is_rejected_until_every_item_is_taken_off(): void
    {
        $connection = $this->gameConnection();
        $connection->table('MEMB_STAT')->insert(['memb___id' => self::ACCOUNT_ID, 'ConnectStat' => 0]);
        $connection->table('Character')->insert([
            'AccountID' => self::ACCOUNT_ID,
            'Name' => 'WornHero',
            'Class' => 17,
            'Resets' => 0,
            'GrandResets' => 0,
        ]);
        $repository = new SqlServer97d99iCharacterServiceRepository(
            $this->app->make(DatabaseManager::class),
            new Version97d99iProfile,
        );
        $this->writeItemIntoSlot(11);
        $checks = [
            fn () => $repository->ensureClassCanChange(self::ACCOUNT_ID, 'WornHero'),
            fn () => $repository->changeClass(self::ACCOUNT_ID, 'WornHero', 33),
        ];

        foreach ($checks as $check) {
            try {
                $check();
                $this->fail('A character wearing an item must not change class.');
            } catch (CharacterServiceRejected $exception) {
                $this->assertSame('equipped_items', $exception->reason->value);
            }
        }

        $this->writeItemIntoSlot(12);
        $repository->ensureClassCanChange(self::ACCOUNT_ID, 'WornHero');
        $repository->changeClass(self::ACCOUNT_ID, 'WornHero', 33);

        $this->assertSame(33, (int) $connection->table('Character')->where('Name', 'WornHero')->value('Class'));
    }

    /**
     * Stores an otherwise empty inventory holding one item in the given place.
     */
    private function writeItemIntoSlot(int $slot): void
    {
        $item = "\x00\x00\x14\x00\x00\x00\x01\x00\xFF\xFF";
        $inventory = substr_replace(str_repeat("\xFF", 760), $item, $slot * 10, 10);
        $this->gameConnection()->update(
            'UPDATE [Character] SET [Inventory] = CONVERT(varbinary(max), ?, 2) WHERE [Name] = ?',
            [strtoupper(bin2hex($inventory)), 'WornHero'],
        );
    }

    /**
     * Returns the disposable legacy game connection.
     */
    private function gameConnection(): ConnectionInterface
    {
        return $this->app->make(DatabaseManager::class)->connection('game');
    }
}
