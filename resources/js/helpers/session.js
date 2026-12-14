/**
 * Client-side hint that a session is open.
 *
 * The session itself lives in an HttpOnly cookie that scripts cannot read, so the router
 * keeps this flag to skip a round trip before showing protected pages. It grants nothing:
 * the API still answers 401 without a valid session, and the 401 interceptor clears it.
 */
const SESSION_FLAG = 'summit_session';

/** Removes the Bearer token stored by versions before the cookie session. */
localStorage.removeItem('sanctum_token');

/** @returns {boolean} true when a login succeeded and no logout or 401 happened since. */
export const hasSession = () => localStorage.getItem(SESSION_FLAG) === '1';

/** Records a successful login. */
export const markLoggedIn = () => localStorage.setItem(SESSION_FLAG, '1');

/** Forgets the session after a logout or a 401. */
export const markLoggedOut = () => localStorage.removeItem(SESSION_FLAG);
