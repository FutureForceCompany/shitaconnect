import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import type { CapacitorConfig } from '@capacitor/cli';

// The app is a native shell around the live site: the address is set once in
// www/site.json, then `npm run sync` copies it into the Android and iOS projects.
const site = JSON.parse(
    readFileSync(join(__dirname, 'www', 'site.json'), 'utf8'),
) as { url: string };

const config: CapacitorConfig = {
    appId: 'com.shitahealth.connect',
    appName: 'ShitaConnect',
    webDir: 'www',
    backgroundColor: '#050B18',
    server: {
        url: site.url,
        // Shown when the phone is offline or the site is unreachable.
        errorPath: 'index.html',
    },
    // Avoids a Swift package name clash with the Firebase plugin.
    experimental: {
        ios: {
            spm: {
                packageOptions: {
                    '@capacitor-firebase/messaging': { symlink: true },
                },
            },
        },
    },
    plugins: {
        FirebaseMessaging: {
            presentationOptions: ['badge', 'sound', 'alert'],
        },
    },
};

export default config;
