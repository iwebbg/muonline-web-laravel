import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    adjacentServerIndex,
    serverOccupancyPercent,
    serverOnlineCountText,
    serverStatusBadge,
    serverStatusBoard,
    swipeStep,
} from '../../resources/js/server-status-board.js';

const labels = {
    online: 'ONLINE',
    offline: 'OFFLINE',
    unavailable: 'UNAVAILABLE',
    of_capacity: 'of :capacity',
};

const currentServer = {
    name: 'MU97d Europe x300',
    online: 41,
    capacity: 500,
    is_online: true,
    status_reachable: true,
    show_online_status: false,
    show_online_users: false,
    is_current: true,
    url: 'https://europe.example',
};

const secondServer = {
    name: 'MU97d Europe x60',
    online: 1250,
    capacity: 1000,
    is_online: false,
    status_reachable: true,
    show_online_status: true,
    show_online_users: true,
    is_current: false,
    url: 'https://x60.example',
};

test('starts on the current server and switches the status block to another server', () => {
    const board = serverStatusBoard([secondServer, currentServer], labels);

    assert.equal(board.selectedServer.name, 'MU97d Europe x300');
    assert.equal(board.onlineCountText(), '41');
    assert.equal(board.capacityText(), 'of 500');
    assert.equal(board.occupancyPercent(), 8);
    assert.equal(board.litMeterTicks(28), 3);
    assert.deepEqual(board.statusBadge(), { visible: true, text: 'ONLINE', offline: false });

    board.selectServer(0);

    assert.equal(board.isSelected(0), true);
    assert.equal(board.selectedServer.name, 'MU97d Europe x60');
    assert.equal(board.onlineCountText(), '1,250');
    assert.equal(board.capacityText(), 'of 1000');
    assert.equal(board.occupancyPercent(), 100);
    assert.deepEqual(board.statusBadge(), { visible: true, text: 'OFFLINE', offline: true });
});

test('ignores a selection outside the list', () => {
    const board = serverStatusBoard([currentServer, secondServer], labels);

    board.selectServer(5);

    assert.equal(board.selectedIndex, 0);
});

test('hides what the visibility flags of another server hide', () => {
    const privateServer = { ...secondServer, show_online_status: false, show_online_users: false };

    assert.equal(serverOnlineCountText(privateServer), '—');
    assert.equal(serverOccupancyPercent(privateServer), 0);
    assert.equal(serverStatusBadge(privateServer, labels).visible, false);
});

test('marks an unreachable server as unavailable', () => {
    const unreachableServer = { ...secondServer, status_reachable: false, online: null };

    assert.equal(serverOnlineCountText(unreachableServer), '—');
    assert.deepEqual(serverStatusBadge(unreachableServer, labels), { visible: true, text: 'UNAVAILABLE', offline: true });
});

test('wraps arrow-key navigation at both ends of the list', () => {
    assert.equal(adjacentServerIndex(1, 1, 2), 0);
    assert.equal(adjacentServerIndex(0, -1, 2), 1);
    assert.equal(adjacentServerIndex(0, 1, 3), 1);
});

test('slides to the neighbouring server and remembers the direction', () => {
    const board = serverStatusBoard([currentServer, secondServer], labels);

    board.showAdjacentServer(1);
    assert.equal(board.selectedIndex, 1);
    assert.equal(board.slideDirection, 'next');

    board.showAdjacentServer(-1);
    assert.equal(board.selectedIndex, 0);
    assert.equal(board.slideDirection, 'previous');

    board.showServer(1);
    assert.equal(board.slideDirection, 'next');
});

test('turns only clear horizontal swipes into slides', () => {
    assert.equal(swipeStep({ x: 200, y: 10 }, { x: 120, y: 20 }), 1);
    assert.equal(swipeStep({ x: 120, y: 10 }, { x: 200, y: 20 }), -1);
    assert.equal(swipeStep({ x: 120, y: 10 }, { x: 140, y: 10 }), 0);
    assert.equal(swipeStep({ x: 120, y: 10 }, { x: 190, y: 120 }), 0);
});
