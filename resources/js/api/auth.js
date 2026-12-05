import { get, post, clearSession, saveSession } from './client.js';

export async function login(credentials) {
    const response = await post('/auth/login', credentials);
    saveSession(response.data.token, response.data.user);

    return response.data.user;
}

export async function register(details) {
    const response = await post('/auth/register', details);

    if (response.data.token) {
        saveSession(response.data.token, response.data.user);
    }

    return response.data;
}

export async function logout() {
    try {
        await post('/auth/logout');
    } finally {
        clearSession();
    }
}

export function currentUser() {
    return get('/auth/me');
}
