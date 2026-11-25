import axios from 'axios';

const api = axios.create({
    baseURL: '/',
    withCredentials: true,
    withXSRFToken: true,
    headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

export async function getCsrfCookie() {
    await api.get('/sanctum/csrf-cookie');
}

export async function login(email, password) {
    await getCsrfCookie();

    const response = await api.post('/login', {
        email,
        password,
    });

    return response.data;
}

export async function logout() {
    const response = await api.post('/logout');

    return response.data;
}

export async function getAuthenticatedUser() {
    const response = await api.get('/api/user');

    return response.data;
}

export default api;
