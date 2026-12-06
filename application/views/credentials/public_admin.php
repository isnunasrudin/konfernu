<section class="mx-auto max-w-4xl"><a class="mb-5 inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-[var(--muted)] hover:text-[var(--brand)]" href="<?= site_url('partisipan') ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Kembali ke partisipan</a><div class="mb-6"><p class="mb-2 text-[10px] font-bold uppercase tracking-[.14em] text-[var(--brand)]">Tautan informasi kartu</p><h2 class="text-3xl font-semibold tracking-[-.06em]">Halaman publik peserta</h2><p class="mt-2 text-sm text-[var(--muted)]">Tuliskan tautan HTTPS ke NDEF kartu. UID yang digunakan untuk presensi tetap sama.</p></div>
<?php if ($this->session->flashdata('success')): ?><p class="mb-4 rounded-xl bg-green-50 px-4 py-3 text-sm text-green-900" role="status"><?= html_escape($this->session->flashdata('success')) ?></p><?php endif; ?><?php if ($error): ?><p class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"><?= html_escape($error) ?></p><?php endif; ?>
<div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
	<section class="rounded-2xl border border-[var(--line)] bg-white p-5 sm:p-7"><div class="flex flex-wrap items-center justify-between gap-4"><div><p class="text-xs text-[var(--muted)]">Peserta</p><h3 class="mt-1 text-lg font-semibold"><?= html_escape($credential['participant_name']) ?></h3></div><span class="rounded-full px-3 py-1 text-xs font-bold <?= $credential['public_enabled'] ? 'bg-green-50 text-green-900' : 'bg-gray-100 text-gray-600' ?>"><?= $credential['public_enabled'] ? 'Halaman aktif' : 'Halaman nonaktif' ?></span></div>
		<dl class="mt-4 grid gap-3 rounded-xl bg-[var(--surface-muted)] p-4 sm:grid-cols-2">
			<div class="min-w-0">
				<dt class="text-xs text-[var(--muted)]">Jabatan</dt>
				<dd class="mt-1 break-words text-sm font-semibold"><?= html_escape($credential['title'] ?: 'Belum diisi') ?></dd>
			</div>
			<div class="min-w-0">
				<dt class="text-xs text-[var(--muted)]">Delegasi</dt>
				<dd class="mt-1 break-words text-sm font-semibold"><?= html_escape($credential['delegation_name'] ?: 'Belum diisi') ?></dd>
			</div>
		</dl>
		<?php if ( ! $url): ?><p class="mt-6 text-sm text-[var(--muted)]">Tautan unik belum dibuat untuk kartu ini.</p><?= form_open(current_url(), array('class' => 'mt-4')) ?><button class="min-h-11 rounded-xl bg-[var(--brand)] px-5 text-sm font-bold text-white" name="action" value="generate" type="submit">Buat tautan publik</button><?= form_close() ?><?php else: ?>
			<label class="mb-2 mt-6 block text-xs font-bold" for="public-url">URL NDEF</label><div class="flex flex-col gap-2 sm:flex-row"><input class="min-h-12 min-w-0 flex-1 rounded-xl border border-[var(--line)] bg-[var(--surface-muted)] px-3 font-mono text-xs" id="public-url" value="<?= html_escape($url) ?>" readonly><button class="min-h-11 rounded-xl border border-[var(--line)] px-4 text-xs font-bold" id="copy-url" type="button">Salin tautan</button></div>
			<p class="mt-2 text-xs text-[var(--muted)]">Data publik: nama konferensi, status kartu<?= in_array('title', $profile_fields, TRUE) ? ', jabatan' : '' ?><?= in_array('delegation', $profile_fields, TRUE) ? ', delegasi' : '' ?><?= in_array('classification', $profile_fields, TRUE) ? ', klasifikasi' : '' ?><?= in_array('activities', $profile_fields, TRUE) ? ', kegiatan terdaftar' : '' ?>.</p>
			<div class="mt-6 flex flex-wrap gap-3 border-t border-[var(--line)] pt-5"><?php if ($credential['public_enabled']): ?><?= form_open(current_url(), array('class' => 'inline')) ?><button class="min-h-11 rounded-xl border border-[var(--line)] px-4 text-sm font-bold text-[var(--muted)]" name="action" value="disable" type="submit">Nonaktifkan halaman</button><?= form_close() ?><?php else: ?><?= form_open(current_url(), array('class' => 'inline')) ?><button class="min-h-11 rounded-xl bg-[var(--brand)] px-4 text-sm font-bold text-white" name="action" value="enable" type="submit">Aktifkan halaman</button><?= form_close() ?><?php endif; ?><a class="inline-flex min-h-11 items-center rounded-xl px-3 text-sm font-bold text-[var(--brand)]" href="<?= html_escape($url) ?>" target="_blank" rel="noopener">Pratinjau publik <i class="fa-solid fa-arrow-up-right-from-square ml-2 text-xs" aria-hidden="true"></i></a></div>
		<?php endif; ?>
	</section>
	<aside class="rounded-2xl border border-[var(--line)] bg-white p-5"><p class="text-[10px] font-bold uppercase tracking-[.14em] text-[var(--brand)]">Tulis ke kartu</p><h3 class="mt-2 text-base font-bold">Web NFC</h3><p class="mt-2 text-xs leading-5 text-[var(--muted)]">Gunakan Chrome Android pada HTTPS. Tekan tombol, tempel kartu, lalu tempel sekali lagi untuk membaca balik tautan.</p><button class="mt-5 min-h-12 w-full rounded-xl bg-[var(--brand)] px-4 text-sm font-bold text-white disabled:cursor-not-allowed disabled:bg-gray-300" id="write-ndef" type="button" <?= $url ? '' : 'disabled' ?>>Tulis URL ke NFC</button><p class="mt-3 text-xs leading-5 text-[var(--muted)]" id="ndef-status" aria-live="polite"></p><?php if ($credential['ndef_written_at']): ?><p class="mt-3 border-t border-[var(--line)] pt-3 text-[10px] text-[var(--muted)]">Penulisan terakhir tercatat <?= html_escape($credential['ndef_written_at']) ?> UTC.</p><?php endif; ?></aside>
