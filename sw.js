// ملف خدمة الخلفية (Service Worker) لإشعارات الموبايل
self.addEventListener('install', function(event) {
    self.skipWaiting();
});

self.addEventListener('activate', function(event) {
    console.log('Service Worker is active for PharmaSecure!');
});

self.addEventListener('push', function(event) {
    // مخصص لاستقبال الإشعارات من السيرفر (Push API)
});