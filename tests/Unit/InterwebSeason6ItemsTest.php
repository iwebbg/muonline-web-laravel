<?php

namespace Tests\Unit;

use App\Game\Contracts\ItemCatalog;
use App\Game\Contracts\ItemCodec;
use App\Game\Contracts\ItemGeneratorCatalog;
use App\Game\Contracts\ItemGrantRules;
use App\Game\Data\ItemDefinition;
use App\Game\Data\ItemSlot;
use App\Game\Versions\Contracts\GameVersionProfile;
use App\Game\Versions\InterwebSeason6\ItemCatalogInterwebSeason6;
use App\Game\Versions\InterwebSeason6\ItemCodecInterwebSeason6;
use App\Game\Versions\InterwebSeason6\ItemGeneratorCatalogInterwebSeason6;
use App\Game\Versions\InterwebSeason6\ItemGrantRulesInterwebSeason6;
use App\Game\Versions\MuEmuSeason6\ItemCatalogMuEmuSeason6;
use App\Providers\AppServiceProvider;
use Tests\TestCase;

/**
 * Verifies items are read, offered and limited as the Interweb Season 6 server does.
 */
final class InterwebSeason6ItemsTest extends TestCase
{
    /**
     * Selects the profile, so the services come from its bindings.
     */
    protected function setUp(): void
    {
        parent::setUp();
        config()->set('game.profile.key', 'interweb_season_6');
        $this->app->forgetInstance(GameVersionProfile::class);
        (new AppServiceProvider($this->app))->register();
    }

    /**
     * Confirms the profile selects its own item services as one bundle.
     */
    public function test_profile_selects_its_own_item_services(): void
    {
        $this->assertInstanceOf(ItemCatalogInterwebSeason6::class, $this->app->make(ItemCatalog::class));
        $this->assertInstanceOf(ItemCodecInterwebSeason6::class, $this->app->make(ItemCodec::class));
        $this->assertInstanceOf(ItemGrantRulesInterwebSeason6::class, $this->app->make(ItemGrantRules::class));
        $this->assertInstanceOf(ItemGeneratorCatalogInterwebSeason6::class, $this->app->make(ItemGeneratorCatalog::class));
    }

    /**
     * Confirms the catalog has the server's 910 items, no custom MuEMU item, and exactly the known gaps in pictures.
     */
    public function test_catalog_has_only_items_of_the_server(): void
    {
        $catalog = $this->app->make(ItemCatalog::class);
        $codesWithoutPicture = [];

        foreach ($catalog->allDefinitions() as $definition) {
            if ($definition->image === null) {
                $codesWithoutPicture[] = $definition->code();
            }
        }

        $this->assertCount(910, $catalog->allDefinitions());
        $this->assertNull($catalog->definitionFor(12, 200));
        $this->assertNull($catalog->definitionFor(14, 250));
        $this->assertNotNull($catalog->definitionFor(12, 74));
        $this->assertSame(
            ['12:71', '12:72', '12:73', '12:74', '13:95', '13:131', '13:133', '14:125'],
            $codesWithoutPicture,
        );
        $this->assertNotNull((new ItemCatalogMuEmuSeason6)->definitionFor(12, 200));
    }

    /**
     * Confirms everything the generator sells exists on the server and passes the grant rules.
     */
    public function test_generator_offers_only_items_of_the_server(): void
    {
        $catalog = $this->app->make(ItemCatalog::class);
        $rules = $this->app->make(ItemGrantRules::class);
        $offers = $this->app->make(ItemGeneratorCatalog::class)->items();

        $this->assertNotEmpty($offers);

        foreach ($offers as $offer) {
            $definition = collect($catalog->allDefinitions())->first(
                static fn (ItemDefinition $candidate): bool => $candidate->code() === $offer['code'],
            );
            $this->assertNotNull($definition, $offer['code']);

            foreach ($offer['ancientOptions'] as $ancientOption) {
                $this->assertTrue($rules->allowsConstruction([
                    'item_code' => $offer['code'], 'ancient_option' => $ancientOption,
                ]), $offer['code']);
            }
        }
    }

    /**
     * Confirms only existing ancient sets and Harmony levels with a value can be made.
     */
    public function test_rules_allow_only_options_the_server_knows(): void
    {
        $rules = $this->app->make(ItemGrantRules::class);

        $this->assertSame([5], $rules->optionsFor(2, 1)['ancientOptions']);
        $this->assertSame([10], $rules->optionsFor(8, 1)['ancientOptions']);
        $this->assertSame([5, 10], $rules->optionsFor(7, 1)['ancientOptions']);
        $this->assertFalse($rules->allowsConstruction(['item_code' => '2:1', 'ancient_option' => 10]));
        $this->assertTrue($rules->allowsConstruction(['item_code' => '0:0', 'harmony_option' => 0x1D]));
        $this->assertFalse($rules->allowsConstruction(['item_code' => '0:0', 'harmony_option' => 0x1E]));
        $this->assertFalse($rules->allowsConstruction(['item_code' => '12:200']));
    }

