<section class="mb-7">
	<a class="mb-5 inline-flex min-h-10 items-center gap-2 text-sm font-semibold text-[var(--muted)] hover:text-[var(--brand)]" href="<?= site_url('kegiatan') ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Kembali ke kegiatan</a>
	<div class="flex flex-wrap items-end justify-between gap-4"><div><p class="mb-2 text-[10px] font-bold uppercase tracking-[.14em] text-[var(--brand)]">Pengaturan kegiatan</p><h2 class="text-3xl font-semibold tracking-[-.06em]"><?= html_escape($event['name']) ?></h2><p class="mt-2 text-sm text-[var(--muted)]"><?= html_escape($event['description'] ?: 'Atur daftar orang yang berhak hadir pada kegiatan ini.') ?></p></div><span class="rounded-full px-3 py-1.5 text-xs font-bold <?= $event['is_open'] ? 'bg-green-50 text-green-900' : 'bg-gray-100 text-gray-600' ?>"><?= $event['is_open'] ? 'Presensi dibuka' : 'Presensi ditutup' ?></span></div>
</section>
<?php if ($this->session->flashdata('success')): ?><p class="mb-4 rounded-xl bg-green-50 px-4 py-3 text-sm text-green-900" role="status"><?= html_escape($this->session->flashdata('success')) ?></p><?php endif; ?>
<?php if ($error): ?><p class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"><?= html_escape($error) ?></p><?php endif; ?>
<section class="rounded-2xl border border-[var(--line)] bg-white p-5 sm:p-7">
	<div class="mb-5 flex flex-wrap items-end justify-between gap-4"><div><h3 class="text-base font-bold">Kepesertaan kegiatan</h3><p class="mt-1 text-xs text-[var(--muted)]">Pilih individu atau gunakan kelompok untuk menandai beberapa orang sekaligus.</p></div><span class="text-xs text-[var(--muted)]" id="selection-count"></span></div>
	<div class="mb-5 flex flex-wrap items-end gap-3 rounded-xl bg-[var(--surface-muted)] p-4"><div class="min-w-56 flex-1"><label class="mb-2 block text-xs font-bold" for="group-choice">Pilih kelompok untuk pratinjau</label><select class="min-h-11 w-full rounded-lg border border-[var(--line)] bg-white px-3 text-sm" id="group-choice"><option value="">Pilih kelompok…</option><?php foreach ($groups as $group): ?><option value="<?= (int) $group['id'] ?>"><?= html_escape($group['name']) ?></option><?php endforeach; ?></select></div><button class="min-h-11 rounded-lg border border-[var(--line)] bg-white px-4 text-xs font-bold hover:bg-[var(--surface-muted)]" id="apply-group" type="button">Tandai anggota kelompok</button></div>
	<div class="mb-5 rounded-xl border border-[var(--line)] p-4" aria-live="polite"><p class="text-xs font-bold">Pratinjau terpilih <span id="preview-count" class="font-normal text-[var(--muted)]"></span></p><p class="mt-2 text-xs leading-5 text-[var(--muted)]" id="preview-list">Pilih anggota satu per satu atau pratinjau kelompok.</p></div>
	<?= form_open('kegiatan/detail/' . $event['id'], array('id' => 'enrollment-form')) ?>
		<div class="max-h-[32rem] divide-y divide-[var(--line)] overflow-y-auto border-y border-[var(--line)]">
		<?php foreach ($participants as $person): ?><label class="flex min-h-14 items-center gap-3 px-2 py-3 hover:bg-[var(--surface)]"><input class="participant-choice size-4 shrink-0 accent-[var(--brand)]" type="checkbox" name="participant_ids[]" value="<?= (int) $person['id'] ?>" data-groups="<?= html_escape(json_encode($person['group_ids'])) ?>" <?= $person['enrolled'] ? 'checked' : '' ?>><span class="min-w-0 flex-1"><strong class="block truncate text-xs"><?= html_escape($person['name']) ?></strong><small class="text-[11px] text-[var(--muted)]"><?= $person['kind'] === 'committee' ? 'Panitia' : ($person['kind'] === 'participant' ? 'Peserta' : 'Undangan') ?><?= $person['delegation_name'] ? ' · ' . html_escape($person['delegation_name']) : '' ?></small></span><span class="text-[10px] text-[var(--muted)]"><?= $person['kind'] !== 'guest' ? html_escape($person['title'] ?: '') : '' ?></span></label><?php endforeach; ?>
		<?php if (empty($participants)): ?><p class="py-10 text-center text-sm text-[var(--muted)]">Belum ada partisipan aktif.</p><?php endif; ?>
		</div>
		<div class="mt-5 flex justify-end"><button class="min-h-11 rounded-xl bg-[var(--brand)] px-5 text-sm font-bold text-white hover:bg-[var(--brand-strong)]" type="submit">Simpan kepesertaan</button></div>
	<?= form_close() ?>
</section>
<script>
(function () {
	const boxes = Array.from(document.querySelectorAll('.participant-choice'));
	const groupChoice = document.getElementById('group-choice');
	const previewList = document.getElementById('preview-list');
	const previewCount = document.getElementById('preview-count');
	const selectionCount = document.getElementById('selection-count');
	const selectedNames = function () { return boxes.filter(function (box) { return box.checked; }).map(function (box) { return box.closest('label').querySelector('strong').textContent; }); };
	const renderPreview = function () {
		const names = selectedNames();
		previewCount.textContent = names.length ? '(' + names.length + ' orang)' : '';
		selectionCount.textContent = names.length + ' dipilih';
		previewList.textContent = names.length ? names.join(', ') : 'Pilih anggota satu per satu atau pratinjau kelompok.';
	};
	boxes.forEach(function (box) { box.addEventListener('change', renderPreview); });
	document.getElementById('apply-group').addEventListener('click', function () {
		const groupId = groupChoice.value;
		if (!groupId) return;
		boxes.forEach(function (box) {
			if (JSON.parse(box.dataset.groups).map(String).includes(groupId)) box.checked = true;
		});
		renderPreview();
	});
	renderPreview();
}());
</script>
