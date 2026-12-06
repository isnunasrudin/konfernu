<section class="mb-7">
	<p class="mb-2 text-[10px] font-bold uppercase tracking-[.14em] text-[var(--brand)]">Susunan konferensi</p>
	<h2 class="text-3xl font-semibold tracking-[-.06em]">Kegiatan</h2>
	<p class="mt-2 text-sm text-[var(--muted)]">Atur rangkaian konferensi dan siapa yang terdaftar di setiap kegiatan.</p>
</section>
<?php if ($message = $this->session->flashdata('success')): ?><p class="mb-4 rounded-xl bg-green-50 px-4 py-3 text-sm text-green-900" role="status"><?= html_escape($message) ?></p><?php endif; ?>
<?php $error = $error ?: $this->session->flashdata('error'); ?>
<?php if ($error || validation_errors()): ?><p class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"><?= html_escape($error ?: strip_tags(validation_errors())) ?></p><?php endif; ?>
<div class="grid items-start gap-5 <?= $archived ? '' : 'lg:grid-cols-[minmax(0,1fr)_20rem]' ?>">
	<section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white">
		<nav class="flex flex-wrap gap-2 border-b border-[var(--line)] px-5 py-3" aria-label="Daftar kegiatan">
			<a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-bold <?= !$archived ? 'bg-[var(--brand-soft)] text-[var(--brand)]' : 'text-[var(--muted)] hover:bg-[var(--page)]' ?>" href="<?= site_url('kegiatan') ?>" <?= !$archived ? 'aria-current="page"' : '' ?>>Daftar kegiatan</a>
			<a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-bold <?= $archived ? 'bg-[var(--brand-soft)] text-[var(--brand)]' : 'text-[var(--muted)] hover:bg-[var(--page)]' ?>" href="<?= site_url('kegiatan') ?>?arsip=1" <?= $archived ? 'aria-current="page"' : '' ?>>Arsip</a>
		</nav>
		<div class="divide-y divide-[var(--line)]">
			<?php foreach ($events as $event): ?>
				<div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
					<div class="min-w-0">
						<?php if ($archived): ?>
							<strong class="font-semibold"><?= html_escape($event['name']) ?></strong>
						<?php else: ?>
							<a class="font-semibold text-[var(--ink)] hover:text-[var(--brand)]" href="<?= site_url('kegiatan/detail/' . $event['id']) ?>"><?= html_escape($event['name']) ?></a>
						<?php endif; ?>
						<p class="mt-1 text-xs text-[var(--muted)]"><?= (int) $event['participant_count'] ?> terdaftar · <?= (int) $event['attendance_count'] ?> hadir</p>
					</div>
					<div class="flex flex-wrap items-center gap-2">
						<?php if ($archived): ?>
							<a class="inline-flex min-h-11 items-center rounded-lg px-3 text-xs font-bold text-[var(--brand)] hover:bg-[var(--surface-muted)]" href="<?= site_url('rekap') ?>?kegiatan=<?= (int) $event['id'] ?>">Lihat rekap</a>
							<?= form_open('kegiatan/pulihkan/' . $event['id']) ?>
								<button class="min-h-11 rounded-lg border border-[var(--line)] px-3 text-xs font-bold text-[var(--brand)] hover:bg-[var(--page)]" type="submit">Pulihkan</button>
							<?= form_close() ?>
							<button type="button" class="min-h-11 rounded-lg px-3 text-xs font-bold text-[var(--danger)] hover:bg-red-50"
								data-permanent-delete="<?= html_escape(site_url('kegiatan/hapus_permanen/' . (int) $event['id'])) ?>"
								data-event-name="<?= html_escape($event['name']) ?>" data-attendance-count="<?= (int) $event['attendance_count'] ?>">Hapus permanen</button>
						<?php else: ?>
							<span class="rounded-full px-2.5 py-1 text-xs font-bold <?= $event['is_open'] ? 'bg-green-50 text-green-900' : 'bg-gray-100 text-gray-600' ?>"><?= $event['is_open'] ? 'Dibuka' : 'Ditutup' ?></span>
							<a class="inline-flex min-h-11 items-center rounded-lg px-3 text-xs font-bold text-[var(--brand)] hover:bg-[var(--surface-muted)]" href="<?= site_url('kegiatan/detail/' . $event['id']) ?>">Kelola</a>
							<?= form_open('kegiatan/status/' . $event['id']) ?>
								<button class="min-h-11 rounded-lg px-3 text-xs font-semibold text-[var(--muted)] hover:bg-[var(--page)]" type="submit"><?= $event['is_open'] ? 'Tutup' : 'Buka' ?></button>
							<?= form_close() ?>
							<?= form_open('kegiatan/hapus/' . $event['id'], array('onsubmit' => "return confirm('Pindahkan kegiatan ini ke arsip? Presensinya akan ditutup dan riwayat tetap tersimpan.')")) ?>
								<button class="min-h-11 rounded-lg px-3 text-xs font-semibold text-[var(--danger)] hover:bg-red-50" type="submit">Hapus</button>
							<?= form_close() ?>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
			<?php if ( ! $events): ?><p class="px-5 py-10 text-center text-sm text-[var(--muted)]"><?= $archived ? 'Belum ada kegiatan yang diarsipkan.' : 'Belum ada kegiatan.' ?></p><?php endif; ?>
		</div>
	</section>
	<?php if ( ! $archived): ?>
	<aside class="rounded-2xl border border-[var(--line)] bg-white p-5">
		<h3 class="mb-4 text-sm font-bold">Tambah kegiatan</h3>
		<?= form_open('kegiatan', array('class' => 'grid gap-3')) ?>
			<label class="text-xs font-bold" for="event-name">Nama kegiatan</label><input class="min-h-11 rounded-lg border border-[var(--line)] px-3 text-sm" id="event-name" name="name" value="<?= html_escape(set_value('name')) ?>" required maxlength="150">
			<label class="text-xs font-bold" for="event-description">Keterangan</label><textarea class="min-h-24 rounded-lg border border-[var(--line)] px-3 py-2 text-sm" id="event-description" name="description"><?= html_escape(set_value('description')) ?></textarea>
			<button class="mt-1 min-h-11 rounded-lg bg-[var(--brand)] px-4 text-xs font-bold text-white hover:bg-[var(--brand-strong)]" type="submit">Simpan kegiatan</button>
		<?= form_close() ?>
	</aside>
	<?php endif; ?>
