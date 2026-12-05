import { get, post } from './client.js';

export const scanAttendance = (qrCode) => post('/attendances/scan', { qr_code: qrCode });
export const listAttendances = (params = {}) => get(`/attendances${queryString(params)}`);

function queryString(params) {
    const query = new URLSearchParams(params);
    const serialized = query.toString();

    return serialized ? `?${serialized}` : '';
}
