import { get, post, put, remove } from './client.js';

export const listGrades = (params = {}) => get(`/grades${queryString(params)}`);
export const getGrade = (id) => get(`/grades/${id}`);
export const createGrade = (data) => post('/grades', data);
export const updateGrade = (id, data) => put(`/grades/${id}`, data);
export const deleteGrade = (id) => remove(`/grades/${id}`);

function queryString(params) {
    const query = new URLSearchParams(params);
    const serialized = query.toString();

    return serialized ? `?${serialized}` : '';
}
