<section class="mb-6">
	<h2 class="text-3xl font-bold tracking-tight">Delegasi</h2>
	<p class="mt-2 text-sm text-[var(--muted)]">Kelola peserta dan Surat Keputusan MWC NU atau Ranting NU.</p>
</section>

<?php if ($message = $this->session->flashdata('success')): ?>
	<p class="mb-4 rounded-xl bg-green-50 px-4 py-3 text-sm text-green-900" role="status"><?= html_escape($message) ?></p>
<?php endif; ?>

<details class="mb-5 rounded-2xl border border-[var(--line)] bg-white" <?= $error || validation_errors() ? 'open' : '' ?>>
	<summary class="cursor-pointer px-5 py-3 text-sm font-bold text-[var(--brand)]">Tambah delegasi</summary>
	<?= form_open('delegasi', array('class' => 'grid gap-3 border-t border-[var(--line)] p-5')) ?>
		<?php if ($error || validation_errors()): ?>
			<p class="rounded-lg bg-red-50 p-3 text-sm text-red-900" role="alert"><?= html_escape($error ?: strip_tags(validation_errors())) ?></p>
		<?php endif; ?>
		<label class="text-sm font-semibold" for="delegation-name">Nama delegasi</label>
		<div class="flex flex-wrap gap-2">
			<input class="min-h-11 min-w-40 flex-1 rounded-lg border border-[var(--line)] px-3 text-sm" id="delegation-name" name="name" value="<?= set_value('name') ?>" maxlength="190" required>
			<button class="min-h-11 rounded-lg bg-[var(--brand)] px-4 text-sm font-bold text-white" type="submit">Simpan delegasi</button>
		</div>
	<?= form_close() ?>
</details>

<section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white" aria-label="Daftar delegasi">
	<div class="overflow-x-auto">
		<table class="w-full min-w-[42rem] text-left text-sm">
			<thead><tr>
				<th scope="col" class="px-5 py-3">Delegasi</th>
				<th scope="col" class="px-5 py-3">Peserta aktif</th>
				<th scope="col" class="px-5 py-3">Surat Keputusan</th>
				<th scope="col" class="px-5 py-3 text-right">Aksi</th>
			</tr></thead>
			<tbody class="divide-y divide-[var(--line)]">
				<?php foreach ($delegations as $delegation): ?>
					<?php $id = (int) $delegation['id']; ?>
					<tr>
						<th scope="row" class="px-5 py-3 font-semibold"><?= html_escape($delegation['name']) ?></th>
						<td class="px-5 py-3 tabular-nums"><?= (int) $delegation['participant_count'] ?></td>
						<td class="px-5 py-3">
							<?php if ($delegation['sk_id']): ?>
								<a class="inline-flex items-center gap-2 rounded-full bg-[var(--brand-soft)] px-3 py-1.5 text-xs font-semibold text-[var(--brand)] hover:underline" href="<?= site_url('delegasi/sk_file/' . (int) $delegation['sk_id']) ?>" target="_blank" rel="noopener" aria-label="Lihat Surat Keputusan <?= html_escape($delegation['name']) ?>">
									<i class="fa-solid fa-circle-check" aria-hidden="true"></i> Tersedia
								</a>
							<?php else: ?>
								<span class="inline-flex items-center gap-2 rounded-full bg-[var(--surface-muted)] px-3 py-1.5 text-xs font-semibold text-[var(--muted)]"><i class="fa-regular fa-circle" aria-hidden="true"></i> Belum diunggah</span>
							<?php endif; ?>
						</td>
						<td class="px-5 py-3">
							<div class="flex justify-end gap-2 whitespace-nowrap">
								<a class="inline-flex min-h-11 items-center rounded-lg border border-[var(--line)] px-3 text-xs font-bold text-[var(--brand)] hover:bg-[var(--page)]" href="<?= site_url('delegasi/edit/' . $id) ?>">Kelola delegasi</a>
								<a class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-[var(--brand-soft)] px-3 text-xs font-bold text-[var(--brand)]" href="<?= site_url('delegasi/tambah_peserta/' . $id) ?>"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Tambah peserta batch</a>
							</div>
						</td>
					</tr>
				<?php endforeach; ?>
				<?php if ( ! $delegations): ?><tr><td class="px-5 py-10 text-center text-[var(--muted)]" colspan="4">Belum ada data delegasi.</td></tr><?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php if ($total): ?>
		<footer class="flex flex-wrap items-center justify-between gap-3 border-t border-[var(--line)] px-5 py-3">
			<p class="text-sm text-[var(--muted)]"><?= $offset + 1 ?>–<?= $offset + count($delegations) ?> dari <?= $total ?> delegasi</p>
			<?php if ($page_count > 1): ?>
				<nav class="flex flex-wrap items-center gap-1 text-sm" aria-label="Halaman daftar delegasi">
					<?php if ($page > 1): ?><a class="inline-flex min-h-11 items-center rounded-lg px-3 font-semibold text-[var(--brand)] hover:bg-[var(--page)]" href="<?= site_url('delegasi') . '?page=' . ($page - 1) ?>">Sebelumnya</a><?php endif; ?>
					<?php for ($number = max(1, $page - 2); $number <= min($page_count, $page + 2); $number++): ?>
						<?php if ($number === $page): ?>
							<span class="grid size-11 place-items-center rounded-lg bg-[var(--brand)] font-bold text-white" aria-current="page"><?= $number ?></span>
						<?php else: ?>
							<a class="grid size-11 place-items-center rounded-lg hover:bg-[var(--page)]" href="<?= site_url('delegasi') . '?page=' . $number ?>" aria-label="Halaman <?= $number ?>"><?= $number ?></a>
						<?php endif; ?>
					<?php endfor; ?>
					<?php if ($page < $page_count): ?><a class="inline-flex min-h-11 items-center rounded-lg px-3 font-semibold text-[var(--brand)] hover:bg-[var(--page)]" href="<?= site_url('delegasi') . '?page=' . ($page + 1) ?>">Berikutnya</a><?php endif; ?>
				</nav>
			<?php endif; ?>
		</footer>
	<?php endif; ?>
</section>
