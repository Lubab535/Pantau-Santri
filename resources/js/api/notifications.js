import { get, patch } from './client.js';

export const listNotifications = (params = {}) => get(`/notifications${queryString(params)}`);
export const markNotificationAsRead = (id) => patch(`/notifications/${id}/read`);
export const markAllNotificationsAsRead = () => patch('/notifications/read-all');

function queryString(params) {
    const query = new URLSearchParams(params);
    const serialized = query.toString();

    return serialized ? `?${serialized}` : '';
}
