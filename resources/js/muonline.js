import {
    acceptVisitorAnalytics,
    analyticsConsent,
    analyticsIsConfigured,
    declineVisitorAnalytics,
    loadVisitorAnalytics,
} from './visitor-analytics.js';

/**
 * Resolves a native wing additional-option variant from its shared header selector bits.
 *
 * @param {object|undefined} options Native per-item option metadata.
 * @param {number} mask Encoded excellent bits or one selected variant mask.
 * @returns {{mask: number, name?: string, label: string|null, value: number}}
 */
function nativeAdditionalVariant(options, mask = 0) {
    const variants = options?.additionalVariants ?? [];

    return variants.find((variant) => variant.mask > 0 && (Number(mask) & variant.mask) !== 0)
        ?? variants.find((variant) => variant.mask === 0)
        ?? { mask: 0, label: options?.additionalLabel ?? null, value: options?.additionalValue ?? 0 };
}

/**
 * Distinguishes actual Excellent effects from native additional-option selector bits.
 *
 * @param {object|undefined} options Native per-item metadata, absent on legacy adapters.
 * @param {number} mask The full saved option mask.
 * @returns {number} Only bits that describe Excellent effects.
 */
function nativeExcellentMask(options, mask) {
    if (!options) {
        return Number(mask);
    }

    const effectMask = options.excellent.reduce((bits, option) => bits | Number(option.bit), 0);

    return Number(mask) & effectMask;
}

/**
 * Maps legacy equipment slot numbers to their game-style layout regions.
 *
 * Dynamic regions use catalog dimensions while fixed accessory regions preserve
 * the recognizable MuOnline equipment silhouette.
 *
 * @type {Record<number, object>}
 */
const equipmentSlotLayout = {
    0: {
        column: 1,
        row: 3,
        width: 2,
        height: 4,
        horizontal: 'end',
        vertical: 'end',
        dynamic: true,
    },
    1: {
        column: 7,
        row: 3,
        width: 2,
        height: 4,
        horizontal: 'start',
        vertical: 'end',
        dynamic: true,
    },
    2: {
        column: 4,
        row: 1,
        width: 2,
        height: 2,
        horizontal: 'start',
        vertical: 'start',
        dynamic: true,
    },
    3: {
        column: 4,
        row: 3,
        width: 2,
        height: 3,
        horizontal: 'start',
        vertical: 'end',
        dynamic: true,
    },
    4: {
        column: 4,
        row: 7,
        width: 2,
        height: 2,
        horizontal: 'start',
        vertical: 'start',
        dynamic: true,
    },
    5: {
        column: 1,
        row: 7,
        width: 2,
        height: 2,
        horizontal: 'start',
        vertical: 'start',
        dynamic: true,
    },
    6: {
        column: 7,
        row: 7,
        width: 2,
        height: 2,
        horizontal: 'start',
        vertical: 'start',
        dynamic: true,
    },
    7: {
        column: 7,
        row: 1,
        width: 2,
        height: 2,
        horizontal: 'start',
        vertical: 'start',
        dynamic: false,
    },
    8: {
        column: 1,
        row: 1,
        width: 2,
        height: 2,
        horizontal: 'start',
        vertical: 'start',
        dynamic: false,
    },
    9: {
        column: 3,
        row: 3,
        width: 1,
        height: 1,
        horizontal: 'start',
        vertical: 'start',
        dynamic: false,
    },
    10: {
        column: 3,
        row: 6,
        width: 1,
        height: 1,
        horizontal: 'start',
        vertical: 'start',
        dynamic: false,
    },
    11: {
        column: 6,
        row: 6,
        width: 1,
        height: 1,
        horizontal: 'start',
        vertical: 'start',
        dynamic: false,
    },
    236: { column: 4, row: 9, width: 2, height: 2, dynamic: false },
    237: { column: 2, row: 9, width: 1, height: 1, dynamic: false },
    238: { column: 7, row: 9, width: 1, height: 1, dynamic: false },
};

/**
 * Creates the registration form state that requests a fresh reCAPTCHA v3 token
 * immediately before submitting sensitive account data.
 *
 * @param {string} siteKey The public reCAPTCHA v3 site key.
 * @param {boolean} enabled Whether server-side verification is enabled.
 * @param {string} errorMessage The localized client-side failure message.
 * @returns {object}
 */
export function registrationRecaptcha(siteKey, enabled, errorMessage) {
    return {
        submitting: false,
        failureMessage: '',

        /**
         * Submits directly when disabled or attaches one fresh registration token.
         *
         * @param {HTMLFormElement} form The registration form being submitted.
         */
        async submit(form) {
            if (!enabled) {
                form.submit();

                return;
            }

            this.submitting = true;
            this.failureMessage = '';

            try {
                if (!window.grecaptcha || siteKey === '') {
                    throw new Error('reCAPTCHA is unavailable.');
                }

                await new Promise((resolve) => window.grecaptcha.ready(resolve));

                const token = await window.grecaptcha.execute(siteKey, {
                    action: 'register',
                });

                this.$refs.recaptchaToken.value = token;
                form.submit();
            } catch {
                this.failureMessage = errorMessage;
                this.submitting = false;
            }
        },
    };
}
/**
 * Creates the ordered Hall of Fame hero picker with live character-name suggestions.
 *
 * @param {Array<string>} initialNames Hero names already stored for the period, first place first.
 * @param {string} searchUrl The administrator endpoint that suggests real character names.
 * @returns {object}
 */
export function hallOfFamePicker(initialNames, searchUrl) {
    const makeRow = (name = '') => ({ key: Math.random().toString(36).slice(2), query: name, suggestions: [], open: false });

    return {
        rows: initialNames.length > 0 ? initialNames.map((name) => makeRow(name)) : [makeRow()],
        searchTimer: null,

        /**
         * Appends an empty placement below the last one.
         *
         * @returns {void}
         */
        addRow() {
            this.rows.push(makeRow());
        },

        /**
         * Removes one placement, always keeping at least one empty row.
         *
         * @param {number} index The zero-based row index.
         * @returns {void}
         */
        removeRow(index) {
            this.rows.splice(index, 1);

            if (this.rows.length === 0) {
                this.rows.push(makeRow());
            }
        },

        /**
         * Swaps a placement with its neighbour to change the ranking order.
         *
         * @param {number} index The zero-based row index.
         * @param {number} direction -1 to move up, 1 to move down.
         * @returns {void}
         */
        moveRow(index, direction) {
            const target = index + direction;

            if (target < 0 || target >= this.rows.length) {
                return;
            }

            [this.rows[index], this.rows[target]] = [this.rows[target], this.rows[index]];
        },

        /**
         * Debounces a name lookup while the administrator types.
         *
         * @param {object} row The row being edited.
         * @returns {void}
         */
        search(row) {
            window.clearTimeout(this.searchTimer);
            this.searchTimer = window.setTimeout(() => this.fetchSuggestions(row), 250);
        },

        /**
         * Loads real character names that start with the typed text.
         *
         * @param {object} row The row being edited.
         * @returns {Promise<void>}
         */
        async fetchSuggestions(row) {
            const query = row.query.trim();

            if (query.length < 2) {
                row.suggestions = [];
                row.open = false;

                return;
            }

            try {
                const response = await window.fetch(`${searchUrl}?q=${encodeURIComponent(query)}`, {
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });

                if (!response.ok) {
                    return;
                }

                row.suggestions = (await response.json()).names ?? [];
                row.open = row.suggestions.length > 0;
            } catch (error) {
                row.suggestions = [];
            }
        },

        /**
         * Applies one suggested character name to a row.
         *
         * @param {object} row The row being edited.
         * @param {string} name The chosen character name.
         * @returns {void}
         */
        pick(row, name) {
            row.query = name;
            row.suggestions = [];
            row.open = false;
        },
    };
}

/**
 * Creates the administrator moderation confirmation-dialog state.
 *
 * @returns {{modalOpen: boolean, targetType: string, targetIdentifier: string, action: string, reason: string, idempotencyKey: string, openModeration: Function, closeModeration: Function}}
 */
export function moderationPanel() {
    return {
        modalOpen: false,
        targetType: 'account',
        targetIdentifier: '',
        action: 'block',
        reason: '',
        idempotencyKey: '',

        /**
         * Opens a fresh, idempotent confirmation for the selected game target.
         *
         * @param {string} type The legacy target type.
         * @param {string} identifier The account ID or character name.
         * @param {string} nextAction The block or unblock operation.
         */
        openModeration(type, identifier, nextAction) {
            this.targetType = type;
            this.targetIdentifier = identifier;
            this.action = nextAction;
            this.reason = '';
            this.idempotencyKey = window.crypto.randomUUID();
            this.modalOpen = true;
            this.$nextTick(() => this.$refs.moderationReason?.focus());
        },

        /**
         * Closes the confirmation dialog without submitting a game mutation.
         */
        closeModeration() {
            this.modalOpen = false;
        },
    };
}

/**
 * Normalizes mutually exclusive advanced selections shared by administrator item editors.
 *
 * @param {object} current Current canonical advanced fields.
 * @param {string} field Changed advanced field.
 * @param {number|boolean} value New field value.
 * @returns {object} Canonical advanced fields with incompatible selections cleared.
 */
function updatedAdvancedSelection(current, field, value) {
    const options = {
        ancient_option: Number(current.ancient_option ?? 0),
        harmony_option: Number(current.harmony_option ?? 0),
        socket_count: Number(current.socket_count ?? 0),
        has_380_option: Boolean(current.has_380_option),
    };

    if (!Object.hasOwn(options, field)) {
        return options;
    }

    options[field] = field === 'has_380_option' ? Boolean(value) : Number(value);

    if (field === 'ancient_option' && options.ancient_option > 0) {
        options.harmony_option = 0;
        options.socket_count = 0;
    } else if (field === 'harmony_option' && options.harmony_option > 0) {
        options.ancient_option = 0;
        options.socket_count = 0;
    } else if (field === 'socket_count' && options.socket_count > 0) {
        options.ancient_option = 0;
        options.harmony_option = 0;
    }

    return options;
}

/**
 * Presents the active adapter's advanced item choices in both administrator editors.
 *
 * @param {Function} definition Supplies the selected catalog item reactively.
 * @param {Function} state Supplies canonical advanced option values.
 * @param {Function} update Applies one changed option through the parent editor.
 * @param {Function} level Supplies the selected item level.
 * @param {object} labels Localized fallback Harmony effect labels.
 * @returns {object} Alpine state for the shared advanced controls.
 */
export function itemAdvancedOptions(definition, state, update, level, labels) {
    return {
        /** Returns the active item metadata. */
        get definition() {
            return definition() ?? {};
        },
        /** Returns the parent's current canonical option fields. */
        get state() {
            return state();
        },
        /** Reports whether this item supports an advanced choice. */
        get visible() {
            return (this.definition.ancientOptions?.length ?? 0) > 0
                || (this.definition.harmonyOptions?.length ?? 0) > 0
                || this.definition.maxSockets > 0 || this.definition.allows380 === true;
        },
        /** Returns packed Harmony bytes with readable effect and level labels. */
        get harmonyChoices() {
            if (Number(level()) < Number(this.definition.harmonyMinimumItemLevel ?? 0)) {
                return [];
            }

            const maximum = this.definition.harmonyLevelFollowsItem ? Number(level()) : 15;
            const choices = [];

            for (const effect of this.definition.harmonyOptions ?? []) {
                const name = effect.label ?? labels[this.definition.harmonyType]?.[effect.value] ?? String(effect.value);

                for (let optionLevel = Number(effect.minimumLevel); optionLevel <= maximum; optionLevel += 1) {
                    const value = effect.values?.[optionLevel];
                    const amount = value === undefined ? '' : ` (+${value})`;
                    choices.push({ value: (effect.value << 4) | optionLevel, label: `${name} · Lv. ${optionLevel}${amount}` });
                }
            }

            return choices;
        },
        /** Returns a native set name or the legacy Ancient bonus label. */
        ancientLabel(value) {
            return this.definition.ancientOptionLabels?.[value] ?? `+${value}`;
        },
        /** Applies the new option to the owning form state. */
        update(field, value) {
            update(field, value);
        },
    };
}

/**
 * Creates repeatable item rows for an administrator Web Shop offer.
 *
 * @param {object} configuration Catalog metadata and existing or validation-returned item options.
 * @returns {object}
 */
