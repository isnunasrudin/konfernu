(function () {
	const panel = document.querySelector('[data-web-nfc]');
	if (!panel || panel.hasAttribute('data-web-nfc-blocked')) return;
	const button = panel.querySelector('[data-web-nfc-toggle]');
	const label = button.querySelector('span');
	const status = panel.querySelector('[data-web-nfc-status]');
	if (!window.isSecureContext || !('NDEFReader' in window)) {
		status.textContent = 'NFC HP tersedia di Chrome Android melalui HTTPS.';
		return;
	}
	button.disabled = false;
	const once = panel.hasAttribute('data-web-nfc-once');
	let controller;

	const stop = function () {
		if (controller) controller.abort();
		controller = null;
		button.setAttribute('aria-pressed', 'false');
		label.textContent = 'Pindai dengan NFC HP';
	};
	button.addEventListener('click', async function () {
		if (controller) {
			stop();
			status.textContent = 'Pemindaian NFC HP dihentikan.';
			return;
		}
		const scan = new AbortController();
		controller = scan;
		button.setAttribute('aria-pressed', 'true');
		label.textContent = 'Hentikan NFC HP';
		status.textContent = 'Mengaktifkan NFC HP…';
		let lastUid;
		let lastRead = 0;
		try {
			const reader = new NDEFReader();
			reader.addEventListener('reading', function (event) {
				if (scan.signal.aborted) return;
				const raw = (event.serialNumber || '').trim();
				const uid = /^(?:[0-9a-f]{2}[:-])*[0-9a-f]{2}$/i.test(raw) || /^[0-9a-f]+$/i.test(raw)
					? raw.replace(/[:-]/g, '').toUpperCase() : '';
				if (![8, 14, 16, 20].includes(uid.length)) {
					status.textContent = 'Serial kartu tidak dapat dibaca. Coba kartu NFC yang mendukung NDEF.';
					return;
				}
				const now = Date.now();
				if (uid === lastUid && now - lastRead < 1500) return;
				lastUid = uid;
				lastRead = now;
				if (once) stop();
				status.textContent = once ? 'Serial NFC HP terbaca.' : 'Kartu terbaca. Angkat kartu sebelum memindai berikutnya.';
				panel.dispatchEvent(new CustomEvent('web-nfc-read', { bubbles: true, detail: { uid: uid } }));
			});
			reader.addEventListener('readingerror', function () {
				if (!scan.signal.aborted) status.textContent = 'Kartu tidak dapat dibaca. Jauhkan lalu tempel kembali.';
			});
			await reader.scan({ signal: scan.signal });
			if (!scan.signal.aborted && !lastRead) status.textContent = 'Tempel kartu NFC ke belakang HP.';
		} catch (error) {
			if (scan.signal.aborted) return;
			stop();
			status.textContent = error.name === 'NotAllowedError'
				? 'Izin NFC belum diberikan.'
				: 'NFC HP tidak dapat diaktifkan. Periksa pengaturan NFC pada perangkat.';
		}
	});
	window.addEventListener('pagehide', stop);
}());
