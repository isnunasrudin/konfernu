<section class="mb-7"><p class="mb-2 text-[10px] font-bold uppercase tracking-[.14em] text-[var(--brand)]">Pengelompokan data</p><h2 class="text-3xl font-semibold tracking-[-.06em]">Kelompok</h2><p class="mt-2 text-sm text-[var(--muted)]">Kelompok membantu panitia menyiapkan daftar anggota untuk kegiatan.</p></section>
<?php if ($this->session->flashdata('success')): ?><p class="mb-4 rounded-xl bg-green-50 px-4 py-3 text-sm text-green-900" role="status"><?= html_escape($this->session->flashdata('success')) ?></p><?php endif; ?>
<?php if ($error || validation_errors()): ?><p class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"><?= html_escape($error ?: strip_tags(validation_errors())) ?></p><?php endif; ?>
<div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
	<section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white">
		<div class="border-b border-[var(--line)] px-5 py-4"><h3 class="text-sm font-bold">Daftar kelompok</h3></div>
		<div class="divide-y divide-[var(--line)]">
			<?php foreach ($groups as $group): ?>
			<div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
				<div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><strong class="text-sm"><?= html_escape($group['name']) ?></strong><?php if ($group['is_system']): ?><span class="rounded-full bg-[var(--surface-muted)] px-2 py-1 text-[10px] font-semibold text-[var(--muted)]">Bawaan</span><?php endif; ?><?php if ( ! $group['is_active']): ?><span class="rounded-full bg-gray-100 px-2 py-1 text-[10px] text-gray-600">Nonaktif</span><?php endif; ?></div><p class="mt-1 text-xs text-[var(--muted)]"><?= (int) $group['member_count'] ?> partisipan · <?= $group['kind'] === 'guest' ? 'QR' : 'NFC' ?></p></div>
				<div class="flex flex-wrap items-center gap-2">
					<a class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-[var(--brand-soft)] px-3 text-xs font-bold text-[var(--brand)]" href="<?= site_url('id_card/index/' . (int) $group['id']) ?>"><i class="fa-solid fa-id-badge" aria-hidden="true"></i> Kelola ID Card</a>
					<?php if ( ! $group['is_system']): ?><?= form_open('kelompok/status/' . $group['id']) ?><button class="min-h-10 rounded-lg px-3 text-xs font-semibold text-[var(--muted)] hover:bg-[var(--page)]" type="submit"><?= $group['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button><?= form_close() ?><?php endif; ?>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
	</section>
	<aside class="rounded-2xl border border-[var(--line)] bg-white p-5">
		<h3 class="text-sm font-bold">Tambah kelompok</h3><p class="mb-5 mt-1 text-xs leading-5 text-[var(--muted)]">Kelompok menjadi pilihan klasifikasi pada formulir partisipan.</p>
		<?= form_open('kelompok', array('class' => 'grid gap-3')) ?>
			<label class="text-xs font-bold" for="group-name">Nama kelompok</label>
			<input class="min-h-11 w-full rounded-lg border border-[var(--line)] px-3 text-sm" id="group-name" name="name" value="<?= html_escape(set_value('name')) ?>" placeholder="Contoh: Panitia" maxlength="120" required>
			<label class="text-xs font-bold" for="group-kind">Metode presensi</label>
			<select class="min-h-11 rounded-lg border border-[var(--line)] px-3 text-sm" id="group-kind" name="kind" required>
				<option value="participant" <?= set_select('kind', 'participant', TRUE) ?>>NFC · Profil peserta</option>
				<option value="guest" <?= set_select('kind', 'guest') ?>>QR · Profil tamu undangan</option>
			</select>
			<button class="min-h-11 rounded-lg bg-[var(--brand)] px-4 text-xs font-bold text-white hover:bg-[var(--brand-strong)]" type="submit">Simpan kelompok</button>
		<?= form_close() ?>
	</aside>
</div>