export function shopOfferEditor(configuration) {
    const excellentBits = [1, 2, 4, 8, 16, 32];

    /**
     * Normalizes checkbox values returned from validation redirects or persisted models.
     *
     * @param {boolean|number|string|undefined} value Submitted checkbox state.
     * @returns {boolean}
     */
    const checkboxEnabled = (value) => value === true || value === 1 || value === '1';

    /**
     * Returns one complete safe item row for the offer form.
     *
     * @param {object} item Existing item values to normalize.
     * @returns {object}
     */
    const itemRow = (item = {}) => {
        const itemCode = item.item_code ?? '';
        const definition = configuration.items[itemCode] ?? null;
        const excellentMask = Number(item.excellent_mask) || 0;

        return {
            key: window.crypto.randomUUID(),
            item_code: itemCode,
            item_search: definition?.name ?? itemCode,
            item_suggestions_open: false,
            active_item_suggestion_index: -1,
            level: Number(item.level) || 0,
            durability: Number(item.durability ?? 255),
            option_level: Number(item.option_level) || 0,
            has_skill: checkboxEnabled(item.has_skill),
            has_luck: checkboxEnabled(item.has_luck),
            excellent_option_bits: excellentBits.filter(
                (bit) => (excellentMask & bit) !== 0,
            ),
            additional_variant_mask: nativeAdditionalVariant(definition?.nativeOptions, excellentMask).mask,
            ancient_option: Number(item.ancient_option ?? 0),
            harmony_option: Number(item.harmony_option ?? 0),
            socket_count: Number(item.socket_count ?? 0),
            has_380_option: checkboxEnabled(item.has_380_option),
            weight: Number(item.weight) || 1,
        };
    };

    const initialItems = configuration.initialItems.length > 0
        ? configuration.initialItems.map((item) => itemRow(item))
        : [itemRow()];

    return {
        catalog: configuration.items,
        itemLevels: configuration.itemLevels,
        optionLevels: configuration.optionLevels,
        itemOptionLabels: configuration.itemOptionLabels,
        ui: configuration.ui,
        offerType: configuration.initialOfferType,
        rewardMode: configuration.initialRewardMode,
        items: initialItems,

        /**
         * Adds another independently editable weighted reward item.
         */
        addItem() {
            this.items.push(itemRow());
        },

        /**
         * Removes an item while retaining at least one valid form row.
         *
         * @param {number} index Index of the item row selected for removal.
         */
        removeItem(index) {
            if (this.items.length === 1) {
                return;
            }

            this.items.splice(index, 1);
        },

        /**
         * Requires every visible item name to resolve to one exact verified catalog record.
         *
         * @returns {boolean}
         */
        validateItems() {
            let valid = true;

            this.items.forEach((item) => {
                const input = this.$root.querySelector(`[data-shop-item-key="${item.key}"]`);
                const definition = this.selectedItem(item);
                const selected = definition !== null && definition.nativeOptions?.constructionSupported !== false;
                const message = definition?.nativeOptions?.constructionSupported === false
                    ? this.ui.itemUnsupported
                    : this.ui.itemRequired;

                input?.setCustomValidity(selected ? '' : message);

                if (!selected && valid) {
                    input?.reportValidity();
                    valid = false;
                }
            });

            return valid;
        },

        /**
         * Returns the verified catalog definition selected for one reward row.
         *
         * @param {object} item Editable reward row.
         * @returns {object|null}
         */
        selectedItem(item) {
            return this.catalog[item.item_code] ?? null;
        },

        /**
         * Returns up to twelve verified catalog matches for one row's search text.
         *
         * @param {object} item Editable reward row.
         * @returns {Array<object>}
         */
        itemSuggestions(item) {
            const query = item.item_search.trim().toLocaleLowerCase();
            const definitions = Object.values(this.catalog);

            if (query === '') {
                return definitions.slice(0, 12);
            }

            return definitions
                .filter((definition) => definition.name.toLocaleLowerCase().includes(query))
                .slice(0, 12);
        },

        /**
         * Clears an exact selection while an administrator edits visible search text.
         *
         * @param {object} item Editable reward row.
         */
        filterItems(item) {
            const input = this.$root.querySelector(`[data-shop-item-key="${item.key}"]`);

            item.item_code = '';
            item.active_item_suggestion_index = -1;
            item.item_suggestions_open = true;
            input?.setCustomValidity('');
        },

        /**
         * Applies one exact verified catalog selection to a reward row.
         *
         * @param {object} item Editable reward row.
         * @param {object} definition Verified catalog definition.
         */
        selectItem(item, definition) {
            const input = this.$root.querySelector(`[data-shop-item-key="${item.key}"]`);

            item.item_code = definition.code;
            item.item_search = definition.name;
            item.ancient_option = definition.ancientOptions?.includes(item.ancient_option) ? item.ancient_option : 0;
            item.socket_count = Math.min(item.socket_count, Number(definition.maxSockets ?? 0));
            item.has_380_option = definition.allows380 === true && item.has_380_option;
            item.harmony_option = definition.harmonyOptions?.some((effect) => effect.value === (item.harmony_option >> 4)) ? item.harmony_option : 0;
            item.additional_variant_mask = nativeAdditionalVariant(definition.nativeOptions, item.additional_variant_mask).mask;

            if (definition.nativeOptions) {
                item.has_skill = definition.nativeOptions.skill && item.has_skill;
                item.has_luck = definition.nativeOptions.luck && item.has_luck;
                item.option_level = definition.nativeOptions.additional ? item.option_level : 0;
            }

            const allowedBits = new Set(this.excellentOptions(item).map((option) => option.bit));
            item.excellent_option_bits = item.excellent_option_bits.filter(
                (bit) => allowedBits.has(Number(bit)),
            );
            item.item_suggestions_open = false;
            item.active_item_suggestion_index = -1;
            input?.setCustomValidity('');
        },

        /**
         * Moves keyboard selection through one row's item suggestions.
         *
         * @param {object} item Editable reward row.
         * @param {number} direction Positive for down and negative for up.
         */
        moveItemSuggestion(item, direction) {
            const suggestions = this.itemSuggestions(item);

            if (!item.item_suggestions_open || suggestions.length === 0) {
                return;
            }

            const nextIndex = item.active_item_suggestion_index + direction;
            item.active_item_suggestion_index = Math.max(
                0,
                Math.min(suggestions.length - 1, nextIndex),
            );
        },

        /**
         * Applies the keyboard-highlighted catalog suggestion to one reward row.
         *
         * @param {object} item Editable reward row.
         */
        selectActiveItemSuggestion(item) {
            const definition = this.itemSuggestions(item)[item.active_item_suggestion_index];

            if (definition !== undefined) {
                this.selectItem(item, definition);
            }
        },

        /**
         * Closes one row's item suggestions without changing its selection.
         *
         * @param {object} item Editable reward row.
         */
        closeItemSuggestions(item) {
            item.item_suggestions_open = false;
            item.active_item_suggestion_index = -1;
        },

        /**
         * Returns excellent choices appropriate for one selected item family.
         *
         * @param {object} item Editable reward row.
         * @returns {Array<{bit: number, label: string}>}
         */
        excellentOptions(item) {
            const definition = this.selectedItem(item);

            if (definition?.nativeOptions) {
                return definition.nativeOptions.excellent;
            }

            let labels = this.itemOptionLabels.excellent.weapon;

            if (definition?.excellentType === 4) {
                labels = this.itemOptionLabels.excellent.wing;
            } else if (definition?.excellentType === 1) {
                labels = this.itemOptionLabels.excellent.armor;
            }

            return labels
                .map((label, index) => ({
                    bit: 1 << index,
                    label,
                }))
                .filter((option) => option.label !== '');
        },

        /**
         * Applies an advanced choice while clearing mutually exclusive reward options.
         *
         * @param {object} item Editable reward row.
         * @param {string} field Canonical advanced field.
         * @param {number|boolean} value Selected field value.
         */
        setAdvancedOption(item, field, value) {
            Object.assign(item, updatedAdvancedSelection(item, field, value));

            if (item.ancient_option > 0) {
                item.excellent_option_bits = [];
            }
        },

        /**
         * Calculates the six-bit excellent mask submitted for one reward row.
         *
         * @param {object} item Editable reward row.
         * @returns {number}
         */
        excellentMask(item) {
            const allowedBits = new Set(this.excellentOptions(item).map((option) => option.bit));

            const variant = nativeAdditionalVariant(this.selectedItem(item)?.nativeOptions, item.additional_variant_mask);

            return (item.excellent_option_bits
                .filter((bit) => allowedBits.has(Number(bit)))
                .reduce((mask, bit) => mask | Number(bit), 0)) | (item.option_level > 0 ? variant.mask : 0);
        },

        /**
         * Returns readable additional-option choices for one selected item family.
         *
         * @param {object} item Editable reward row.
         * @returns {Array<{value: number, label: string}>}
         */
        additionalOptionChoices(item) {
            const definition = this.selectedItem(item);

            if (definition?.nativeOptions) {
                const native = definition.nativeOptions;
                const variant = nativeAdditionalVariant(native, item.additional_variant_mask);

                return this.optionLevels
                    .filter((level) => level === 0 || native.additional)
                    .map((level) => ({
                        value: level,
                        label: level === 0 ? '0' : variant.label.replaceAll('{value}', String(level * variant.value)),
                    }));
            }

            return this.optionLevels.map((optionLevel) => {
                if (optionLevel === 0) {
                    return {
                        value: optionLevel,
                        label: '0',
                    };
                }

                let multiplier = 4;
                let suffix = '';

                if (definition?.optionType === 1) {
                    multiplier = 1;
                    suffix = '%';
                } else if (definition?.optionType === 2) {
                    multiplier = 5;
                }

                return {
                    value: optionLevel,
                    label: `+${optionLevel * multiplier}${suffix}`,
                };
            });
        },
    };
}

/**
 * Manages one exact item-exchange signature without duplicating catalog rules.
 *
 * @param {object} configuration Trusted catalog definitions and localized labels.
 * @returns {object} Alpine component state.
 */
export function creditExchangeOfferEditor(configuration) {
    const initialItem = configuration.items[configuration.itemCode] ?? null;

    return {
        items: configuration.items,
        itemLevels: configuration.itemLevels,
        optionLevels: configuration.optionLevels,
        itemOptionLabels: configuration.itemOptionLabels,
        ui: configuration.ui,
        itemCode: configuration.itemCode ?? '',
        itemSearch: initialItem?.name ?? '',
        itemSuggestionsOpen: false,
        activeItemSuggestionIndex: -1,
        level: Number(configuration.level ?? 0),
        optionLevel: Number(configuration.optionLevel ?? 0),
        hasSkill: Number(configuration.hasSkill) === 1,
        hasLuck: Number(configuration.hasLuck) === 1,
        excellentMask: Number(configuration.excellentMask ?? 0),
        ancientOption: Number(configuration.ancientOption ?? 0),

        /** Returns the exact catalog definition selected for the offer. */
        get selectedItem() {
            return this.items[this.itemCode] ?? null;
        },

        /** Returns up to twelve catalog entries matching the visible item query. */
        get itemSuggestions() {
            const query = this.itemSearch.trim().toLocaleLowerCase();

            if (query === '') {
                return Object.values(this.items).slice(0, 12);
            }

            return Object.values(this.items)
                .filter((item) => item.name.toLocaleLowerCase().includes(query))
                .slice(0, 12);
        },

        /** Returns excellent choices appropriate for the selected item family. */
        get excellentOptions() {
            if (this.selectedItem?.nativeOptions) {
                return this.selectedItem.nativeOptions.excellent;
            }

            const type = Number(this.selectedItem?.excellentType ?? 0);
            let labels = this.itemOptionLabels.excellent.weapon;

            if (type === 1) {
                labels = this.itemOptionLabels.excellent.armor;
            } else if (type === 4) {
                labels = this.itemOptionLabels.excellent.wing;
            }

            return labels
                .map((label, index) => ({
                    bit: 1 << index,
                    label,
                }))
                .filter((option) => option.label !== '');
        },

        /** Returns safe additional-option choices labeled for the selected family. */
        get additionalOptionChoices() {
            if (this.selectedItem?.nativeOptions) {
                const native = this.selectedItem.nativeOptions;

                return this.optionLevels
                    .filter((level) => level === 0 || native.additional)
                    .map((level) => ({
                        value: level,
                        label: level === 0 ? '0' : native.additionalLabel.replace('{value}', String(level * native.additionalValue)),
                    }));
            }

            return this.optionLevels.map((optionLevel) => {
                if (optionLevel === 0) {
                    return {
                        value: optionLevel,
                        label: '0',
                    };
                }

                let multiplier = 4;
                let suffix = '';

                if (this.selectedItem?.optionType === 1) {
                    multiplier = 1;
                    suffix = '%';
                } else if (this.selectedItem?.optionType === 2) {
                    multiplier = 5;
                }

                return {
                    value: optionLevel,
                    label: `+${optionLevel * multiplier}${suffix}`,
                };
            });
        },

        /** Builds the selected item's title with its level and excellent state. */
        get itemTitle() {
            if (this.selectedItem === null) {
                return '';
            }

            const prefix = nativeExcellentMask(this.selectedItem.nativeOptions, this.excellentMask) > 0 && this.selectedItem.excellentType !== 4
                ? `${this.itemOptionLabels.excellentPrefix} `
                : '';
            const level = this.level > 0 ? ` +${this.level}` : '';

            return `${prefix}${this.selectedItem.name}${level}`;
        },

        /** Formats the selected additional option for the offer preview. */
        get additionalOption() {
            if (this.optionLevel <= 0 || this.selectedItem === null) {
                return null;
            }

            if (this.selectedItem.nativeOptions) {
                const native = this.selectedItem.nativeOptions;

                return native.additionalLabel?.replace('{value}', String(this.optionLevel * native.additionalValue)) ?? null;
            }

            if (this.selectedItem.optionType === 1) {
                return `${this.itemOptionLabels.automaticHpRecovery} +${this.optionLevel}%`;
            }

            if (this.selectedItem.optionType === 2) {
                return `${this.itemOptionLabels.additionalDefenseRate} +${this.optionLevel * 5}`;
            }

            const label = this.selectedItem.excellentType === 1
                ? this.itemOptionLabels.additionalDefense
                : this.itemOptionLabels.additionalDamage;

            return `${label} +${this.optionLevel * 4}`;
        },

        /** Returns every exact option currently configured for the preview. */
        get fullItemOptions() {
            const options = [];

            if (this.hasSkill) {
                options.push(this.ui.skill);
            }

            if (this.hasLuck) {
                options.push(this.ui.luck);
            }

            if (this.additionalOption !== null) {
                options.push(this.additionalOption);
            }

            for (const option of this.excellentOptions) {
                if (this.hasExcellentBit(option.bit)) {
                    options.push(option.label);
                }
            }

            if (this.ancientOption > 0) {
                options.push(`${this.ui.ancient}: ${this.ancientOption}`);
            }

            return options;
        },

        /** Reports whether one exact excellent-option bit is selected. */
        hasExcellentBit(bit) {
            return (this.excellentMask & bit) !== 0;
        },

        /** Toggles one exact excellent-option bit in the submitted mask. */
        toggleExcellentBit(bit) {
            this.excellentMask ^= bit;
        },

        /** Clears excellent options when the selected catalog family changes. */
        clearExcellentOptions() {
            this.excellentMask = 0;
        },

        /** Clears the exact item while the administrator edits its visible name. */
        filterItems() {
            this.itemCode = '';
            this.activeItemSuggestionIndex = -1;
            this.itemSuggestionsOpen = true;
            this.$refs.itemSearch.setCustomValidity('');
        },

        /** Selects one exact item from the verified catalog. */
        selectItem(item) {
            this.itemCode = item.code;
            this.itemSearch = item.name;
            this.clearExcellentOptions();
            this.itemSuggestionsOpen = false;
            this.activeItemSuggestionIndex = -1;
            this.$refs.itemSearch.setCustomValidity('');
        },

        /** Moves keyboard focus through the filtered item suggestions. */
        moveItemSuggestion(direction) {
            if (!this.itemSuggestionsOpen || this.itemSuggestions.length === 0) {
                return;
            }

            const nextIndex = this.activeItemSuggestionIndex + direction;
            this.activeItemSuggestionIndex = Math.max(
                0,
                Math.min(this.itemSuggestions.length - 1, nextIndex),
            );
        },

        /** Selects the keyboard-highlighted catalog item when one exists. */
        selectActiveItemSuggestion() {
            const item = this.itemSuggestions[this.activeItemSuggestionIndex];

            if (item !== undefined) {
                this.selectItem(item);
            }
        },

        /** Closes item suggestions without changing the exact selection. */
        closeItemSuggestions() {
            this.itemSuggestionsOpen = false;
            this.activeItemSuggestionIndex = -1;
        },

        /** Prevents submission until the visible query resolves to a catalog item. */
        validateSelection(event) {
            if (this.selectedItem !== null) {
                this.$refs.itemSearch.setCustomValidity('');

                return;
            }

            event.preventDefault();
            this.$refs.itemSearch.setCustomValidity(this.ui.itemRequired);
            this.$refs.itemSearch.reportValidity();
        },
    };
}

/**
 * Creates the bilingual news editor and recoverable-delete confirmation state.
 *
 * @param {Array<object>} posts The administrator-visible article records.
 * @param {string} createUrl The application route used to create articles.
 * @returns {object}
 */
export function contentManager(posts, createUrl) {
    return {
        posts,
        editorOpen: false,
        deleteOpen: false,
        editing: false,
        formAction: createUrl,
        deleteAction: '',
        form: {
            slug: '',
            type: 'news',
            title_en: '',
            title_bg: '',
            excerpt_en: '',
            excerpt_bg: '',
            body_en: '',
            body_bg: '',
            status: 'draft',
            published_at: '',
        },

        /**
         * Opens a blank bilingual article form.
         */
        openCreate() {
            this.editing = false;
            this.formAction = createUrl;
            this.form = {
                slug: '',
                type: 'news',
                title_en: '',
                title_bg: '',
                excerpt_en: '',
                excerpt_bg: '',
                body_en: '',
                body_bg: '',
                status: 'draft',
                published_at: '',
            };
            this.editorOpen = true;
            this.$nextTick(() => this.$refs.newsTitle?.focus());
        },

        /**
         * Opens an existing article in the same bilingual editor.
         *
         * @param {object} post The selected administrator article payload.
         */
        openEdit(post) {
            this.editing = true;
            this.formAction = post.update_url;
            this.form = {
                slug: post.slug,
                type: post.type,
                title_en: post.title_en,
                title_bg: post.title_bg,
                excerpt_en: post.excerpt_en,
                excerpt_bg: post.excerpt_bg,
                body_en: post.body_en,
                body_bg: post.body_bg,
                status: post.status,
                published_at: post.published_at,
            };
            this.editorOpen = true;
            this.$nextTick(() => this.$refs.newsTitle?.focus());
        },

        /**
         * Closes the article editor without persisting changes.
         */
        closeEditor() {
            this.editorOpen = false;
        },

        /**
         * Opens the soft-delete confirmation for one selected article.
         *
         * @param {object} post The article selected for recoverable deletion.
         */
        openDelete(post) {
            this.form.title_en = post.title_en;
            this.deleteAction = post.delete_url;
            this.deleteOpen = true;
        },

        /**
         * Closes the soft-delete confirmation without changing content.
         */
        closeDelete() {
            this.deleteOpen = false;
        },
    };
}

/**
 * Creates the bilingual download editor and recoverable-delete dialog state.
 *
 * @param {Array<object>} downloads The administrator-visible download records.
 * @param {string} createUrl The route used to create downloads.
 * @returns {object}
 */
export function downloadManager(downloads, createUrl) {
    /**
     * Returns a fresh download form state without sharing mutable values.
     *
     * @returns {object}
     */
    const emptyForm = () => ({
        slug: '',
        category: 'client',
        title_en: '',
        title_bg: '',
        description_en: '',
        description_bg: '',
        version: '',
        file_size: '',
        download_url: '',
        checksum_sha256: '',
        sort_order: 0,
        status: 'draft',
        published_at: '',
    });

    return {
        downloads,
        editorOpen: false,
        deleteOpen: false,
        editing: false,
        formAction: createUrl,
        deleteAction: '',
        form: emptyForm(),

        /**
         * Opens a blank bilingual download form.
         */
        openCreate() {
            this.editing = false;
            this.formAction = createUrl;
            this.form = emptyForm();
            this.editorOpen = true;
            this.$nextTick(() => this.$refs.downloadTitle?.focus());
        },

        /**
         * Opens an existing download in the shared editor.
         *
         * @param {object} download The selected administrator download payload.
         */
        openEdit(download) {
            this.editing = true;
            this.formAction = download.update_url;
            this.form = { ...download };
            this.editorOpen = true;
            this.$nextTick(() => this.$refs.downloadTitle?.focus());
        },

        /**
         * Closes the editor without persisting changes.
         */
        closeEditor() {
            this.editorOpen = false;
        },

        /**
         * Opens the recoverable-delete confirmation for one download.
         *
         * @param {object} download The download selected for deletion.
         */
        openDelete(download) {
            this.form.title_en = download.title_en;
            this.deleteAction = download.delete_url;
            this.deleteOpen = true;
        },

        /**
         * Closes the delete dialog without changing content.
         */
        closeDelete() {
            this.deleteOpen = false;
        },
    };
}

