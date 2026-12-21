import assert from 'node:assert/strict';
import { test } from 'node:test';
import { applicationNavigation } from '../../resources/js/muonline.js';

/**
 * Replaces the browser objects used by the cookie notice.
 *
 * @param {{measured?: string|null, stored?: object}} options Page state; a null `measured` means analytics is off.
 * @returns {{scripts: object[], stored: object, reloads: number}}
 */
function stubBrowser({ measured = 'true', stored = {} } = {}) {
    const browser = { scripts: [], stored, reloads: 0 };
    const description = {
        content: 'https://stats.example.com/script.js',
        dataset: { website: 'example.com', measured },
    };

    globalThis.window = {
        localStorage: {
            getItem: (key) => browser.stored[key] ?? null,
            setItem: (key, value) => {
                browser.stored[key] = value;
            },
            removeItem: (key) => delete browser.stored[key],
        },
        location: {
            reload: () => {
                browser.reloads += 1;
            },
        },
    };
    globalThis.document = {
        querySelector: () => (measured === null ? null : description),
        getElementById: () => browser.scripts[0] ?? null,
        createElement: () => ({
            setAttribute(name, value) {
                this[name] = value;
            },
        }),
        head: { append: (script) => browser.scripts.push(script) },
    };

    return browser;
}

test('loads nothing until the visitor accepts', () => {
    const browser = stubBrowser();
    const navigation = applicationNavigation();

    navigation.init();
    assert.equal(navigation.cookieNoticeVisible, true);
    assert.equal(browser.scripts.length, 0);

    navigation.acceptAnalytics();
    navigation.acceptAnalytics();
    assert.equal(navigation.cookieNoticeVisible, false);
    assert.equal(browser.scripts.length, 1);
    assert.equal(browser.scripts[0].src, 'https://stats.example.com/script.js');
    assert.equal(browser.scripts[0]['data-website'], 'example.com');
});

test('an earlier acknowledgement does not count as consent', () => {
    const browser = stubBrowser({ stored: { mu_cookie_notice_v1: 'acknowledged' } });
    const navigation = applicationNavigation();

    navigation.init();

    assert.equal(navigation.cookieNoticeVisible, true);
    assert.equal(browser.scripts.length, 0);
});

test('remembers consent but skips pages with a private address', () => {
    const measuredPage = stubBrowser({ stored: { mu_analytics_consent_v1: 'accepted' } });
    applicationNavigation().init();
    assert.equal(measuredPage.scripts.length, 1);

    const privatePage = stubBrowser({ measured: 'false', stored: { mu_analytics_consent_v1: 'accepted' } });
    applicationNavigation().init();
    assert.equal(privatePage.scripts.length, 0);
});

test('withdrawing consent forgets the visitor and stops the script', () => {
    const browser = stubBrowser({
        stored: { mu_analytics_consent_v1: 'accepted', analytics_visitor_id: 'visitor' },
    });
    const navigation = applicationNavigation();

    navigation.init();
    navigation.declineAnalytics();

    assert.equal(browser.stored.mu_analytics_consent_v1, 'declined');
    assert.equal('analytics_visitor_id' in browser.stored, false);
    assert.equal(browser.reloads, 1);
});

test('keeps the simple notice when analytics is not configured', () => {
    const browser = stubBrowser({ measured: null, stored: { mu_cookie_notice_v1: 'acknowledged' } });
    const navigation = applicationNavigation();

    navigation.init();

    assert.equal(navigation.cookieNoticeVisible, false);
    assert.equal(browser.scripts.length, 0);
});
