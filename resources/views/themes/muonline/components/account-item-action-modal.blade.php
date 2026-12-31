<template x-teleport="body">
    <div
        class="fixed inset-0 z-[110] flex items-center justify-center overflow-y-auto bg-black/85 p-4 backdrop-blur-sm sm:p-6"
        x-show="itemActionModalOpen"
        x-transition.opacity
        x-cloak
        @click.self="closeItemActions()"
        @keydown.escape.window="closeItemActions()"
    >
        <section class="panel-card w-full max-w-3xl shadow-2xl shadow-black/70" role="dialog" aria-modal="true" aria-labelledby="item-action-title">
            <div class="flex items-start justify-between gap-5 border-b border-white/8 pb-5">
                <div>
                    <p class="kicker">{{ __('ui.account.item_actions_kicker') }}</p>
                    <h2 id="item-action-title" class="mt-2 text-2xl font-semibold text-white">{{ __('ui.account.item_actions_heading') }}</h2>
                </div>
                <button type="button" class="icon-button" aria-label="{{ __('ui.account.item_actions_close') }}" @click="closeItemActions()">×</button>
            </div>

            <p class="mt-5 text-sm text-silver" x-show="selectedActionItem?.transferable === false" x-cloak>{{ __('ui.web_storage.errors.unsupported_item') }}</p>
            <p class="mt-5 text-sm text-silver" x-show="selectedActionItem?.transferable !== false && selectedActionItem?.tradable === false" x-cloak>{{ __('ui.market.errors.not_tradable') }}</p>

            <div class="mt-6 grid gap-6 md:grid-cols-[15rem_1fr]" x-show="selectedActionItem !== null">
                <div class="item-action-preview rounded-2xl border border-white/8 bg-black/25 p-5 text-center">
                    <div class="grid min-h-44 place-items-center">
                        <x-item-image source-expression="selectedActionItem?.image" label-expression="selectedActionItem?.name ?? ''" class="max-h-40 max-w-full" />
                    </div>
                    <strong class="mt-4 block text-lg" :class="`item-name-${itemNameTone(selectedActionItem)}`" x-text="itemTitle(selectedActionItem)"></strong>
                    <div class="mt-4 text-sm">
                        <x-item-tooltip item="selectedActionItem" />
                    </div>
                </div>

                <div class="grid content-start gap-4">
                    <p class="text-sm leading-6 text-silver">{{ __('ui.account.item_actions_help') }}</p>

                    <p class="rounded-xl border border-amber-300/20 bg-amber-300/8 p-4 text-sm text-amber-100" role="status" x-show="selectedItemLocation === 'warehouse' && selectedCharacter?.online === true" x-cloak>
                        {{ __('ui.web_storage.account_in_game') }}
                    </p>

                    <p class="rounded-xl border border-amber-300/20 bg-amber-300/8 p-4 text-sm text-amber-100" x-show="selectedItemLocation === 'warehouse' && selectedCharacter === undefined">
                        {{ __('ui.account.item_actions_character_required') }}
                    </p>

                    <form method="POST" :action="resetPreviewConfiguration.marketListingStoreUrl" class="rounded-2xl border border-white/8 bg-white/[0.025] p-4" x-show="selectedItemLocation === 'warehouse' && selectedCharacter !== undefined && resetPreviewConfiguration.marketEnabled">
                        @csrf
                        <input type="hidden" name="character_name" :value="selectedCharacter?.name ?? ''">
                        <input type="hidden" name="vault" :value="selectedVaultNumber">
                        <input type="hidden" name="slot" :value="selectedActionItem?.slot">
                        <input type="hidden" name="idempotency_key" :value="itemActionIdempotencyKey">
                        <label class="field-group">
                            <span>{{ __('ui.market.sale_type') }}</span>
                            <select name="sale_type" x-model="itemSaleType">
                                <option value="fixed">{{ __('ui.market.fixed_price') }}</option>
                                <option value="auction" x-show="resetPreviewConfiguration.auctionEnabled">{{ __('ui.market.auction') }}</option>
                            </select>
                        </label>
                        <label class="field-group mt-3">
                            <span x-text="itemSaleType === 'auction' ? @js(__('ui.market.minimum_bid')) : @js(__('ui.market.price_credits'))"></span>
                            <input type="number" name="price_credits" min="1" max="1000000000" value="100" required>
                        </label>
                        <label class="field-group mt-3" x-show="itemSaleType === 'auction'">
                            <span>{{ __('ui.market.bid_increment') }}</span>
                            <input type="number" name="bid_increment_credits" min="1" max="1000000000" value="10" :required="itemSaleType === 'auction'">
                        </label>
                        <label class="field-group mt-3" x-show="itemSaleType === 'auction'">
                            <span>{{ __('ui.market.auction_duration') }}</span>
                            <select name="auction_duration_hours" :required="itemSaleType === 'auction'">
                                @foreach (\App\Market\AuctionDuration::cases() as $auctionDuration)
                                    <option
                                        value="{{ $auctionDuration->value }}"
                                        @selected($auctionDuration === \App\Market\AuctionDuration::OneDay)
                                    >{{ __('ui.market.auction_durations.'.$auctionDuration->translationKey()) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <p class="mt-3 text-xs leading-5 text-steel" x-show="itemSaleType === 'auction'">
                            {{ __('ui.market.auction_settlement_help') }}
                        </p>
                        <button type="submit" class="button button-primary mt-4 w-full" :disabled="!resetPreviewConfiguration.writesEnabled || selectedCharacter?.online === true || selectedActionItem?.transferable === false || selectedActionItem?.tradable === false">{{ __('ui.account.item_sell_market') }}</button>
                    </form>

                    <form method="POST" :action="resetPreviewConfiguration.webStorageStoreUrl" x-show="selectedItemLocation === 'warehouse' && selectedCharacter !== undefined && resetPreviewConfiguration.webStorageEnabled">
                        @csrf
                        <input type="hidden" name="character_name" :value="selectedCharacter?.name ?? ''">
                        <input type="hidden" name="vault" :value="selectedVaultNumber">
                        <input type="hidden" name="slot" :value="selectedActionItem?.slot">
                        <input type="hidden" name="idempotency_key" :value="itemActionIdempotencyKey">
                        <button type="submit" class="button button-ghost w-full" :disabled="!resetPreviewConfiguration.writesEnabled || selectedCharacter?.online === true || selectedActionItem?.transferable === false">{{ __('ui.web_storage.store') }}</button>
                    </form>

                    <form method="POST" :action="selectedWebStorageItem?.withdrawUrl" x-show="selectedItemLocation === 'web'">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="button button-primary w-full" :disabled="!resetPreviewConfiguration.writesEnabled || selectedActionItem?.transferable === false">{{ __('ui.account.item_move_game_vault') }}</button>
                    </form>
                </div>
            </div>
        </section>
    </div>
</template>