/**
 * Creates the public server-directory dropdown state.
 *
 * @returns {object}
 */
export function serverSwitcher() {
    return {
        open: false,

        /**
         * Opens or closes the list of related server websites.
         */
        toggle() {
            this.open = !this.open;
        },

        /**
         * Closes the destination list without navigating.
         */
        close() {
            this.open = false;
        },
    };
}

/**
 * Creates the administrator editor for public server destinations.
 *
 * @param {Array<object>} servers The administrator-visible server records.
 * @param {string} createUrl The route used to create destinations.
 * @param {string} defaultVersion The current website server version.
 * @returns {object}
 */
export function gameServerManager(servers, createUrl, defaultVersion) {
    /**
     * Returns a fresh server form without shared mutable state.
     *
     * @returns {object}
     */
    const emptyForm = () => ({
        slug: '',
        name: '',
        version: defaultVersion,
        experience: '9999x',
        drop: '60%',
        capacity: 500,
        show_online_status: true,
        show_online_users: true,
        is_current: false,
        is_visible: true,
        website_url: '',
        sort_order: 10,
    });

    return {
        servers,
        editorOpen: false,
        deleteOpen: false,
        editing: false,
        formAction: createUrl,
        deleteAction: '',
        form: emptyForm(),

        /**
         * Opens a blank destination editor.
         */
        openCreate() {
            this.editing = false;
            this.formAction = createUrl;
            this.form = emptyForm();
            this.editorOpen = true;
            this.$nextTick(() => this.$refs.serverName?.focus());
        },

        /**
         * Opens the automatic current server so saving it creates its first record.
         *
         * @param {object} server The unsaved values taken from the game profile.
         */
        openAutomatic(server) {
            this.editing = false;
            this.formAction = createUrl;
            this.form = { ...server };
            this.editorOpen = true;
            this.$nextTick(() => this.$refs.serverName?.focus());
        },

        /**
         * Opens an existing destination in the shared editor.
         *
         * @param {object} server The selected server-directory record.
         */
        openEdit(server) {
            this.editing = true;
            this.formAction = server.update_url;
            this.form = { ...server };
            this.editorOpen = true;
            this.$nextTick(() => this.$refs.serverName?.focus());
        },

        /**
         * Closes the destination editor without saving.
         */
        closeEditor() {
            this.editorOpen = false;
        },

        /**
         * Opens deletion confirmation for an external destination.
         *
         * @param {object} server The external destination selected for deletion.
         */
        openDelete(server) {
            this.form.name = server.name;
            this.deleteAction = server.delete_url;
            this.deleteOpen = true;
        },

        /**
         * Closes deletion confirmation without changing the directory.
         */
        closeDelete() {
            this.deleteOpen = false;
        },
    };
}

/**
 * Creates the shared Credits package create and edit dialog state.
 *
 * @param {object} configuration Package routes and version-safe form defaults.
 * @returns {object}
 */
export function creditPackageManager(configuration) {
    /**
     * Returns a fresh package form without sharing mutable values.
     *
     * @returns {object}
     */
    const emptyForm = () => ({
        title_en: '',
        title_bg: '',
        credits: 500,
        price: '5.00',
        currency: configuration.defaultCurrency,
        status: 'draft',
        sort_order: 0,
    });

    return {
        editorOpen: false,
        editing: false,
        formAction: configuration.createUrl,
        form: emptyForm(),

        /** Opens a blank Credits package editor. */
        openCreate() {
            this.editing = false;
            this.formAction = configuration.createUrl;
            this.form = emptyForm();
            this.editorOpen = true;
            this.$nextTick(() => this.$refs.packageTitle?.focus());
        },

        /**
         * Opens an existing Credits package in the shared editor.
         *
         * @param {object} creditPackage The selected package and its update route.
         */
        openEdit(creditPackage) {
            this.editing = true;
            this.formAction = creditPackage.update_url;
            this.form = { ...creditPackage };
            this.editorOpen = true;
            this.$nextTick(() => this.$refs.packageTitle?.focus());
        },

        /** Closes the Credits package editor without persisting changes. */
        closeEditor() {
            this.editorOpen = false;
        },
    };
}

/**
 * Creates the searchable account selector and full item-option preview for grants.
 *
 * @param {object} configuration Server-rendered routes, item metadata and initial form values.
 * @returns {object}
 */
export function itemGrantManager(configuration) {
    const excellentBits = [1, 2, 4, 8, 16, 32];
    const initialExcellentMask = Number(configuration.initialExcellentMask) || 0;
    const initialHarmonyOption = Number(configuration.initialHarmonyOption) || 0;
    const initialItem = configuration.items[configuration.initialItemCode] ?? null;

    return {
        searchUrl: configuration.searchUrl,
        items: configuration.items,
        itemLevels: configuration.itemLevels,
        optionLevels: configuration.optionLevels,
        itemOptionLabels: configuration.itemOptionLabels,
        priceModifiers: configuration.priceModifiers ?? {},
        markupPercentage: Number(configuration.markupPercentage) || 0,
        ui: configuration.ui,
        confirmationOpen: false,
        accountId: configuration.initialAccountId,
        selectedAccount: null,
        suggestions: [],
        suggestionsOpen: false,
        searchLoading: false,
        searchFailed: false,
        activeSuggestionIndex: -1,
        searchTimer: null,
        searchRequest: null,
        itemCode: configuration.initialItemCode,
        itemSearch: initialItem?.name ?? '',
        itemSuggestionsOpen: false,
        activeItemSuggestionIndex: -1,
        level: Number(configuration.initialLevel) || 0,
        durability: Number(configuration.initialDurability) || 0,
        optionLevel: Number(configuration.initialOptionLevel) || 0,
        hasSkill: Boolean(configuration.initialHasSkill),
        hasLuck: Boolean(configuration.initialHasLuck),
        excellentOptionBits: excellentBits.filter(
            (bit) => (initialExcellentMask & bit) !== 0,
        ),
        additionalVariantMask: nativeAdditionalVariant(initialItem?.nativeOptions, initialExcellentMask).mask,
        ancientOption: Number(configuration.initialAncientOption) || 0,
        harmonyEffect: (initialHarmonyOption >> 4) & 0x0F,
        harmonyLevel: initialHarmonyOption & 0x0F,
        socketCount: Number(configuration.initialSocketCount) || 0,
        has380Option: Boolean(configuration.initialHas380Option),

        /**
         * Loads an exact initial account after a completed grant redirect.
         *
         * @returns {void}
         */
        init() {
            if (this.accountId.trim().length >= 2) {
                this.scheduleAccountSearch(0);
            }
        },

        /**
         * Releases pending account searches when the component leaves the page.
         *
         * @returns {void}
         */
        destroy() {
            window.clearTimeout(this.searchTimer);
            this.searchRequest?.abort();
        },

        /**
         * Returns the catalog definition selected by the administrator.
         *
         * @returns {object|null}
         */
        get selectedItem() {
            return this.items[this.itemCode] ?? null;
        },

        /**
         * Reports whether the selected version-owned item exposes advanced controls.
         *
         * @returns {boolean}
         */
        get hasAdvancedOptions() {
            return (this.selectedItem?.ancientOptions?.length ?? 0) > 0
                || this.selectedItem?.allows380 === true
                || (this.selectedItem?.harmonyOptions?.length ?? 0) > 0
                || (this.selectedItem?.maxSockets ?? 0) > 0;
        },

        /**
         * Applies shared advanced controls without changing generator pricing behavior.
         *
         * @param {string} field Canonical advanced field.
         * @param {number|boolean} value New option value.
         */
        setAdvancedOption(field, value) {
            const options = updatedAdvancedSelection({
                ancient_option: this.ancientOption,
                harmony_option: this.harmonyOption,
                socket_count: this.socketCount,
                has_380_option: this.has380Option,
            }, field, value);
            this.ancientOption = options.ancient_option;
            this.harmonyEffect = options.harmony_option >> 4;
            this.harmonyLevel = options.harmony_option & 15;
            this.socketCount = options.socket_count;
            this.has380Option = options.has_380_option;

            if (this.ancientOption > 0) {
                this.excellentOptionBits = [];
            }
        },

        /**
         * Returns the native Harmony byte represented by the visible controls.
         *
         * @returns {number}
         */
        get harmonyOption() {
            if (this.harmonyEffect === 0) {
                return 0;
            }

            return (this.harmonyEffect << 4) | this.harmonyLevel;
        },

        /**
         * Returns Harmony levels accepted for the selected effect.
         *
         * @returns {Array<number>}
         */
        get availableHarmonyLevels() {
            const option = this.selectedItem?.harmonyOptions?.find(
                (candidate) => Number(candidate.value) === this.harmonyEffect,
            );
            const minimumLevel = Number(option?.minimumLevel ?? 0);

            return Array.from(
                { length: 16 - minimumLevel },
                (_, index) => minimumLevel + index,
            );
        },

        /**
         * Returns item levels allowed by the selected version-owned pricing record.
         *
         * @returns {Array<number>}
         */
        get availableItemLevels() {
            const maximum = this.selectedItem?.maxLevel ?? Math.max(...this.itemLevels);

            return this.itemLevels.filter((itemLevel) => itemLevel <= maximum);
        },

        /**
         * Returns up to twelve catalog items matching the current visible name query.
         *
         * @returns {Array<object>}
         */
        get itemSuggestions() {
            const query = this.itemSearch.trim().toLocaleLowerCase();

            if (query === '') {
                return Object.values(this.items).slice(0, 12);
            }

            return Object.values(this.items)
                .filter((item) => item.name.toLocaleLowerCase().includes(query))
                .slice(0, 12);
        },

        /**
         * Returns the six-bit excellent mask submitted to the server.
         *
         * @returns {number}
         */
        get excellentMask() {
            const allowedBits = new Set(this.excellentOptions.map((option) => option.bit));

            const variant = nativeAdditionalVariant(this.selectedItem?.nativeOptions, this.additionalVariantMask);

            return (this.excellentOptionBits
                .filter((bit) => allowedBits.has(Number(bit)))
                .reduce(
                    (mask, bit) => mask | Number(bit),
                    0,
                )) | (this.optionLevel > 0 ? variant.mask : 0);
        },

        /**
         * Returns excellent choices appropriate for the selected item family.
         *
         * @returns {Array<object>}
         */
        get excellentOptions() {
            if (this.selectedItem?.nativeOptions) {
                return this.selectedItem.nativeOptions.excellent;
            }

            let labels = this.itemOptionLabels.excellent.weapon;

            if (this.selectedItem?.excellentType === 4) {
                labels = this.itemOptionLabels.excellent.wing;
            } else if (this.selectedItem?.excellentType === 1) {
                labels = this.itemOptionLabels.excellent.armor;
            }

            return labels
                .map((label, index) => ({
                    bit: 1 << index,
                    label,
                }))
                .filter((option) => option.label !== '');
        },

        /**
         * Returns labels for the excellent bits currently enabled.
         *
         * @returns {Array<string>}
         */
        get selectedExcellentOptions() {
            return this.excellentOptions
                .filter((option) => this.excellentOptionBits.some(
                    (bit) => Number(bit) === option.bit,
                ))
                .map((option) => option.label);
        },

        /**
         * Builds the selected item's title with level and excellent state.
         *
         * @returns {string}
         */
        get itemTitle() {
            if (this.selectedItem === null) {
                return this.itemCode;
            }

            const prefix = this.excellentMask > 0 && this.selectedItem.excellentType !== 4
                ? `${this.itemOptionLabels.excellentPrefix} `
                : '';
            const level = this.level > 0 ? ` +${this.level}` : '';

            return `${prefix}${this.selectedItem.name}${level}`;
        },

        /**
         * Formats the additional option according to the selected item family.
         *
         * @returns {string|null}
         */
        get additionalOption() {
            if (this.optionLevel <= 0 || this.selectedItem === null) {
                return null;
            }

            if (this.selectedItem.nativeOptions) {
                const native = nativeAdditionalVariant(this.selectedItem.nativeOptions, this.additionalVariantMask);

                return native.label?.replaceAll('{value}', String(this.optionLevel * native.value)) ?? null;
            }

            if (this.selectedItem.optionType === 1) {
                return `${this.itemOptionLabels.automaticHpRecovery} +${this.optionLevel}%`;
            }

            if (this.selectedItem.optionType === 2) {
                return `${this.itemOptionLabels.additionalDefenseRate} +${this.optionLevel * 5}`;
            }

            const label = this.selectedItem.excellentType === 1
                ? this.itemOptionLabels.additionalDefense
                : this.itemOptionLabels.additionalDamage;

            return `${label} +${this.optionLevel * 4}`;
        },

        /**
         * Returns safe additional-option choices labeled for the selected item family.
         *
         * @returns {Array<{value: number, label: string}>}
         */
        get additionalOptionChoices() {
            if (this.selectedItem?.nativeOptions) {
                const native = this.selectedItem.nativeOptions;
                const variant = nativeAdditionalVariant(native, this.additionalVariantMask);

                return this.optionLevels
                    .filter((level) => level === 0 || native.additional)
                    .map((level) => ({
                        value: level,
                        label: level === 0 ? '0' : variant.label.replaceAll('{value}', String(level * variant.value)),
                    }));
            }

            const maximum = this.selectedItem?.maxOption ?? Math.max(...this.optionLevels);

            return this.optionLevels
                .filter((optionLevel) => optionLevel <= maximum)
                .map((optionLevel) => {
                if (optionLevel === 0) {
                    return {
                        value: optionLevel,
                        label: '0',
                    };
                }

                let multiplier = 4;
                let suffix = '';

                if (this.selectedItem?.optionType === 1) {
                    multiplier = 1;
                    suffix = '%';
                } else if (this.selectedItem?.optionType === 2) {
                    multiplier = 5;
                }

                return {
                    value: optionLevel,
                    label: `+${optionLevel * multiplier}${suffix}`,
                };
                });
        },

        /**
         * Calculates the preview price from version-owned item pricing inputs.
         *
         * @returns {number}
         */
        get calculatedPrice() {
            if (this.selectedItem?.basePrice === undefined) {
                return 0;
            }

            const basePrice = Number(this.selectedItem.basePrice)
                + (this.level * Number(this.priceModifiers.level ?? 0))
                + (this.optionLevel * Number(this.priceModifiers.additionalOption ?? 0))
                + (this.hasSkill ? Number(this.priceModifiers.skill ?? 0) : 0)
                + (this.hasLuck ? Number(this.priceModifiers.luck ?? 0) : 0)
                + (this.excellentOptionBits.length * Number(this.priceModifiers.excellentOption ?? 0))
                + Number(this.selectedItem.ancientPrices?.[this.ancientOption]
                    ?? ((this.ancientOption === 5 ? Number(this.priceModifiers.ancientFive ?? 0) : 0)
                        + (this.ancientOption === 10 ? Number(this.priceModifiers.ancientTen ?? 0) : 0)))
                + (this.has380Option ? Number(this.priceModifiers.option380 ?? 0) : 0)
                + (this.harmonyOption > 0 ? Number(this.priceModifiers.harmony ?? 0) : 0)
                + (this.socketCount * Number(this.priceModifiers.socket ?? 0));

            return basePrice + Math.ceil((basePrice * this.markupPercentage) / 100);
        },

        /**
         * Returns every enabled option for the delivery preview.
         *
         * @returns {Array<string>}
         */
        get fullItemOptions() {
            const options = [];

            if (this.hasSkill) {
                options.push(this.ui.skill);
            }

            if (this.hasLuck) {
                options.push(this.ui.luck);
            }

            if (this.additionalOption !== null) {
                options.push(this.additionalOption);
            }

            options.push(...this.selectedExcellentOptions);

            if (this.ancientOption > 0) {
                options.push(this.selectedItem?.ancientOptionLabels?.[this.ancientOption] ?? (this.ancientOption === 5 ? this.ui.ancientFive : this.ui.ancientTen));
            }

            if (this.has380Option) {
                options.push(this.ui.option380);
            }

            if (this.harmonyOption > 0) {
                const effect = this.selectedItem?.harmonyOptions?.find((option) => option.value === this.harmonyEffect);
                const amount = effect?.values?.[this.harmonyLevel] ?? this.harmonyLevel;
                options.push(`${this.ui.harmony}: ${this.harmonyOptionLabel(this.harmonyEffect)} +${amount}`);
            }

            if (this.socketCount > 0) {
                options.push(this.ui.socketCount.replace(':count', this.socketCount));
            }

            return options;
        },

        /**
         * Requires a catalog selection before opening the final confirmation.
         *
         * @returns {void}
         */
        openConfirmation() {
            if (this.selectedItem === null) {
                this.$refs.itemSearch.setCustomValidity(this.ui.itemRequired);
                this.$refs.itemSearch.reportValidity();

                return;
            }

            if (this.selectedItem.nativeOptions?.constructionSupported === false) {
                this.$refs.itemSearch.setCustomValidity(this.ui.itemUnsupported);
                this.$refs.itemSearch.reportValidity();

                return;
            }

            this.$refs.itemSearch.setCustomValidity('');
            this.confirmationOpen = true;
        },

        /**
         * Clears the selected item while the administrator edits its visible name.
         *
         * @returns {void}
         */
        filterItems() {
            this.itemCode = '';
            this.activeItemSuggestionIndex = -1;
            this.itemSuggestionsOpen = true;
            this.$refs.itemSearch.setCustomValidity('');
        },

        /**
         * Selects one exact item from the verified catalog.
         *
         * @param {object} item Catalog item selected by the administrator.
         * @returns {void}
         */
        selectItem(item) {
            this.itemCode = item.code;
            this.additionalVariantMask = nativeAdditionalVariant(item.nativeOptions, this.additionalVariantMask).mask;
            this.itemSearch = item.name;
            this.level = Math.min(this.level, item.maxLevel ?? this.level);
            this.optionLevel = Math.min(this.optionLevel, item.maxOption ?? this.optionLevel);

            if (item.nativeOptions?.additional === false) {
                this.optionLevel = 0;
            }
            this.hasSkill = (item.allowsSkill === false || item.nativeOptions?.skill === false) ? false : this.hasSkill;
            this.hasLuck = (item.allowsLuck === false || item.nativeOptions?.luck === false) ? false : this.hasLuck;
            const allowedBits = new Set(this.excellentOptions.map((option) => option.bit));
            this.excellentOptionBits = this.excellentOptionBits.filter(
                (bit) => allowedBits.has(Number(bit)),
            ).slice(0, item.maxExcellent ?? excellentBits.length);
            this.ancientOption = item.ancientOptions?.includes(this.ancientOption)
                ? this.ancientOption
                : 0;
            this.has380Option = item.allows380 === true ? this.has380Option : false;
            const harmonyOption = item.harmonyOptions?.find(
                (option) => Number(option.value) === this.harmonyEffect,
            );

            if (harmonyOption === undefined) {
                this.harmonyEffect = 0;
                this.harmonyLevel = 0;
            } else {
                this.harmonyLevel = Math.max(
                    this.harmonyLevel,
                    Number(harmonyOption.minimumLevel),
                );
            }

            this.socketCount = Math.min(this.socketCount, Number(item.maxSockets ?? 0));
            this.itemSuggestionsOpen = false;
            this.activeItemSuggestionIndex = -1;
            this.$refs.itemSearch.setCustomValidity('');
        },

        /**
         * Returns the localized Harmony effect name for the selected item family.
         *
         * @param {number} value Native Harmony effect index.
         * @returns {string}
         */
        harmonyOptionLabel(value) {
            return this.selectedItem?.harmonyOptions?.find((option) => option.value === value)?.label
                ?? this.ui.harmonyOptions?.[this.selectedItem?.harmonyType]?.[value] ?? String(value);
        },

        /**
         * Enforces the Ancient and Excellent mutual-exclusion rule in the preview.
         *
         * @returns {void}
         */
        selectAncientOption() {
            if (this.ancientOption > 0) {
                this.excellentOptionBits = [];
            }
        },

        /**
         * Normalizes the Harmony level and clears mutually exclusive socket data.
         *
         * @returns {void}
         */
        selectHarmonyEffect() {
            if (this.harmonyEffect === 0) {
                this.harmonyLevel = 0;

                return;
            }

            const option = this.selectedItem?.harmonyOptions?.find(
                (candidate) => Number(candidate.value) === this.harmonyEffect,
            );
            this.harmonyLevel = Math.max(
                this.harmonyLevel,
                Number(option?.minimumLevel ?? 0),
            );
            this.socketCount = 0;
        },

        /**
         * Clears Harmony when the selected item receives empty socket slots.
         *
         * @returns {void}
         */
        selectSocketCount() {
            if (this.socketCount > 0) {
                this.harmonyEffect = 0;
                this.harmonyLevel = 0;
            }
        },

        /**
         * Moves keyboard focus through the filtered item suggestions.
         *
         * @param {number} direction Positive for down and negative for up.
         * @returns {void}
         */
        moveItemSuggestion(direction) {
            if (!this.itemSuggestionsOpen || this.itemSuggestions.length === 0) {
                return;
            }

            const nextIndex = this.activeItemSuggestionIndex + direction;
            this.activeItemSuggestionIndex = Math.max(
                0,
                Math.min(this.itemSuggestions.length - 1, nextIndex),
            );
        },

        /**
         * Selects the keyboard-highlighted catalog item when one exists.
         *
         * @returns {void}
         */
        selectActiveItemSuggestion() {
            const item = this.itemSuggestions[this.activeItemSuggestionIndex];

            if (item !== undefined) {
                this.selectItem(item);
            }
        },

        /**
         * Closes item suggestions without changing the current catalog selection.
         *
         * @returns {void}
         */
        closeItemSuggestions() {
            this.itemSuggestionsOpen = false;
            this.activeItemSuggestionIndex = -1;
        },

        /**
         * Debounces account lookup after the administrator changes the query.
         *
         * @param {number} delay Milliseconds to wait before requesting suggestions.
         * @returns {void}
         */
        scheduleAccountSearch(delay = 250) {
            window.clearTimeout(this.searchTimer);
            this.selectedAccount = null;
            this.activeSuggestionIndex = -1;

            if (this.accountId.trim().length < 2) {
                this.searchRequest?.abort();
                this.suggestions = [];
                this.suggestionsOpen = false;
                this.searchLoading = false;
                this.searchFailed = false;

                return;
            }

            this.suggestionsOpen = true;
            this.searchTimer = window.setTimeout(
                () => this.searchAccounts(),
                delay,
            );
        },

        /**
         * Requests at most ten server-side account matches for the current query.
         *
         * @returns {Promise<void>}
         */
        async searchAccounts() {
            const query = this.accountId.trim();

            if (query.length < 2) {
                return;
            }

            this.searchRequest?.abort();
            this.searchRequest = new AbortController();
            const activeRequest = this.searchRequest;
            const parameters = new URLSearchParams({ search: query });
            this.searchLoading = true;
            this.searchFailed = false;

            try {
                const response = await window.fetch(`${this.searchUrl}?${parameters.toString()}`, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: activeRequest.signal,
                });

                if (!response.ok) {
                    throw new Error(`Account search failed with ${response.status}.`);
                }

                const payload = await response.json();

                if (query === this.accountId.trim()) {
                    this.suggestions = payload.data ?? [];
                    this.suggestionsOpen = true;
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    this.searchFailed = true;
                    this.suggestions = [];
                }
            } finally {
                if (this.searchRequest === activeRequest) {
                    this.searchLoading = false;
                }
            }
        },

        /**
         * Selects one authoritative account suggestion.
         *
         * @param {object} account Account identifier and online state from the server.
         * @returns {void}
         */
        selectAccount(account) {
            this.accountId = account.account_id;
            this.selectedAccount = account;
            this.suggestionsOpen = false;
            this.activeSuggestionIndex = -1;
        },

        /**
         * Moves keyboard focus through the current account suggestions.
         *
         * @param {number} direction Positive for down and negative for up.
         * @returns {void}
         */
        moveSuggestion(direction) {
            if (!this.suggestionsOpen || this.suggestions.length === 0) {
                return;
            }

            const nextIndex = this.activeSuggestionIndex + direction;
            this.activeSuggestionIndex = Math.max(
                0,
                Math.min(this.suggestions.length - 1, nextIndex),
            );
        },

        /**
         * Selects the keyboard-highlighted suggestion when one exists.
         *
         * @returns {void}
         */
        selectActiveSuggestion() {
            const account = this.suggestions[this.activeSuggestionIndex];

            if (account !== undefined) {
                this.selectAccount(account);
            }
        },

        /**
         * Closes account suggestions without changing the typed value.
         *
         * @returns {void}
         */
        closeSuggestions() {
            this.suggestionsOpen = false;
            this.activeSuggestionIndex = -1;
        },
    };
}

