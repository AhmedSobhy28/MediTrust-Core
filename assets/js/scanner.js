// تعريف المتغيرات الأساسية
const html5QrcodeScanner = new Html5QrcodeScanner(
    "reader", 
    { fps: 10, qrbox: {width: 250, height: 250} }, 
    /* verbose= */ false
);

// الدالة التي يتم استدعاؤها عند قراءة الكود بنجاح
function onScanSuccess(decodedText, decodedResult) {
    // إيقاف الكاميرا فوراً
    html5QrcodeScanner.clear().then(() => {
        console.log("Scanned Code: " + decodedText);
        
        // إظهار واجهة النتيجة ووضع رسالة تحميل مبدئية
        const resultContainer = document.getElementById('result-container');
        const resultText = document.getElementById('result-text');
        
        resultContainer.classList.remove('hidden');
        resultText.innerText = "Verifying with Database...";

        // إرسال الكود إلى الـ Backend عبر API
        fetch('backend/verify_qr.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            // تحويل البيانات إلى JSON
            body: JSON.stringify({ qr_hash: decodedText })
        })
        .then(response => response.json())
        .then(data => {
            // تنسيق النتيجة بناءً على الرد من السيرفر
            let color = '#333';
            if (data.status === 'Safe') color = 'green';
            else if (data.status === 'Suspicious' || data.status === 'Warning') color = 'orange';
            else if (data.status === 'Dangerous') color = 'red';

            // عرض النتيجة على الشاشة
            resultText.innerHTML = `
                <span style="color: ${color}; font-size: 24px; font-weight: bold;">${data.status}</span><br>
                <span style="font-size: 16px;">${data.message}</span>
            `;
            
            // إذا كان الدواء آمناً، يمكننا إظهار زر "افتح النشرة الذكية" لاحقاً
            if(data.status === 'Safe') {
                resultText.innerHTML += `<br><br><button onclick="window.location.href='leaflet.php?id=${data.medicine_id}'" style="background:#28a745; color:#fff; border:none; padding:10px; border-radius:5px; cursor:pointer;">Open Smart Leaflet</button>`;
            }
        })
        .catch(error => {
            console.error('Error fetching data:', error);
            resultText.innerText = "Error connecting to server.";
        });
        
    }).catch(error => {
        console.error("Failed to clear scanner: ", error);
    });
}

// الدالة التي يتم استدعاؤها عند فشل قراءة الكود (أثناء حركة الكاميرا)
function onScanFailure(error) {
    // يتم تجاهل الأخطاء العادية أثناء بحث الكاميرا عن الكود
}

// دالة لبدء أو إعادة تشغيل الكاميرا
function startScanner() {
    document.getElementById('result-container').classList.add('hidden');
    html5QrcodeScanner.render(onScanSuccess, onScanFailure);
    const config = {
    fps: 10, // تقليل عدد الفريمات لـ 10 بيقلل الضغط جداً على الموبايل ويفضل سريع
    qrbox: { width: 250, height: 250 }, // تصغير مساحة البحث في الشاشة
    disableFlip: false,
    aspectRatio: 1.0 // بيمنع الكاميرا إنها تطلب دقة عالية جداً تسحب الرامات
};
}

// تشغيل الكاميرا تلقائياً عند تحميل الصفحة
window.onload = () => {
    startScanner();
};