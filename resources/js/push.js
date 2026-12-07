// Nút "Bật thông báo" (Web Push). Bốn trạng thái: chưa bật, đã bật, bị chặn, không hỗ trợ.
// Service worker /sw.js do layout đăng ký; ở đây chỉ chờ nó sẵn sàng.

const TEXT = {
    off: { label: 'Bật thông báo', icon: 'notifications', status: 'Nhận báo khi đơn đổi trạng thái hoặc có tiền về.' },
    on: { label: 'Tắt thông báo', icon: 'notifications_active', status: 'Máy này đang nhận thông báo.' },
    blocked: { label: 'Thông báo đang bị chặn', icon: 'notifications_off', status: 'Trình duyệt đang chặn thông báo của trang này. Mở cài đặt trang (biểu tượng ổ khóa) để cho phép.' },
    unsupported: { label: 'Chưa dùng được thông báo', icon: 'notifications_off', status: 'Trình duyệt này không hỗ trợ thông báo.' },
    busy: { label: 'Đang xử lý…', icon: 'hourglass_top' },
};

const IOS_HINT = 'Trên iPhone: bấm nút Chia sẻ → "Thêm vào MH chính", mở app từ màn hình chính rồi bật thông báo.';

const isIos = () => /iPad|iPhone|iPod/.test(navigator.userAgent)
    || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

const supported = () => window.isSecureContext
    && 'serviceWorker' in navigator
    && 'PushManager' in window
    && 'Notification' in window;

function keyToBytes(base64url) {
    const padded = (base64url + '='.repeat((4 - (base64url.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/');
    const raw = atob(padded);
    return Uint8Array.from(raw, (c) => c.charCodeAt(0));
}

async function sha256Hex(text) {
    const digest = await crypto.subtle.digest('SHA-256', new TextEncoder().encode(text));
    return Array.from(new Uint8Array(digest), (b) => b.toString(16).padStart(2, '0')).join('');
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

async function send(url, method, body) {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
        body: JSON.stringify(body),
    });
    if (!response.ok) {
        throw new Error(`HTTP ${response.status}`);
    }
}

function contentEncoding() {
    const encodings = window.PushManager?.supportedContentEncodings ?? [];
    return encodings.includes('aes128gcm') || encodings.length === 0 ? 'aes128gcm' : 'aesgcm';
}

function setup(button) {
    const root = button.closest('[data-push-root]') ?? button.parentElement;
    const label = button.querySelector('[data-push-label]');
    const icon = button.querySelector('[data-push-icon]');
    const status = root.querySelector('[data-push-status]');
    const url = button.dataset.subscribeUrl;
    let state = 'off';

    const render = (next, message) => {
        state = next;
        const text = TEXT[next];
        if (label) label.textContent = text.label;
        if (icon) icon.textContent = text.icon;
        if (status) status.textContent = message ?? text.status ?? '';
        button.disabled = next === 'blocked' || next === 'unsupported' || next === 'busy';
        button.setAttribute('aria-pressed', next === 'on' ? 'true' : 'false');
        root.dataset.pushState = next;
    };

    if (!supported()) {
        render('unsupported', isIos() ? IOS_HINT : undefined);
        return;
    }

    const registration = () => navigator.serviceWorker.ready;

    const refresh = async () => {
        if (Notification.permission === 'denied') {
            render('blocked');
            return;
        }
        // getRegistration() không chờ như .ready: SW chưa đăng ký xong thì coi như chưa bật.
        const reg = await navigator.serviceWorker.getRegistration();
        const subscription = reg ? await reg.pushManager.getSubscription() : null;
        const mine = (button.dataset.subscribed ?? '').split(',').filter(Boolean);
        const on = subscription && mine.includes(await sha256Hex(subscription.endpoint));
        render(on ? 'on' : 'off');
    };

    const enable = async () => {
        const permission = await Notification.requestPermission();
        if (permission !== 'granted') {
            render(permission === 'denied' ? 'blocked' : 'off');
            return;
        }
        const reg = await registration();
        // Máy đã có đăng ký (vd. tài khoản khác từng bật) thì dùng lại, server sẽ chuyển chủ.
        const subscription = await reg.pushManager.getSubscription()
            ?? await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyToBytes(button.dataset.vapidKey) });
        const json = subscription.toJSON();
        await send(url, 'POST', { endpoint: json.endpoint, keys: json.keys, contentEncoding: contentEncoding() });
        button.dataset.subscribed = [button.dataset.subscribed, await sha256Hex(json.endpoint)].filter(Boolean).join(',');
        render('on');
    };

    const disable = async () => {
        const subscription = await (await registration()).pushManager.getSubscription();
        if (subscription) {
            await send(url, 'DELETE', { endpoint: subscription.endpoint });
            await subscription.unsubscribe();
        }
        button.dataset.subscribed = '';
        render('off');
    };

    button.addEventListener('click', async () => {
        const wasOn = state === 'on';
        render('busy');
        try {
            await (wasOn ? disable() : enable());
        } catch (error) {
            console.warn('[push]', error);
            render(wasOn ? 'on' : 'off', 'Chưa bật được thông báo. Kiểm tra mạng rồi thử lại.');
        }
    });

    render('busy');
    refresh().catch(() => render('off'));
}

document.querySelectorAll('[data-push-toggle]').forEach(setup);