/**
 * Creates the wallet adjustment preview and confirmation state.
 *
 * @param {number} initialBalance The authoritative balance rendered by Laravel.
 * @returns {object}
 */
export function walletManager(initialBalance) {
    return {
        initialBalance,
        direction: 'credit',
        amount: 1,
        confirmationOpen: false,

        /**
         * Calculates the client-side preview without replacing server validation.
         *
         * @returns {number}
         */
        get previewBalance() {
            const normalizedAmount = Number.isFinite(Number(this.amount))
                ? Math.max(0, Number(this.amount))
                : 0;

            return this.direction === 'credit'
                ? this.initialBalance + normalizedAmount
                : this.initialBalance - normalizedAmount;
        },

        /**
         * Opens confirmation only after native form constraints pass.
         */
        openConfirmation() {
            if (!this.$refs.walletForm.reportValidity()) {
                return;
            }

            this.confirmationOpen = true;
        },

        /**
         * Closes confirmation without submitting a wallet write.
         */
        closeConfirmation() {
            this.confirmationOpen = false;
        },

        /**
         * Submits the unchanged form and shared idempotency key exactly once per click.
         */
        submitAdjustment() {
            this.$refs.walletForm.submit();
        },
    };
}

/**
 * Creates the modal state for one idempotent character VIP purchase.
 *
 * @param {Array<object>} plans Localized VIP plans available to the player.
 * @param {string} initialPlanId The plan restored from old input or the first offer.
 * @param {string} initialCharacter The character restored from old input or account order.
 * @param {boolean} initiallyOpen Whether validation feedback should reopen the modal.
 * @returns {object} Alpine state for plan selection and purchase confirmation.
 */
export function vipPurchaseManager(
    plans,
    initialPlanId,
    initialCharacter,
    initiallyOpen,
) {
    return {
        vipOpen: initiallyOpen,
        confirmationOpen: false,
        plans,
        selectedPlanId: initialPlanId,
        selectedCharacter: initialCharacter,

        /**
         * Returns the currently selected localized plan without callback functions.
         *
         * @returns {object|null}
         */
        get selectedPlan() {
            for (const plan of this.plans) {
                if (String(plan.id) === String(this.selectedPlanId)) {
                    return plan;
                }
            }

            return null;
        },
    };
}

/**
 * Creates the full-administrator Game Master identity editor state.
 *
 * @param {string} createUrl The route used to create a Game Master.
 * @returns {object}
 */
export function gameMasterManager(createUrl) {
    return {
        editorOpen: false,
        editing: false,
        formAction: createUrl,
        form: {
            name: '',
            email: '',
            password: '',
            password_confirmation: '',
            is_active: true,
            permissions: [],
        },

        /**
         * Opens a blank Game Master form with no implicit permissions.
         */
        openCreate() {
            this.editing = false;
            this.formAction = createUrl;
            this.form = {
                name: '',
                email: '',
                password: '',
                password_confirmation: '',
                is_active: true,
                permissions: [],
            };
            this.editorOpen = true;
            this.$nextTick(() => this.$refs.gameMasterName?.focus());
        },

        /**
         * Opens one existing Game Master without ever loading a password value.
         *
         * @param {object} gameMaster The password-free identity payload.
         */
        openEdit(gameMaster) {
            this.editing = true;
            this.formAction = gameMaster.update_url;
            this.form = {
                name: gameMaster.name,
                email: gameMaster.email,
                password: '',
                password_confirmation: '',
                is_active: gameMaster.is_active,
                permissions: [...gameMaster.permissions],
            };
            this.editorOpen = true;
            this.$nextTick(() => this.$refs.gameMasterName?.focus());
        },

        /**
         * Closes the identity editor and discards unsaved password input.
         */
        closeEditor() {
            this.form.password = '';
            this.form.password_confirmation = '';
            this.editorOpen = false;
        },
    };
}

/**
 * Creates the responsive navigation state shared by all application areas.
 *
 * @returns {object}
 */
export function applicationNavigation() {
    return {
        mobileMenuOpen: false,
        cookieNoticeVisible: false,

        /**
         * Restores the visitor's cookie choice and starts statistics they already allowed.
         */
        init() {
            if (analyticsIsConfigured()) {
                this.cookieNoticeVisible = analyticsConsent() === null;
                loadVisitorAnalytics();

                return;
            }

            try {
                this.cookieNoticeVisible = window.localStorage.getItem('mu_cookie_notice_v1') !== 'acknowledged';
            } catch {
                this.cookieNoticeVisible = true;
            }
        },

        /**
         * Shows the notice again so the visitor can change an earlier choice.
         */
        openCookieNotice() {
            this.cookieNoticeVisible = true;
        },

        /**
         * Allows visitor statistics and closes the notice.
         */
        acceptAnalytics() {
            acceptVisitorAnalytics();
            this.cookieNoticeVisible = false;
        },

        /**
         * Refuses visitor statistics and closes the notice.
         */
        declineAnalytics() {
            declineVisitorAnalytics();
            this.cookieNoticeVisible = false;
        },

        /**
         * Opens or closes the mobile navigation drawer.
         */
        toggleMobileMenu() {
            this.mobileMenuOpen = !this.mobileMenuOpen;
        },

        /**
         * Closes the mobile navigation drawer after a navigation choice.
         */
        closeMobileMenu() {
            this.mobileMenuOpen = false;
        },

        /**
         * Stores the informational cookie notice choice in browser-local storage.
         */
        acknowledgeCookieNotice() {
            try {
                window.localStorage.setItem('mu_cookie_notice_v1', 'acknowledged');
            } catch {
                // The notice can still close for this page when storage is unavailable.
            }

            this.cookieNoticeVisible = false;
        },
    };
}

/**
 * Creates the public ranking board tab state.
 *
 * @param {string} initialTab The ranking category selected on first render.
 * @returns {{activeTab: string, selectTab: Function}}
 */
export function rankingBoard(initialTab = 'players') {
    return {
        activeTab: initialTab,

        /**
         * Selects the ranking category displayed in the shared results panel.
         *
         * @param {string} tab The category key selected by the visitor.
         */
        selectTab(tab) {
            this.activeTab = tab;
        },
    };
}

/**
 * Positions the S21 level breakdown above or below its trigger without clipping ranking cards.
 *
 * @returns {object} Alpine state shared by podium and list level metrics.
 */
export function rankingLevelDetails() {
    return {
        detailsOpen: false,
        positionStyle: {},

        /**
         * Opens the native progression details within the visible viewport.
         *
         * @param {HTMLElement|null} trigger The level button receiving hover, focus or tap.
         * @param {object} entry The public character with optional S21 Master progression.
         * @returns {void}
         */
        show(trigger, entry) {
            if (!trigger || entry.masterLevel === undefined) {
                return;
            }

            const bounds = trigger.getBoundingClientRect();
            const panelWidth = Math.min(256, window.innerWidth - 24);
            const centeredLeft = bounds.left + (bounds.width / 2) - (panelWidth / 2);
            const left = Math.max(12, Math.min(centeredLeft, window.innerWidth - panelWidth - 12));
            const above = bounds.top >= 220;
            const top = above ? bounds.top - 10 : bounds.bottom + 10;

            this.positionStyle = {
                left: `${left}px`,
                top: `${top}px`,
                transform: above ? 'translateY(-100%)' : 'none',
            };
            this.detailsOpen = true;
        },

        /**
         * Dismisses details when navigation, scrolling or keyboard focus changes.
         *
         * @returns {void}
         */
        close() {
            this.detailsOpen = false;
        },
    };
}

/**
 * Creates an asynchronous, URL-synchronized ranking explorer.
 *
 * @param {object} initialPage The first server-rendered ranking page.
 * @param {string} dataUrl The endpoint used for filtered ranking pages.
 * @returns {object}
 */
