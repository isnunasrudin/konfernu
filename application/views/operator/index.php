<section class="mx-auto max-w-4xl" data-station-id="<?= (int) $station['id'] ?>">
	<div class="mb-8 text-center"><p class="text-[10px] font-bold uppercase tracking-[.14em] text-[var(--brand)]"><?= html_escape($conference_name) ?> · <?= html_escape($station['name']) ?></p><h1 class="mt-2 font-sans text-4xl tracking-tight sm:text-6xl">Presensi konferensi</h1><p class="mt-3 text-sm text-[var(--muted)]">Pilih kegiatan, lalu tap kartu NFC atau pindai QR.</p></div>
	<?php if ($this->session->flashdata('success')): ?><p class="mb-4 rounded-xl bg-green-50 px-4 py-3 text-sm text-green-900" role="status"><?= html_escape($this->session->flashdata('success')) ?></p><?php endif; ?>
	<div class="mb-5 flex flex-wrap items-end justify-between gap-4 rounded-2xl border border-[var(--line)] bg-white p-4 sm:p-5"><div class="min-w-60 flex-1"><label class="mb-2 block text-xs font-bold" for="event-select">Kegiatan aktif</label><select class="min-h-12 w-full rounded-xl border border-[var(--line)] bg-white px-3 text-sm" id="event-select" <?= empty($events) ? 'disabled' : '' ?>><?php foreach ($events as $choice): ?><option value="<?= (int) $choice['id'] ?>" <?= $event && (int) $event['id'] === (int) $choice['id'] ? 'selected' : '' ?>><?= html_escape($choice['name']) ?><?= $choice['is_open'] ? '' : ' · ditutup' ?></option><?php endforeach; ?></select></div><span id="display-state" class="inline-flex min-h-10 items-center gap-2 text-xs text-[var(--muted)]"><span class="size-2 rounded-full bg-gray-300"></span>Display belum terhubung</span></div>
	<?php if ($event): ?>
		<div class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white shadow-[0_18px_55px_rgba(0,72,75,.05)]">
			<div class="bg-[radial-gradient(ellipse_at_90%_0%,rgba(181,211,173,.18),transparent_40%),linear-gradient(125deg,var(--forest-raised),var(--forest))] px-6 py-6 text-white sm:px-9"><p class="text-[10px] font-bold uppercase tracking-[.15em] text-[var(--leaf)]">Kegiatan terpilih</p><h2 class="mt-1 text-xl font-semibold tracking-tight"><?= html_escape($event['name']) ?></h2><p class="mt-1 text-xs text-white/70"><?= $event['is_open'] ? 'Presensi sedang dibuka' : 'Kegiatan ditutup oleh admin' ?></p></div>
			<div class="p-5 sm:p-9">
				<form id="scan-form" data-event-id="<?= (int) $event['id'] ?>">
					<?= form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()) ?>
					<label class="mb-2 block text-sm font-bold" for="scan-code">Tap kartu atau pindai QR</label>
					<div class="flex flex-col gap-3 sm:flex-row"><input class="min-h-14 w-full min-w-0 flex-1 rounded-xl border border-[var(--line)] px-4 font-mono text-lg tracking-wider outline-none focus:border-[var(--focus)] focus:ring-4 focus:ring-green-900/10" id="scan-code" name="code" autocomplete="off" placeholder="Kolom siap menerima pemindaian" required><button class="min-h-14 rounded-xl bg-[var(--brand)] px-7 text-sm font-bold text-white hover:bg-[var(--brand-strong)]" type="submit"><i class="fa-solid fa-arrow-right-to-bracket mr-2" aria-hidden="true"></i>Proses</button></div>
					<p class="mt-3 text-xs text-[var(--muted)]">Reader bekerja seperti keyboard. Tekan Enter jika reader tidak mengirim Enter otomatis.</p>
				</form>
				<?php $this->load->view('credentials/web_nfc', array(
					'unavailable_reason' => $event['is_open'] ? '' : 'Buka presensi kegiatan ini untuk menggunakan NFC HP.'
				)); ?>
				<?php if ($event['is_open']): ?>
					<div class="mt-4" id="camera-qr-scanner">
						<button class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-[var(--line)] bg-white px-4 text-sm font-bold text-[var(--brand)] hover:bg-[var(--page)] disabled:opacity-60" type="button" id="camera-qr-toggle" aria-controls="camera-qr-preview" aria-expanded="false" disabled>
							<i class="fa-solid fa-camera" aria-hidden="true"></i> <span>Pindai QR dengan kamera</span>
						</button>
						<p class="mt-2 text-xs text-[var(--muted)]" id="camera-qr-status" role="status"></p>
						<div class="mt-3 max-w-md" id="camera-qr-preview" hidden>
							<video class="aspect-video w-full rounded-xl bg-black object-contain" muted playsinline aria-label="Pratinjau kamera QR"></video>
						</div>
					</div>
				<?php endif; ?>
				<div id="scan-result" class="mt-6 hidden rounded-2xl p-5" role="status" aria-live="polite"></div>
				<div id="mandate-confirm" class="mt-4 hidden rounded-2xl border border-[#e6ddbf] bg-[#fffaf0] p-5" role="group" aria-labelledby="mandate-title"></div>
			</div>
		</div>
		<section class="mt-5 rounded-2xl border border-[var(--line)] bg-white p-5 sm:p-6" aria-labelledby="operator-search-title">
			<h2 class="font-semibold" id="operator-search-title">Cari partisipan</h2>
			<form class="mt-3 flex flex-col gap-2 sm:flex-row" id="operator-participant-search" action="<?= site_url('operator/search_participants') ?>" data-event-open="<?= $event['is_open'] ? '1' : '0' ?>">
				<input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>">
				<label class="sr-only" for="operator-search-query">Nama atau delegasi</label>
				<input class="min-h-11 min-w-0 flex-1 rounded-xl border border-[var(--line)] px-3 text-sm" id="operator-search-query" name="q" type="search" placeholder="Cari nama atau delegasi" minlength="2" maxlength="100" required>
				<button class="min-h-11 rounded-xl bg-[var(--brand)] px-4 text-sm font-bold text-white disabled:opacity-60" type="submit"><i class="fa-solid fa-magnifying-glass mr-2" aria-hidden="true"></i>Cari</button>
			</form>
			<p class="mt-3 text-sm text-[var(--muted)]" id="operator-search-status" role="status"></p>
			<ul class="divide-y divide-[var(--line)]" id="operator-search-results" aria-label="Hasil pencarian"></ul>
		</section>
	<?php else: ?>
		<div class="rounded-2xl border border-[var(--line)] bg-white p-10 text-center"><span class="mx-auto mb-4 grid size-14 place-items-center rounded-2xl bg-[var(--brand-soft)] text-xl text-[var(--brand)]"><i class="fa-solid fa-calendar-xmark" aria-hidden="true"></i></span><h2 class="font-semibold">Belum ada kegiatan</h2><p class="mx-auto mt-2 max-w-sm text-sm text-[var(--muted)]">Admin perlu membuat kegiatan sebelum presensi bisa dicatat.</p></div>
	<?php endif; ?>
