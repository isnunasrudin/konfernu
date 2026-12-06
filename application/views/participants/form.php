<section class="mx-auto max-w-3xl">
	<a class="mb-5 inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-[var(--muted)] hover:text-[var(--brand)]" href="<?= site_url('partisipan') ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Kembali ke partisipan</a>
	<div class="mb-6"><p class="mb-2 text-[10px] font-bold uppercase tracking-[.14em] text-[var(--brand)]">Data konferensi</p><h2 class="text-3xl font-semibold tracking-[-.06em]"><?= html_escape($title) ?></h2><p class="mt-2 text-sm text-[var(--muted)]">Lengkapi data sesuai klasifikasi.</p></div>
	<?php if ($error): ?><p class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"><?= html_escape($error) ?></p><?php endif; ?>
	<?php if (validation_errors()): ?><div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"><?= validation_errors() ?></div><?php endif; ?>
	<?= form_open(current_url(), array('class' => 'space-y-6 rounded-2xl border border-[var(--line)] bg-white p-5 sm:p-8')) ?>
		<div>
			<label class="mb-2 block text-sm font-bold" for="group-id">Klasifikasi</label>
			<select class="min-h-12 w-full rounded-xl border border-[var(--line)] bg-white px-3 text-sm" id="group-id" name="group_id" required>
				<option value="">Pilih kelompok</option>
				<?php foreach ($groups as $group): ?>
					<?php if ($record['group_id'] && $record['kind'] !== $group['kind']) continue; ?>
					<option value="<?= (int) $group['id'] ?>" data-kind="<?= html_escape($group['kind']) ?>" <?= (int) set_value('group_id', $record['group_id']) === (int) $group['id'] ? 'selected' : '' ?>><?= html_escape($group['name']) ?> · <?= $group['kind'] === 'guest' ? 'QR' : 'NFC' ?></option>
				<?php endforeach; ?>
			</select>
		</div>
		<div><label class="mb-2 block text-sm font-bold" for="name">Nama</label><input class="min-h-12 w-full rounded-xl border border-[var(--line)] px-3 text-sm" id="name" name="name" value="<?= html_escape(set_value('name', $record['name'])) ?>" required maxlength="190"></div>
		<div id="participant-fields" class="grid gap-5 sm:grid-cols-2">
			<div><label class="mb-2 block text-sm font-bold" for="title">Jabatan</label><input class="min-h-12 w-full rounded-xl border border-[var(--line)] px-3 text-sm" id="title" name="title" value="<?= html_escape(set_value('title', $record['title'])) ?>" maxlength="150"></div>
			<div><label class="mb-2 block text-sm font-bold" for="delegation_id">Delegasi</label><select class="min-h-12 w-full rounded-xl border border-[var(--line)] bg-white px-3 text-sm" id="delegation_id" name="delegation_id"><option value="">Pilih delegasi</option><?php foreach ($delegations as $delegation): ?><option value="<?= (int) $delegation['id'] ?>" <?= (string) set_value('delegation_id', $record['delegation_id']) === (string) $delegation['id'] ? 'selected' : '' ?>><?= html_escape($delegation['name']) ?></option><?php endforeach; ?></select></div>
		</div>
		<div id="guest-fields"><label class="mb-2 block text-sm font-bold" for="address">Alamat</label><textarea class="min-h-28 w-full rounded-xl border border-[var(--line)] px-3 py-2 text-sm" id="address" name="address"><?= html_escape(set_value('address', $record['address'])) ?></textarea></div>
		<label class="flex min-h-11 items-center gap-3 text-sm"><input class="size-4 accent-[var(--brand)]" type="checkbox" name="is_active" value="1" <?= set_checkbox('is_active', '1', (bool) $record['is_active']) ?>>Partisipan aktif</label>
		<div class="flex flex-wrap justify-end gap-3 border-t border-[var(--line)] pt-5"><a class="inline-flex min-h-11 items-center rounded-xl border border-[var(--line)] px-4 text-sm font-bold" href="<?= site_url('partisipan') ?>">Batal</a><button class="min-h-11 rounded-xl bg-[var(--brand)] px-5 text-sm font-bold text-white hover:bg-[var(--brand-strong)]" type="submit">Simpan partisipan</button></div>
	<?= form_close() ?>
</section>
<script>
(function () {
	const kind = document.getElementById('group-id');
	const participantFields = document.getElementById('participant-fields');
	const guestFields = document.getElementById('guest-fields');
	const toggleFields = function () {
		const isGuest = kind.options[kind.selectedIndex].dataset.kind === 'guest';
		participantFields.hidden = isGuest;
		guestFields.hidden = !isGuest;
	};
	kind.addEventListener('change', toggleFields);
	toggleFields();
}());
</script>