export function rankingExplorer(initialPage, dataUrl) {
    return {
        board: initialPage.board,
        classFilter: initialPage.class_filter,
        search: initialPage.search,
        onlineOnly: initialPage.online_only,
        eventFilter: initialPage.event ?? 'bc',
        levelFilter: initialPage.level ?? null,
        periodFilter: initialPage.period ?? null,
        pageData: initialPage,
        loading: false,
        failed: false,
        searchTimer: null,
        requestController: null,
        popstateHandler: null,

        /**
         * Starts browser-history synchronization for shareable filters.
         *
         * @returns {void}
         */
        init() {
            this.popstateHandler = this.restoreFromLocation.bind(this);
            window.addEventListener('popstate', this.popstateHandler);
        },

        /**
         * Releases timers, requests and global event listeners.
         *
         * @returns {void}
         */
        destroy() {
            window.clearTimeout(this.searchTimer);
            this.requestController?.abort();

            if (this.popstateHandler !== null) {
                window.removeEventListener('popstate', this.popstateHandler);
            }
        },

        /**
         * Selects an independently ordered leaderboard.
         *
         * @param {string} selectedBoard The selected version-supported board key.
         * @returns {Promise<void>}
         */
        async selectBoard(selectedBoard) {
            this.board = selectedBoard;

            if (['guilds', 'castle_siege', 'gens'].includes(selectedBoard)) {
                this.classFilter = '';
                this.onlineOnly = false;
            }

            if (selectedBoard === 'events') {
                this.classFilter = '';
                this.eventFilter = 'bc';
                this.levelFilter = null;
            }

            if (selectedBoard === 'hall_of_fame') {
                this.classFilter = '';
                this.onlineOnly = false;
                this.periodFilter = null;
            }

            await this.loadPage(1);
        },

        /**
         * Selects one Hall of Fame period by id, or null for the latest period.
         *
         * @param {number|null} selectedPeriod The period id or null for the latest period.
         * @returns {Promise<void>}
         */
        async selectPeriod(selectedPeriod) {
            this.periodFilter = selectedPeriod;
            await this.loadPage(1);
        },

        /**
         * Selects one event of the event standings and resets its castle or square level.
         *
         * @param {string} selectedEvent The lowercase event key such as bc, sky or king.
         * @returns {Promise<void>}
         */
        async selectEvent(selectedEvent) {
            this.eventFilter = selectedEvent;
            this.levelFilter = null;
            await this.loadPage(1);
        },

        /**
         * Selects one castle or square level, or null to add up every level.
         *
         * @param {number|null} selectedLevel The level number or null for all levels.
         * @returns {Promise<void>}
         */
        async selectLevel(selectedLevel) {
            this.levelFilter = selectedLevel;
            await this.loadPage(1);
        },

        /**
         * Selects one exact class from the active game profile.
         *
         * @param {string} selectedClass The class filter key or an empty value.
         * @returns {Promise<void>}
         */
        async selectClass(selectedClass) {
            this.classFilter = selectedClass;
            await this.loadPage(1);
        },

        /**
         * Reloads the first page after the online filter changes.
         *
         * @returns {Promise<void>}
         */
        async toggleOnline() {
            await this.loadPage(1);
        },

        /**
         * Debounces search requests while the visitor types.
         *
         * @returns {void}
         */
        scheduleSearch() {
            window.clearTimeout(this.searchTimer);
            this.searchTimer = window.setTimeout(
                () => this.loadPage(1),
                300,
            );
        },

        /**
         * Requests one exact server-side ranking page and updates the URL.
         *
         * @param {number} page The one-based page number to request.
         * @param {boolean} updateLocation Whether to update browser history.
         * @returns {Promise<void>}
         */
        async loadPage(page, updateLocation = true) {
            this.requestController?.abort();
            this.requestController = new AbortController();
            const activeController = this.requestController;
            this.loading = true;
            this.failed = false;

            const parameters = this.queryParameters(page);

            try {
                const response = await window.fetch(`${dataUrl}?${parameters.toString()}`, {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    signal: activeController.signal,
                });

                if (!response.ok) {
                    throw new Error(`Ranking request failed with ${response.status}.`);
                }

                this.pageData = await response.json();

                if (updateLocation) {
                    window.history.pushState({}, '', `${window.location.pathname}?${parameters.toString()}`);
                }
            } catch (error) {
                if (error.name !== 'AbortError') {
                    this.failed = true;
                }
            } finally {
                if (this.requestController === activeController) {
                    this.loading = false;
                }
            }
        },

        /**
         * Creates the canonical query string for one explorer state.
         *
         * @param {number} page The one-based page number.
         * @returns {URLSearchParams}
         */
        queryParameters(page) {
            const parameters = new URLSearchParams({
                board: this.board,
                page: String(page),
                per_page: String(this.pageData.meta.per_page),
            });

            if (['overall', 'pk'].includes(this.board) && this.classFilter !== '') {
                parameters.set('class', this.classFilter);
            }

            if (this.search.trim() !== '') {
                parameters.set('search', this.search.trim());
            }

            if (['overall', 'pk', 'events'].includes(this.board) && this.onlineOnly) {
                parameters.set('online', '1');
            }

            if (this.board === 'events') {
                parameters.set('event', this.eventFilter);

                if (this.levelFilter !== null) {
                    parameters.set('level', String(this.levelFilter));
                }
            }

            if (this.board === 'hall_of_fame' && this.periodFilter !== null) {
                parameters.set('period', String(this.periodFilter));
            }

            return parameters;
        },

        /**
         * Restores explorer controls when browser history changes.
         *
         * @returns {Promise<void>}
         */
        async restoreFromLocation() {
            const parameters = new URLSearchParams(window.location.search);

            this.board = parameters.get('board') ?? 'overall';
            this.classFilter = parameters.get('class') ?? '';
            this.search = parameters.get('search') ?? '';
            this.onlineOnly = parameters.get('online') === '1';
            this.eventFilter = parameters.get('event') ?? 'bc';
            this.levelFilter = parameters.get('level') === null ? null : Number(parameters.get('level'));
            this.periodFilter = parameters.get('period') === null ? null : Number(parameters.get('period'));

            await this.loadPage(Number(parameters.get('page') ?? 1), false);
        },

        /**
         * Returns the first three entries only on the first unsearched page.
         *
         * @returns {Array<object>}
         */
        get podiumItems() {
            if (this.board === 'staff' || this.pageData.meta.current_page !== 1 || this.search.trim() !== '') {
                return [];
            }

            return this.pageData.items.slice(0, 3);
        },

        /**
         * Returns entries not already represented on the podium.
         *
         * @returns {Array<object>}
         */
        get listItems() {
            return this.pageData.items.slice(this.podiumItems.length);
        },

        /**
         * Returns a compact window of selectable page numbers.
         *
         * @returns {Array<number>}
         */
        get pageNumbers() {
            const lastPage = this.pageData.meta.last_page;
            const currentPage = this.pageData.meta.current_page;
            const firstPage = Math.max(1, Math.min(currentPage - 2, lastPage - 4));
            const finalPage = Math.min(lastPage, firstPage + 4);
            const pages = [];

            for (let page = firstPage; page <= finalPage; page += 1) {
                pages.push(page);
            }

            return pages;
        },
    };
}

/**
 * Creates server-synchronized countdowns for recurring realm events.
 *
 * @param {Array<object>} initialEvents Server-calculated occurrences for each event.
 * @param {string} serverNow ISO timestamp captured while rendering the page.
 * @returns {object} Alpine state for server-synchronized event countdowns.
 */
export function eventSchedule(initialEvents, serverNow) {
    const normalizedEvents = [];

    for (const initialEvent of initialEvents) {
        const occurrenceTimestamps = [];

        for (const occurrence of initialEvent.occurrences) {
            occurrenceTimestamps.push(Date.parse(occurrence));
        }

        normalizedEvents.push({
            ...initialEvent,
            previousOccurrenceTimestamp: Date.parse(initialEvent.previousOccurrence),
            occurrenceTimestamps,
        });
    }

    return {
        events: normalizedEvents,
        clockOffsetMilliseconds: Date.parse(serverNow) - Date.now(),
        nowTimestamp: Date.parse(serverNow),
        timerId: null,

        /**
         * Starts one shared timer for every event card.
         */
        init() {
            this.tick();
            this.timerId = window.setInterval(
                this.tick.bind(this),
                1000,
            );
        },

        /**
         * Stops the shared timer when Alpine removes the event section.
         */
        destroy() {
            if (this.timerId !== null) {
                window.clearInterval(this.timerId);
            }
        },

        /**
         * Synchronizes the local display with server time and advances expired occurrences.
         */
        tick() {
            this.nowTimestamp = Date.now() + this.clockOffsetMilliseconds;

            for (const event of this.events) {
                this.advanceExpiredOccurrences(event);
            }
        },

        /**
         * Moves an event to its next configured occurrence after a countdown reaches zero.
         *
         * @param {object} event The normalized recurring event being advanced.
         */
        advanceExpiredOccurrences(event) {
            while (
                event.occurrenceTimestamps.length > 1
                && event.occurrenceTimestamps[0] <= this.nowTimestamp
            ) {
                event.previousOccurrenceTimestamp = event.occurrenceTimestamps.shift();
            }
        },

        /**
         * Calculates whole seconds remaining until an event's next occurrence.
         *
         * @param {object} event The normalized event displayed by one card.
         * @returns {number}
         */
        remainingSeconds(event) {
            const nextOccurrence = event.occurrenceTimestamps[0];

            if (nextOccurrence === undefined) {
                return 0;
            }

            return Math.max(0, Math.ceil((nextOccurrence - this.nowTimestamp) / 1000));
        },

        /**
         * Formats a countdown as MM:SS or HH:MM:SS when at least one hour remains.
         *
         * @param {object} event The normalized event displayed by one card.
         * @returns {string}
         */
        formattedCountdown(event) {
            const totalSeconds = this.remainingSeconds(event);
            const hours = Math.floor(totalSeconds / 3600);
            const minutes = Math.floor((totalSeconds % 3600) / 60);
            const seconds = totalSeconds % 60;
            const paddedMinutes = String(minutes).padStart(2, '0');
            const paddedSeconds = String(seconds).padStart(2, '0');

            if (hours === 0) {
                return `${paddedMinutes}:${paddedSeconds}`;
            }

            return `${String(hours).padStart(2, '0')}:${paddedMinutes}:${paddedSeconds}`;
        },

        /**
         * Calculates elapsed progress between the previous and next occurrence.
         *
         * @param {object} event The normalized event displayed by one card.
         * @returns {number}
         */
        progressPercent(event) {
            const nextOccurrence = event.occurrenceTimestamps[0];

            if (nextOccurrence === undefined) {
                return 100;
            }

            const cycleDuration = nextOccurrence - event.previousOccurrenceTimestamp;
            const elapsedDuration = this.nowTimestamp - event.previousOccurrenceTimestamp;

            if (cycleDuration <= 0) {
                return 100;
            }

            return Math.max(0, Math.min(100, (elapsedDuration / cycleDuration) * 100));
        },

    };
}

/**
 * Creates a server-synchronized friendly expiry label for one market auction.
 *
 * @param {string} expiresAt ISO timestamp at which the auction closes.
 * @param {string} serverNow ISO timestamp captured by the application server.
 * @param {string} locale Active interface locale for relative time formatting.
 * @param {string} endingNow Localized label shown once the deadline is reached.
 * @returns {object} Alpine state for the relative auction deadline.
 */
/**
 * Counts down to the official server opening using the server clock.
 *
 * @param {string} launchAt ISO 8601 opening time.
 * @param {string} serverNow ISO 8601 server time when the page was rendered.
 * @returns {object} Alpine component state.
 */
export function launchCountdown(launchAt, serverNow) {
    return {
        launchTimestamp: Date.parse(launchAt),
        clockOffsetMilliseconds: Date.parse(serverNow) - Date.now(),
        days: '0',
        hours: '00',
        minutes: '00',
        seconds: '00',
        launched: false,
        timerId: null,

        /**
         * Shows the current remaining time and refreshes it every second.
         */
        init() {
            this.tick();

            if (! this.launched) {
                this.timerId = window.setInterval(this.tick.bind(this), 1000);
            }
        },

        /**
         * Stops the timer when Alpine removes the countdown.
         */
        destroy() {
            this.stop();
        },

        /**
         * Splits the remaining time into days, hours, minutes and seconds.
         */
        tick() {
            const nowTimestamp = Date.now() + this.clockOffsetMilliseconds;
            const remainingSeconds = Math.max(
                0,
                Math.floor((this.launchTimestamp - nowTimestamp) / 1000),
            );

            this.days = String(Math.floor(remainingSeconds / 86400));
            this.hours = String(Math.floor((remainingSeconds % 86400) / 3600)).padStart(2, '0');
            this.minutes = String(Math.floor((remainingSeconds % 3600) / 60)).padStart(2, '0');
            this.seconds = String(remainingSeconds % 60).padStart(2, '0');

            if (remainingSeconds === 0) {
                this.launched = true;
                this.stop();
            }
        },

        /**
         * Clears the running interval once.
         */
        stop() {
            if (this.timerId !== null) {
                window.clearInterval(this.timerId);
                this.timerId = null;
            }
        },
    };
}

export function marketExpiry(expiresAt, serverNow, locale, endingNow) {
    return {
        expiryTimestamp: Date.parse(expiresAt),
        clockOffsetMilliseconds: Date.parse(serverNow) - Date.now(),
        nowTimestamp: Date.parse(serverNow),
        locale,
        endingNow,
        timerId: null,

        /**
         * Starts the low-frequency auction deadline refresh.
         */
        init() {
            this.tick();
            this.timerId = window.setInterval(
                this.tick.bind(this),
                30000,
            );
        },

        /**
         * Stops the timer when Alpine removes the listing card.
         */
        destroy() {
            if (this.timerId !== null) {
                window.clearInterval(this.timerId);
            }
        },

        /**
         * Updates the current timestamp using the original server clock offset.
         */
        tick() {
            this.nowTimestamp = Date.now() + this.clockOffsetMilliseconds;
        },

        /**
         * Returns the largest useful localized unit remaining before expiry.
         *
         * @returns {string}
         */
        get relativeTime() {
            const remainingSeconds = Math.ceil(
                (this.expiryTimestamp - this.nowTimestamp) / 1000,
            );

            if (remainingSeconds <= 0) {
                return this.endingNow;
            }

            const formatter = new Intl.RelativeTimeFormat(this.locale, {
                numeric: 'always',
                style: 'long',
            });
            const units = [
                ['day', 86400],
                ['hour', 3600],
                ['minute', 60],
                ['second', 1],
            ];

            for (const [unit, secondsPerUnit] of units) {
                if (remainingSeconds >= secondsPerUnit) {
                    const remainingUnits = Math.ceil(remainingSeconds / secondsPerUnit);

                    return formatter.format(remainingUnits, unit);
                }
            }

            return this.endingNow;
        },
    };
}

/**
 * Creates a zero-value allocation map for one character's version-defined stats.
 *
 * @param {object|null} character The selected account character.
 * @returns {Record<string, number>}
 */
function createEmptyStatAllocations(character) {
    const allocations = {};

    for (const statDefinition of character?.statDefinitions ?? []) {
        allocations[statDefinition.key] = 0;
    }

    return allocations;
}

/**
 * Creates shared decoded-item labels and tooltip formatters for player-facing views.
 *
 * @param {object} itemOptionLabels Locale-aware item option labels.
 * @param {object|null} item The optional item displayed by a standalone inspector.
 * @returns {object} Alpine state with one optional item and shared presentation methods.
 */
