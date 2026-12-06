<section class="mx-auto max-w-2xl">
	<a class="mb-5 inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-[var(--muted)] hover:text-[var(--brand)]" href="<?= site_url('partisipan') ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Kembali ke partisipan</a>
	<div class="mb-6"><p class="mb-2 text-[10px] font-bold uppercase tracking-[.14em] text-[var(--brand)]">Pendaftaran NFC</p><h2 class="text-3xl font-semibold tracking-[-.06em]">Daftarkan kartu peserta</h2><p class="mt-2 text-sm text-[var(--muted)]">Kartu akan terhubung ke profil peserta ini.</p></div>
	<div class="mb-5 rounded-2xl border border-[var(--line)] bg-white p-5"><p class="text-xs text-[var(--muted)]">Partisipan</p><p class="mt-1 text-lg font-semibold"><?= html_escape($participant['name']) ?></p><p class="mt-1 text-sm text-[var(--muted)]"><?= html_escape($participant['title'] ?: 'Peserta') ?><?= $participant['delegation_id'] ? '' : '' ?></p></div>
	<?php if ($error || validation_errors()): ?><p class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"><?= html_escape($error ?: strip_tags(validation_errors())) ?></p><?php endif; ?>
	<?php if ($conflicts): ?>
		<section class="mb-4 rounded-xl border border-[var(--line)] bg-white p-4" aria-labelledby="nfc-matches">
			<h3 class="text-sm font-semibold" id="nfc-matches">Kredensial dengan serial yang cocok</h3>
			<ul class="mt-2 space-y-2 text-sm">
				<?php foreach ($conflicts as $match): ?>
					<li>
						<strong><?= html_escape($match['participant_name']) ?></strong> · ID partisipan <?= (int) $match['participant_id'] ?>
						<span class="block text-xs text-[var(--muted)]">
							<?= $match['is_active'] ? 'Kartu aktif' : 'Kartu dicabut' ?> · <?= $match['participant_deleted_at'] !== NULL ? 'Partisipan di Arsip' : ($match['participant_active'] ? 'Partisipan aktif' : 'Partisipan nonaktif') ?>
						</span>
					</li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>
	<?= form_open(current_url(), array('id' => 'register-nfc', 'class' => 'rounded-2xl border border-[var(--line)] bg-white p-5 sm:p-8')) ?>
		<label class="mb-2 block text-sm font-bold" for="uid">Serial reader USB</label>
		<p class="mb-4 text-xs leading-5 text-[var(--muted)]">Fokuskan kolom ini, lalu tempel kartu pada reader. UID numerik akan masuk seperti ketikan keyboard.</p>
		<input class="min-h-14 w-full rounded-xl border border-[var(--line)] px-4 font-mono text-lg tracking-wider outline-none focus:border-[var(--focus)] focus:ring-4 focus:ring-green-900/10" id="uid" name="uid" type="text" inputmode="numeric" pattern="[0-9]+" maxlength="64" autocomplete="off" value="<?= set_value('uid', $active['nfc_uid'] ?? '') ?>" placeholder="Menunggu kartu…">
		<div class="mt-5">
			<label class="mb-2 block text-sm font-bold" for="web-uid">Serial NFC dari HP</label>
			<input class="min-h-12 w-full rounded-xl border border-[var(--line)] bg-[var(--surface-muted)] px-4 font-mono text-sm" id="web-uid" name="web_uid" value="<?= set_value('web_uid', $active['nfc_web_uid'] ?? '') ?>" placeholder="Belum dipindai" readonly>
			<?php $this->load->view('credentials/web_nfc', array('single_scan' => TRUE)); ?>
		</div>
		<p class="mt-4 text-xs leading-5 text-[var(--muted)]">Untuk memakai kedua reader, pindai kartu fisik yang sama di kedua kolom. Untuk mendaftarkan kartu pengganti, kosongkan kedua serial terlebih dahulu.</p>
		<button class="mt-2 min-h-11 rounded-lg px-2 text-sm font-semibold text-[var(--brand)]" id="clear-nfc" type="button">Kosongkan kedua serial</button>

		<div class="mt-6 flex justify-end gap-3 border-t border-[var(--line)] pt-5"><a class="inline-flex min-h-11 items-center rounded-xl border border-[var(--line)] px-4 text-sm font-bold" href="<?= site_url('partisipan') ?>">Batal</a><button class="min-h-11 rounded-xl bg-[var(--brand)] px-5 text-sm font-bold text-white hover:bg-[var(--brand-strong)]" type="submit">Simpan kartu</button></div>
	<?= form_close() ?>
</section>

<script>
(function () {
	const form = document.getElementById('register-nfc');
	const keyboard = document.getElementById('uid');
	const web = document.getElementById('web-uid');
	form.addEventListener('web-nfc-read', function (event) { web.value = event.detail.uid; });
	document.getElementById('clear-nfc').addEventListener('click', function () {
		keyboard.value = '';
		web.value = '';
	});
	if (window.matchMedia('(pointer: fine)').matches) {
		keyboard.focus();
		keyboard.select();
	}
}());
</script>
<script src="<?= base_url('assets/js/web-nfc.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/web-nfc.js') ?>" defer></script>