</div>
<?php if ($archived && $events): ?>
<dialog id="delete-event-dialog" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-[var(--line)] bg-white p-5 text-[var(--ink)] shadow-2xl backdrop:bg-[var(--forest)]/65 sm:p-6" aria-labelledby="delete-event-title">
	<h3 id="delete-event-title" class="text-lg font-bold">Hapus kegiatan permanen?</h3>
	<p class="mt-2 break-words text-sm font-semibold" id="delete-event-name"></p>
	<p class="mt-2 text-sm leading-6 text-[var(--muted)]">Kegiatan, daftar kepesertaan, dan <strong id="delete-event-attendance"></strong> akan dihapus. Tindakan ini tidak bisa dipulihkan.</p>
	<?= form_open('kegiatan', array('id' => 'delete-event-form', 'class' => 'mt-5 space-y-4')) ?>
		<label class="grid gap-2 text-sm font-semibold" for="delete-event-confirmation">Ketik HAPUS untuk melanjutkan
			<input id="delete-event-confirmation" class="min-h-11 w-full rounded-lg border border-[var(--line)] px-3 font-normal" type="text" name="confirmation" pattern="HAPUS" autocomplete="off" required>
		</label>
		<div class="flex flex-wrap justify-end gap-2">
			<button type="button" id="cancel-delete-event" class="min-h-11 rounded-lg border border-[var(--line)] px-4 text-sm font-bold">Batal</button>
			<button type="submit" class="min-h-11 rounded-lg bg-[var(--danger)] px-4 text-sm font-bold text-white disabled:opacity-60" disabled>Hapus permanen</button>
		</div>
	<?= form_close() ?>
</dialog>
<script>
(function () {
	const dialog = document.getElementById('delete-event-dialog');
	const form = document.getElementById('delete-event-form');
	const input = document.getElementById('delete-event-confirmation');
	const submit = form.querySelector('button[type="submit"]');
	document.querySelectorAll('[data-permanent-delete]').forEach(function (button) {
		button.addEventListener('click', function () {
			form.reset();
			form.action = button.dataset.permanentDelete;
			document.getElementById('delete-event-name').textContent = button.dataset.eventName;
			document.getElementById('delete-event-attendance').textContent = button.dataset.attendanceCount + ' catatan presensi';
			submit.disabled = true;
			dialog.showModal();
			input.focus();
		});
	});
	input.addEventListener('input', function () { submit.disabled = input.value !== 'HAPUS'; });
	document.getElementById('cancel-delete-event').addEventListener('click', function () { dialog.close(); });
	form.addEventListener('submit', function () { submit.disabled = true; });
}());
</script>
<?php endif; ?>