export function itemInspector(itemOptionLabels, item = null) {
    return {
        itemOptionLabels,
        item,

        /**
         * Builds the item title with its level and excellent classification.
         *
         * @param {object} inspectedItem A decoded version-aware item.
         * @returns {string}
         */
        itemTitle(inspectedItem) {
            if (inspectedItem.nativePresentation) {
                return inspectedItem.nativePresentation.title;
            }

            const level = inspectedItem.level > 0 ? ` +${inspectedItem.level}` : '';
            const prefix = nativeExcellentMask(inspectedItem.nativeOptions, inspectedItem.excellentMask) > 0 && inspectedItem.excellentType !== 4
                ? `${this.itemOptionLabels.excellentPrefix} `
                : '';

            return `${prefix}${inspectedItem.name}${level}`;
        },

        /**
         * Returns the visual name tone for wings and option-bearing items.
         *
         * @param {object} inspectedItem A decoded game item.
         * @returns {string}
         */
        itemNameTone(inspectedItem) {
            if (inspectedItem?.excellentType === 4) {
                return 'wing';
            }

            if (inspectedItem?.excellentMask > 0) {
                return 'excellent';
            }

            return inspectedItem?.rarity ?? 'normal';
        },

        /**
         * Formats the current durability value for an item tooltip.
         *
         * @param {object} inspectedItem A decoded version-aware item.
         * @returns {string}
         */
        itemDurabilityText(inspectedItem) {
            return `${this.itemOptionLabels.durability}: ${inspectedItem.durability}`;
        },

        /**
         * Formats the version-specific additional option encoded on an item.
         *
         * @param {object} inspectedItem A decoded version-aware item.
         * @returns {string|null}
         */
        itemAdditionalOption(inspectedItem) {
            if (inspectedItem.nativeOptions) {
                const native = nativeAdditionalVariant(inspectedItem.nativeOptions, inspectedItem.excellentMask);

                return inspectedItem.optionLevel > 0
                    ? native.label?.replaceAll('{value}', String(inspectedItem.optionLevel * native.value)) ?? null
                    : null;
            }

            if (inspectedItem.optionLevel <= 0) {
                return null;
            }

            if (inspectedItem.optionType === 1) {
                return `${this.itemOptionLabels.automaticHpRecovery} +${inspectedItem.optionLevel}%`;
            }

            if (inspectedItem.optionType === 2) {
                return `${this.itemOptionLabels.additionalDefenseRate} +${inspectedItem.optionLevel * 5}`;
            }

            const label = inspectedItem.excellentType === 1
                ? this.itemOptionLabels.additionalDefense
                : this.itemOptionLabels.additionalDamage;

            return `${label} +${inspectedItem.optionLevel * 4}`;
        },

        /**
         * Returns every excellent option enabled by the item's six-bit mask.
         *
         * @param {object} inspectedItem A decoded version-aware item.
         * @returns {Array<string>}
         */
        itemExcellentOptions(inspectedItem) {
            if (inspectedItem.nativeOptions) {
                return inspectedItem.nativeOptions.excellent
                    .filter((option) => (inspectedItem.excellentMask & option.bit) !== 0)
                    .map((option) => option.label);
            }

            if (inspectedItem.excellentMask <= 0) {
                return [];
            }

            const optionGroups = this.itemOptionLabels.excellent;
            let optionGroup = optionGroups.weapon;

            if (inspectedItem.excellentType === 4) {
                optionGroup = optionGroups.wing;
            } else if (inspectedItem.excellentType === 1) {
                optionGroup = optionGroups.armor;
            }

            const enabledOptions = [];

            for (let optionIndex = 0; optionIndex < 6; optionIndex += 1) {
                const optionEnabled = (inspectedItem.excellentMask & (1 << optionIndex)) !== 0;
                const optionLabel = optionGroup[optionIndex] ?? '';

                if (optionEnabled && optionLabel !== '') {
                    enabledOptions.push(optionLabel);
                }
            }

            return enabledOptions;
        },

        /**
         * Formats the retained ancient option byte without guessing a set name.
         *
         * @param {object} inspectedItem A decoded version-aware item.
         * @returns {string}
         */
        itemAncientOption(inspectedItem) {
            const label = inspectedItem.nativeOptions?.ancientOptionLabels?.[inspectedItem.ancientOption] ?? inspectedItem.ancientOption;

            return `${this.itemOptionLabels.ancientOption}: ${label}`;
        },

        /**
         * Formats the raw Harmony byte retained by the active version adapter.
         *
         * @param {object} inspectedItem A decoded version-aware item.
         * @returns {string}
         */
        itemHarmonyOption(inspectedItem) {
            const effect = inspectedItem.nativeOptions?.harmonyOptions?.find((option) => option.value === (inspectedItem.harmonyOption >> 4));
            const value = effect?.values?.[inspectedItem.harmonyOption & 15];
            const label = value === undefined ? inspectedItem.harmonyOption : `${effect.label} +${value}`;

            return `${this.itemOptionLabels.harmonyOption}: ${label}`;
        },

        /**
         * Counts configured and empty socket slots without treating absent bytes as slots.
         *
         * @param {object} inspectedItem A decoded version-aware item.
         * @returns {number}
         */
        itemSocketCount(inspectedItem) {
            if (Number(inspectedItem.socketCount) > 0) {
                return Number(inspectedItem.socketCount);
            }

            return (inspectedItem.socketOptions ?? []).filter(
                (socketOption) => Number(socketOption) !== 255,
            ).length;
        },
    };
}

/**
 * Opens focused Zen transfer dialogs while preserving normal form submission.
 *
 * @param {string|null} initialTransfer The transfer restored after validation errors.
 * @returns {object} Alpine state for the shared account Zen Bank page.
 */
