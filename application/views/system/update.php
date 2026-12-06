<section class="mb-7"><p class="mb-2 text-[10px] font-bold uppercase tracking-[.14em] text-[var(--brand)]">Pemeliharaan aplikasi</p><h2 class="text-3xl font-semibold tracking-[-.06em]">Pembaruan</h2><p class="mt-2 max-w-2xl text-sm text-[var(--muted)]">Periksa rilis GitHub, simpan backup kode dan database, lalu pasang versi baru dengan pemulihan otomatis bila proses gagal.</p></section>
<div class="space-y-5">
	<div class="space-y-5">
		<section class="rounded-2xl border border-[var(--line)] bg-white p-5 sm:p-7"><div class="flex flex-wrap items-start justify-between gap-4"><div><p class="text-xs text-[var(--muted)]">Versi terpasang</p><p class="mt-1 text-3xl font-semibold tabular-nums"><?= html_escape($local['version'] ?? 'Tidak diketahui') ?></p><p class="mt-2 text-xs text-[var(--muted)]">Sumber: <?= html_escape($settings['repo'] ?: 'belum ditetapkan di konfigurasi server') ?><?= $settings['repo'] ? ' · ' . html_escape($settings['branch']) : '' ?></p></div><button class="min-h-11 rounded-xl border border-[var(--line)] px-4 text-sm font-bold hover:bg-[var(--page)]" id="check-update" type="button"><i class="fa-solid fa-rotate mr-2" aria-hidden="true"></i>Periksa versi</button></div><div id="update-result" class="mt-5 hidden rounded-xl bg-[var(--surface-muted)] p-4 text-sm" role="status" aria-live="polite"></div></section>
		<section class="rounded-2xl border border-[var(--line)] bg-white p-5 sm:p-7"><h3 class="text-sm font-bold">Pemeriksaan kesiapan</h3><?php if ($preflight): ?><ul class="mt-3 list-inside list-disc space-y-2 text-xs text-[#8f2820]"><?php foreach ($preflight as $item): ?><li><?= html_escape($item) ?></li><?php endforeach; ?></ul><?php else: ?><p class="mt-2 text-xs text-green-900">Server siap mengunduh dan memasang pembaruan.</p><?php endif; ?></section>
		<section class="rounded-2xl border border-[var(--line)] bg-white p-5 sm:p-7"><h3 class="text-sm font-bold">Riwayat pembaruan</h3><div class="mt-3 divide-y divide-[var(--line)]"><?php foreach ($history as $item): ?><div class="flex flex-wrap justify-between gap-3 py-3 text-xs"><span><?= html_escape($item['from_version']) ?> → <?= html_escape($item['to_version']) ?><small class="mt-1 block text-[var(--muted)]"><?= html_escape($item['started_at']) ?> UTC</small></span><span class="font-semibold"><?= html_escape($item['status']) ?><?= $item['message'] ? ' · ' . html_escape($item['message']) : '' ?></span></div><?php endforeach; ?><?php if (empty($history)): ?><p class="py-5 text-xs text-[var(--muted)]">Belum ada riwayat pembaruan.</p><?php endif; ?></div></section>
	</div>
</div>
<dialog id="update-modal" class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-3xl border border-[var(--line)] bg-white text-[var(--ink)] shadow-2xl backdrop:bg-[var(--forest)]/65" aria-labelledby="update-title">
	<header class="flex items-start gap-4 bg-[linear-gradient(120deg,var(--forest),var(--forest-raised))] px-5 py-6 text-white sm:px-7">
		<span class="grid size-11 shrink-0 place-items-center rounded-xl bg-white/10 text-[var(--leaf)]" aria-hidden="true"><i class="fa-solid fa-cloud-arrow-down"></i></span>
		<div class="min-w-0">
			<h3 class="text-xl font-bold tracking-tight" id="update-title">Pasang pembaruan</h3>
			<p class="mt-1 break-words text-sm leading-relaxed text-white/80" id="release-summary"></p>
		</div>
	</header>

	<?= form_open('pembaruan/run', array('id' => 'run-form', 'class' => 'grid gap-5 p-5 sm:p-7')) ?>
		<div id="progress-wrap" class="rounded-2xl border border-[var(--line)] bg-[var(--page)] p-4" hidden>
			<div class="mb-3 flex items-center justify-between gap-4">
				<p class="min-w-0 break-words text-sm font-semibold leading-relaxed" id="progress-label" role="status">Menyiapkan pemasangan…</p>
				<span id="progress-percent" class="shrink-0 text-3xl font-extrabold tracking-tight text-[var(--brand)] tabular-nums"></span>
			</div>
			<div class="update-progress-track" id="progress-track">
				<progress class="sr-only" id="progress-bar" aria-label="Progres pembaruan" max="100" value="0"></progress>
				<span id="progress-fill" class="update-progress-fill" aria-hidden="true"></span>
			</div>
		</div>

		<ol class="space-y-1" id="update-steps" hidden>
			<?php foreach (array('Cadangkan kode dan database', 'Unduh dan periksa paket', 'Pasang berkas aplikasi', 'Jalankan migrasi database', 'Periksa hasil pemasangan') as $index => $step): ?>
				<li class="update-step flex items-center gap-3 rounded-xl px-3 py-2 text-sm" data-state="pending">
					<span class="update-step-marker grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold" data-step-marker><?= $index + 1 ?></span>
					<span class="min-w-0 flex-1"><?= html_escape($step) ?></span>
					<span class="shrink-0 text-xs" data-step-status>Menunggu</span>
				</li>
			<?php endforeach; ?>
		</ol>

		<div id="update-confirm">
			<label class="mb-2 block text-sm font-semibold" for="update-confirmation">Ketik UPDATE untuk mengonfirmasi</label>
			<input class="min-h-11 w-full rounded-xl border border-[var(--line)] px-3 font-mono" id="update-confirmation" autocomplete="off" required>
		</div>
		<div class="flex flex-wrap justify-end gap-2 border-t border-[var(--line)] pt-4">
			<button class="min-h-11 rounded-xl border border-[var(--line)] px-4 text-sm font-bold disabled:opacity-40" id="close-update" type="button">Batal</button>
			<button class="min-h-11 rounded-xl bg-[var(--brand)] px-4 text-sm font-bold text-white disabled:opacity-40" id="install-update" type="submit" disabled>Cadangkan &amp; pasang</button>
		</div>
	<?= form_close() ?>
