<section class="mb-7"><p class="mb-2 text-[10px] font-bold uppercase tracking-[.14em] text-[var(--brand)]">Pemeliharaan aplikasi</p><h2 class="text-3xl font-semibold tracking-[-.06em]">Pembaruan</h2><p class="mt-2 max-w-2xl text-sm text-[var(--muted)]">Periksa rilis GitHub, simpan backup kode dan database, lalu pasang versi baru dengan pemulihan otomatis bila proses gagal.</p></section>
<div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
	<div class="space-y-5">
		<section class="rounded-2xl border border-[var(--line)] bg-white p-5 sm:p-7"><div class="flex flex-wrap items-start justify-between gap-4"><div><p class="text-xs text-[var(--muted)]">Versi terpasang</p><p class="mt-1 text-3xl font-semibold tabular-nums"><?= html_escape($local['version'] ?? 'Tidak diketahui') ?></p><p class="mt-2 text-xs text-[var(--muted)]">Sumber: <?= html_escape($settings['repo'] ?: 'belum ditetapkan di konfigurasi server') ?><?= $settings['repo'] ? ' · ' . html_escape($settings['branch']) : '' ?></p></div><button class="min-h-11 rounded-xl border border-[var(--line)] px-4 text-sm font-bold hover:bg-[var(--page)]" id="check-update" type="button"><i class="fa-solid fa-rotate mr-2" aria-hidden="true"></i>Periksa versi</button></div><div id="update-result" class="mt-5 hidden rounded-xl bg-[var(--surface-muted)] p-4 text-sm" role="status" aria-live="polite"></div></section>
		<section class="rounded-2xl border border-[var(--line)] bg-white p-5 sm:p-7"><h3 class="text-sm font-bold">Pemeriksaan kesiapan</h3><?php if ($preflight): ?><ul class="mt-3 list-inside list-disc space-y-2 text-xs text-[#8f2820]"><?php foreach ($preflight as $item): ?><li><?= html_escape($item) ?></li><?php endforeach; ?></ul><?php else: ?><p class="mt-2 text-xs text-green-900">Server siap mengunduh dan memasang pembaruan.</p><?php endif; ?></section>
		<section class="rounded-2xl border border-[var(--line)] bg-white p-5 sm:p-7"><h3 class="text-sm font-bold">Riwayat pembaruan</h3><div class="mt-3 divide-y divide-[var(--line)]"><?php foreach ($history as $item): ?><div class="flex flex-wrap justify-between gap-3 py-3 text-xs"><span><?= html_escape($item['from_version']) ?> → <?= html_escape($item['to_version']) ?><small class="mt-1 block text-[var(--muted)]"><?= html_escape($item['started_at']) ?> UTC</small></span><span class="font-semibold"><?= html_escape($item['status']) ?><?= $item['message'] ? ' · ' . html_escape($item['message']) : '' ?></span></div><?php endforeach; ?><?php if (empty($history)): ?><p class="py-5 text-xs text-[var(--muted)]">Belum ada riwayat pembaruan.</p><?php endif; ?></div></section>
	</div>
	<aside id="install-panel" class="hidden rounded-2xl border border-[var(--line)] bg-white p-5"><h3 class="text-sm font-bold">Pasang pembaruan</h3><p id="release-summary" class="mt-2 text-xs leading-5 text-[var(--muted)]"></p><label class="mb-2 mt-5 block text-xs font-bold" for="update-confirmation">Ketik UPDATE untuk melanjutkan</label><input class="min-h-11 w-full rounded-lg border border-[var(--line)] px-3 font-mono text-sm" id="update-confirmation" autocomplete="off"><button class="mt-3 min-h-11 w-full rounded-lg bg-[var(--brand)] px-4 text-xs font-bold text-white disabled:opacity-40" id="install-update" type="button" disabled>Backup & pasang</button><div class="mt-5 hidden" id="progress-wrap"><div class="mb-2 flex justify-between gap-2 text-xs"><span id="progress-label">Menunggu…</span><span id="progress-percent">0%</span></div><div class="h-2 overflow-hidden rounded-full bg-[var(--brand-soft)]"><div id="progress-bar" class="h-full w-0 rounded-full bg-[var(--brand)] transition-[width] duration-300"></div></div></div></aside>
