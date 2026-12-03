const installButton = document.querySelector('[data-pwa-install]');
const iosInstructions = document.querySelector('[data-pwa-ios]');

if (window.isSecureContext && !window.matchMedia('(display-mode: standalone)').matches &&
    !navigator.standalone) {
    if (/iPhone|iPad|iPod/.test(navigator.userAgent) ||
        (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)) {
        iosInstructions.hidden = false;
    }

    let installPrompt;
    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        installPrompt = event;
        iosInstructions.hidden = true;
        installButton.hidden = false;
    });

    installButton.addEventListener('click', async () => {
        const prompt = installPrompt;
        installPrompt = undefined;
        installButton.hidden = true;
        try {
            await prompt.prompt();
        } catch (error) {
            console.warn('Không mở được hộp thoại cài VLXD.', error);
        }
    });

    window.addEventListener('appinstalled', () => {
        installPrompt = undefined;
        installButton.hidden = true;
        iosInstructions.hidden = true;
    });
}
