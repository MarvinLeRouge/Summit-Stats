/**
 * Client-side hint that a session is open.
 *
 * The session itself lives in an HttpOnly cookie that scripts cannot read, so the router
 * keeps this flag to skip a round trip before showing protected pages. It grants nothing:
 * the API still answers 401 without a valid session, and the 401 interceptor clears it.
 */
const SESSION_FLAG = 'summit_session';
/** Role returned at login, only used to hide controls the API would refuse anyway. */
const ROLE_KEY = 'summit_role';

/** Removes the Bearer token stored by versions before the cookie session. */
localStorage.removeItem('sanctum_token');

/** @returns {boolean} true when a login succeeded and no logout or 401 happened since. */
export const hasSession = () => localStorage.getItem(SESSION_FLAG) === '1';

/**
 * Records a successful login.
 *
 * @param {string} [role] - Role returned by the login endpoint ('owner' or 'viewer').
 */
export const markLoggedIn = (role) => {
    localStorage.setItem(SESSION_FLAG, '1');
    if (role) localStorage.setItem(ROLE_KEY, role);
};

/** Forgets the session after a logout or a 401. */
export const markLoggedOut = () => {
    localStorage.removeItem(SESSION_FLAG);
    localStorage.removeItem(ROLE_KEY);
};

/**
 * @returns {boolean} true when the last login was a read-only viewer. Sessions opened before
 * roles existed have no stored role and are owners.
 */
export const isViewer = () => localStorage.getItem(ROLE_KEY) === 'viewer';
