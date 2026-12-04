/*
 * Extras for the store apps (Android, iOS), where this same site runs inside
 * a native shell. On the website and the installed PWA nothing here runs.
 */
import { Capacitor, registerPlugin } from '@capacitor/core';
import type { PluginListenerHandle } from '@capacitor/core';
import { router } from '@inertiajs/vue3';

type Messaging = {
    requestPermissions(): Promise<{ receive: string }>;
    getToken(): Promise<{ token: string }>;
    addListener(
        event: 'tokenReceived',
        listener: (event: { token: string }) => void,
    ): Promise<PluginListenerHandle>;
    addListener(
        event: 'notificationActionPerformed',
        listener: (event: {
            notification: { data?: { url?: string } };
        }) => void,
    ): Promise<PluginListenerHandle>;
};

type Browser = { open(options: { url: string }): Promise<void> };

// Resolved by the native shell; the plugins are not part of the web bundle.
const messaging = registerPlugin<Messaging>('FirebaseMessaging');
const browser = registerPlugin<Browser>('Browser');

let registeredFor: number | null = null;
let asked = false;

function xsrfToken(): string {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match ? decodeURIComponent(match[1]) : '';
}

async function saveToken(token: string, userId: number): Promise<void> {
    const response = await fetch('/push/devices', {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-XSRF-TOKEN': xsrfToken(),
        },
        body: JSON.stringify({ token, platform: Capacitor.getPlatform() }),
    });

    if (response.ok) {
        registeredFor = userId;
    }
}

/** Ties this phone to the signed-in member, once per sign-in. */
async function registerPhone(userId: number): Promise<void> {
    if (registeredFor === userId || asked) {
        return;
    }

    asked = true;

    try {
        const { receive } = await messaging.requestPermissions();

        if (receive === 'granted') {
            const { token } = await messaging.getToken();
            await saveToken(token, userId);
        }
    } catch {
        // No Firebase configuration in this build: the app works without push.
    } finally {
        asked = false;
        // A refusal is final for this session: do not ask on every page.
        registeredFor ??= userId;
    }
}

export function initializeNative(): void {
    if (!Capacitor.isNativePlatform()) {
        return;
    }

    let currentUser: number | null = null;

    router.on('navigate', (event) => {
        const auth = event.detail.page.props.auth as
            | { user?: { id: number } | null }
            | undefined;
        currentUser = auth?.user?.id ?? null;

        if (currentUser === null) {
            registeredFor = null;
        } else {
            void registerPhone(currentUser);
        }
    });

    void messaging
        .addListener('tokenReceived', ({ token }) => {
            if (currentUser !== null) {
                void saveToken(token, currentUser);
            }
        })
        .catch(() => undefined);

    // Tapping a notification opens the page it is about.
    void messaging
        .addListener('notificationActionPerformed', ({ notification }) => {
            const target = notification.data?.url;

            if (target) {
                const url = new URL(target, window.location.origin);

                if (url.origin === window.location.origin) {
                    router.visit(url.pathname + url.search);
                }
            }
        })
        .catch(() => undefined);

    // Documents and outside links open over the app instead of replacing it.
    document.addEventListener(
        'click',
        (event) => {
            const link = (event.target as Element | null)?.closest?.(
                'a[target="_blank"]',
            ) as HTMLAnchorElement | null;

            if (link && /^https?:/.test(link.href)) {
                event.preventDefault();
                void browser.open({ url: link.href });
            }
        },
        true,
    );
}
