let deferredPrompt;
const DB_NAME = 'bat_pwa_settings';
const STORE_NAME = 'flags';
const FLAGS = {
    PWA_PROMPT: 'flag_pwa_prompt',
    UNSUPPORTED: 'flag_unsupported_browser',
    ADD_TO_HOME_SCREEN: 'flag_add_to_home_screen_ios',
    DENIED_NOTIFICATION: 'flag_denied_notifications',
    NOT_GRANTED_NOTIFICATION: 'flag_not_granted_notifications',
    AUTOSUBSCRIBE_ERROR: 'flag_autosubscribe_error',
    SW_REGISTRATION_ERROR: 'flag_sw_registration_error'
};
(async () => {
    try {
        await setFlag('test_flag', true);
        await setFlag('debug_test', true);
        const result = await getFlag('debug_test');
        console.log('IndexedDB test flag set/read:', result);
    } catch (e) {
        console.error('IndexedDB error:', e);
    }
})();
function openIndexedDB() {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(DB_NAME, 1);
        request.onerror = () => reject(request.error);
        request.onsuccess = () => resolve(request.result);
        request.onupgradeneeded = () => {
            const db = request.result;
            if (!db.objectStoreNames.contains(STORE_NAME)) {
                db.createObjectStore(STORE_NAME, { keyPath: 'key' });
            }
        };
    });
}
function urlBase64ToUint8Array(base64String) {
    const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    const rawData = window.atob(base64);
    return Uint8Array.from([...rawData].map((char) => char.charCodeAt(0)));
}
async function clearAllFlags() {
    const db = await openIndexedDB();
    const tx = db.transaction(STORE_NAME, 'readwrite');
    tx.objectStore(STORE_NAME).clear();
    tx.oncomplete = () => console.log('All flags cleared');
    tx.onerror = () => console.error('Failed to clear flags');
}
async function getFlag(key) {
    const db = await openIndexedDB();
    return new Promise((resolve) => {
        const tx = db.transaction(STORE_NAME, 'readonly');
        const store = tx.objectStore(STORE_NAME);
        const req = store.get(key);
        req.onsuccess = () => resolve(req.result ? req.result.value : null);
        req.onerror = () => resolve(null);
    });
}
async function setFlag(key, value) {
    const db = await openIndexedDB();
    return new Promise((resolve) => {
        const tx = db.transaction(STORE_NAME, 'readwrite');
        const store = tx.objectStore(STORE_NAME);
        store.put({ key, value });
        tx.oncomplete = () => resolve(true);
        tx.onerror = () => resolve(false);
    });
}
async function registerServiceWorkerAndSubscribe() {
    try {
        console.log('Registering service worker...');
        const registration = await navigator.serviceWorker.register('/bat_pwa/sw.js', { scope: '/bat_pwa/' });
        await navigator.serviceWorker.ready;
        const vapidPublicKey = 'BCKqLdKSZ47AVe1_4czlMINWyadIDDWLhyWpv4zzKSsGsw79Did-eYjH8uEw9bFg2WEj_1wyt7El9s9Gmg4QdLc';
        const applicationServerKey = urlBase64ToUint8Array(vapidPublicKey);
        const existingSubscription = await registration.pushManager.getSubscription();
        if (existingSubscription) {
            const existingKey = existingSubscription.options.applicationServerKey;
            const existingKeyBase64 = btoa(String.fromCharCode(...new Uint8Array(existingKey || [])));
            const newKeyBase64 = btoa(String.fromCharCode(...applicationServerKey));
            if (existingKeyBase64 !== newKeyBase64) {
                console.warn('Existing subscription uses a different VAPID key. Unsubscribing...');
                await existingSubscription.unsubscribe();
            }
        }
        const pushSubscription = await registration.pushManager.subscribe({
            userVisibleOnly: true,
            applicationServerKey
        });
        const subscriptionPayload = {
            emp_id: localStorage.getItem('emp_id'),
            subscription: pushSubscription.toJSON()
        };
        const response = await fetch('/bat_pwa/notif/save_notifications', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(subscriptionPayload)
        });
        if (!response.ok) {
            throw new Error(`Failed to save subscription: ${response.status} ${response.statusText}`);
        }
    } catch (err) {
        console.error(':Error during service worker registration or push subscription', err);
        if (!(await getFlag(FLAGS.SW_REGISTRATION_ERROR))) {
            // await Swal.fire("Service Worker Error", err.message || "Failed during registration", "error");
            await setFlag(FLAGS.SW_REGISTRATION_ERROR, true);
        }
    }
}

