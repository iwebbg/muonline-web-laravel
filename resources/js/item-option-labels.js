/**
 * Option labels of legacy items (97d+99i, 1.0M and MuEMU), shared by every item view.
 *
 * Items with native option metadata describe their own labels and never reach these helpers.
 */

/**
 * Describes how a legacy item shows its additional option (+4, +8, +12, +16).
 *
 * Option type 1 is automatic HP recovery, 2 defense rate, 3 an item without the line and 5 a
 * percentage defense. Type 0 follows the excellent family: armor adds defense, a wizardry weapon
 * (type 2) adds wizardry damage and every other weapon adds damage.
 *
 * @param {object} labels Translated item option labels.
 * @param {object|null|undefined} item A catalog definition or decoded item.
 * @returns {{label: string, multiplier: number, prefix: string, suffix: string}|null}
 */
export function legacyAdditionalOption(labels, item) {
    switch (Number(item?.optionType ?? 0)) {
        case 1:
            return { label: labels.automaticHpRecovery, multiplier: 1, prefix: '', suffix: '%' };
        case 2:
            return { label: labels.additionalDefenseRate, multiplier: 5, prefix: '+', suffix: '' };
        case 3:
            return null;
        case 5:
            return { label: labels.additionalDefense, multiplier: 4, prefix: '+', suffix: '%' };
        default:
            break;
    }

    if (Number(item?.excellentType ?? 0) === 1) {
        return { label: labels.additionalDefense, multiplier: 4, prefix: '+', suffix: '' };
    }

    if (Number(item?.excellentType ?? 0) === 2) {
        return { label: labels.additionalWizardryDamage ?? labels.additionalDamage, multiplier: 4, prefix: '+', suffix: '' };
    }

    return { label: labels.additionalDamage, multiplier: 4, prefix: '+', suffix: '' };
}

/**
 * Formats the additional option line of a legacy item, or null when it has none.
 *
 * @param {object} labels Translated item option labels.
 * @param {object|null|undefined} item A catalog definition or decoded item.
 * @param {number} optionLevel The encoded option level from 0 to 4.
 * @returns {string|null}
 */
export function formatLegacyAdditionalOption(labels, item, optionLevel) {
    const format = legacyAdditionalOption(labels, item);

    if (format === null || optionLevel <= 0) {
        return null;
    }

    return `${format.label} ${format.prefix}${optionLevel * format.multiplier}${format.suffix}`;
}

/**
 * Lists the selectable additional option levels of a legacy item with their shown values.
 *
 * @param {object} labels Translated item option labels.
 * @param {object|null|undefined} item A catalog definition.
 * @param {Array<number>} optionLevels Levels the editor offers.
 * @returns {Array<{value: number, label: string}>}
 */
export function legacyAdditionalOptionChoices(labels, item, optionLevels) {
    const format = legacyAdditionalOption(labels, item);

    return optionLevels
        .filter((optionLevel) => optionLevel === 0 || format !== null)
        .map((optionLevel) => ({
            value: optionLevel,
            label: optionLevel === 0 ? '0' : `+${optionLevel * format.multiplier}${format.suffix}`,
        }));
}

/**
 * Picks the excellent option labels of one legacy item family.
 *
 * Type 1 is armor, type 4 wings and type 2 a wizardry weapon (staffs and the Lightning Pendant),
 * whose +2% and +level/20 options raise wizardry damage. Every other type is a physical weapon.
 *
 * @param {object} groups Translated label lists keyed by family.
 * @param {number} excellentType The catalog family of the item.
 * @returns {Array<string>} Six labels in excellent bit order.
 */
export function excellentLabelGroup(groups, excellentType) {
    switch (Number(excellentType ?? 0)) {
        case 1:
            return groups.armor;
        case 2:
            return groups.wizardry ?? groups.weapon;
        case 4:
            return groups.wing;
        default:
            return groups.weapon;
    }
}
