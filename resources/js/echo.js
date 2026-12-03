import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.Pusher = Pusher;

const buildRealtimeEnabled = (import.meta.env.VITE_REALTIME_ENABLED ?? 'false') === 'true';

async function loadRealtimeConfig() {
    try {
        const response = await fetch('/realtime-config', {
            method: 'GET',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        });

        if (!response.ok) {
            console.warn(`[Realtime] config request failed with status ${response.status}`);
            return null;
        }

        const payload = await response.json();
        const runtimeHost = window.location.hostname;
        const scheme = payload.scheme === 'https' ? 'https' : 'http';
        const host = payload.host || runtimeHost;
        const port = Number(payload.port) || (scheme === 'https' ? 443 : 8081);

        return {
            enabled: Boolean(payload.enabled),
            key: payload.key ?? '',
            host,
            scheme,
            port,
        };
    } catch (error) {
        console.warn('[Realtime] config request failed', error);
        return null;
    }
}

async function initEcho() {
    if (!buildRealtimeEnabled) {
        console.info('[Realtime] disabled');
        return;
    }

    const config = await loadRealtimeConfig();

    if (!config || !config.enabled || !config.key || !config.host) {
        console.info('[Realtime] disabled');
        return;
    }

    const csrfToken = document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');

    const isSecure = config.scheme === 'https';
    const echoConfig = {
        broadcaster: 'reverb',
        key: config.key,
        wsHost: config.host,
        wsPort: config.port,
        forceTLS: isSecure,
        encrypted: isSecure,
        enabledTransports: isSecure ? ['ws', 'wss'] : ['ws'],
        authEndpoint: '/broadcasting/auth',
        auth: {
            headers: {
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
        },
    };

    // Only set wssPort if using HTTPS/secure connection
    if (isSecure) {
        echoConfig.wssPort = config.port;
    }

    window.Echo = new Echo(echoConfig);

    window.Echo.connector.pusher.connection.bind('error', (error) => {
        console.warn('Realtime connection warning:', error);
    });
}

initEcho();
