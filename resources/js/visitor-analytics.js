const consentStorageKey = 'mu_analytics_consent_v1';
const visitorStorageKey = 'analytics_visitor_id';
const scriptElementId = 'visitor-analytics-script';

/**
 * Finds the analytics description printed by the layout when the server has it configured.
 *
 * @returns {HTMLMetaElement|null}
 */
function analyticsDescription() {
    return document.querySelector('meta[name="visitor-analytics"]');
}

/**
 * Tells whether this website has visitor analytics configured.
 *
 * @returns {boolean}
 */
export function analyticsIsConfigured() {
    return analyticsDescription() !== null;
}

/**
 * Reads the visitor's stored analytics choice.
 *
 * @returns {string|null} "accepted", "declined" or null when nothing was chosen.
 */
export function analyticsConsent() {
    try {
        return window.localStorage.getItem(consentStorageKey);
    } catch {
        return null;
    }
}

/**
 * Loads the analytics script once, only after consent and only on measurable pages.
 */
export function loadVisitorAnalytics() {
    const description = analyticsDescription();

    if (description === null || description.dataset.measured !== 'true') {
        return;
    }

    if (analyticsConsent() !== 'accepted' || document.getElementById(scriptElementId) !== null) {
        return;
    }

    const script = document.createElement('script');
    script.id = scriptElementId;
    script.async = true;
    script.src = description.content;
    script.setAttribute('data-website', description.dataset.website);
    document.head.append(script);
}

/**
 * Stores consent and starts measuring the current page.
 */
export function acceptVisitorAnalytics() {
    try {
        window.localStorage.setItem(consentStorageKey, 'accepted');
    } catch {
        // Without storage the choice cannot be remembered, so nothing is measured.
    }

    loadVisitorAnalytics();
}

/**
 * Stores a refusal, forgets the visitor identifier and stops an already running script.
 */
export function declineVisitorAnalytics() {
    try {
        window.localStorage.setItem(consentStorageKey, 'declined');
        window.localStorage.removeItem(visitorStorageKey);
    } catch {
        // Without storage there is neither a saved consent nor an identifier to remove.
    }

    if (document.getElementById(scriptElementId) !== null) {
        window.location.reload();
    }
}
