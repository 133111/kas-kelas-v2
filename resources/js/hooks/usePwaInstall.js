import { useCallback, useEffect, useState } from 'react';

function checkIsStandalone() {
    if (typeof window === 'undefined') return false;
    return (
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
    const [isInstalled, setIsInstalled] = useState(() => checkIsStandalone());
    const [isIos, setIsIos] = useState(() => checkIsIos());
    const [showIosInstructions, setShowIosInstructions] = useState(false);
    const [isPrompting, setIsPrompting] = useState(false);

    useEffect(() => {
        setIsInstalled(checkIsStandalone());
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
            setShowIosInstructions(false);
        };

        const displayMediaQuery = window.matchMedia?.('(display-mode: standalone)');
        const handleDisplayModeChange = (event) => {
            if (event.matches) {
                setIsInstalled(true);
                setDeferredPrompt(null);
                window.__pwaDeferredPrompt = null;
            }
        };

        window.addEventListener('beforeinstallprompt', handleBeforeInstallPrompt);
        window.addEventListener('pwa-prompt-available', handlePromptAvailable);
        window.addEventListener('appinstalled', handleAppInstalled);
        window.addEventListener('pwa-app-installed', handleAppInstalled);
        displayMediaQuery?.addEventListener?.('change', handleDisplayModeChange);

        return () => {
            window.removeEventListener('beforeinstallprompt', handleBeforeInstallPrompt);
            window.removeEventListener('pwa-prompt-available', handlePromptAvailable);
            window.removeEventListener('appinstalled', handleAppInstalled);
            window.removeEventListener('pwa-app-installed', handleAppInstalled);
            displayMediaQuery?.removeEventListener?.('change', handleDisplayModeChange);
        };
    }, []);

    const canInstall = !isInstalled && (Boolean(deferredPrompt) || isIos);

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
                }
            } finally {
                setIsPrompting(false);
            }
            return;
        }

        if (isIos) {
            setShowIosInstructions((prev) => !prev);
        }
    }, [deferredPrompt, isInstalled, isIos]);

    return {
        canInstall,
        isInstalled,
        isIos,
        isPrompting,
        showIosInstructions,
        setShowIosInstructions,
        triggerInstall,
    };
}
