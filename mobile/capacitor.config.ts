import type { CapacitorConfig } from '@capacitor/cli';

/**
 * SisaGuna adalah aplikasi Laravel yang dirender server, jadi aplikasi seluler memuat alamat server
 * (SISAGUNA_URL) di dalam WebView native. Folder www hanya berisi halaman cadangan bila alamat belum diisi.
 *
 * Contoh: SISAGUNA_URL=https://sisaguna.contoh.id npx cap sync
 */
const alamatServer = process.env.SISAGUNA_URL;

const config: CapacitorConfig = {
    appId: 'id.sisaguna.app',
    appName: 'SisaGuna',
    webDir: 'www',
    server: alamatServer
        ? {
              url: alamatServer,
              // HTTP biasa hanya untuk uji lokal (misalnya http://10.0.2.2:8000 dari emulator Android)
              cleartext: alamatServer.startsWith('http://'),
          }
        : undefined,
    plugins: {
        SplashScreen: {
            launchShowDuration: 1200,
            backgroundColor: '#eef6f0',
            showSpinner: false,
        },
        StatusBar: {
            style: 'DEFAULT',
        },
    },
    ios: {
        contentInset: 'always',
    },
    android: {
        allowMixedContent: false,
    },
};

export default config;