</dialog>
<?= form_open('pembaruan/check', array('id' => 'check-form', 'class' => 'hidden')) ?><?= form_close() ?>
<script>
(function () {
	const check = document.getElementById('check-update');
	const result = document.getElementById('update-result');
	const modal = document.getElementById('update-modal');
	const title = document.getElementById('update-title');
	const form = document.getElementById('run-form');
	const confirmation = document.getElementById('update-confirmation');
	const install = document.getElementById('install-update');
	const close = document.getElementById('close-update');
	const progress = document.getElementById('progress-wrap');
	const label = document.getElementById('progress-label');
	const percent = document.getElementById('progress-percent');
	const bar = document.getElementById('progress-bar');
	const track = document.getElementById('progress-track');
	const fill = document.getElementById('progress-fill');
	const stepList = document.getElementById('update-steps');
	const steps = Array.from(stepList.children);
	const summary = document.getElementById('release-summary');
	let release = null;
	let running = false;
	let installed = false;

	const showMessage = function (message, bad) {
		result.textContent = message;
		result.className = 'mt-5 rounded-xl p-4 text-sm ' + (bad ? 'bg-red-50 text-red-900' : 'bg-[var(--surface-muted)]');
	};
	const showWaiting = function (message) {
		label.textContent = message;
		percent.textContent = '';
		bar.removeAttribute('value');
		track.dataset.mode = 'waiting';
	};
	const renderProgress = function (message, value, state) {
		value = Math.max(0, Math.min(100, Number(value) || 0));
		label.textContent = message;
		bar.value = value;
		fill.style.width = value + '%';
		track.dataset.mode = state;
		percent.textContent = value + '%';
		const thresholds = [5, 38, 65, 78, 92];
		const active = thresholds.filter(function (threshold) { return value >= threshold; }).length - 1;
		steps.forEach(function (step, index) {
			const complete = state === 'success' || index < active;
			const current = !complete && index === active;
			step.dataset.state = complete ? 'complete' : current ? state : 'pending';
			step.querySelector('[data-step-marker]').textContent = complete ? '✓' : index + 1;
			step.querySelector('[data-step-status]').textContent = complete ? 'Selesai' : current ? (
				state === 'rolling_back' ? 'Pemulihan' : state === 'error' ? 'Terhenti' : 'Berjalan'
			) : 'Menunggu';
			if (current) step.setAttribute('aria-current', 'step');
			else step.removeAttribute('aria-current');
		});
	};

	modal.addEventListener('cancel', function (event) {
		if (running) event.preventDefault();
	});
	modal.addEventListener('close', function () {
		if (installed) window.location.reload();
		else check.focus();
	});
	close.addEventListener('click', function () { if (!running) modal.close(); });
	confirmation.addEventListener('input', function () { install.disabled = confirmation.value !== 'UPDATE'; });

	check.addEventListener('click', async function () {
		check.disabled = true;
		release = null;
		renderProgress('', 0, 'idle');
		title.textContent = 'Memeriksa pembaruan…';
		summary.textContent = 'Menghubungi repositori GitHub.';
		progress.hidden = false;
		stepList.hidden = true;
		confirmation.parentNode.hidden = true;
		confirmation.disabled = true;
		confirmation.value = '';
		install.hidden = true;
		install.disabled = true;
		close.textContent = 'Tutup';
		showWaiting('Menunggu respons GitHub…');
		modal.showModal();
		try {
			const response = await fetch('<?= site_url('pembaruan/check') ?>', {
				method: 'POST', body: new FormData(document.getElementById('check-form')), credentials: 'same-origin'
			});
			const data = await response.json();
			if (!data.ok) {
				title.textContent = 'Pemeriksaan gagal';
				summary.textContent = data.message || 'Server tidak dapat memeriksa versi.';
				showMessage(summary.textContent, true);
				return;
			}
			if (!data.remote.is_newer) {
				title.textContent = 'Belum ada pembaruan';
				summary.textContent = 'Versi yang tersedia di GitHub adalah ' + data.remote.version + '.';
				showMessage(summary.textContent, false);
				return;
			}
			release = data.remote;
			showMessage('Versi ' + release.version + ' tersedia.', false);
			title.textContent = 'Pasang versi ' + release.version;
			summary.textContent = Array.isArray(release.notes) ? release.notes.join(' · ') : '';
			stepList.hidden = false;
			confirmation.parentNode.hidden = false;
			confirmation.disabled = false;
			confirmation.value = '';
			install.hidden = false;
			install.disabled = true;
			close.textContent = 'Batal';
			if (modal.open) confirmation.focus();
		} catch (error) {
			title.textContent = 'Pemeriksaan gagal';
			summary.textContent = 'Server tidak dapat dihubungi atau responsnya tidak valid.';
			showMessage(summary.textContent, true);
		} finally {
			progress.hidden = true;
			check.disabled = false;
		}
	});

	form.addEventListener('submit', async function (event) {
		event.preventDefault();
		if (running || !release || confirmation.value !== 'UPDATE') return;
		running = true;
		const runId = Array.from(window.crypto.getRandomValues(new Uint8Array(16)), function (byte) {
			return byte.toString(16).padStart(2, '0');
		}).join('');
		const body = new FormData(form);
		body.append('confirmation', confirmation.value);
		body.append('sha', release.sha);
		body.append('run_id', runId);
		confirmation.disabled = true;
		confirmation.parentNode.hidden = true;
		install.hidden = true;
		close.disabled = true;
		progress.hidden = false;
		title.textContent = 'Pembaruan sedang dipasang';
		renderProgress('', 0, 'idle');
		showWaiting('Menunggu server menyiapkan pemasangan…');
		let pollFailures = 0;

		const readProgress = async function () {
			const request = new AbortController();
			const timeout = window.setTimeout(function () { request.abort(); }, 3000);
			try {
				const response = await fetch('<?= site_url('pembaruan/progress') ?>', { credentials: 'same-origin', cache: 'no-store', signal: request.signal });
				if (!response.ok) throw new Error('Progress response unavailable');
				return await response.json();
			} finally {
				window.clearTimeout(timeout);
			}
		};
		const poll = async function () {
			if (!running) return;
			try {
				const state = await readProgress();
				pollFailures = 0;
				if (running && state.run_id === runId && ['running', 'rolling_back'].includes(state.state)) {
					renderProgress(state.message, state.percent, state.state);
				}
			} catch (error) {
				if (running && ++pollFailures >= 3) {
					label.textContent = 'Progres sementara tidak dapat dibaca. Menunggu hasil dari server…';
				}
			}
			if (running) window.setTimeout(poll, 1000);
		};
		window.setTimeout(poll, 600);
		let finalMessage;
		let finalPercent = null;
		try {
			const response = await fetch('<?= site_url('pembaruan/run') ?>', { method: 'POST', body: body, credentials: 'same-origin' });
			const data = await response.json();
			if (typeof data.ok !== 'boolean') throw new Error('Invalid update response');
			installed = data.ok;
			finalPercent = data.percent ?? null;
			finalMessage = data.message;
			title.textContent = installed ? 'Pembaruan berhasil' : 'Pembaruan gagal';
		} catch (error) {
			running = false;
			label.textContent = 'Memeriksa hasil pemasangan di server…';
			let terminal = null;
			for (let attempt = 0; attempt < 4; attempt++) {
				try {
					const state = await readProgress();
					if (state.run_id === runId && ['success', 'error'].includes(state.state)) {
						terminal = state;
						break;
					}
				} catch (readError) {
					// The server may still be restarting or restoring its files.
				}
				if (attempt < 3) await new Promise(function (resolve) { window.setTimeout(resolve, 1000); });
			}
			installed = !!terminal && terminal.state === 'success';
			finalPercent = terminal ? terminal.percent : null;
			title.textContent = installed ? 'Pembaruan berhasil' : terminal ? 'Pembaruan gagal' : 'Status pemasangan belum diketahui';
			finalMessage = terminal ? terminal.message : 'Respons akhir belum tersedia. Periksa riwayat pembaruan sebelum mencoba lagi.';
		} finally {
			running = false;
			if (installed) renderProgress(finalMessage, 100, 'success');
			else renderProgress(finalMessage, finalPercent ?? bar.value, title.textContent === 'Status pemasangan belum diketahui' ? 'idle' : 'error');
			showMessage(finalMessage, !installed);
			close.disabled = false;
			close.textContent = installed ? 'Muat ulang aplikasi' : 'Tutup';
			close.focus();
		}
	});
}());
</script>