    /**
     * Confirms every documented bit of an item, including the ones MuEMU's codec does not read.
     */
    public function test_codec_reads_every_documented_bit(): void
    {
        // Number 0x121, skill, level 9, luck, option 7, excellent 0x2A, ancient set 2 with bonus 1, group 7, 380 option.
        $item = $this->decode([0x21, 0xCF, 0x63, 0x01, 0x02, 0x03, 0x04, 0xEA, 0x06, 0x78, 0x25, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF]);

        $this->assertSame([7, 0x121], [$item->group, $item->index]);
        $this->assertSame([9, 0x63, 7], [$item->level, $item->durability, $item->optionLevel]);
        $this->assertTrue($item->hasSkill && $item->hasLuck && $item->has380Option);
        $this->assertSame([0x2A, 6, 0x25], [$item->excellentMask, $item->ancientOption, $item->harmonyOption]);
        $this->assertSame('01020304', $item->serial);
        $this->assertSame([], $item->socketOptions);
        $this->assertFalse($item->transferable, 'The server has no item with this number.');
    }

    /**
     * Confirms byte 10 is the socket bonus only when a socket exists; FE is an empty socket and FF none.
     */
    public function test_codec_tells_sockets_from_harmony(): void
    {
        $socketed = $this->decode([0, 0, 20, 0, 0, 0, 1, 0, 0, 0, 0xFF, 0xFE, 0x05, 0xFF, 0xFF, 0xFF]);
        $plain = $this->decode([0, 0, 20, 0, 0, 0, 1, 0, 0, 0, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF]);

        $this->assertSame([0xFE, 0x05, 0xFF, 0xFF, 0xFF], $socketed->socketOptions);
        $this->assertSame([0xFF, 0], [$socketed->socketBonus, $socketed->harmonyOption]);
        $this->assertSame([null, 0, []], [$plain->socketBonus, $plain->harmonyOption, $plain->socketOptions]);
    }

    /**
     * Confirms the server's own rules decide what may be moved and what may be sold.
     */
    public function test_codec_marks_what_may_be_moved_and_sold(): void
    {
        $bytes = [0, 0, 20, 0, 0, 0, 1, 0, 0, 0, 0, 0xFF, 0xFF, 0xFF, 0xFF, 0xFF];
        $normal = $this->decode($bytes);
        $harmony = $this->decode(array_replace($bytes, [10 => 0x10]));
        $timed = $this->decode(array_replace($bytes, [9 => 0x02]));
        $over = $this->decode(array_replace($bytes, [9 => 0x04]));
        $lucky = $this->decode(array_replace($bytes, [0 => 62, 9 => 0x70]));
        $usedTalisman = $this->decode(array_replace($bytes, [0 => 70, 2 => 1, 9 => 0xD0]));

        $this->assertSame([true, true], [$normal->transferable, $normal->tradable]);
        $this->assertSame([true, false], [$harmony->transferable, $harmony->tradable]);
        $this->assertFalse($timed->transferable);
        $this->assertFalse($over->transferable);
        $this->assertFalse($lucky->tradable);
        $this->assertFalse($usedTalisman->transferable);
        $this->assertFalse($normal->withTransferRefused()->transferable);
        $this->assertSame($normal->binary(), $normal->withTransferRefused()->binary());
    }

    /**
     * Confirms a slot is empty by the server's test, and keeps its bytes when written back.
     */
    public function test_empty_slot_keeps_its_bytes(): void
    {
        $codec = $this->app->make(ItemCodec::class);
        $bytes = "\xFF\x00\x00\x00\x00\x00\x00\x80\x00\xF0\x00\x00\x00\x00\x00\x00";
        $slots = $codec->decode($bytes, 1);

        $this->assertTrue($slots[0]->isEmpty());
        $this->assertSame($bytes, $codec->encode($slots));
    }

    /**
     * Decodes sixteen byte values.
     *
     * @param  list<int>  $bytes
     */
    private function decode(array $bytes): ItemSlot
    {
        return $this->app->make(ItemCodec::class)->decode(pack('C*', ...$bytes), 1)[0];
    }
}
