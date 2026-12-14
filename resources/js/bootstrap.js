/**
 * Axios bootstrap — configures base URL, default headers, and auth interceptors.
 *
 * Authentication rides on the Sanctum session cookie (HttpOnly, same origin), sent by the browser.
 * Redirects to /login and forgets the session on any 401 response.
 */
import axios from 'axios';
import { markLoggedOut } from './helpers/session';

axios.defaults.baseURL = '/api';
axios.defaults.headers.common['Accept'] = 'application/json';

// Intercepteur : redirection si 401
axios.interceptors.response.use(
    (res) => res,
    (err) => {
        if (err.response?.status === 401 && window.location.pathname !== '/login') {
            markLoggedOut();
            window.location.href = '/login';
        }
        return Promise.reject(err);
    }
);

window.axios = axios;