</div>
<?= form_open('pembaruan/check', array('id' => 'check-form', 'class' => 'hidden')) ?><?= form_close() ?>
<?= form_open('pembaruan/run', array('id' => 'run-form', 'class' => 'hidden')) ?><?= form_close() ?>
<script>
(function () {
	const checkButton = document.getElementById('check-update');
	const result = document.getElementById('update-result');
	const panel = document.getElementById('install-panel');
	const installButton = document.getElementById('install-update');
	const confirmation = document.getElementById('update-confirmation');
	let checkedRelease = null;
	const csrf = function (form) { const field = form.querySelector('input[type="hidden"]'); return field ? [field.name, field.value] : null; };
	const showMessage = function (message, bad) { result.textContent = message; result.className = 'mt-5 rounded-xl p-4 text-sm ' + (bad ? 'bg-red-50 text-red-900' : 'bg-[var(--surface-muted)] text-[var(--ink)]'); };
	checkButton.addEventListener('click', async function () {
		checkButton.disabled = true; checkButton.textContent = 'Memeriksa…'; panel.classList.add('hidden');
		try {
			const token = csrf(document.getElementById('check-form'));
			const body = new FormData(); if (token) body.append(token[0], token[1]);
			const response = await fetch('<?= site_url('pembaruan/check') ?>', { method: 'POST', body: body, credentials: 'same-origin' });
			const data = await response.json();
			if (!data.ok) { showMessage(data.message, true); return; }
			checkedRelease = data.remote;
			if (!data.remote.is_newer) { showMessage('Versi terbaru (' + data.remote.version + ') sudah terpasang.', false); return; }
			showMessage('Versi ' + data.remote.version + ' tersedia.', false);
			document.getElementById('release-summary').textContent = (data.remote.notes || []).join(' · ') || 'Pembaruan aplikasi tersedia.';
			panel.classList.remove('hidden');
		} catch (error) { showMessage('Pemeriksaan gagal. Periksa koneksi server.', true); }
		finally { checkButton.disabled = false; checkButton.innerHTML = '<i class="fa-solid fa-rotate mr-2" aria-hidden="true"></i>Periksa versi'; }
	});
	confirmation.addEventListener('input', function () { installButton.disabled = this.value !== 'UPDATE'; });
	installButton.addEventListener('click', async function () {
		if (!checkedRelease || confirmation.value !== 'UPDATE') return;
		installButton.disabled = true;
		document.getElementById('progress-wrap').classList.remove('hidden');
		const token = csrf(document.getElementById('run-form'));
		const body = new FormData(); if (token) body.append(token[0], token[1]);
		body.append('confirmation', confirmation.value); body.append('sha', checkedRelease.sha);
		let running = true;
		const poll = async function () {
			while (running) {
				try { const state = await (await fetch('<?= site_url('pembaruan/progress') ?>', { credentials: 'same-origin' })).json(); document.getElementById('progress-label').textContent = state.message; document.getElementById('progress-percent').textContent = state.percent + '%'; document.getElementById('progress-bar').style.width = state.percent + '%'; }
				catch (error) { }
				await new Promise(function (resolve) { window.setTimeout(resolve, 1000); });
			}
		};
		const polling = poll();
		try {
			const response = await fetch('<?= site_url('pembaruan/run') ?>', { method: 'POST', body: body, credentials: 'same-origin' });
			const data = await response.json();
			running = false; await polling;
			showMessage(data.message, !data.ok);
			if (data.ok) window.location.reload(); else installButton.disabled = false;
		} catch (error) { running = false; await polling; showMessage('Pembaruan gagal. Periksa progres dan riwayat sebelum mencoba lagi.', true); installButton.disabled = false; }
	});
}());
</script>
