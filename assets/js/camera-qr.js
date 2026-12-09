(function () {
	const panel = document.getElementById('camera-qr-scanner');
	if (!panel) return;

	const button = document.getElementById('camera-qr-toggle');
	const label = button.querySelector('span');
	const status = document.getElementById('camera-qr-status');
	const preview = document.getElementById('camera-qr-preview');
	const video = preview.querySelector('video');
	if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
		status.textContent = 'Kamera memerlukan HTTPS atau localhost dan browser yang mendukung akses kamera.';
		return;
	}
	if (typeof window.jsQR !== 'function') {
		status.textContent = 'Pemindai QR gagal dimuat. Muat ulang halaman untuk mencoba lagi.';
		return;
	}

	const canvas = document.createElement('canvas');
	const context = canvas.getContext('2d', { willReadFrequently: true });
	let session = null;
	let stream = null;
	let timer = null;
	let lastCode = '';
	let lastSeenAt = 0;
	const guide = 'Arahkan kamera ke QR presensi.';

	function stop(message) {
		session = null;
		window.clearTimeout(timer);
		if (stream) stream.getTracks().forEach(function (track) { track.stop(); });
		stream = null;
		video.srcObject = null;
		lastCode = '';
		lastSeenAt = 0;
		preview.hidden = true;
		button.disabled = false;
		button.setAttribute('aria-expanded', 'false');
		label.textContent = 'Pindai QR dengan kamera';
		status.textContent = message || '';
	}

	function scanFrame() {
		if (!session) return;
		if (video.readyState >= 2 && video.videoWidth && video.videoHeight) {
			const scale = Math.min(1, 960 / Math.max(video.videoWidth, video.videoHeight));
			const width = Math.max(1, Math.round(video.videoWidth * scale));
			const height = Math.max(1, Math.round(video.videoHeight * scale));
			if (canvas.width !== width) canvas.width = width;
			if (canvas.height !== height) canvas.height = height;
			context.drawImage(video, 0, 0, width, height);
			const pixels = context.getImageData(0, 0, width, height);
			const qr = window.jsQR(pixels.data, width, height, { inversionAttempts: 'dontInvert' });
			const code = qr ? qr.data.trim() : '';
			const now = Date.now();
			if (now - lastSeenAt > 900) lastCode = '';
			if (code && !/^KNU-GUEST-[A-Za-z0-9_-]{43}$/.test(code)) {
				status.textContent = 'Kode ini bukan QR presensi konferensi.';
			} else if (code && code === lastCode) {
				lastSeenAt = now;
			} else if (code) {
				const accepted = panel.dispatchEvent(new CustomEvent('camera-qr-read', {
					bubbles: true, cancelable: true, detail: { code: code }
				}));
				if (accepted) {
					lastCode = code;
					lastSeenAt = now;
					status.textContent = 'QR terbaca. Arahkan kamera ke kartu berikutnya.';
				}
			} else if (!lastCode) {
				status.textContent = guide;
			}
		}
		timer = window.setTimeout(scanFrame, 150);
	}

	button.disabled = false;
	button.addEventListener('click', async function () {
		if (session) {
			stop('Kamera dihentikan.');
			return;
		}
		const request = {};
		session = request;
		label.textContent = 'Hentikan kamera';
		status.textContent = 'Menunggu izin kamera…';
		try {
			const camera = await navigator.mediaDevices.getUserMedia({
				audio: false, video: { facingMode: { ideal: 'environment' } }
			});
			if (session !== request) {
				camera.getTracks().forEach(function (track) { track.stop(); });
				return;
			}
			stream = camera;
			camera.getVideoTracks().forEach(function (track) {
				track.addEventListener('ended', function () {
					if (session === request) stop('Kamera terputus. Aktifkan kembali untuk memindai.');
				});
			});
			video.srcObject = camera;
			preview.hidden = false;
			button.setAttribute('aria-expanded', 'true');
			await video.play();
			if (session !== request) return;
			status.textContent = guide;
			scanFrame();
		} catch (error) {
			if (session !== request) return;
			const messages = {
				NotAllowedError: 'Izin kamera ditolak. Izinkan akses kamera di pengaturan browser.',
				NotFoundError: 'Kamera tidak ditemukan di perangkat ini.',
				NotReadableError: 'Kamera tidak dapat dibuka. Periksa apakah sedang digunakan aplikasi lain.'
			};
			stop(messages[error.name] || 'Kamera gagal dibuka. Coba aktifkan kembali.');
		}
	});
	window.addEventListener('pagehide', function () { if (session) stop(); });
}());
