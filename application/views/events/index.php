<section class="mb-7"><p class="mb-2 text-[10px] font-bold uppercase tracking-[.14em] text-[var(--brand)]">Susunan konferensi</p><h2 class="text-3xl font-semibold tracking-[-.06em]">Kegiatan</h2><p class="mt-2 text-sm text-[var(--muted)]">Atur rangkaian konferensi dan siapa yang terdaftar di setiap kegiatan.</p></section>
<?php if ($this->session->flashdata('success')): ?><p class="mb-4 rounded-xl bg-green-50 px-4 py-3 text-sm text-green-900" role="status"><?= html_escape($this->session->flashdata('success')) ?></p><?php endif; ?>
<?php if ($error || validation_errors()): ?><p class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"><?= html_escape($error ?: strip_tags(validation_errors())) ?></p><?php endif; ?>
<div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
	<section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white">
		<div class="border-b border-[var(--line)] px-5 py-4"><h3 class="text-sm font-bold">Daftar kegiatan</h3></div>
		<div class="divide-y divide-[var(--line)]">
		<?php foreach ($events as $event): ?>
			<div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
				<div class="min-w-0"><a class="font-semibold text-[var(--ink)] hover:text-[var(--brand)]" href="<?= site_url('kegiatan/detail/' . $event['id']) ?>"><?= html_escape($event['name']) ?></a><p class="mt-1 text-xs text-[var(--muted)]"><?= (int) $event['participant_count'] ?> terdaftar · <?= (int) $event['attendance_count'] ?> hadir</p></div>
				<div class="flex items-center gap-2"><span class="rounded-full px-2.5 py-1 text-[10px] font-bold <?= $event['is_open'] ? 'bg-green-50 text-green-900' : 'bg-gray-100 text-gray-600' ?>"><?= $event['is_open'] ? 'Dibuka' : 'Ditutup' ?></span><a class="min-h-10 rounded-lg px-3 py-2 text-xs font-bold text-[var(--brand)] hover:bg-[var(--surface-muted)]" href="<?= site_url('kegiatan/detail/' . $event['id']) ?>">Kelola</a><?= form_open('kegiatan/status/' . $event['id'], array('class' => 'inline')) ?><button class="min-h-10 rounded-lg px-3 text-xs font-semibold text-[var(--muted)] hover:bg-[var(--page)]" type="submit"><?= $event['is_open'] ? 'Tutup' : 'Buka' ?></button><?= form_close() ?></div>
			</div>
		<?php endforeach; ?>
		</div>
	</section>
	<aside class="rounded-2xl border border-[var(--line)] bg-white p-5">
		<h3 class="text-sm font-bold">Tambah kegiatan</h3><p class="mb-5 mt-1 text-xs leading-5 text-[var(--muted)]">Contoh kegiatan awal sudah tersedia. Tambahkan rangkaian sesuai kebutuhan konferensi.</p>
		<?= form_open('kegiatan', array('class' => 'grid gap-3')) ?>
			<label class="text-xs font-bold" for="event-name">Nama kegiatan</label><input class="min-h-11 rounded-lg border border-[var(--line)] px-3 text-sm" id="event-name" name="name" value="<?= html_escape(set_value('name')) ?>" required maxlength="150">
			<label class="text-xs font-bold" for="event-description">Keterangan</label><textarea class="min-h-24 rounded-lg border border-[var(--line)] px-3 py-2 text-sm" id="event-description" name="description"><?= html_escape(set_value('description')) ?></textarea>
			<button class="mt-1 min-h-11 rounded-lg bg-[var(--brand)] px-4 text-xs font-bold text-white hover:bg-[var(--brand-strong)]" type="submit">Simpan kegiatan</button>
		<?= form_close() ?>
	</aside>
</div>
