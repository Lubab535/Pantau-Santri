import { get, post, put, remove } from './client.js';

export const listItems = (params = {}) => get(`/items${queryString(params)}`);
export const getItem = (id) => get(`/items/${id}`);
export const createItem = (data) => post('/items', data);
export const updateItem = (id, data) => put(`/items/${id}`, data);
export const deleteItem = (id) => remove(`/items/${id}`);
export const getItemQr = (id) => get(`/items/${id}/qr`);
export const getItemHistory = (id, params = {}) => get(`/items/${id}/history${queryString(params)}`);

export function uploadItemPhoto(id, file) {
    const body = new FormData();
    body.append('photo', file);

    return post(`/items/${id}/photo`, body);
}

function queryString(params) {
    const query = new URLSearchParams(params);
    const serialized = query.toString();

    return serialized ? `?${serialized}` : '';
}
