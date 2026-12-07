import { get, put, patch, remove } from './client.js';

export const listUsers = (params = {}) => get(`/users${queryString(params)}`);
export const updateUser = (id, data) => put(`/users/${id}`, data);
export const activateUser = (id) => patch(`/users/${id}/activate`);
export const deleteUser = (id) => remove(`/users/${id}`);

function queryString(params) {
    const query = new URLSearchParams(params);
    const serialized = query.toString();

    return serialized ? `?${serialized}` : '';
}
