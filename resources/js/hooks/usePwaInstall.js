import { useCallback, useEffect, useState } from 'react';

function checkIsInstalledApp() {
    if (typeof window === 'undefined') return false;
    return (
        window.matchMedia?.('(display-mode: minimal-ui)')?.matches ||
        window.matchMedia?.('(display-mode: standalone)')?.matches ||
        window.navigator?.standalone === true
    );
}

function checkIsIos() {
    if (typeof window === 'undefined') return false;
    const ua = window.navigator?.userAgent || '';
    const isClassicIos = /iPad|iPhone|iPod/.test(ua);
    const isIpadOs =
        window.navigator?.platform === 'MacIntel' &&
        (window.navigator?.maxTouchPoints || 0) > 1;
    return (isClassicIos || isIpadOs) && !window.MSStream;
}

export function usePwaInstall() {
    const [deferredPrompt, setDeferredPrompt] = useState(() =>
        typeof window !== 'undefined' ? window.__pwaDeferredPrompt || null : null
    );
    const [isInstalled, setIsInstalled] = useState(() => checkIsInstalledApp());
    const [isIos, setIsIos] = useState(() => checkIsIos());
    const [showInstallGuide, setShowInstallGuide] = useState(false);
    const [isPrompting, setIsPrompting] = useState(false);

    useEffect(() => {
        setIsInstalled(checkIsInstalledApp());
        setIsIos(checkIsIos());

        if (window.__pwaDeferredPrompt) {
            setDeferredPrompt(window.__pwaDeferredPrompt);
        }

        const handleBeforeInstallPrompt = (event) => {
            event.preventDefault();
            window.__pwaDeferredPrompt = event;
            setDeferredPrompt(event);
        };

        const handlePromptAvailable = () => {
            if (window.__pwaDeferredPrompt) {
                setDeferredPrompt(window.__pwaDeferredPrompt);
            }
        };

        const handleAppInstalled = () => {
            window.__pwaDeferredPrompt = null;
            setDeferredPrompt(null);
            setIsInstalled(true);
            setShowInstallGuide(false);
        };

        const minimalUiQuery = window.matchMedia?.('(display-mode: minimal-ui)');
        const standaloneQuery = window.matchMedia?.('(display-mode: standalone)');
        const handleDisplayModeChange = (event) => {
            if (event.matches) {
                setIsInstalled(true);
                setDeferredPrompt(null);
                window.__pwaDeferredPrompt = null;
                setShowInstallGuide(false);
            }
        };

        window.addEventListener('beforeinstallprompt', handleBeforeInstallPrompt);
        window.addEventListener('pwa-prompt-available', handlePromptAvailable);
        window.addEventListener('appinstalled', handleAppInstalled);
        window.addEventListener('pwa-app-installed', handleAppInstalled);
        minimalUiQuery?.addEventListener?.('change', handleDisplayModeChange);
        standaloneQuery?.addEventListener?.('change', handleDisplayModeChange);

        return () => {
            window.removeEventListener('beforeinstallprompt', handleBeforeInstallPrompt);
            window.removeEventListener('pwa-prompt-available', handlePromptAvailable);
            window.removeEventListener('appinstalled', handleAppInstalled);
            window.removeEventListener('pwa-app-installed', handleAppInstalled);
            minimalUiQuery?.removeEventListener?.('change', handleDisplayModeChange);
            standaloneQuery?.removeEventListener?.('change', handleDisplayModeChange);
        };
    }, []);

    const hasNativePrompt = Boolean(deferredPrompt);

    const triggerInstall = useCallback(async () => {
        if (isInstalled) return;

        const promptEvent = deferredPrompt || window.__pwaDeferredPrompt;

        if (promptEvent) {
            setIsPrompting(true);
            try {
                await promptEvent.prompt();
                const choiceResult = await promptEvent.userChoice;
                if (choiceResult?.outcome === 'accepted') {
                    window.__pwaDeferredPrompt = null;
                    setDeferredPrompt(null);
                    setIsInstalled(true);
                    setShowInstallGuide(false);
                }
            } finally {
                setIsPrompting(false);
            }
            return;
        }

        setShowInstallGuide((prev) => !prev);
    }, [deferredPrompt, isInstalled]);

    return {
        canInstall: !isInstalled,
        hasNativePrompt,
        isInstalled,
        isIos,
        isPrompting,
        showInstallGuide,
        setShowInstallGuide,
        triggerInstall,
    };
}
