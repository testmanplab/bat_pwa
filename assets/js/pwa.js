import { initializeApp } from "https://www.gstatic.com/firebasejs/11.4.0/firebase-app.js";
import { getMessaging, getToken, onMessage } from "https://www.gstatic.com/firebasejs/11.4.0/firebase-messaging.js";
import { getAuth, onAuthStateChanged } from "https://www.gstatic.com/firebasejs/11.4.0/firebase-auth.js";

// Firebase configuration
const firebaseConfig = {
    apiKey: "AIzaSyBwRMWgRJPNWemtLddBAW5MNjppmW0cgjg",
    authDomain: "batpwa.firebaseapp.com",
    projectId: "batpwa",
    storageBucket: "batpwa.firebasestorage.app",
    messagingSenderId: "177244090593",
    appId: "1:177244090593:web:56042a7bcada0bce4d47a0",
    measurementId: "G-LSHTZXZ6SW"
};

// Initialize Firebase
const app = initializeApp(firebaseConfig);
const messaging = getMessaging(app);

// Public Key for Push Messaging
const vapidPublicKey = "BMG2QCE-K3aokXClqrkY8pQG51DkxauSGEwY6AINSdde8-l2uiDJ1rSqCj9ILj9fzjLGW4hGIgnYMELda-FohF0";

// Request permission and get token
async function requestNotificationPermission() {
    try {
        const permission = await Notification.requestPermission();
        if (permission !== "granted") {
            console.warn("Notification permission denied.");
            return;
        }

        console.log("Notification permission granted.");

        const token = await getToken(messaging, { vapidKey: vapidPublicKey });
        if (token) {
            console.log("FCM Token:", token);

            // Fetch user email from PHP session via AJAX
            fetch("/bat_pwa/get_user_email.php")
                .then(response => response.json())
                .then(async data => {
                    if (data.email) {
                        // Send token and email to the server for storage
                        await fetch("/bat_pwa/notif/save_subscription.php", {
                            method: "POST",
                            headers: { "Content-Type": "application/json" },
                            body: JSON.stringify({ email: data.email, fcmToken: token })
                        });
                        console.log("Token saved for user:", data.email);
                    }
                })
                .catch(error => console.error("Error fetching user email:", error));
        }
    } catch (error) {
        console.error("Error getting notification token:", error);
    }
}

// Listen for push messages while app is open
onMessage(messaging, payload => {
    console.log("Message received: ", payload);
    const { title, body } = payload.notification;
    new Notification(title, { body });
});

// Request notification permission
requestNotificationPermission();
