/**
 * Home page server board: every visible server is listed at once, and choosing one shows its
 * status in the large status block without reloading the page.
 *
 * Server entries come from the public game-server directory. The current server always shows
 * its live status; other servers show only what their visibility flags allow.
 */

const numberFormat = new Intl.NumberFormat('en-US');

/**
 * Tells whether a server's online character count may be shown.
 *
 * @param {object} server A public game-server directory entry.
 * @returns {boolean}
 */
export function hasVisibleOnlineCount(server) {
    if (server.is_current) {
        return true;
    }

    if (!server.show_online_users || !server.status_reachable) {
        return false;
    }

    return server.online !== null && server.online !== undefined;
}

/**
 * Formats a server's online character count, or a dash when it is hidden or unknown.
 *
 * @param {object} server A public game-server directory entry.
 * @returns {string}
 */
export function serverOnlineCountText(server) {
    if (!hasVisibleOnlineCount(server)) {
        return '—';
    }

    return numberFormat.format(Number(server.online));
}

/**
 * Calculates how full a server is, from 0 to 1, or 0 when its count is hidden.
 *
 * @param {object} server A public game-server directory entry.
 * @returns {number}
 */
export function serverOccupancyRatio(server) {
    if (!hasVisibleOnlineCount(server)) {
        return 0;
    }

    const capacity = Math.max(1, Number(server.capacity) || 0);
    const ratio = (Number(server.online) || 0) / capacity;

    return Math.min(1, Math.max(0, ratio));
}

/**
 * Calculates how full a server is as a whole percentage from 0 to 100.
 *
 * @param {object} server A public game-server directory entry.
 * @returns {number}
 */
export function serverOccupancyPercent(server) {
    return Math.round(serverOccupancyRatio(server) * 100);
}

/**
 * Describes the ONLINE / OFFLINE badge of a server.
 *
 * @param {object} server A public game-server directory entry.
 * @param {{online: string, offline: string, unavailable: string}} labels Translated badge texts.
 * @returns {{visible: boolean, text: string, offline: boolean}}
 */
export function serverStatusBadge(server, labels) {
    if (!server.is_current && !server.show_online_status) {
        return { visible: false, text: '', offline: false };
    }

    if (!server.status_reachable) {
        return { visible: true, text: labels.unavailable, offline: true };
    }

    if (server.is_online) {
        return { visible: true, text: labels.online, offline: false };
    }

    return { visible: true, text: labels.offline, offline: true };
}

/**
 * Returns the index reached by moving through the server list, wrapping at both ends.
 *
 * @param {number} currentIndex The selected server index.
 * @param {number} offset How many servers to move; negative moves back.
 * @param {number} serverCount The number of listed servers.
 * @returns {number}
 */
export function adjacentServerIndex(currentIndex, offset, serverCount) {
    if (serverCount < 1) {
        return 0;
    }

    return (((currentIndex + offset) % serverCount) + serverCount) % serverCount;
}

/**
 * Converts a horizontal swipe into a slide step: 1 for the next server, -1 for the previous
 * one and 0 when the finger moved too little or mostly vertically.
 *
 * @param {{x: number, y: number}} start Where the touch began.
 * @param {{x: number, y: number}} end Where the touch ended.
 * @param {number} [threshold] The smallest horizontal distance, in pixels, that counts.
 * @returns {number}
 */
export function swipeStep(start, end, threshold = 40) {
    const horizontalDistance = end.x - start.x;
    const verticalDistance = end.y - start.y;

    if (Math.abs(horizontalDistance) < threshold) {
        return 0;
    }

    if (Math.abs(verticalDistance) > Math.abs(horizontalDistance)) {
        return 0;
    }

    return horizontalDistance < 0 ? 1 : -1;
}

/**
 * Creates the Alpine state of the home page server board.
 *
 * @param {Array<object>} servers Public game-server directory entries, current server included.
 * @param {{online: string, offline: string, unavailable: string, of_capacity: string}} labels
 * Translated texts; of_capacity contains a ":capacity" placeholder.
 * @returns {object}
 */
