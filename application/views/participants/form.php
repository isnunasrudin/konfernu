<section class="mx-auto max-w-3xl">
	<a class="mb-5 inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-[var(--muted)] hover:text-[var(--brand)]" href="<?= site_url($return_path) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i><?= $return_path === 'partisipan' ? 'Kembali ke partisipan' : 'Kembali ke peserta delegasi' ?></a>
	<div class="mb-6"><p class="mb-2 text-[10px] font-bold uppercase tracking-[.14em] text-[var(--brand)]">Data konferensi</p><h2 class="text-3xl font-semibold tracking-[-.06em]"><?= html_escape($title) ?></h2><p class="mt-2 text-sm text-[var(--muted)]">Lengkapi data sesuai klasifikasi.</p></div>
	<?php if ($error): ?><p class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"><?= html_escape($error) ?></p><?php endif; ?>
	<?php if (validation_errors()): ?><div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"><?= validation_errors() ?></div><?php endif; ?>
	<?= form_open_multipart($form_url, array('id' => 'participant-form', 'class' => 'space-y-6 rounded-2xl border border-[var(--line)] bg-white p-5 sm:p-8')) ?>
		<div>
			<label class="mb-2 block text-sm font-bold" for="group-id">Klasifikasi</label>
			<select class="min-h-12 w-full rounded-xl border border-[var(--line)] bg-white px-3 text-sm" id="group-id" name="group_id" required>
				<option value="">Pilih kelompok</option>
				<?php foreach ($groups as $group): ?>
					<?php if ($record['group_id'] && $record['kind'] !== $group['kind']) continue; ?>
					<option value="<?= (int) $group['id'] ?>" data-kind="<?= html_escape($group['kind']) ?>" <?= (int) set_value('group_id', $record['group_id']) === (int) $group['id'] ? 'selected' : '' ?>><?= html_escape($group['name']) ?> · <?= $group['kind'] === 'participant' ? 'NFC' : 'QR' ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div><label class="mb-2 block text-sm font-bold" for="name">Nama</label><input class="min-h-12 w-full rounded-xl border border-[var(--line)] px-3 text-sm" id="name" name="name" value="<?= html_escape(set_value('name', $record['name'])) ?>" required maxlength="190"></div>
		<div class="grid gap-5 sm:grid-cols-2">
			<div id="title-fields"><label class="mb-2 block text-sm font-bold" for="title">Jabatan</label><input class="min-h-12 w-full rounded-xl border border-[var(--line)] px-3 text-sm" id="title" name="title" value="<?= html_escape(set_value('title', $record['title'])) ?>" maxlength="150"></div>
			<div id="delegation-fields"><label class="mb-2 block text-sm font-bold" for="delegation_id">Delegasi</label><select class="min-h-12 w-full rounded-xl border border-[var(--line)] bg-white px-3 text-sm" id="delegation_id" name="delegation_id"><option value="">Pilih delegasi</option><?php foreach ($delegations as $delegation): ?><option value="<?= (int) $delegation['id'] ?>" <?= (string) set_value('delegation_id', $record['delegation_id']) === (string) $delegation['id'] ? 'selected' : '' ?>><?= html_escape($delegation['name']) ?></option><?php endforeach; ?></select></div>
		</div>
		<div id="guest-fields"><label class="mb-2 block text-sm font-bold" for="address">Alamat</label><textarea class="min-h-28 w-full rounded-xl border border-[var(--line)] px-3 py-2 text-sm" id="address" name="address"><?= html_escape(set_value('address', $record['address'])) ?></textarea></div>
		<div id="photo-fields">
			<label class="mb-2 block text-sm font-bold" for="photo">Foto</label>
			<?php if (! empty($record['photo_path'])): ?>
				<img class="mb-3 aspect-[3/4] w-24 rounded-lg object-cover" src="<?= site_url('partisipan/foto/' . (int) $record['id']) ?>" alt="Foto panitia">
			<?php endif; ?>
			<input class="block w-full rounded-xl border border-[var(--line)] p-2 text-sm" type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp">
			<p class="mt-2 text-xs text-[var(--muted)]">JPEG, PNG, atau WebP maksimal 2 MB.</p>
			<p id="photo-crop-error" class="mt-2 text-sm text-[var(--danger)]" role="alert"></p>
			<fieldset id="photo-crop" class="mt-4 rounded-xl border border-[var(--line)] p-4" hidden>
				<legend class="px-1 text-sm font-bold">Potong foto 3:4</legend>
				<div class="grid gap-4 sm:grid-cols-[minmax(0,14rem)_1fr]">
					<canvas id="photo-crop-preview" class="participant-photo-crop rounded-lg bg-[var(--surface-muted)]" width="600" height="800" aria-label="Pratinjau potongan foto">Pratinjau potongan foto 3:4.</canvas>
					<div class="space-y-3">
						<p class="text-xs text-[var(--muted)]">Geser foto dengan satu jari dan cubit dengan dua jari untuk zoom. Penggeser juga bisa digunakan untuk mengatur potongan.</p>
						<label class="grid gap-1 text-xs font-bold">Zoom <input class="min-h-11 w-full accent-[var(--brand)]" id="photo-crop-zoom" type="range" min="1" max="3" step="any" value="1"></label>
						<label class="grid gap-1 text-xs font-bold">Posisi horizontal <input class="min-h-11 w-full accent-[var(--brand)]" id="photo-crop-x" type="range" min="0" max="100" step="any" value="50"></label>
						<label class="grid gap-1 text-xs font-bold">Posisi vertikal <input class="min-h-11 w-full accent-[var(--brand)]" id="photo-crop-y" type="range" min="0" max="100" step="any" value="50"></label>
						<button class="min-h-11 rounded-lg border border-[var(--line)] px-3 text-xs font-bold" id="photo-crop-reset" type="button">Reset potongan</button>
					</div>
				</div>
			</fieldset>
		</div>
		<label class="flex min-h-11 items-center gap-3 text-sm"><input class="size-4 accent-[var(--brand)]" type="checkbox" name="is_active" value="1" <?= set_checkbox('is_active', '1', (bool) $record['is_active']) ?>>Partisipan aktif</label>
		<div class="flex flex-wrap justify-end gap-3 border-t border-[var(--line)] pt-5"><a class="inline-flex min-h-11 items-center rounded-xl border border-[var(--line)] px-4 text-sm font-bold" href="<?= site_url($return_path) ?>">Batal</a><button class="min-h-11 rounded-xl bg-[var(--brand)] px-5 text-sm font-bold text-white hover:bg-[var(--brand-strong)]" type="submit">Simpan partisipan</button></div>
	<?= form_close() ?>
</section>
<script>
(function () {
	const kind = document.getElementById('group-id');
	const fields = {
		'title-fields': ['participant', 'committee'],
		'delegation-fields': ['participant'],
		'guest-fields': ['guest'],
		'photo-fields': ['committee']
	};
	const toggleFields = function () {
		const selected = kind.selectedOptions[0].dataset.kind;
		Object.entries(fields).forEach(function ([id, groups]) {
			const section = document.getElementById(id);
			section.hidden = !groups.includes(selected);
			section.querySelector('input, select, textarea').disabled = section.hidden;
		});
	};
	kind.addEventListener('change', toggleFields);
	toggleFields();
}());
</script>
<script src="<?= base_url('assets/js/participant-photo.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/participant-photo.js') ?>" defer></script>
