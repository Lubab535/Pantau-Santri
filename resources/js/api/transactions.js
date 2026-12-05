import { get, post, patch } from './client.js';

export const listTransactions = (params = {}) => get(`/transactions${queryString(params)}`);
export const getTransaction = (id) => get(`/transactions/${id}`);
export const createTransaction = (data) => post('/transactions', data);
export const approveTransaction = (id) => post(`/transactions/${id}/approve`);
export const rejectTransaction = (id, note) => post(`/transactions/${id}/reject`, { note });
export const cancelTransaction = (id) => patch(`/transactions/${id}/cancel`);
export const downloadTransactionDocument = (id) => get(`/transactions/${id}/document`, { responseType: 'blob' });

function queryString(params) {
    const query = new URLSearchParams(params);
    const serialized = query.toString();

    return serialized ? `?${serialized}` : '';
}
