<?php

namespace Tests\Feature;

use App\Admin\Authorization\AdministratorPermission;
use App\Game\Operations\CharacterOperationStatus;
use App\Models\Administrator;
use App\Models\CharacterEditOperation;
use Illuminate\Database\Connection;
use Illuminate\Database\DatabaseManager;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Tests\TestCase;

/**
 * Verifies the permission-scoped, audited character editor against a 97d+99i fixture.
 */
final class AdminCharacterEditTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const string IDEMPOTENCY_KEY = '0f6b4e0e-3a52-4c08-9c1d-6c3b8a2f7a11';

    /**
     * Creates isolated legacy character tables and enables fixture writes.
     */
    protected function setUp(): void
    {
        parent::setUp();

        config()->set('game.writes_enabled', true);
        config()->set('database.connections.game', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
            'readonly' => false,
        ]);
        $this->withoutMiddleware(ThrottleRequests::class);

        $database = $this->app->make(DatabaseManager::class);

        $database->purge('game');

        $connection = $database->connection('game');

        $connection->statement('CREATE TABLE MEMB_STAT (memb___id TEXT PRIMARY KEY, ConnectStat INTEGER NULL)');
        $connection->statement(
            'CREATE TABLE Character ('
            .'AccountID TEXT NOT NULL, Name TEXT PRIMARY KEY, Class INTEGER NOT NULL, cLevel INTEGER NOT NULL, '
            .'LevelUpPoint INTEGER NOT NULL, Strength INTEGER NOT NULL, Dexterity INTEGER NOT NULL, '
            .'Vitality INTEGER NOT NULL, Energy INTEGER NOT NULL, PkLevel INTEGER NOT NULL, '
            .'PkCount INTEGER NOT NULL, PkTime INTEGER NOT NULL, Money INTEGER NOT NULL, '
            .'Resets INTEGER NOT NULL, GrandResets INTEGER NOT NULL, IsVip INTEGER NOT NULL DEFAULT 0, VipExpirationTime INTEGER NOT NULL DEFAULT 0)',
        );
    }

    /**
     * Confirms a permitted Game Master can overwrite fields and the change is audited.
     */
    public function test_game_master_edits_character_fields_with_audit(): void
    {
        $this->insertCharacter('owner1', 'EditHero');
        $gameMaster = $this->gameMaster(AdministratorPermission::EditCharacters);

        $response = $this
            ->actingAs($gameMaster, 'admin')
            ->post('/admin/character-edit', $this->payload([
                'level' => 350,
                'levelUpPoints' => 120,
                'pkLevel' => 3,
                'stats' => ['strength' => 900],
            ]));

        $response->assertRedirect('/admin/character-edit?name=EditHero');

        $row = $this->characterRow('EditHero');
        $operation = CharacterEditOperation::query()->sole();

        $this->assertSame(350, (int) $row->cLevel);
        $this->assertSame(120, (int) $row->LevelUpPoint);
        $this->assertSame(3, (int) $row->PkLevel);
        $this->assertSame(900, (int) $row->Strength);
        $this->assertSame(25, (int) $row->Dexterity);
        $this->assertSame(CharacterOperationStatus::Completed, $operation->status);
        $this->assertSame('owner1', $operation->account_id);
        $this->assertSame(1, $operation->before_snapshot['level']);
        $this->assertSame(350, $operation->after_snapshot['level']);
        $this->assertSame('Support correction.', $operation->reason);
    }

    /**
     * Confirms the class and zen can be changed, and unknown classes are rejected.
     */
    public function test_class_and_zen_can_be_changed_and_unknown_class_is_rejected(): void
    {
        $this->insertCharacter('owner1', 'EditHero');
        $administrator = Administrator::factory()->create();

        $this
            ->actingAs($administrator, 'admin')
            ->post('/admin/character-edit', $this->payload(['classCode' => 200, 'idempotencyKey' => '5c4d1d5e-1d37-4f4e-8f5b-0a8c0f7a2b01']))
            ->assertSessionHasErrors('character_edit');
        $this
            ->actingAs($administrator, 'admin')
            ->post('/admin/character-edit', $this->payload(['classCode' => 16, 'zen' => 123456789]))
            ->assertSessionHasNoErrors();

        $row = $this->characterRow('EditHero');
        $operation = CharacterEditOperation::query()->where('status', CharacterOperationStatus::Completed)->sole();

        $this->assertSame(16, (int) $row->Class);
        $this->assertSame(123456789, (int) $row->Money);
        $this->assertSame(0, $operation->before_snapshot['class_code']);
        $this->assertSame(16, $operation->after_snapshot['class_code']);
    }

    /**
     * Confirms an administrator without the capability is turned away before any write.
     */
    public function test_game_master_without_permission_cannot_edit(): void
    {
        $this->insertCharacter('owner1', 'EditHero');
        $gameMaster = $this->gameMaster(AdministratorPermission::ModerateCharacters);

        $this
            ->actingAs($gameMaster, 'admin')
            ->post('/admin/character-edit', $this->payload(['level' => 300]))
            ->assertForbidden();

        $this->assertSame(1, (int) $this->characterRow('EditHero')->cLevel);
        $this->assertSame(0, CharacterEditOperation::query()->count());
    }

    /**
     * Confirms online characters are never edited and the failure is recorded.
     */
    public function test_online_character_is_rejected_and_audited_as_failed(): void
    {
        $this->insertCharacter('owner1', 'EditHero', connectStatus: 1);
        $administrator = Administrator::factory()->create();

        $this
            ->actingAs($administrator, 'admin')
            ->post('/admin/character-edit', $this->payload(['level' => 300]))
            ->assertSessionHasErrors('character_edit');

        $operation = CharacterEditOperation::query()->sole();

        $this->assertSame(1, (int) $this->characterRow('EditHero')->cLevel);
        $this->assertSame(CharacterOperationStatus::Failed, $operation->status);
        $this->assertSame('character_online', $operation->failure_code);
    }

    /**
     * Confirms out-of-range values are rejected by the repository limits.
     */
    public function test_out_of_range_level_is_rejected(): void
    {
        $this->insertCharacter('owner1', 'EditHero');
        $administrator = Administrator::factory()->create();

        $this
            ->actingAs($administrator, 'admin')
            ->post('/admin/character-edit', $this->payload(['level' => 9999]))
            ->assertSessionHasErrors('character_edit');

        $this->assertSame(1, (int) $this->characterRow('EditHero')->cLevel);
        $this->assertSame(
            'invalid_value',
            CharacterEditOperation::query()->sole()->failure_code,
        );
    }

    /**
     * Confirms writes stay blocked while the game connection is read-only.
     */
    public function test_edit_is_blocked_when_game_writes_are_disabled(): void
    {
        config()->set('game.writes_enabled', false);
        $this->insertCharacter('owner1', 'EditHero');
        $administrator = Administrator::factory()->create();

        $this
            ->actingAs($administrator, 'admin')
            ->post('/admin/character-edit', $this->payload(['level' => 300]))
            ->assertSessionHasErrors('character_edit');

        $this->assertSame(1, (int) $this->characterRow('EditHero')->cLevel);
    }

    /**
     * Confirms repeating the same idempotency key does not write a second audit row.
     */
    public function test_repeated_idempotency_key_is_not_applied_twice(): void
    {
        $this->insertCharacter('owner1', 'EditHero');
        $administrator = Administrator::factory()->create();

        $this->actingAs($administrator, 'admin')
            ->post('/admin/character-edit', $this->payload(['level' => 300]));
        $this->actingAs($administrator, 'admin')
            ->post('/admin/character-edit', $this->payload(['level' => 300]))
            ->assertRedirect();

        $this->assertSame(1, CharacterEditOperation::query()->count());
        $this->assertSame(300, (int) $this->characterRow('EditHero')->cLevel);
    }

    /**
     * Confirms the lookup page shows the current values for a known character.
     */
    public function test_lookup_page_shows_current_character_values(): void
    {
        $this->insertCharacter('owner1', 'EditHero');
        $administrator = Administrator::factory()->create();

        $this
            ->actingAs($administrator, 'admin')
            ->get('/admin/character-edit?name=EditHero')
            ->assertOk()
            ->assertSee('EditHero')
            ->assertSee('owner1');
    }

    /**
     * Confirms the audit log lists character edits as their own event type.
     */
    public function test_character_edit_is_listed_in_the_audit_log(): void
    {
        $this->insertCharacter('owner1', 'EditHero');
        $administrator = Administrator::factory()->create();

        $this->actingAs($administrator, 'admin')
            ->post('/admin/character-edit', $this->payload(['level' => 300]));

        $this
            ->actingAs($administrator, 'admin')
            ->get('/admin/audit-log?type=character_edit')
            ->assertOk()
            ->assertSee('EditHero');
    }

    /**
     * Builds a valid form payload with the supplied overrides.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides): array
    {
        return array_merge([
            'characterName' => 'EditHero',
            'reason' => 'Support correction.',
            'idempotencyKey' => self::IDEMPOTENCY_KEY,
        ], $overrides);
    }

    /**
     * Creates a Game Master holding exactly one granular permission.
     */
    private function gameMaster(AdministratorPermission $permission): Administrator
    {
        return Administrator::factory()
            ->gameMaster([$permission])
            ->create();
    }

    /**
     * Returns the fixture connection used as the legacy game database.
     */
    private function gameConnection(): Connection
    {
        return $this->app->make(DatabaseManager::class)->connection('game');
    }

    /**
     * Inserts one level-1 fixture character and its connectivity row.
     */
    private function insertCharacter(string $accountId, string $name, int $connectStatus = 0): void
    {
        $connection = $this->gameConnection();

        $connection->table('MEMB_STAT')->insert([
            'memb___id' => $accountId,
            'ConnectStat' => $connectStatus,
        ]);
        $connection->table('Character')->insert([
            'AccountID' => $accountId,
            'Name' => $name,
            'Class' => 0,
            'cLevel' => 1,
            'LevelUpPoint' => 0,
            'Strength' => 18,
            'Dexterity' => 25,
            'Vitality' => 15,
            'Energy' => 30,
            'PkLevel' => 3,
            'PkCount' => 0,
            'PkTime' => 0,
            'Money' => 0,
            'Resets' => 0,
            'GrandResets' => 0,
        ]);
    }

    /**
     * Reads one fixture character row.
     */
    private function characterRow(string $name): object
    {
        return $this->gameConnection()->table('Character')->where('Name', $name)->first();
    }
}