window.addEventListener('beforeinstallprompt', async (event) => {
    event.preventDefault();
    deferredPrompt = event;
    console.log('beforeinstallprompt event fired');
    if (!(await getFlag(FLAGS.PWA_PROMPT))) {
        const installButton = document.getElementById('installAppButton');
        if (!installButton) return;
        installButton.style.display = 'block';
        installButton.addEventListener('click', async () => {
            deferredPrompt.prompt();
            const choiceResult = await deferredPrompt.userChoice;
            deferredPrompt = null;
            await setFlag(FLAGS.PWA_PROMPT, true);
            if (choiceResult.outcome === 'accepted') {
                console.log('User accepted the PWA install prompt');
            } else {
                console.log('User dismissed the PWA install prompt');
            }
        }, { once: true });
    }
});
navigator.serviceWorker.addEventListener('message', (event) => {
    if (event.data.action === 'get_emp_id') {
        const emp_id = localStorage.getItem('emp_id') || '';
        event.source.postMessage({ action: 'emp_id_response', emp_id });
    }
});
if (typeof Promise === 'undefined' || typeof async function(){} !== 'function') {
    alert('Your browser does not support required JavaScript features. Please update Chrome or use a newer device.');
}
(async function autoSubscribeToPush() {
    try {
        if (!('Notification' in window) || !('serviceWorker' in navigator)) {
            if (!(await getFlag(FLAGS.UNSUPPORTED))) {
                await Swal.fire("Unsupported", "This browser does not support notifications or service workers.", "error");
                await setFlag(FLAGS.UNSUPPORTED, true);
            }
            return;
        }
        const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        const isIos = /iphone|ipad|ipod/.test(navigator.userAgent.toLowerCase());

        if (isIos && !isStandalone && !(await getFlag(FLAGS.ADD_TO_HOME_SCREEN))) {
            const msg = 'iOS requires "Add to Home Screen" to enable push notifications.';
            console.warn(msg);
            await Swal.fire("Add to Home Screen", msg, "info");
            await setFlag(FLAGS.ADD_TO_HOME_SCREEN, true);
            return;
        }

        if (Notification.permission === 'granted') {
            console.log('Notifications already granted.');
            await registerServiceWorkerAndSubscribe();
        } else if (Notification.permission === 'denied') {
            if (!(await getFlag(FLAGS.DENIED_NOTIFICATION))) {
                const msg = 'You denied notifications. Enable from browser settings.';
                console.warn(msg);
                await Swal.fire("Permission Denied", msg, "warning");
                await setFlag(FLAGS.DENIED_NOTIFICATION, true);
            }
            return;
        } else {
            console.log('Requesting notification permission...');
            const permissionResult = await Notification.requestPermission();
            if (permissionResult === 'granted') {
                await registerServiceWorkerAndSubscribe();
            } else {
                if (!(await getFlag(FLAGS.NOT_GRANTED_NOTIFICATION))) {
                    const msg = 'Notification permission was not granted.';
                    console.warn(msg);
                    await Swal.fire("Permission Denied", msg, "error");
                    await setFlag(FLAGS.NOT_GRANTED_NOTIFICATION, true);
                }
                return;
            }
        }
    } catch (err) {
        console.error('Error in autoSubscribeToPush:', err);
        if (!(await getFlag(FLAGS.AUTOSUBSCRIBE_ERROR))) {
            // await Swal.fire("Error", err.message, "error");
            await setFlag(FLAGS.AUTOSUBSCRIBE_ERROR, true);
        }
    }
})();