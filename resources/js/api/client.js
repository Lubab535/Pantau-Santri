const API_BASE_URL = '/api';
const TOKEN_KEY = 'pantau_santri_token';
const USER_KEY = 'pantau_santri_user';

export class ApiError extends Error {
    constructor(message, status, errors = {}, payload = null) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.errors = errors;
        this.payload = payload;
    }
}

export function getToken() {
    return window.localStorage.getItem(TOKEN_KEY);
}

export function saveSession(token, user) {
    window.localStorage.setItem(TOKEN_KEY, token);
    window.localStorage.setItem(USER_KEY, JSON.stringify(user));
}

export function clearSession() {
    window.localStorage.removeItem(TOKEN_KEY);
    window.localStorage.removeItem(USER_KEY);
}

export function getSavedUser() {
    const serializedUser = window.localStorage.getItem(USER_KEY);

    if (!serializedUser) {
        return null;
    }

    try {
        return JSON.parse(serializedUser);
    } catch {
        clearSession();

        return null;
    }
}

export async function request(path, options = {}) {
    const { responseType = 'json', ...requestOptions } = options;
    const headers = new Headers(requestOptions.headers ?? {});
    headers.set('Accept', responseType === 'blob' ? 'application/pdf, application/json' : 'application/json');

    const token = getToken();
    if (token) {
        headers.set('Authorization', `Bearer ${token}`);
    }

    const isFormData = requestOptions.body instanceof FormData;
    if (requestOptions.body && !isFormData && !headers.has('Content-Type')) {
        headers.set('Content-Type', 'application/json');
    }

    const response = await fetch(`${API_BASE_URL}${path}`, {
        ...requestOptions,
        headers,
        body: requestOptions.body && !isFormData && typeof requestOptions.body !== 'string'
            ? JSON.stringify(requestOptions.body)
            : requestOptions.body,
    });

    let payload = null;
    if (response.status !== 204) {
        if (responseType === 'blob' && response.ok) {
            payload = await response.blob();
        } else {
            try {
                payload = await response.json();
            } catch {
                throw new ApiError('Server mengirim respons yang tidak dapat dibaca.', response.status);
            }
        }
    }

    if (!response.ok) {
        const error = new ApiError(
            payload?.message ?? 'Permintaan tidak dapat diproses.',
            response.status,
            payload?.errors ?? {},
            payload,
        );
        const isAuthRequest = path === '/auth/login' || path === '/auth/register';

        if (response.status === 401) {
            clearSession();
            if (!isAuthRequest && window.location.pathname !== '/login') {
                window.location.assign('/login');
            }
        } else if (response.status === 403 && !isAuthRequest && window.location.pathname !== '/403') {
            window.location.assign('/403');
        }

        throw error;
    }

    return payload;
}

export function get(path, options = {}) {
    return request(path, { ...options, method: 'GET' });
}

export function post(path, body, options = {}) {
    return request(path, { ...options, method: 'POST', body });
}

export function put(path, body, options = {}) {
    return request(path, { ...options, method: 'PUT', body });
}

export function patch(path, body, options = {}) {
    return request(path, { ...options, method: 'PATCH', body });
}

export function remove(path, options = {}) {
    return request(path, { ...options, method: 'DELETE' });
}
