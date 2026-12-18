import assert from 'node:assert/strict';
import { test } from 'node:test';
import { launchCountdown } from '../../resources/js/muonline.js';

/**
 * Replaces the browser interval functions so a test can run the countdown without waiting.
 *
 * @returns {{cleared: number[]}} Interval identifiers the component cleared.
 */
function stubWindowTimers() {
    const timers = { cleared: [] };

    globalThis.window = {
        setInterval: () => 7,
        clearInterval: (timerId) => timers.cleared.push(timerId),
    };

    return timers;
}

test('splits the remaining time into padded units', () => {
    stubWindowTimers();
    const serverNow = new Date(Date.now()).toISOString();
    const launchAt = new Date(Date.now() + ((2 * 86400 + 3 * 3600 + 4 * 60 + 5) * 1000) + 500).toISOString();
    const countdown = launchCountdown(launchAt, serverNow);

    countdown.init();

    assert.equal(countdown.days, '2');
    assert.equal(countdown.hours, '03');
    assert.equal(countdown.minutes, '04');
    assert.equal(countdown.seconds, '05');
    assert.equal(countdown.launched, false);
    assert.equal(countdown.timerId, 7);
});

test('uses the server clock instead of a wrong visitor clock', () => {
    stubWindowTimers();
    const serverNowTimestamp = Date.now() + (3 * 3600 * 1000);
    const countdown = launchCountdown(
        new Date(serverNowTimestamp + (60 * 1000) + 500).toISOString(),
        new Date(serverNowTimestamp).toISOString(),
    );

    countdown.init();

    assert.equal(countdown.days, '0');
    assert.equal(countdown.hours, '00');
    assert.equal(countdown.minutes, '01');
});

test('announces the opening and stops ticking at zero', () => {
    const timers = stubWindowTimers();
    const countdown = launchCountdown(
        new Date(Date.now() + 1000).toISOString(),
        new Date(Date.now()).toISOString(),
    );

    countdown.init();
    countdown.launchTimestamp = Date.now() - 1000;
    countdown.tick();

    assert.equal(countdown.launched, true);
    assert.equal(countdown.seconds, '00');
    assert.deepEqual(timers.cleared, [7]);
    assert.equal(countdown.timerId, null);
});
