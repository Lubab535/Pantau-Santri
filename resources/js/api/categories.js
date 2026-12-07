import { get, post, put, remove } from './client.js';

export const listCategories = (params = {}) => get(`/categories${queryString(params)}`);
export const getCategory = (id) => get(`/categories/${id}`);
export const createCategory = (data) => post('/categories', data);
export const updateCategory = (id, data) => put(`/categories/${id}`, data);
export const deleteCategory = (id) => remove(`/categories/${id}`);

function queryString(params) {
    const query = new URLSearchParams(params);
    const serialized = query.toString();

    return serialized ? `?${serialized}` : '';
}
