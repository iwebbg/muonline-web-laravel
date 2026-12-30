import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    excellentLabelGroup,
    formatLegacyAdditionalOption,
    legacyAdditionalOptionChoices,
} from '../../resources/js/item-option-labels.js';

const labels = {
    additionalDamage: 'Additional damage',
    additionalWizardryDamage: 'Additional wizardry damage',
    additionalDefense: 'Additional defense',
    additionalDefenseRate: 'Additional defense rate',
    automaticHpRecovery: 'Automatic HP recovery',
    excellent: { weapon: ['w'], wizardry: ['z'], armor: ['a'], wing: ['g'] },
};

test('formats the additional option of each legacy item family as the 97d+99i client does', () => {
    assert.equal(formatLegacyAdditionalOption(labels, { excellentType: 0, optionType: 0 }, 2), 'Additional damage +8');
    assert.equal(formatLegacyAdditionalOption(labels, { excellentType: 2, optionType: 0 }, 2), 'Additional wizardry damage +8');
    assert.equal(formatLegacyAdditionalOption(labels, { excellentType: 1, optionType: 2 }, 2), 'Additional defense rate +10');
    assert.equal(formatLegacyAdditionalOption(labels, { excellentType: 1, optionType: 5 }, 2), 'Additional defense +8%');
    assert.equal(formatLegacyAdditionalOption(labels, { excellentType: 1, optionType: 0 }, 2), 'Additional defense +8');
    assert.equal(formatLegacyAdditionalOption(labels, { excellentType: 2, optionType: 1 }, 3), 'Automatic HP recovery 3%');
    assert.equal(formatLegacyAdditionalOption(labels, { excellentType: 0, optionType: 3 }, 3), null);
    assert.equal(formatLegacyAdditionalOption(labels, { excellentType: 0, optionType: 0 }, 0), null);
});

test('offers only level 0 for an item without the additional option line', () => {
    assert.deepEqual(legacyAdditionalOptionChoices(labels, { optionType: 3 }, [0, 1, 2]), [{ value: 0, label: '0' }]);
    assert.deepEqual(
        legacyAdditionalOptionChoices(labels, { optionType: 5, excellentType: 1 }, [0, 1]),
        [{ value: 0, label: '0' }, { value: 1, label: '+4%' }],
    );
});

test('picks the wizardry excellent labels for excellent type 2', () => {
    assert.deepEqual(excellentLabelGroup(labels.excellent, 2), ['z']);
    assert.deepEqual(excellentLabelGroup(labels.excellent, 1), ['a']);
    assert.deepEqual(excellentLabelGroup(labels.excellent, 4), ['g']);
    assert.deepEqual(excellentLabelGroup(labels.excellent, 0), ['w']);
});
