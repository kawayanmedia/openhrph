<script>
window.portalPush = (function () {
    const publicKey = @json(config('webpush.public_key'));
    const subscribeUrl = @json(route('portal.push.subscribe'));
    const unsubscribeUrl = @json(route('portal.push.unsubscribe'));
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

    function urlBase64ToUint8Array(base64String) {
        const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
        const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
        const rawData = window.atob(base64);
        const output = new Uint8Array(rawData.length);

        for (let index = 0; index < rawData.length; index += 1) {
            output[index] = rawData.charCodeAt(index);
        }

        return output;
    }

    async function enable() {
        if (!publicKey) {
            window.alert('Browser notifications are not configured.');
            return;
        }

        if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
            window.alert('This browser does not support push notifications.');
            return;
        }

        const permission = await Notification.requestPermission();

        if (permission !== 'granted') {
            return;
        }

        const registration = await navigator.serviceWorker.register('/service-worker.js');
        await navigator.serviceWorker.ready;

        let subscription = await registration.pushManager.getSubscription();

        if (!subscription) {
            subscription = await registration.pushManager.subscribe({
                userVisibleOnly: true,
                applicationServerKey: urlBase64ToUint8Array(publicKey),
            });
        }

        const payload = subscription.toJSON();
        payload.contentEncoding = (window.PushManager.supportedContentEncodings || ['aes128gcm'])[0];

        const response = await fetch(subscribeUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify(payload),
        });

        if (!response.ok) {
            throw new Error('Unable to save the browser subscription.');
        }

        window.alert('Browser notifications enabled.');
    }

    async function disable() {
        const registration = await navigator.serviceWorker.ready;
        const subscription = await registration.pushManager.getSubscription();

        if (!subscription) {
            return;
        }

        await fetch(unsubscribeUrl, {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
            },
            body: JSON.stringify({ endpoint: subscription.endpoint }),
        });

        await subscription.unsubscribe();
    }

    return { enable, disable };
})();
</script>