export function serverStatusBoard(servers, labels) {
    const currentIndex = servers.findIndex((server) => server.is_current);

    return {
        servers,
        selectedIndex: currentIndex === -1 ? 0 : currentIndex,
        slideDirection: 'next',
        swipeStart: null,

        /**
         * Returns the server whose status the large block shows.
         *
         * @returns {object}
         */
        get selectedServer() {
            return this.servers[this.selectedIndex];
        },

        /**
         * Tells whether the server at the index is the selected one.
         *
         * @param {number} index A server index.
         * @returns {boolean}
         */
        isSelected(index) {
            return this.selectedIndex === index;
        },

        /**
         * Shows the status of the server at the index.
         *
         * @param {number} index A server index.
         */
        selectServer(index) {
            if (index < 0 || index >= this.servers.length) {
                return;
            }

            this.selectedIndex = index;
        },

        /**
         * Selects and focuses a neighbouring server tab, for arrow-key navigation.
         *
         * @param {number} offset How many servers to move; negative moves back.
         */
        selectAdjacentServer(offset) {
            const nextIndex = adjacentServerIndex(this.selectedIndex, offset, this.servers.length);

            this.selectServer(nextIndex);
            this.focusServerTab(nextIndex);
        },

        /**
         * Slides the board to a neighbouring server, wrapping at both ends.
         *
         * @param {number} offset 1 for the next server, -1 for the previous one.
         */
        showAdjacentServer(offset) {
            if (offset === 0) {
                return;
            }

            this.slideDirection = offset > 0 ? 'next' : 'previous';
            this.selectServer(adjacentServerIndex(this.selectedIndex, offset, this.servers.length));
        },

        /**
         * Slides the board straight to the server at the index, from the side it lies on.
         *
         * @param {number} index A server index.
         */
        showServer(index) {
            this.slideDirection = index < this.selectedIndex ? 'previous' : 'next';
            this.selectServer(index);
        },

        /**
         * Remembers where a touch on the board began, to detect a swipe.
         *
         * @param {TouchEvent} event The touchstart event.
         */
        startSwipe(event) {
            const touch = event.changedTouches[0];

            this.swipeStart = { x: touch.clientX, y: touch.clientY };
        },

        /**
         * Slides to the next or previous server when the touch was a horizontal swipe.
         *
         * @param {TouchEvent} event The touchend event.
         */
        finishSwipe(event) {
            if (this.swipeStart === null) {
                return;
            }

            const touch = event.changedTouches[0];
            const step = swipeStep(this.swipeStart, { x: touch.clientX, y: touch.clientY });

            this.swipeStart = null;
            this.showAdjacentServer(step);
        },

        /**
         * Selects and focuses the first or the last server tab.
         *
         * @param {boolean} last Whether to go to the last server instead of the first.
         */
        selectEdgeServer(last) {
            const edgeIndex = last ? this.servers.length - 1 : 0;

            this.selectServer(edgeIndex);
            this.focusServerTab(edgeIndex);
        },

        /**
         * Moves keyboard focus to the tab of the server at the index.
         *
         * @param {number} index A server index.
         */
        focusServerTab(index) {
            const tab = this.$root.querySelector(`[data-server-tab="${index}"]`);

            tab?.focus();
        },

        /**
         * Formats the online count of a server, by default the selected one.
         *
         * @param {object} [server] A public game-server directory entry.
         * @returns {string}
         */
        onlineCountText(server = this.selectedServer) {
            return serverOnlineCountText(server);
        },

        /**
         * Formats the "of N" capacity line of the selected server.
         *
         * @returns {string}
         */
        capacityText() {
            return labels.of_capacity.replace(':capacity', String(this.selectedServer.capacity ?? '—'));
        },

        /**
         * Returns how full the selected server is, from 0 to 100.
         *
         * @returns {number}
         */
        occupancyPercent() {
            return serverOccupancyPercent(this.selectedServer);
        },

        /**
         * Returns how many ticks of a segmented meter the selected server fills.
         *
         * @param {number} tickCount The meter's total tick count.
         * @returns {number}
         */
        litMeterTicks(tickCount) {
            return Math.ceil(serverOccupancyRatio(this.selectedServer) * tickCount);
        },

        /**
         * Describes the status badge of the selected server.
         *
         * @returns {{visible: boolean, text: string, offline: boolean}}
         */
        statusBadge() {
            return serverStatusBadge(this.selectedServer, labels);
        },
    };
}