</div></section>
<?= form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()) ?>
<script>
(function () {
	const button = document.getElementById('write-ndef');
	const status = document.getElementById('ndef-status');
	const url = document.getElementById('public-url') ? document.getElementById('public-url').value : '';
	const copy = document.getElementById('copy-url');
	if (copy) copy.addEventListener('click', async function () {
		try { await navigator.clipboard.writeText(url); this.textContent = 'Tersalin'; }
		catch (error) { document.getElementById('public-url').select(); status.textContent = 'Pilih dan salin tautan secara manual.'; }
	});
	if (!button) return;
	if (!window.isSecureContext || !('NDEFReader' in window)) { button.disabled = true; status.textContent = 'Web NFC memerlukan HTTPS dan browser Android yang mendukung NFC.'; return; }
	button.addEventListener('click', async function () {
		button.disabled = true;
		status.textContent = 'Dekatkan kartu NFC ke ponsel untuk menulis tautan…';
		try {
			const writer = new NDEFReader();
			await writer.write({ records: [{ recordType: 'url', data: url }] }, { overwrite: true });
			status.textContent = 'Penulisan berhasil. Tempel ulang kartu yang sama untuk membaca balik tautan.';
			const reader = new NDEFReader();
			const verified = await new Promise(async function (resolve, reject) {
				const timer = window.setTimeout(function () { reject(new Error('Waktu baca ulang habis.')); }, 20000);
				reader.addEventListener('reading', function (event) {
					const record = event.message.records.find(function (item) { return item.recordType === 'url'; });
					const content = record ? new TextDecoder().decode(record.data) : '';
					window.clearTimeout(timer);
					resolve(Boolean(record && content && (content === url || url.includes(content))));
				}, { once: true });
				try { await reader.scan(); } catch (error) { window.clearTimeout(timer); reject(error); }
			});
			if (!verified) throw new Error('Tautan hasil pembacaan tidak cocok.');
			const token = document.querySelector('input[name="<?= $this->security->get_csrf_token_name() ?>"]');
			const body = new FormData(); body.append('action', 'ndef_written'); if (token) body.append(token.name, token.value);
			await fetch(window.location.href, { method: 'POST', body: body, credentials: 'same-origin' });
			status.textContent = 'URL NDEF berhasil ditulis dan diverifikasi.';
		} catch (error) {
			status.textContent = error.message || 'Penulisan NFC gagal atau dibatalkan.';
		} finally { button.disabled = false; }
	});
}());
</script>
