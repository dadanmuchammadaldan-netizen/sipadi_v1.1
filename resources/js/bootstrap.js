import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allow your team to quickly build robust real-time web applications.
 */

import './echo';

document.addEventListener('DOMContentLoaded', () => {
    if (window.SIPADI_USER_ID && window.Echo) {
        window.Echo.private('sipadi.user.' + window.SIPADI_USER_ID)
            .listen('.surat-keluar.notification.updated', function (e) {
                // Refresh existing notification UI using exposed poller function
                if (typeof window.refreshSipadiNotifications === 'function') {
                    window.refreshSipadiNotifications();
                }

                // prepend item ke dropdown/group Notifikasi Surat Keluar existing
                const groupHeader = document.getElementById('navbar-surat-count');
                if (groupHeader) {
                    const newItem = document.createElement('a');
                    newItem.href = e.url;
                    newItem.className = 'dropdown-item d-flex align-items-center justify-content-between dynamic-surat-keluar-notif';
                    newItem.innerHTML = `
                        <div class="d-flex align-items-center">
                            <i class="fas fa-envelope text-info fa-lg mr-3"></i>
                            <div>
                                <div class="font-weight-bold">${e.title}</div>
                                <small class="text-muted">${e.message}</small>
                            </div>
                        </div>
                    `;
                    groupHeader.after(newItem);

                    const divider = document.createElement('div');
                    divider.className = 'dropdown-divider dynamic-surat-keluar-divider';
                    newItem.after(divider);
                }

            })
            .listen('.memorandum.notification.updated', function () {
                if (typeof window.refreshSipadiNotifications === 'function') {
                    window.refreshSipadiNotifications();
                }
            });
    }
});

