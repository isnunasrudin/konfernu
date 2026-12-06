<section class="mb-7"><p class="mb-2 text-[10px] font-bold uppercase tracking-[.14em] text-[var(--brand)]">Master organisasi</p><h2 class="text-3xl font-semibold tracking-[-.06em]">Delegasi</h2><p class="mt-2 text-sm text-[var(--muted)]">Data delegasi menjadi acuan profil peserta dan pencocokan Surat Keputusan.</p></section>
<?php if ($this->session->flashdata('success')): ?><p class="mb-4 rounded-xl bg-green-50 px-4 py-3 text-sm text-green-900" role="status"><?= html_escape($this->session->flashdata('success')) ?></p><?php endif; ?>
<?php if ($error || validation_errors()): ?><p class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"><?= html_escape($error ?: strip_tags(validation_errors())) ?></p><?php endif; ?>
<div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
	<section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white">
		<div class="border-b border-[var(--line)] px-5 py-4"><h3 class="text-sm font-bold">Daftar delegasi</h3></div>
		<div class="divide-y divide-[var(--line)]">
			<?php foreach ($delegations as $delegation): ?>
			<div class="flex flex-wrap items-center justify-between gap-3 px-5 py-4">
				<div><strong class="text-sm"><?= html_escape($delegation['name']) ?></strong><p class="mt-1 text-xs text-[var(--muted)]"><?= (int) $delegation['participant_count'] ?> peserta aktif</p></div>
				<div class="flex flex-wrap items-center gap-2">
					<a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-[var(--brand)] hover:bg-[var(--surface-muted)]" href="<?= site_url('delegasi/edit/' . $delegation['id']) ?>">Kelola delegasi</a>
					<a class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-[var(--brand-soft)] px-3 text-sm font-bold text-[var(--brand)]" href="<?= site_url('delegasi/tambah_peserta/' . $delegation['id']) ?>"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Tambah peserta batch</a>
				</div>
			</div>
			<?php endforeach; ?>
			<?php if (empty($delegations)): ?><p class="px-5 py-10 text-center text-sm text-[var(--muted)]">Belum ada data delegasi.</p><?php endif; ?>
		</div>
	</section>
	<aside class="rounded-2xl border border-[var(--line)] bg-white p-5">
		<h3 class="text-sm font-bold">Tambah delegasi</h3><p class="mb-5 mt-1 text-xs leading-5 text-[var(--muted)]">Gunakan nama yang tercantum pada dokumen resmi delegasi.</p>
		<?= form_open('delegasi', array('class' => 'grid gap-3')) ?>
			<label class="text-xs font-bold" for="delegation-name">Nama delegasi</label>
			<input class="min-h-11 w-full rounded-lg border border-[var(--line)] px-3 text-sm" id="delegation-name" name="name" value="<?= html_escape(set_value('name')) ?>" maxlength="190" required>
			<button class="min-h-11 rounded-lg bg-[var(--brand)] px-4 text-xs font-bold text-white hover:bg-[var(--brand-strong)]" type="submit">Simpan delegasi</button>
		<?= form_close() ?>
	</aside>
</div>
