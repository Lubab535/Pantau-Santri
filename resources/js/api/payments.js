import { get, post, put, patch, remove } from './client.js';

export const listPayments = (params = {}) => get(`/payments${queryString(params)}`);
export const getPayment = (id) => get(`/payments/${id}`);
export const createPayment = (data) => post('/payments', data);
export const updatePayment = (id, data) => put(`/payments/${id}`, data);
export const deletePayment = (id) => remove(`/payments/${id}`);
export const markPaymentAsPaid = (id) => patch(`/payments/${id}/pay`);

function queryString(params) {
    const query = new URLSearchParams(params);
    const serialized = query.toString();

    return serialized ? `?${serialized}` : '';
}
