(() => {
    const video = document.getElementById('ticket-camera');
    const placeholder = document.getElementById('camera-placeholder');
    const start = document.getElementById('camera-start');
    const stop = document.getElementById('camera-stop');
    const input = document.getElementById('ticket-token');
    const status = document.getElementById('scanner-status');
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d', { willReadFrequently: true });
    let stream, timer;

    function stopCamera() {
        clearInterval(timer);
        stream?.getTracks().forEach(track => track.stop());
        stream = null;
        video.srcObject = null;
        video.hidden = true;
        placeholder.hidden = false;
        start.disabled = false;
        stop.disabled = true;
    }

    function decode(source, width, height) {
        if (!width || !height) return false;
        const scale = Math.min(1, 1200 / Math.max(width, height));
        canvas.width = Math.round(width * scale);
        canvas.height = Math.round(height * scale);
        context.drawImage(source, 0, 0, canvas.width, canvas.height);
        const pixels = context.getImageData(0, 0, canvas.width, canvas.height);
        const result = window.jsQR(pixels.data, pixels.width, pixels.height);
        if (!result?.data) return false;
        if (!/^MDR1\.[1-9][0-9]{0,17}\.[a-f0-9]{64}$/.test(result.data)) {
            status.textContent = 'This is not a Mediora check-in ticket.';
            return false;
        }
        input.value = result.data;
        stopCamera();
        status.textContent = 'Ticket scanned. Confirm check-in to record the arrival.';
        input.focus();
        return true;
    }

    start.addEventListener('click', async () => {
        if (!navigator.mediaDevices?.getUserMedia) {
            status.textContent = 'Camera unavailable. Upload a ticket image or enter the code manually.';
            return;
        }
        start.disabled = true;
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
            video.srcObject = stream;
            video.hidden = false;
            placeholder.hidden = true;
            stop.disabled = false;
            await video.play();
            status.textContent = 'Hold the ticket inside the camera view.';
            timer = setInterval(() => {
                if (video.readyState >= 2) decode(video, video.videoWidth, video.videoHeight);
            }, 250);
        } catch {
            stopCamera();
            status.textContent = 'Camera could not start. Check permission or upload an image.';
        }
    });

    stop.addEventListener('click', () => {
        stopCamera();
        status.textContent = 'Camera stopped.';
    });

    document.getElementById('qr-file').addEventListener('change', async event => {
        const file = event.target.files[0];
        if (!file) return;
        stopCamera();
        let bitmap;
        try {
            bitmap = await createImageBitmap(file);
            if (!decode(bitmap, bitmap.width, bitmap.height)) {
                status.textContent = 'No Mediora ticket found. Try a clearer image or enter its code.';
            }
        } catch {
            status.textContent = 'This image could not be opened.';
        } finally {
            bitmap?.close();
            event.target.value = '';
        }
    });
    window.addEventListener('pagehide', stopCamera);
})();