export function zenBankPanel(initialTransfer = null) {
    return {
        activeTransfer: null,
        trigger: null,
        previousOverflow: '',

        /**
         * Restores the submitted dialog when the server returns field errors.
         */
        init() {
            if (['deposit', 'withdrawal'].includes(initialTransfer)) {
                this.open(initialTransfer, null);
            }
        },

        /**
         * Opens one transfer dialog and focuses its ownership selector.
         *
         * @param {string} type The deposit or withdrawal direction.
         * @param {HTMLElement|null} trigger The button to refocus when closing.
         */
        open(type, trigger) {
            if (!['deposit', 'withdrawal'].includes(type)) {
                return;
            }

            if (this.activeTransfer === null) {
                this.previousOverflow = document.body.style.overflow;
            }

            this.trigger = trigger;
            this.activeTransfer = type;
            document.body.style.overflow = 'hidden';
            this.$nextTick(this.focusDialog.bind(this));
        },

        /**
         * Focuses the selected dialog after Alpine reveals its teleported content.
         */
        focusDialog() {
            this.$refs[`${this.activeTransfer}Panel`]?.querySelector('select')?.focus();
        },

        /**
         * Closes the transfer dialog and restores page scrolling and trigger focus.
         */
        close() {
            if (this.activeTransfer === null) {
                return;
            }

            this.activeTransfer = null;
            document.body.style.overflow = this.previousOverflow;
            this.trigger?.focus();
        },

        /**
         * Keeps keyboard navigation inside the visible transfer dialog.
         *
         * @param {KeyboardEvent} event The Tab or Shift+Tab navigation event.
         */
        trapFocus(event) {
            const panel = this.$refs[`${this.activeTransfer}Panel`];
            const controls = panel?.querySelectorAll('button:not([disabled]), select:not([disabled]), input:not([type="hidden"]):not([disabled])');

            if (!controls || controls.length === 0) {
                return;
            }

            const first = controls[0];
            const last = controls[controls.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },

        /**
         * Restores page scrolling if the open bank panel is removed.
         */
        destroy() {
            if (this.activeTransfer !== null) {
                document.body.style.overflow = this.previousOverflow;
            }
        },
    };
}

/**
 * Creates the interactive character, stat allocation and account tab state.
 *
 * @param {Array<object>} characters Character records available to the account.
 * @param {object|null} resetPreviewConfiguration Reset preview endpoint and localized labels.
 * @returns {object} Alpine state for the account character panel.
 */
export function accountPanel(characters, resetPreviewConfiguration = null) {
    const requestedCharacter = resetPreviewConfiguration?.initialCharacter ?? null;
    const requestedCharacterIndex = characters.findIndex(
        (character) => character.name === requestedCharacter,
    );
    const initialCharacterIndex = Math.max(0, requestedCharacterIndex);

    return {
        ...itemInspector(resetPreviewConfiguration?.itemOptionLabels ?? {}),
        characters,
        resetPreviewConfiguration,
        selectedCharacterIndex: initialCharacterIndex,
        activeSection: resetPreviewConfiguration?.initialSection ?? 'overview',
        characterServiceModal: resetPreviewConfiguration?.initialCharacterService ?? null,
        characterRenameNewName: resetPreviewConfiguration?.initialCharacterRenameName ?? '',
        characterClassTargetFamily: resetPreviewConfiguration?.initialCharacterClassFamily ?? '',
        characterResetPackageCount: String(
            resetPreviewConfiguration?.initialCharacterResetPackageCount ?? 1,
        ),
        characterLevelUpPointsPackageCount: String(
            resetPreviewConfiguration?.initialCharacterLevelUpPointsPackageCount ?? 1,
        ),
        characterServiceConfirmationOpen: false,
        characterServiceSubmitting: false,
        resetPreview: null,
        resetPreviewLoading: false,
        resetPreviewError: null,
        resetPreviewRequestId: 0,
        resetConfirmationOpen: false,
        resetExecuting: false,
        resetSuccessMessage: null,
        grandResetPreview: null,
        grandResetPreviewLoading: false,
        grandResetPreviewError: null,
        grandResetPreviewRequestId: 0,
        grandResetConfirmationOpen: false,
        grandResetExecuting: false,
        grandResetSuccessMessage: null,
        statResetPreview: null,
        statResetPreviewLoading: false,
        statResetPreviewError: null,
        statResetPreviewRequestId: 0,
        statResetConfirmationOpen: false,
        statResetExecuting: false,
        statResetSuccessMessage: null,
        pkClearPreview: null,
        pkClearPreviewLoading: false,
        pkClearPreviewError: null,
        pkClearPreviewRequestId: 0,
        pkClearConfirmationOpen: false,
        pkClearExecuting: false,
        pkClearSuccessMessage: null,
        moveToTownPreview: null,
        moveToTownPreviewLoading: false,
        moveToTownPreviewError: null,
        moveToTownPreviewRequestId: 0,
        moveToTownConfirmationOpen: false,
        moveToTownExecuting: false,
        moveToTownSuccessMessage: null,
        statPreview: null,
        statPreviewLoading: false,
        statPreviewError: null,
        statPreviewRequestId: 0,
        statConfirmationOpen: false,
        statExecuting: false,
        statSuccessMessage: null,
        itemStorage: null,
        itemStorageLoading: false,
        itemStorageError: null,
        itemStorageRequestId: 0,
        selectedVaultNumber: null,
        itemActionModalOpen: false,
        selectedActionItem: null,
        selectedWebStorageItem: null,
        selectedItemLocation: null,
        itemActionIdempotencyKey: null,
        itemSaleType: 'fixed',
        allocations: createEmptyStatAllocations(characters[initialCharacterIndex] ?? null),

        /**
         * Restores the URL-selected tab through the same loader used by tab clicks.
         */
        init() {
            this.selectSection(this.activeSection);
        },

        /**
         * Stores the selected character and account tab in the current URL.
         */
        synchronizeAccountLocation() {
            const location = new URL(window.location.href);

            if (this.selectedCharacter === undefined) {
                location.searchParams.delete('character');
            } else {
                location.searchParams.set('character', this.selectedCharacter.name);
            }

            location.searchParams.set('tab', this.activeSection);

            if (this.characterServiceModal === null) {
                location.searchParams.delete('service');
            } else {
                location.searchParams.set('service', this.characterServiceModal);
            }

            window.history.replaceState({}, '', location);
        },

        /**
         * Opens a paid character service while preserving the current workspace URL.
         *
         * @param {string} service The enabled service identifier to display.
         */
        openCharacterService(service) {
            this.characterServiceModal = service;
            this.characterServiceConfirmationOpen = false;
            this.characterServiceSubmitting = false;
            this.synchronizeAccountLocation();
        },

        /**
         * Closes the paid character service and removes its state from the URL.
         */
        closeCharacterService() {
            this.characterServiceModal = null;
            this.characterServiceConfirmationOpen = false;
            this.characterServiceSubmitting = false;
            this.synchronizeAccountLocation();
        },

        /**
         * Returns the selected class-family option for the final purchase review.
         *
         * @returns {object|null}
         */
        get selectedCharacterClassOption() {
            return this.selectedCharacter?.classChangeOptions.find(
                (option) => option.family === this.characterClassTargetFamily,
            ) ?? null;
        },

        /**
         * Shows the final confirmation after the active service form is valid.
         */
        openCharacterServiceConfirmation() {
            this.characterServiceConfirmationOpen = true;
        },

        /**
         * Returns from the final confirmation to the editable service form.
         */
        closeCharacterServiceConfirmation() {
            if (this.characterServiceSubmitting) {
                return;
            }

            this.characterServiceConfirmationOpen = false;
        },

        /**
         * Submits the already-reviewed service form through its Laravel endpoint.
         */
        submitCharacterService() {
            if (this.characterServiceSubmitting) {
                return;
            }

            const forms = {
                rename: this.$refs.characterRenameForm,
                'class-change': this.$refs.characterClassChangeForm,
                'buy-resets': this.$refs.characterResetPurchaseForm,
                'buy-level-up-points': this.$refs.characterLevelUpPointsPurchaseForm,
            };
            const form = forms[this.characterServiceModal];

            if (form === undefined) {
                return;
            }

            this.characterServiceSubmitting = true;
            form.submit();
        },

        /**
         * Combines native S21 Master progression with the current normal level for display.
         */
        get selectedCharacterDisplayLevel() {
            return this.selectedCharacter.level + (this.selectedCharacter.masterLevel ?? 0);
        },

        /**
         * Returns the currently selected character record.
         *
         * @returns {object}
         */
        get selectedCharacter() {
            return this.characters[this.selectedCharacterIndex];
        },

        /**
         * Calculates the number of unallocated points remaining in the preview.
         *
         * @returns {number}
         */
        get remainingPoints() {
            return this.selectedCharacter.points - this.allocatedPoints;
        },

        /**
         * Calculates the complete number of points in the local allocation draft.
         *
         * @returns {number}
         */
        get allocatedPoints() {
            let allocatedPoints = 0;

            for (const value of Object.values(this.allocations)) {
                allocatedPoints += value;
            }

            return allocatedPoints;
        },

        /**
         * Applies a server-returned dynamic stat snapshot to the selected character.
         *
         * @param {Record<string, number>} stats The authoritative stat values.
         */
        applyCharacterStats(stats) {
            this.selectedCharacter.stats = {...stats};

            for (const [statKey, value] of Object.entries(stats)) {
                this.selectedCharacter[statKey] = value;
            }
        },

        /**
         * Returns the currently selected decoded warehouse vault.
         *
         * @returns {object|null}
         */
        get selectedWarehouseVault() {
            if (this.itemStorage === null) {
                return null;
            }

            return this.itemStorage.warehouse.vaults.find(
                (vault) => vault.number === this.selectedVaultNumber,
            ) ?? null;
        },

        /**
         * Returns the localized inventory outcome from the server preview.
         *
         * @returns {string}
         */
        get resetInventoryPolicyLabel() {
            if (this.resetPreview === null) {
                return '';
            }

            const labels = this.resetPreviewConfiguration.inventoryPolicies;

            return labels[this.resetPreview.inventoryPolicy] ?? this.resetPreview.inventoryPolicy;
        },

        /**
         * Returns localized explanations for every failed reset requirement.
         *
         * @returns {Array<string>}
         */
        get resetBlockMessages() {
            if (this.resetPreview === null) {
                return [];
            }

            const reasonLabels = this.resetPreviewConfiguration.blockReasons;
            const messages = [];

            for (const reason of this.resetPreview.blockReasons) {
                messages.push(this.resetReasonMessage(reasonLabels, reason) ?? reason);
            }

            return messages;
        },

        /**
         * Returns the localized inventory outcome from the grand-reset preview.
         *
         * @returns {string}
         */
        get grandResetInventoryPolicyLabel() {
            if (this.grandResetPreview === null) {
                return '';
            }

            const labels = this.resetPreviewConfiguration.inventoryPolicies;

            return labels[this.grandResetPreview.inventoryPolicy]
                ?? this.grandResetPreview.inventoryPolicy;
        },

        /**
         * Returns localized explanations for every failed grand-reset requirement.
         *
         * @returns {Array<string>}
         */
        get grandResetBlockMessages() {
            if (this.grandResetPreview === null) {
                return [];
            }

            const reasonLabels = this.resetPreviewConfiguration.grandResetBlockReasons;
            const messages = [];

            for (const reason of this.grandResetPreview.blockReasons) {
                messages.push(reasonLabels[reason] ?? reason);
            }

            return messages;
        },

        /**
         * Returns localized explanations for every failed stat-reset requirement.
         *
         * @returns {Array<string>}
         */
        get statResetBlockMessages() {
            if (this.statResetPreview === null) {
                return [];
            }

            const reasonLabels = this.resetPreviewConfiguration.statResetBlockReasons;
            const messages = [];

            for (const reason of this.statResetPreview.blockReasons) {
                messages.push(reasonLabels[reason] ?? reason);
            }

            return messages;
        },

        /**
         * Returns localized explanations for every failed PK-clear requirement.
         *
         * @returns {Array<string>}
         */
        get pkClearBlockMessages() {
            if (this.pkClearPreview === null) {
                return [];
            }

            const reasonLabels = this.resetPreviewConfiguration.pkClearBlockReasons;
            const messages = [];

            for (const reason of this.pkClearPreview.blockReasons) {
                messages.push(reasonLabels[reason] ?? reason);
            }

            return messages;
        },

        /**
         * Returns the localized PK-clear price formula from the active server profile.
         *
         * @returns {string}
         */
        get pkClearPriceModeLabel() {
            if (this.pkClearPreview === null) {
                return '';
            }

            const labels = this.resetPreviewConfiguration.pkClearPriceModes;

            return labels[this.pkClearPreview.priceMode] ?? this.pkClearPreview.priceMode;
        },

        /**
         * Returns localized explanations for every failed Move to Town requirement.
         *
         * @returns {Array<string>}
         */
        get moveToTownBlockMessages() {
            if (this.moveToTownPreview === null) {
                return [];
            }

            const labels = this.resetPreviewConfiguration.moveToTownBlockReasons;
            const messages = [];

            for (const reason of this.moveToTownPreview.blockReasons) {
                messages.push(labels[reason] ?? reason);
            }

            return messages;
        },

        /**
         * Returns localized explanations for every failed allocation requirement.
         *
         * @returns {Array<string>}
         */
        get statBlockMessages() {
            if (this.statPreview === null) {
                return [];
            }

            const reasonLabels = this.resetPreviewConfiguration.statBlockReasons;
            const messages = [];

            for (const reason of this.statPreview.blockReasons) {
                messages.push(reasonLabels[reason] ?? reason);
            }

            return messages;
        },

        /**
         * Selects a character and clears any pending stat allocation preview.
         *
         * @param {number} characterIndex The character index selected by the player.
         */
        selectCharacter(characterIndex) {
            this.selectedCharacterIndex = characterIndex;

            if (this.activeSection === 'vaults') {
                this.activeSection = 'overview';
            }

            this.itemStorageRequestId += 1;
            this.itemStorage = null;
            this.itemStorageError = null;
            this.itemStorageLoading = false;
            this.selectedVaultNumber = null;
            this.resetAllocations();
            this.resetPreview = null;
            this.resetPreviewError = null;
            this.resetConfirmationOpen = false;
            this.resetSuccessMessage = null;
            this.grandResetPreview = null;
            this.grandResetPreviewError = null;
            this.grandResetConfirmationOpen = false;
            this.grandResetSuccessMessage = null;
            this.statResetPreview = null;
            this.statResetPreviewError = null;
            this.statResetConfirmationOpen = false;
            this.statResetSuccessMessage = null;
            this.pkClearPreview = null;
            this.pkClearPreviewError = null;
            this.pkClearConfirmationOpen = false;
            this.pkClearSuccessMessage = null;
            this.moveToTownPreview = null;
            this.moveToTownPreviewError = null;
            this.moveToTownConfirmationOpen = false;
            this.moveToTownSuccessMessage = null;
            this.statSuccessMessage = null;
            this.synchronizeAccountLocation();

            if (this.activeSection === 'reset') {
                void this.loadResetPreview();
            }

            if (this.activeSection === 'grand-reset') {
                void this.loadGrandResetPreview();
            }

            if (this.activeSection === 'stat-reset') {
                void this.loadStatResetPreview();
            }

            if (this.activeSection === 'pk-clear') {
                void this.loadPkClearPreview();
            }

            if (this.activeSection === 'move-to-town') {
                void this.loadMoveToTownPreview();
            }

            if (this.activeSection === 'inventory') {
                void this.loadItemStorage();
            }
        },

        /**
         * Selects the active character management section.
         *
         * @param {string} section The account section to display.
         */
        selectSection(section) {
            this.activeSection = section;
            this.synchronizeAccountLocation();

            if (section === 'reset') {
                void this.loadResetPreview();
            }

            if (section === 'grand-reset') {
                void this.loadGrandResetPreview();
            }

            if (section === 'stat-reset') {
                void this.loadStatResetPreview();
            }

            if (section === 'pk-clear') {
                void this.loadPkClearPreview();
            }

            if (section === 'move-to-town') {
                void this.loadMoveToTownPreview();
            }

            if (section === 'inventory') {
                void this.loadItemStorage();
            }

            if (section === 'vaults') {
                void this.loadItemStorage();
            }
        },

        /**
         * Loads ownership-scoped equipment, inventory and warehouse data on demand.
         */
        async loadItemStorage() {
            if (this.resetPreviewConfiguration === null) {
                return;
            }

            const requestId = this.itemStorageRequestId + 1;

            this.itemStorageRequestId = requestId;
            this.itemStorageLoading = true;
            this.itemStorageError = null;

            try {
                const response = await window.fetch(
                    this.resetPreviewConfiguration.itemStorageUrl,
                    {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.resetPreviewConfiguration.csrfToken,
                        },
                        body: JSON.stringify({
                            characterName: this.selectedCharacter?.name ?? null,
                        }),
                    },
                );

                if (!response.ok) {
                    throw new Error(`Item storage request failed with status ${response.status}.`);
                }

                const responsePayload = await response.json();

                if (requestId !== this.itemStorageRequestId) {
                    return;
                }

                this.itemStorage = responsePayload.storage;

                const activeVault = this.itemStorage.warehouse.vaults.find(
                    (vault) => vault.active,
                );
                const firstVault = this.itemStorage.warehouse.vaults[0] ?? null;

                this.selectedVaultNumber = activeVault?.number ?? firstVault?.number ?? null;
            } catch {
                if (requestId === this.itemStorageRequestId) {
                    this.itemStorageError = this.resetPreviewConfiguration.itemStorageFailed;
                }
            } finally {
                if (requestId === this.itemStorageRequestId) {
                    this.itemStorageLoading = false;
                }
            }
        },

        /**
         * Selects one already-loaded MultiVault warehouse without another request.
         *
         * @param {number} vaultNumber The numbered vault selected by the player.
         */
        selectWarehouseVault(vaultNumber) {
            this.selectedVaultNumber = vaultNumber;
        },

        /**
         * Opens exact-item actions for one game warehouse item.
         *
         * @param {object} item The decoded warehouse item selected by the player.
         */
        openWarehouseItemActions(item) {
            this.selectedActionItem = item;
            this.selectedWebStorageItem = null;
            this.selectedItemLocation = 'warehouse';
            this.itemActionIdempotencyKey = window.crypto.randomUUID();
            this.itemSaleType = 'fixed';
            this.itemActionModalOpen = true;
        },

        /**
         * Opens the return action for one exact item held in web storage.
         *
         * @param {object} storedItem The account-scoped web storage record.
         */
        openWebStorageItemActions(storedItem) {
            this.selectedActionItem = storedItem.item;
            this.selectedWebStorageItem = storedItem;
            this.selectedItemLocation = 'web';
            this.itemActionIdempotencyKey = null;
            this.itemActionModalOpen = true;
        },

        /**
         * Closes the item action dialog and clears its exact-item selection.
         */
        closeItemActions() {
            this.itemActionModalOpen = false;
            this.selectedActionItem = null;
            this.selectedWebStorageItem = null;
            this.selectedItemLocation = null;
        },

        /**
         * Places an item over every inventory cell reserved by its catalog dimensions.
         *
         * @param {object} item A decoded item with its starting slot and dimensions.
         * @param {number} columns The number of columns in the target storage grid.
         * @param {boolean} useItemSize Whether catalog dimensions should span multiple cells.
         * @returns {object} Inline positioning properties for the item overlay.
         */
        itemGridStyle(item, columns, useItemSize = true) {
            const column = item.slot % columns;
            const row = Math.floor(item.slot / columns);
            const declaredWidth = useItemSize ? Math.max(1, item.width) : 1;
            const declaredHeight = useItemSize ? Math.max(1, item.height) : 1;
            const visibleWidth = Math.min(declaredWidth, columns - column);

            return {
                left: `calc(${column} * var(--inventory-cell-size))`,
                top: `calc(${row} * var(--inventory-cell-size))`,
                width: `calc(${visibleWidth} * var(--inventory-cell-size))`,
                height: `calc(${declaredHeight} * var(--inventory-cell-size))`,
            };
        },

        /**
         * Finds an equipped item by its verified legacy equipment slot.
         *
         * @param {Array<object>} items Decoded items in the equipment boundary.
         * @param {number} slot The legacy equipment slot number.
         * @returns {object|null}
         */
        itemFor(items, slot) {
            return items.find((item) => item.slot === slot) ?? null;
        },

        /**
         * Sizes and aligns one equipment slot from its catalog dimensions.
         *
         * @param {number} slot The legacy equipment slot number.
         * @param {object|null} item The equipped item, or null for an empty placeholder.
         * @returns {object} CSS grid placement properties.
         */
        equipmentSlotStyle(slot, item = null) {
            const placement = equipmentSlotLayout[slot];

            if (placement === undefined) {
                return {};
            }

            let width = placement.width;
            let height = placement.height;

            if (placement.dynamic && item !== null) {
                width = Math.max(1, Math.min(placement.width, item.width));
                height = Math.max(1, Math.min(placement.height, item.height));
            }

            let column = placement.column;
            let row = placement.row;

            if (placement.horizontal === 'end') {
                column += placement.width - width;
            }

            if (placement.vertical === 'end') {
                row += placement.height - height;
            }

            return {
                gridColumn: `${column} / span ${width}`,
                gridRow: `${row} / span ${height}`,
            };
        },

        /**
         * Translates one reset refusal, naming the reset limit when the hero has reached it.
         *
         * @param {Object<string, string>} reasonMessages Translated messages by reason code.
         * @param {string} reason The stable reason code returned by the server.
         * @returns {string|undefined}
         */
        resetReasonMessage(reasonMessages, reason) {
            const maximumResets = this.resetPreview?.maximumResets ?? 0;

            return reasonMessages[reason]?.replace(':maximum', maximumResets.toLocaleString());
        },

        /**
         * Describes the required level, including the separate VIP level when there is one.
         *
         * @param {object} preview A reset or grand-reset preview from the server.
         * @returns {string}
         */
        requiredLevelLabel(preview) {
            if (preview.vipRequiredLevel === null) {
                return preview.requiredLevel.toLocaleString();
            }

            return this.resetPreviewConfiguration.levelWithVip
                .replace(':level', preview.normalRequiredLevel.toLocaleString())
                .replace(':vip', preview.vipRequiredLevel.toLocaleString());
        },

        /**
         * Explains which of the two levels applies to the selected hero.
         *
         * @param {object} preview A reset or grand-reset preview from the server.
         * @returns {string}
         */
        appliedLevelNote(preview) {
            const note = preview.vipActive
                ? this.resetPreviewConfiguration.vipLevelApplies
                : this.resetPreviewConfiguration.normalLevelApplies;

            return note.replace(':level', preview.requiredLevel.toLocaleString());
        },

        /**
         * Tells the player that the grand-reset bonus stays after every later reset.
         *
         * @returns {string}
         */
        get grandResetLastingBonusNote() {
            if (this.grandResetPreview === null) {
                return '';
            }

            return this.resetPreviewConfiguration.grandResetLastingBonus
                .replace(':points', this.grandResetPreview.lastingBonusPoints.toLocaleString());
        },

        /**
         * Loads a fresh ownership-scoped preview from Laravel for the selected character.
         */
        async loadResetPreview() {
            if (this.resetPreviewConfiguration === null) {
                return;
            }

            const requestId = this.resetPreviewRequestId + 1;

            this.resetPreviewRequestId = requestId;
            this.resetPreviewLoading = true;
            this.resetPreviewError = null;

            try {
                const response = await window.fetch(this.resetPreviewConfiguration.previewUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.resetPreviewConfiguration.csrfToken,
                    },
                    body: JSON.stringify({
                        characterName: this.selectedCharacter.name,
                    }),
                });

                if (!response.ok) {
                    throw new Error(`Reset preview request failed with status ${response.status}.`);
                }

                const responsePayload = await response.json();

                if (requestId !== this.resetPreviewRequestId) {
                    return;
                }

                this.resetPreview = responsePayload.preview;
            } catch {
                if (requestId === this.resetPreviewRequestId) {
                    this.resetPreviewError = this.resetPreviewConfiguration.previewFailed;
                }
            } finally {
                if (requestId === this.resetPreviewRequestId) {
                    this.resetPreviewLoading = false;
                }
            }
        },

        /**
         * Shows the final reset confirmation only for an eligible writable preview.
         */
        openResetConfirmation() {
            if (
                this.resetPreview === null
                || !this.resetPreview.eligible
                || !this.resetPreviewConfiguration.writesEnabled
            ) {
                return;
            }

            this.resetConfirmationOpen = true;
            this.resetPreviewError = null;
        },

        /**
         * Closes the reset confirmation while no request is running.
         */
        closeResetConfirmation() {
            if (this.resetExecuting) {
                return;
            }

            this.resetConfirmationOpen = false;
        },

        /**
         * Executes the confirmed reset with a unique at-most-once operation key.
         */
        async executeReset() {
            if (
                this.resetExecuting
                || this.resetPreview === null
                || !this.resetPreview.eligible
                || !this.resetPreviewConfiguration.writesEnabled
            ) {
                return;
            }

            this.resetExecuting = true;
            this.resetPreviewError = null;
            this.resetSuccessMessage = null;

            try {
                const response = await window.fetch(this.resetPreviewConfiguration.executeUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.resetPreviewConfiguration.csrfToken,
                    },
                    body: JSON.stringify({
                        characterName: this.selectedCharacter.name,
                        idempotencyKey: this.createIdempotencyKey(),
                    }),
                });
                const responsePayload = await response.json();

                if (!response.ok) {
                    const reasonMessages = this.resetPreviewConfiguration.executionReasons;

                    this.resetPreviewError = this.resetReasonMessage(reasonMessages, responsePayload.reason)
                        ?? responsePayload.message
                        ?? this.resetPreviewConfiguration.executionFailed;

                    return;
                }

                const result = responsePayload.result;

                this.selectedCharacter.level = result.resultingLevel;
                this.selectedCharacter.resets = result.resultingResets;
                this.selectedCharacter.zen = result.resultingZen;
                this.selectedCharacter.points = result.resultingPoints;
                this.applyCharacterStats(result.resultingStats);
                this.resetConfirmationOpen = false;
                this.resetSuccessMessage = responsePayload.message
                    ?? this.resetPreviewConfiguration.completed;

                await this.loadResetPreview();
            } catch {
                this.resetPreviewError = this.resetPreviewConfiguration.executionFailed;
            } finally {
                this.resetExecuting = false;
            }
        },

        /**
         * Loads a fresh ownership-scoped grand-reset preview for the selected character.
         */
        async loadGrandResetPreview() {
            if (this.resetPreviewConfiguration === null) {
                return;
            }

            const requestId = this.grandResetPreviewRequestId + 1;

            this.grandResetPreviewRequestId = requestId;
            this.grandResetPreviewLoading = true;
            this.grandResetPreviewError = null;

            try {
                const response = await window.fetch(
                    this.resetPreviewConfiguration.grandResetPreviewUrl,
                    {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.resetPreviewConfiguration.csrfToken,
                        },
                        body: JSON.stringify({
                            characterName: this.selectedCharacter.name,
                        }),
                    },
                );

                if (!response.ok) {
                    throw new Error(
                        `Grand-reset preview request failed with status ${response.status}.`,
                    );
                }

                const responsePayload = await response.json();

                if (requestId !== this.grandResetPreviewRequestId) {
                    return;
                }

                this.grandResetPreview = responsePayload.preview;
            } catch {
                if (requestId === this.grandResetPreviewRequestId) {
                    this.grandResetPreviewError = this.resetPreviewConfiguration.grandResetPreviewFailed;
                }
            } finally {
                if (requestId === this.grandResetPreviewRequestId) {
                    this.grandResetPreviewLoading = false;
                }
            }
        },

        /**
         * Shows the final grand-reset confirmation for an eligible writable preview.
         */
        openGrandResetConfirmation() {
            if (
                this.grandResetPreview === null
                || !this.grandResetPreview.eligible
                || !this.resetPreviewConfiguration.writesEnabled
            ) {
                return;
            }

            this.grandResetConfirmationOpen = true;
            this.grandResetPreviewError = null;
        },

        /**
         * Closes the grand-reset confirmation while no request is running.
         */
        closeGrandResetConfirmation() {
            if (this.grandResetExecuting) {
                return;
            }

            this.grandResetConfirmationOpen = false;
        },

        /**
         * Executes the confirmed grand reset with an at-most-once operation key.
         */
        async executeGrandReset() {
            if (
                this.grandResetExecuting
                || this.grandResetPreview === null
                || !this.grandResetPreview.eligible
                || !this.resetPreviewConfiguration.writesEnabled
            ) {
                return;
            }

            this.grandResetExecuting = true;
            this.grandResetPreviewError = null;
            this.grandResetSuccessMessage = null;

            try {
                const response = await window.fetch(
                    this.resetPreviewConfiguration.grandResetExecuteUrl,
                    {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.resetPreviewConfiguration.csrfToken,
                        },
                        body: JSON.stringify({
                            characterName: this.selectedCharacter.name,
                            idempotencyKey: this.createIdempotencyKey(),
                        }),
                    },
                );
                const responsePayload = await response.json();

                if (!response.ok) {
                    const reasonMessages = this.resetPreviewConfiguration.grandResetBlockReasons;

                    this.grandResetPreviewError = reasonMessages[responsePayload.reason]
                        ?? responsePayload.message
                        ?? this.resetPreviewConfiguration.grandResetExecutionFailed;

                    return;
                }

                const result = responsePayload.result;

                this.selectedCharacter.level = result.afterLevel;
                this.selectedCharacter.resets = result.afterResets;
                this.selectedCharacter.grandResets = result.afterGrandResets;
                this.selectedCharacter.zen = result.afterZen;
                this.selectedCharacter.points = result.afterPoints;
                this.applyCharacterStats(result.afterStats);
                this.grandResetConfirmationOpen = false;
                this.grandResetSuccessMessage = responsePayload.message
                    ?? this.resetPreviewConfiguration.grandResetCompleted;

                await this.loadGrandResetPreview();
            } catch {
                this.grandResetPreviewError = this.resetPreviewConfiguration.grandResetExecutionFailed;
            } finally {
                this.grandResetExecuting = false;
            }
        },

        /**
         * Loads a fresh ownership-scoped stat-reset preview for the selected character.
         */
        async loadStatResetPreview() {
            if (this.resetPreviewConfiguration === null) {
                return;
            }

            const requestId = this.statResetPreviewRequestId + 1;

            this.statResetPreviewRequestId = requestId;
            this.statResetPreviewLoading = true;
            this.statResetPreviewError = null;

            try {
                const response = await window.fetch(
                    this.resetPreviewConfiguration.statResetPreviewUrl,
                    {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.resetPreviewConfiguration.csrfToken,
                        },
                        body: JSON.stringify({
                            characterName: this.selectedCharacter.name,
                        }),
                    },
                );

                if (!response.ok) {
                    throw new Error(
                        `Stat-reset preview request failed with status ${response.status}.`,
                    );
                }

                const responsePayload = await response.json();

                if (requestId !== this.statResetPreviewRequestId) {
                    return;
                }

                this.statResetPreview = responsePayload.preview;
            } catch {
                if (requestId === this.statResetPreviewRequestId) {
                    this.statResetPreviewError = this.resetPreviewConfiguration.statResetPreviewFailed;
                }
            } finally {
                if (requestId === this.statResetPreviewRequestId) {
                    this.statResetPreviewLoading = false;
                }
            }
        },

        /**
         * Shows the final stat-reset confirmation for an eligible writable preview.
         */
        openStatResetConfirmation() {
            if (
                this.statResetPreview === null
                || !this.statResetPreview.eligible
                || !this.resetPreviewConfiguration.writesEnabled
            ) {
                return;
            }

            this.statResetConfirmationOpen = true;
            this.statResetPreviewError = null;
        },

        /**
         * Closes the stat-reset confirmation while no request is running.
         */
        closeStatResetConfirmation() {
            if (this.statResetExecuting) {
                return;
            }

            this.statResetConfirmationOpen = false;
        },

        /**
         * Executes the confirmed stat reset with an at-most-once operation key.
         */
        async executeStatReset() {
            if (
                this.statResetExecuting
                || this.statResetPreview === null
                || !this.statResetPreview.eligible
                || !this.resetPreviewConfiguration.writesEnabled
            ) {
                return;
            }

            this.statResetExecuting = true;
            this.statResetPreviewError = null;
            this.statResetSuccessMessage = null;

            try {
                const response = await window.fetch(
                    this.resetPreviewConfiguration.statResetExecuteUrl,
                    {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.resetPreviewConfiguration.csrfToken,
                        },
                        body: JSON.stringify({
                            characterName: this.selectedCharacter.name,
                            idempotencyKey: this.createIdempotencyKey(),
                        }),
                    },
                );
                const responsePayload = await response.json();

                if (!response.ok) {
                    const reasonMessages = this.resetPreviewConfiguration.statResetBlockReasons;

                    this.statResetPreviewError = reasonMessages[responsePayload.reason]
                        ?? responsePayload.message
                        ?? this.resetPreviewConfiguration.statResetExecutionFailed;

                    return;
                }

                const result = responsePayload.result;

                this.selectedCharacter.zen = result.afterZen;
                this.selectedCharacter.points = result.afterPoints;
                this.applyCharacterStats(result.afterStats);
                this.statResetConfirmationOpen = false;
                this.statResetSuccessMessage = responsePayload.message
                    ?? this.resetPreviewConfiguration.statResetCompleted;

                await this.loadStatResetPreview();
            } catch {
                this.statResetPreviewError = this.resetPreviewConfiguration.statResetExecutionFailed;
            } finally {
                this.statResetExecuting = false;
            }
        },

        /**
         * Loads a fresh ownership-scoped PK-clear preview for the selected character.
         */
        async loadPkClearPreview() {
            if (this.resetPreviewConfiguration === null) {
                return;
            }

            const requestId = this.pkClearPreviewRequestId + 1;

            this.pkClearPreviewRequestId = requestId;
            this.pkClearPreviewLoading = true;
            this.pkClearPreviewError = null;

            try {
                const response = await window.fetch(
                    this.resetPreviewConfiguration.pkClearPreviewUrl,
                    {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.resetPreviewConfiguration.csrfToken,
                        },
                        body: JSON.stringify({
                            characterName: this.selectedCharacter.name,
                        }),
                    },
                );

                if (!response.ok) {
                    throw new Error(`PK-clear preview request failed with status ${response.status}.`);
                }

                const responsePayload = await response.json();

                if (requestId !== this.pkClearPreviewRequestId) {
                    return;
                }

                this.pkClearPreview = responsePayload.preview;
            } catch {
                if (requestId === this.pkClearPreviewRequestId) {
                    this.pkClearPreviewError = this.resetPreviewConfiguration.pkClearPreviewFailed;
                }
            } finally {
                if (requestId === this.pkClearPreviewRequestId) {
                    this.pkClearPreviewLoading = false;
                }
            }
        },

        /**
         * Shows the final PK-clear confirmation for an eligible writable preview.
         */
        openPkClearConfirmation() {
            if (
                this.pkClearPreview === null
                || !this.pkClearPreview.eligible
                || !this.resetPreviewConfiguration.writesEnabled
            ) {
                return;
            }

            this.pkClearConfirmationOpen = true;
            this.pkClearPreviewError = null;
        },

        /**
         * Closes the PK-clear confirmation while no request is running.
         */
        closePkClearConfirmation() {
            if (this.pkClearExecuting) {
                return;
            }

            this.pkClearConfirmationOpen = false;
        },

        /**
         * Executes the confirmed PK clear with an at-most-once operation key.
         */
        async executePkClear() {
            if (
                this.pkClearExecuting
                || this.pkClearPreview === null
                || !this.pkClearPreview.eligible
                || !this.resetPreviewConfiguration.writesEnabled
            ) {
                return;
            }

            this.pkClearExecuting = true;
            this.pkClearPreviewError = null;
            this.pkClearSuccessMessage = null;

            try {
                const response = await window.fetch(
                    this.resetPreviewConfiguration.pkClearExecuteUrl,
                    {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.resetPreviewConfiguration.csrfToken,
                        },
                        body: JSON.stringify({
                            characterName: this.selectedCharacter.name,
                            idempotencyKey: this.createIdempotencyKey(),
                        }),
                    },
                );
                const responsePayload = await response.json();

                if (!response.ok) {
                    const reasonMessages = this.resetPreviewConfiguration.pkClearBlockReasons;

                    this.pkClearPreviewError = reasonMessages[responsePayload.reason]
                        ?? responsePayload.message
                        ?? this.resetPreviewConfiguration.pkClearExecutionFailed;

                    return;
                }

                this.selectedCharacter.zen = responsePayload.result.afterZen;
                this.pkClearConfirmationOpen = false;
                this.pkClearSuccessMessage = responsePayload.message
                    ?? this.resetPreviewConfiguration.pkClearCompleted;

                await this.loadPkClearPreview();
            } catch {
                this.pkClearPreviewError = this.resetPreviewConfiguration.pkClearExecutionFailed;
            } finally {
                this.pkClearExecuting = false;
            }
        },

        /**
         * Loads a fresh ownership-scoped Move to Town preview.
         */
        async loadMoveToTownPreview() {
            if (this.resetPreviewConfiguration === null) {
                return;
            }

            const requestId = this.moveToTownPreviewRequestId + 1;

            this.moveToTownPreviewRequestId = requestId;
            this.moveToTownPreviewLoading = true;
            this.moveToTownPreviewError = null;

            try {
                const response = await window.fetch(
                    this.resetPreviewConfiguration.moveToTownPreviewUrl,
                    {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.resetPreviewConfiguration.csrfToken,
                        },
                        body: JSON.stringify({
                            characterName: this.selectedCharacter.name,
                        }),
                    },
                );

                if (!response.ok) {
                    throw new Error(`Move preview request failed with status ${response.status}.`);
                }

                const payload = await response.json();

                if (requestId !== this.moveToTownPreviewRequestId) {
                    return;
                }

                this.moveToTownPreview = payload.preview;
            } catch {
                if (requestId === this.moveToTownPreviewRequestId) {
                    this.moveToTownPreviewError = this.resetPreviewConfiguration.moveToTownPreviewFailed;
                }
            } finally {
                if (requestId === this.moveToTownPreviewRequestId) {
                    this.moveToTownPreviewLoading = false;
                }
            }
        },

        /**
         * Shows the final confirmation for an eligible writable move.
         */
        openMoveToTownConfirmation() {
            if (
                this.moveToTownPreview === null
                || !this.moveToTownPreview.eligible
                || !this.resetPreviewConfiguration.writesEnabled
            ) {
                return;
            }

            this.moveToTownConfirmationOpen = true;
            this.moveToTownPreviewError = null;
        },

        /**
         * Closes the Move to Town confirmation while no request is running.
         */
        closeMoveToTownConfirmation() {
            if (this.moveToTownExecuting) {
                return;
            }

            this.moveToTownConfirmationOpen = false;
        },

        /**
         * Executes the confirmed Move to Town with an at-most-once key.
         */
        async executeMoveToTown() {
            if (
                this.moveToTownExecuting
                || this.moveToTownPreview === null
                || !this.moveToTownPreview.eligible
                || !this.resetPreviewConfiguration.writesEnabled
            ) {
                return;
            }

            this.moveToTownExecuting = true;
            this.moveToTownPreviewError = null;
            this.moveToTownSuccessMessage = null;

            try {
                const response = await window.fetch(
                    this.resetPreviewConfiguration.moveToTownExecuteUrl,
                    {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': this.resetPreviewConfiguration.csrfToken,
                        },
                        body: JSON.stringify({
                            characterName: this.selectedCharacter.name,
                            idempotencyKey: this.createIdempotencyKey(),
                        }),
                    },
                );
                const payload = await response.json();

                if (!response.ok) {
                    const labels = this.resetPreviewConfiguration.moveToTownBlockReasons;

                    this.moveToTownPreviewError = labels[payload.reason]
                        ?? payload.message
                        ?? this.resetPreviewConfiguration.moveToTownExecutionFailed;

                    return;
                }

                this.selectedCharacter.zen = payload.result.afterZen;
                this.selectedCharacter.map = payload.result.afterMapName;
                this.moveToTownConfirmationOpen = false;
                this.moveToTownSuccessMessage = payload.message
                    ?? this.resetPreviewConfiguration.moveToTownCompleted;

                await this.loadMoveToTownPreview();
            } catch {
                this.moveToTownPreviewError = this.resetPreviewConfiguration.moveToTownExecutionFailed;
            } finally {
                this.moveToTownExecuting = false;
            }
        },

        /**
         * Creates an RFC 4122 version-four identifier without server-side state.
         *
         * @returns {string}
         */
        createIdempotencyKey() {
            if (typeof window.crypto.randomUUID === 'function') {
                return window.crypto.randomUUID();
            }

            const randomBytes = new Uint8Array(16);

            window.crypto.getRandomValues(randomBytes);
            randomBytes[6] = (randomBytes[6] & 0x0f) | 0x40;
            randomBytes[8] = (randomBytes[8] & 0x3f) | 0x80;

            const hexadecimalBytes = [];

            for (const byte of randomBytes) {
                hexadecimalBytes.push(byte.toString(16).padStart(2, '0'));
            }

            return `${hexadecimalBytes.slice(0, 4).join('')}-${hexadecimalBytes.slice(4, 6).join('')}-${hexadecimalBytes.slice(6, 8).join('')}-${hexadecimalBytes.slice(8, 10).join('')}-${hexadecimalBytes.slice(10, 16).join('')}`;
        },

        /**
         * Requests a fresh ownership-scoped allocation preview from Laravel.
         */
        async reviewStatAllocation() {
            if (
                this.resetPreviewConfiguration === null
                || this.allocatedPoints === 0
                || this.statPreviewLoading
            ) {
                return;
            }

            const requestId = this.statPreviewRequestId + 1;

            this.statPreviewRequestId = requestId;
            this.statPreviewLoading = true;
            this.statPreviewError = null;
            this.statSuccessMessage = null;
            this.statConfirmationOpen = false;

            try {
                const response = await window.fetch(this.resetPreviewConfiguration.statPreviewUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.resetPreviewConfiguration.csrfToken,
                    },
                    body: JSON.stringify({
                        characterName: this.selectedCharacter.name,
                        ...this.allocations,
                    }),
                });

                if (!response.ok) {
                    throw new Error(`Stat preview request failed with status ${response.status}.`);
                }

                const responsePayload = await response.json();

                if (requestId !== this.statPreviewRequestId) {
                    return;
                }

                this.statPreview = responsePayload.preview;
            } catch {
                if (requestId === this.statPreviewRequestId) {
                    this.statPreviewError = this.resetPreviewConfiguration.statPreviewFailed;
                }
            } finally {
                if (requestId === this.statPreviewRequestId) {
                    this.statPreviewLoading = false;
                }
            }
        },

        /**
         * Shows the final allocation confirmation for an eligible writable preview.
         */
        openStatConfirmation() {
            if (
                this.statPreview === null
                || !this.statPreview.eligible
                || !this.resetPreviewConfiguration.writesEnabled
            ) {
                return;
            }

            this.statConfirmationOpen = true;
            this.statPreviewError = null;
        },

        /**
         * Closes the allocation confirmation while no request is running.
         */
        closeStatConfirmation() {
            if (this.statExecuting) {
                return;
            }

            this.statConfirmationOpen = false;
        },

        /**
         * Applies the confirmed allocation with a unique at-most-once key.
         */
        async executeStatAllocation() {
            if (
                this.statExecuting
                || this.statPreview === null
                || !this.statPreview.eligible
                || !this.resetPreviewConfiguration.writesEnabled
            ) {
                return;
            }

            this.statExecuting = true;
            this.statPreviewError = null;
            this.statSuccessMessage = null;

            try {
                const response = await window.fetch(this.resetPreviewConfiguration.statExecuteUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': this.resetPreviewConfiguration.csrfToken,
                    },
                    body: JSON.stringify({
                        characterName: this.selectedCharacter.name,
                        idempotencyKey: this.createIdempotencyKey(),
                        ...this.allocations,
                    }),
                });
                const responsePayload = await response.json();

                if (!response.ok) {
                    const reasonMessages = this.resetPreviewConfiguration.statBlockReasons;

                    this.statPreviewError = reasonMessages[responsePayload.reason]
                        ?? responsePayload.message
                        ?? this.resetPreviewConfiguration.statExecutionFailed;

                    return;
                }

                const result = responsePayload.result;

                this.selectedCharacter.points = result.afterPoints;
                this.applyCharacterStats(result.afterStats);
                this.allocations = createEmptyStatAllocations(this.selectedCharacter);
                this.statPreview = null;
                this.statConfirmationOpen = false;
                this.statSuccessMessage = responsePayload.message
                    ?? this.resetPreviewConfiguration.statCompleted;
            } catch {
                this.statPreviewError = this.resetPreviewConfiguration.statExecutionFailed;
            } finally {
                this.statExecuting = false;
            }
        },

        /**
         * Invalidates the server review after the local allocation draft changes.
         */
        clearStatReview() {
            this.statPreviewRequestId += 1;
            this.statPreview = null;
            this.statPreviewLoading = false;
            this.statPreviewError = null;
            this.statConfirmationOpen = false;
            this.statSuccessMessage = null;
        },

        /**
         * Adds points to one stat while preventing the preview from overspending.
         *
         * @param {string} stat The stat key receiving points.
         * @param {number} amount The number of points to add.
         */
        allocatePoints(stat, amount) {
            const allowedAmount = Math.min(amount, this.remainingPoints);

            if (allowedAmount <= 0) {
                return;
            }

            this.allocations[stat] += allowedAmount;
            this.clearStatReview();
        },

        /**
         * Removes points from one pending allocation without changing saved stats.
         *
         * @param {string} stat The stat key losing preview points.
         * @param {number} amount The number of points to remove.
         */
        removePoints(stat, amount) {
            const currentAllocation = this.allocations[stat];
            const allowedAmount = Math.min(amount, currentAllocation);

            this.allocations[stat] -= allowedAmount;
            this.clearStatReview();
        },

        /**
         * Clears all pending stat allocation values.
         */
        resetAllocations() {
            this.allocations = createEmptyStatAllocations(this.selectedCharacter);
            this.clearStatReview();
        },
    };
}

/**
 * Copies a player's invite link and briefly confirms it on the button.
 *
 * @returns {object} Alpine component state.
 */
export function inviteLink() {
    return {
        copied: false,

        /**
         * Copies the link, falling back to selection where the clipboard needs HTTPS.
         *
         * @returns {Promise<void>}
         */
        async copy() {
            this.$refs.link.select();

            try {
                await navigator.clipboard.writeText(this.$refs.link.value);
            } catch {
                document.execCommand('copy');
            }

            this.copied = true;
            window.setTimeout(this.reset.bind(this), 2000);
        },

        /**
         * Restores the original button label.
         */
        reset() {
            this.copied = false;
        },
    };
}