</section>
<?php if ($event): ?>
<script>
(function () {
	const form = document.getElementById('scan-form');
	const codeInput = document.getElementById('scan-code');
	const result = document.getElementById('scan-result');
	const confirmation = document.getElementById('mandate-confirm');
	const displayState = document.getElementById('display-state');
	const eventSelect = document.getElementById('event-select');
	const stationId = document.querySelector('[data-station-id]').dataset.stationId;
	const channelName = 'konfernu-monitor-' + stationId;
	const channel = typeof BroadcastChannel === 'undefined' ? null : new BroadcastChannel(channelName);
	let pendingMandate = null;
	let lastDisplaySignal = 0;
	let displayConnected = false;
	let displaySequence = 0;
	const displaySender = Date.now().toString(36) + Math.random().toString(36).slice(2);
	const pendingDisplayAcks = Object.create(null);
	console.info('[Konfernu:operator] initialized', { origin: window.location.origin, stationId: stationId, channel: channelName, broadcastChannelSupported: !!channel });
	if (!channel) console.warn('[Konfernu:operator] BroadcastChannel is unavailable; TV announcements cannot be sent.');
	const escapeHtml = function (value) { return String(value || '').replace(/[&<>"']/g, function (character) { return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character]; }); };
	if (channel) channel.onmessage = function (message) {
		const data = message.data;
		if (data && data.type === 'display-ready') {
			lastDisplaySignal = Date.now();
			if (!displayConnected) console.info('[Konfernu:operator] TV connected', { origin: window.location.origin, stationId: stationId, channel: channelName });
			displayConnected = true;
			displayState.innerHTML = '<span class="size-2 rounded-full bg-green-600"></span>Display terhubung';
		} else if (data && data.type === 'attendance-received') {
			const attendanceId = String(data.attendance_id || '');
			if (pendingDisplayAcks[data.message_id]) {
				window.clearTimeout(pendingDisplayAcks[data.message_id]);
				delete pendingDisplayAcks[data.message_id];
			}
			console.info('[Konfernu:operator] TV acknowledged attendance', { attendanceId: attendanceId || null, eventId: data.event_id || null, stationId: stationId, channel: channelName });
		} else if (data && data.type) {
			console.debug('[Konfernu:operator] channel message received', { type: data.type, stationId: stationId });
		}
	};
	window.setInterval(function () {
		const connected = !!lastDisplaySignal && Date.now() - lastDisplaySignal <= 8000;
		if (displayConnected && !connected) console.warn('[Konfernu:operator] TV heartbeat lost', { stationId: stationId, channel: channelName });
		if (!displayConnected && lastDisplaySignal && connected) console.info('[Konfernu:operator] TV connected', { stationId: stationId, channel: channelName });
		displayConnected = connected;
		displayState.innerHTML = connected ? '<span class="size-2 rounded-full bg-green-600"></span>Display terhubung' : '<span class="size-2 rounded-full bg-gray-300"></span>Display belum terhubung';
	}, 2000);
	const setResult = function (status, message, payload) {
		const success = status === 'success';
		const payloadKeys = payload && typeof payload === 'object' ? Object.keys(payload).sort() : [];
		const hasAttendanceId = !!(payload && Number(payload.attendance_id) > 0);
		console.info('[Konfernu:operator] scan result', { status: status, eventId: form.dataset.eventId, attendanceId: hasAttendanceId ? Number(payload.attendance_id) : null, hasAttendanceId: hasAttendanceId, payloadKeys: payloadKeys, broadcastChannelAvailable: !!channel });
		result.className = 'mt-6 rounded-2xl p-5 ' + (success ? 'bg-green-50 text-green-950' : 'bg-[var(--surface-muted)] text-[var(--ink)]');
		result.innerHTML = '<p class="text-sm font-bold">' + (success ? 'Presensi berhasil' : 'Hasil pemindaian') + '</p><p class="mt-1 text-sm">' + message + '</p>';
		if (payload && payload.name) result.innerHTML += '<p class="mt-3 text-xl font-semibold">' + escapeHtml(payload.name) + '</p>';
		if (payload && payload.attendance_type === 'mandate') result.innerHTML += '<p class="mt-2 inline-flex rounded-full bg-[#e9e2c8] px-3 py-1 text-xs font-bold">Dimandatkan · ' + escapeHtml(payload.representative_name) + '</p>';
		if ((success || status === 'already') && channel) {
			if (!hasAttendanceId) {
				console.error('[Konfernu:operator] scan response has no valid attendance id; TV broadcast skipped', { eventId: form.dataset.eventId, payloadKeys: payloadKeys, stationId: stationId, channel: channelName });
			} else {
				const messageId = displaySender + '-' + (++displaySequence);
				channel.postMessage({ type: 'attendance', message_id: messageId, payload: payload });
				console.info('[Konfernu:operator] attendance broadcast sent', { attendanceId: Number(payload.attendance_id), eventId: payload.event_id, stationId: stationId, channel: channelName });
				const attendanceId = String(payload.attendance_id);
				pendingDisplayAcks[messageId] = window.setTimeout(function () {
					delete pendingDisplayAcks[messageId];
					console.error('[Konfernu:operator] TV did not acknowledge attendance broadcast', { attendanceId: Number(attendanceId), eventId: payload.event_id, origin: window.location.origin, stationId: stationId, channel: channelName });
				}, 3000);
			}
		}
	};
	const sendScan = async function (code, confirm, participantId) {
		const body = new FormData();
		if (participantId) body.append('participant_id', participantId);
		else body.append('code', code);
		body.append('event_id', form.dataset.eventId);
		if (confirm) body.append('confirm_mandate', '1');
		const tokenField = document.querySelector('input[name="<?= $this->security->get_csrf_token_name() ?>"]');
		if (tokenField) body.append(tokenField.name, tokenField.value);
		const response = await fetch('<?= site_url('operator/scan') ?>', { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
		let data;
		try {
			data = await response.json();
		} catch (error) {
			console.error('[Konfernu:operator] scan response was not valid JSON', { httpStatus: response.status, contentType: response.headers.get('content-type') });
			throw error;
		}
		console.info('[Konfernu:operator] scan response received', { httpStatus: response.status, status: data.status, eventId: form.dataset.eventId });
		return data;
	};
	const processScan = async function (code, fromPhone, manual) {
		if (!code && !manual) return;
		const button = form.querySelector('button[type="submit"]');
		if (button.disabled || pendingMandate) {
			if (manual) manual.onResult('busy', 'Selesaikan presensi yang sedang diproses, lalu coba lagi.');
			return;
		}
		console.info('[Konfernu:operator] scan submitted', { eventId: form.dataset.eventId, codeLength: code.length, manual: !!manual, confirmMandate: false });
		const participantId = manual ? manual.participantId : null;
		const complete = function (response) {
			setResult(response.status, escapeHtml(response.message), response);
			if (manual) manual.onResult(response.status, response.message);
		};
		pendingMandate = null;
		button.disabled = true;
		button.textContent = 'Memeriksa…';
		confirmation.classList.add('hidden');
		try {
			const response = await sendScan(code, false, participantId);
			if (response.status === 'mandate_required') {
				pendingMandate = response;
				result.classList.add('hidden');
				confirmation.classList.remove('hidden');
				confirmation.innerHTML = '<h3 class="font-bold" id="mandate-title">Kehadiran melalui mandat</h3><p class="mt-2 text-sm">Partisipan <strong>' + escapeHtml(response.participant_name) + '</strong>. Penerima mandat <strong>' + escapeHtml(response.representative_name) + '</strong>' + (response.representative_title ? ' · ' + escapeHtml(response.representative_title) : '') + '.</p><button class="mt-4 min-h-11 rounded-xl bg-[var(--brand)] px-4 text-sm font-bold text-white" id="confirm-mandate" type="button">Konfirmasi hadir melalui mandat</button> <button class="mt-4 min-h-11 rounded-xl border border-[var(--line)] px-4 text-sm font-bold" id="cancel-mandate" type="button">Batal</button>';
				if (manual) {
					confirmation.scrollIntoView({ block: 'nearest' });
					document.getElementById('confirm-mandate').focus({ preventScroll: true });
				}
				document.getElementById('cancel-mandate').addEventListener('click', function () {
					pendingMandate = null;
					confirmation.classList.add('hidden');
					if (manual) manual.onResult('cancelled', 'Absen manual dibatalkan.');
					if (!fromPhone) codeInput.focus();
				});
				document.getElementById('confirm-mandate').addEventListener('click', async function () {
					this.disabled = true;
					this.textContent = 'Mencatat…';
					document.getElementById('cancel-mandate').disabled = true;
					try {
						const confirmed = await sendScan(code, true, participantId);
						complete(confirmed);
				} catch (error) {
					console.error('[Konfernu:operator] mandate confirmation request failed', error);
						complete({ status: 'error', message: 'Koneksi gagal. Silakan coba lagi.' });
				}
					confirmation.classList.add('hidden');
					pendingMandate = null;
					if (!fromPhone) codeInput.focus();
				});
			} else {
				pendingMandate = null;
				complete(response);
			}
		} catch (error) {
			console.error('[Konfernu:operator] scan request failed', error);
			complete({ status: 'error', message: 'Koneksi gagal. Silakan coba lagi.' });
		} finally {
			codeInput.value = '';
			button.disabled = false;
			button.innerHTML = '<i class="fa-solid fa-arrow-right-to-bracket mr-2" aria-hidden="true"></i>Proses';
			if (!pendingMandate && !fromPhone) codeInput.focus();
		}
	};
	form.addEventListener('submit', function (event) {
		event.preventDefault();
		processScan(codeInput.value.trim(), false);
	});
	document.addEventListener('web-nfc-read', function (event) {
		processScan('NFC:' + event.detail.uid, true);
	});
	document.addEventListener('manual-attendance', function (event) {
		processScan('', true, event.detail);
	});
	document.addEventListener('camera-qr-read', function (event) {
		if (pendingMandate || form.querySelector('button[type="submit"]').disabled) {
			event.preventDefault();
			return;
		}
		processScan(event.detail.code, true);
	});
	eventSelect.addEventListener('change', function () {
		const url = new URL(window.location.href);
		url.searchParams.set('event_id', this.value);
		window.location.href = url.toString();
	});
	if (channel) channel.postMessage({ type: 'operator-ready' });
	if (window.matchMedia('(pointer: fine)').matches) codeInput.focus();
}());
</script>
<script src="<?= base_url('assets/js/web-nfc.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/web-nfc.js') ?>" defer></script>
<script src="<?= base_url('assets/js/operator-search.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/operator-search.js') ?>" defer></script>
<?php if ($event['is_open']): ?>
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js" integrity="sha384-b5Ya4Bq3qCyz39m2ISh+4DxjAIljdeFwK/BsXLuj9gugaNwAcj/ia15fxNZL9Nlx" crossorigin="anonymous" defer></script>
<script src="<?= base_url('assets/js/camera-qr.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/camera-qr.js') ?>" defer></script>
<?php endif; ?>
<?php endif; ?>
