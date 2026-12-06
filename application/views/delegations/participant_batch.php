<section>
	<a class="mb-5 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-[var(--brand)]" href="<?= site_url('delegasi') ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke daftar delegasi</a>
	<h2 class="text-3xl font-bold tracking-tight">Kelola peserta delegasi</h2>
	<p class="mb-6 mt-2 text-sm text-[var(--muted)]">Delegasi <strong class="text-[var(--ink)]"><?= html_escape($delegation['name']) ?></strong></p>

	<section class="mb-6 rounded-2xl border border-[var(--line)] bg-white" aria-labelledby="delegation-roster-title">
		<div class="flex flex-wrap items-center justify-between gap-2 px-5 py-3">
			<h3 class="font-semibold" id="delegation-roster-title">Daftar peserta (<?= count($participants) ?>)</h3>
			<?php if ($groups): ?>
				<a class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-[var(--brand-soft)] px-4 text-sm font-bold text-[var(--brand)]" href="#tambah-peserta"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Tambah peserta</a>
			<?php endif; ?>
		</div>
		<?php if ($participants): ?>
			<?php $context = '?dari_delegasi=' . (int) $delegation['id']; ?>
			<div class="overflow-x-auto">
				<table class="w-full text-left text-sm" aria-labelledby="delegation-roster-title">
					<thead class="bg-[var(--page)] text-[var(--muted)]">
						<tr><th class="px-5 py-3" scope="col">Nama</th><th class="px-5 py-3" scope="col">Jabatan</th><th class="px-5 py-3" scope="col">Status</th><th class="px-5 py-3" scope="col">Aksi</th></tr>
					</thead>
					<tbody class="divide-y divide-[var(--line)]">
						<?php foreach ($participants as $person): ?>
							<?php $person_id = (int) $person['id']; ?>
							<tr>
								<th class="px-5 py-3 font-semibold" scope="row"><?= html_escape($person['name']) ?></th>
								<td class="px-5 py-3"><?= html_escape($person['title'] ?: '—') ?></td>
								<td class="px-5 py-3"><?= $person['is_active'] ? 'Aktif' : 'Nonaktif' ?></td>
								<td class="px-5 py-3">
									<div class="flex flex-wrap items-center gap-x-4">
										<a class="inline-flex min-h-11 items-center font-semibold text-[var(--brand)]" href="<?= html_escape(site_url('partisipan/edit/' . $person_id) . $context) ?>">Ubah</a>
										<?= form_open(site_url('partisipan/hapus/' . $person_id) . $context, array('onsubmit' => "return confirm('Pindahkan peserta ini ke arsip? Riwayat presensi tetap tersimpan.')")) ?>
											<button class="min-h-11 font-semibold text-[var(--danger)]" type="submit">Arsipkan</button>
										<?= form_close() ?>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php else: ?>
			<p class="px-5 pb-5 text-sm text-[var(--muted)]">Belum ada peserta terdaftar di delegasi ini.</p>
		<?php endif; ?>
	</section>

	<?php if ($errors): ?>
		<div class="mb-5 rounded-xl bg-red-50 p-4 text-sm text-red-900" role="alert">
			<ul class="list-disc space-y-1 pl-5">
				<?php foreach (array_slice($errors, 0, 10) as $message): ?>
					<li><?= html_escape($message) ?></li>
				<?php endforeach; ?>
			</ul>
			<?php if (count($errors) > 10): ?><p class="mt-2">Ada <?= count($errors) - 10 ?> kesalahan lain.</p><?php endif; ?>
		</div>
	<?php endif; ?>

	<div class="grid scroll-mt-24 items-start gap-5 xl:grid-cols-2" id="tambah-peserta">
		<div class="min-w-0">
			<?php if ($groups): ?>
				<?= form_open('delegasi/peserta/' . (int) $delegation['id'], array('class' => 'grid gap-5 rounded-2xl border border-[var(--line)] bg-white p-5 sm:p-7')) ?>
					<h3 class="font-semibold">Tambah peserta</h3>
					<div>
						<label class="mb-2 block text-sm font-semibold" for="batch-group">Klasifikasi</label>
						<select class="min-h-11 w-full rounded-xl border border-[var(--line)] px-3 text-sm" id="batch-group" name="group_id" required>
							<?php foreach ($groups as $group): ?>
								<option value="<?= (int) $group['id'] ?>" <?= (int) $group['id'] === $group_id ? 'selected' : '' ?>><?= html_escape($group['name']) ?> · NFC</option>
							<?php endforeach; ?>
						</select>
					</div>
					<fieldset>
						<legend class="mb-2 text-sm font-semibold">Daftar peserta</legend>
						<p class="mb-3 text-sm text-[var(--muted)]">Jabatan opsional. Maksimal 100 peserta per batch.</p>
						<div class="grid gap-3" id="batch-rows">
							<?php foreach ($entries as $index => $entry): ?>
								<div class="grid grid-cols-2 items-end gap-3 sm:grid-cols-[1fr_1fr_auto]" data-batch-row>
									<label class="grid gap-1 text-sm font-medium">Nama
										<input class="min-h-11 w-full rounded-xl border border-[var(--line)] px-3" name="participants[<?= $index ?>][name]" value="<?= html_escape($entry['name']) ?>" maxlength="190" required>
									</label>
									<label class="grid min-w-0 gap-1 text-sm font-medium">Jabatan
										<select class="min-h-11 w-full rounded-xl border border-[var(--line)] px-3" name="participants[<?= $index ?>][title]">
											<option value="">Pilih jabatan</option>
											<?php foreach ($positions as $position): ?>
												<option value="<?= html_escape($position) ?>" <?= $entry['title'] === $position ? 'selected' : '' ?>><?= html_escape($position) ?></option>
											<?php endforeach; ?>
										</select>
									</label>
									<button class="min-h-11 justify-self-start rounded-lg px-3 text-sm text-[var(--danger)]" type="button" data-remove-row>Hapus baris</button>
								</div>
							<?php endforeach; ?>
						</div>
						<button class="mt-3 inline-flex min-h-11 items-center gap-2 rounded-xl border border-[var(--line)] px-4 text-sm font-bold text-[var(--brand)]" type="button" id="add-batch-row"><i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah baris</button>
					</fieldset>
					<button class="min-h-11 justify-self-end rounded-xl bg-[var(--brand)] px-5 text-sm font-bold text-white" type="submit">Simpan daftar peserta</button>
				<?= form_close() ?>
			<?php else: ?>
				<p class="rounded-xl border border-[var(--line)] bg-white p-4 text-sm">Buat atau aktifkan klasifikasi NFC di <a class="font-semibold text-[var(--brand)] underline" href="<?= site_url('kelompok') ?>">Kelompok</a> untuk menambahkan peserta.</p>
			<?php endif; ?>
		</div>
		<aside class="min-w-0 overflow-hidden rounded-2xl border border-[var(--line)] bg-white" aria-labelledby="batch-sk-title">
			<div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 px-5 py-3">
				<h3 class="font-semibold" id="batch-sk-title">Surat Keputusan</h3>
				<?php if ($sk): ?>
					<?php $sk_url = html_escape(site_url('delegasi/sk_file/' . (int) $sk['id'])); ?>
					<a class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-[var(--brand)]" href="<?= $sk_url ?>" target="_blank" rel="noopener">
						Buka di tab baru <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i>
					</a>
				<?php endif; ?>
			</div>
			<?php if ($sk): ?>
				<iframe class="block h-[70vh] min-h-[28rem] w-full border-t border-[var(--line)]" src="<?= $sk_url ?>" title="Pratinjau Surat Keputusan"></iframe>
			<?php else: ?>
				<p class="px-5 pb-5 text-sm text-[var(--muted)]">Delegasi ini belum memiliki Surat Keputusan.</p>
			<?php endif; ?>
		</aside>
	</div>
</section>

<script>
(function () {
	const rows = document.getElementById('batch-rows');
	const add = document.getElementById('add-batch-row');
	if (!rows || !add) return;

	let nextIndex = rows.children.length;
	const updateControls = function () {
		add.disabled = rows.children.length >= 100;
		rows.querySelectorAll('[data-remove-row]').forEach(function (button) {
			button.hidden = rows.children.length === 1;
		});
	};

	add.addEventListener('click', function () {
		if (rows.children.length >= 100) return;
		const row = rows.firstElementChild.cloneNode(true);
		const name = row.querySelector('input');
		const position = row.querySelector('select');
		name.name = 'participants[' + nextIndex + '][name]';
		position.name = 'participants[' + nextIndex + '][title]';
		name.value = '';
		position.value = '';
		nextIndex++;
		rows.appendChild(row);
		updateControls();
		name.focus();
	});

	rows.addEventListener('click', function (event) {
		const button = event.target.closest('[data-remove-row]');
		if (!button || rows.children.length <= 1) return;
		button.closest('[data-batch-row]').remove();
		updateControls();
		add.focus();
	});

	updateControls();
}());
</script>
