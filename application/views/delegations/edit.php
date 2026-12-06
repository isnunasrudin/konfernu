<section class="mx-auto max-w-2xl">
	<a class="mb-5 inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-[var(--muted)] hover:text-[var(--brand)]" href="<?= site_url('delegasi') ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Kembali ke delegasi</a>
	<div class="mb-6"><p class="mb-2 text-[10px] font-bold uppercase tracking-[.14em] text-[var(--brand)]">Master organisasi</p><h2 class="text-3xl font-semibold tracking-[-.06em]">Ubah delegasi</h2><p class="mt-2 text-sm text-[var(--muted)]">Perubahan nama akan terlihat pada profil peserta terkait.</p></div>
	<?php if ($message = $this->session->flashdata('success')): ?>
		<p class="mb-4 rounded-xl bg-green-50 px-4 py-3 text-sm text-green-900" role="status"><?= html_escape($message) ?></p>
	<?php endif; ?>
	<?php if ($error || validation_errors()): ?><p class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"><?= html_escape($error ?: strip_tags(validation_errors())) ?></p><?php endif; ?>
	<?= form_open(current_url(), array('class' => 'grid gap-5 rounded-2xl border border-[var(--line)] bg-white p-5 sm:p-8')) ?>
		<div><label class="mb-2 block text-sm font-bold" for="name">Nama delegasi</label><input class="min-h-12 w-full rounded-xl border border-[var(--line)] px-3 text-sm" id="name" name="name" value="<?= html_escape(set_value('name', $delegation['name'])) ?>" required maxlength="190"></div>
		<div class="flex justify-end gap-3 border-t border-[var(--line)] pt-5"><a class="inline-flex min-h-11 items-center rounded-xl border border-[var(--line)] px-4 text-sm font-bold" href="<?= site_url('delegasi') ?>">Batal</a><button class="min-h-11 rounded-xl bg-[var(--brand)] px-5 text-sm font-bold text-white" type="submit">Simpan perubahan</button></div>
	<?= form_close() ?>
	<section class="mt-5 grid gap-4 rounded-2xl border border-[var(--line)] bg-white p-5 sm:p-8" aria-labelledby="delegation-sk-title">
		<h3 class="font-bold" id="delegation-sk-title">Surat Keputusan</h3>
		<p class="text-sm text-[var(--muted)]">Surat Keputusan menjadi dasar keabsahan MWC NU atau Ranting NU.</p>
		<?php if ($sk): ?>
			<a class="min-w-0 break-words text-sm font-semibold text-[var(--brand)] underline" target="_blank" rel="noopener" href="<?= site_url('delegasi/sk_file/' . $sk['id']) ?>"><?= html_escape($sk['original_name']) ?></a>
		<?php else: ?>
			<p class="text-sm text-[var(--muted)]">Belum ada Surat Keputusan yang diunggah.</p>
		<?php endif; ?>
		<?= form_open_multipart(current_url(), array('class' => 'grid gap-3')) ?>
			<input type="hidden" name="action" value="upload_sk">
			<label class="text-sm font-bold" for="delegation-sk"><?= $sk ? 'Pilih berkas pengganti' : 'Pilih berkas Surat Keputusan' ?></label>
			<input class="w-full rounded-xl border border-[var(--line)] p-3 text-sm" id="delegation-sk" name="document" type="file" accept=".pdf,.jpg,.jpeg,.png" aria-describedby="delegation-sk-help" required>
			<p class="text-xs text-[var(--muted)]" id="delegation-sk-help">PDF, JPG, atau PNG. Maksimal 10 MB.</p>
			<button class="min-h-11 justify-self-end rounded-xl bg-[var(--brand)] px-5 text-sm font-bold text-white" type="submit"><?= $sk ? 'Ganti berkas' : 'Unggah berkas' ?></button>
		<?= form_close() ?>
	</section>
</section>
