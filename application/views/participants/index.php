<section class="mb-7 flex flex-wrap items-end justify-between gap-4">
	<div><p class="mb-2 text-[10px] font-bold uppercase tracking-[.14em] text-[var(--brand)]">Data konferensi</p><h2 class="text-3xl font-semibold tracking-[-.06em]">Partisipan</h2><p class="mt-2 text-sm text-[var(--muted)]">Kelola peserta dan tamu undangan.</p></div>
	<?php if ( ! $archived): ?><div class="flex flex-wrap gap-2">
		<button id="open-participant-import" type="button" aria-expanded="false" aria-controls="participant-import" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-[var(--line)] bg-white px-4 text-sm font-bold hover:bg-[var(--page)]"><i class="fa-solid fa-file-excel" aria-hidden="true"></i> Impor Excel</button>
		<a href="<?= site_url('partisipan/create') ?>" class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-[var(--brand)] px-4 text-sm font-bold text-white hover:bg-[var(--brand-strong)]"><i class="fa-solid fa-plus" aria-hidden="true"></i>Tambah partisipan</a>
	</div><?php endif; ?>
</section>
<div id="participant-feedback" data-user-id="<?= (int) $current_user['id'] ?>" data-archived="<?= $archived ? '1' : '0' ?>">
	<?php $success = $this->session->flashdata('success'); $error = $this->session->flashdata('error'); ?>
	<p class="mb-4 rounded-xl bg-green-50 px-4 py-3 text-sm text-green-900" role="status" <?= $success ? '' : 'hidden' ?>><?= html_escape($success ?? '') ?></p>
	<p class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-900" role="alert" <?= $error ? '' : 'hidden' ?>><?= html_escape($error ?? '') ?></p>
</div>
<script>
(function () {
	const feedback = document.getElementById('participant-feedback');
	const url = new URL(window.location.href);
	const key = 'participant-filters:' + url.pathname + ':' + feedback.dataset.userId + ':' + feedback.dataset.archived;
	const feedbackKey = key + ':feedback';
	const fields = ['q', 'group_id'];
	const messages = Array.from(feedback.querySelectorAll('p'));

	try {
		if (url.searchParams.has('reset_filter')) {
			sessionStorage.removeItem(key);
			sessionStorage.removeItem(feedbackKey);
			url.searchParams.delete('reset_filter');
			window.history.replaceState(window.history.state, '', url);
			return;
		}

		if (fields.some(function (field) { return url.searchParams.has(field); })) {
			const filters = new URLSearchParams();
			fields.forEach(function (field) {
				const value = url.searchParams.get(field);
				if (value) filters.set(field, value);
			});
			if (filters.toString()) sessionStorage.setItem(key, filters.toString());
			else sessionStorage.removeItem(key);

			const pending = sessionStorage.getItem(feedbackKey);
			sessionStorage.removeItem(feedbackKey);
			if (pending) {
				JSON.parse(pending).forEach(function (message, index) {
					if (message && messages[index].hidden) {
						messages[index].textContent = message;
						messages[index].hidden = false;
					}
				});
			}
			return;
		}

		const saved = sessionStorage.getItem(key);
		if (!saved) return;
		const currentMessages = messages.map(function (message) { return message.textContent; });
		if (currentMessages.some(Boolean)) sessionStorage.setItem(feedbackKey, JSON.stringify(currentMessages));
		new URLSearchParams(saved).forEach(function (value, field) {
			if (fields.includes(field)) url.searchParams.set(field, value);
		});
		window.location.replace(url);
	} catch (error) {
		// Filtering through the URL remains available when browser storage is disabled.
	}
}());
</script>
<?php if ( ! $archived) $this->load->view('participants/import', array('groups' => $groups)); ?>
<section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white">
	<nav class="flex flex-wrap gap-2 border-b border-[var(--line)] px-4 py-3" aria-label="Daftar partisipan">
		<a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-bold <?= $archived ? 'text-[var(--muted)] hover:bg-[var(--page)]' : 'bg-[var(--brand-soft)] text-[var(--brand)]' ?>" href="<?= site_url('partisipan') ?>" <?= ! $archived ? 'aria-current="page"' : '' ?>>Daftar partisipan</a>
		<a class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-bold <?= $archived ? 'bg-[var(--brand-soft)] text-[var(--brand)]' : 'text-[var(--muted)] hover:bg-[var(--page)]' ?>" href="<?= site_url('partisipan') ?>?arsip=1" <?= $archived ? 'aria-current="page"' : '' ?>>Arsip</a>
	</nav>
	<form method="get" class="flex flex-wrap gap-3 border-b border-[var(--line)] p-4">
		<?php if ($archived): ?><input type="hidden" name="arsip" value="1"><?php endif; ?>
		<label class="sr-only" for="q">Cari partisipan</label><input class="min-h-11 min-w-48 flex-1 rounded-lg border border-[var(--line)] px-3 text-sm" id="q" name="q" type="search" value="<?= html_escape($search) ?>" placeholder="Cari nama, klasifikasi, atau UID NFC">
		<label class="sr-only" for="group-id">Klasifikasi</label>
		<select class="min-h-11 rounded-lg border border-[var(--line)] bg-white px-3 text-sm" id="group-id" name="group_id">
			<option value="">Semua klasifikasi</option>
			<?php foreach ($groups as $group): ?>
				<option value="<?= (int) $group['id'] ?>" <?= $group_id === (int) $group['id'] ? 'selected' : '' ?>><?= html_escape($group['name']) ?></option>
			<?php endforeach; ?>
		</select>
		<button class="min-h-11 rounded-lg bg-[var(--brand)] px-4 text-sm font-bold text-white hover:bg-[var(--brand-strong)]" type="submit"><i class="fa-solid fa-magnifying-glass mr-2" aria-hidden="true"></i>Cari</button>
		<?php if ($search !== '' || $group_id): ?>
			<a class="inline-flex min-h-11 items-center px-3 text-sm font-semibold text-[var(--brand)]" href="<?= site_url('partisipan') ?>?<?= $archived ? 'arsip=1&amp;' : '' ?>reset_filter=1">Reset</a>
		<?php endif; ?>
	</form>
	<?php if ( ! $archived && $participants): ?>
		<?= form_open('id_card/cetak', array('id' => 'participant-card-batch', 'class' => 'flex flex-wrap items-center gap-3 border-b border-[var(--line)] px-4 py-3')) ?>
			<input type="hidden" name="participant_ids" value="">
			<label class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold">
				<input class="size-4 accent-[var(--brand)]" type="checkbox" id="participant-card-select-all">
				Pilih semua yang tampil
			</label>
			<span class="text-sm text-[var(--muted)]" id="participant-card-selection-count" role="status">0 dipilih</span>
			<label class="sr-only" for="participant-card-sides">Sisi kartu</label>
			<select class="min-h-11 rounded-lg border border-[var(--line)] bg-white px-3 text-sm" id="participant-card-sides" name="sides">
				<option value="both">Depan dan belakang jika tersedia</option>
				<option value="front">Depan saja</option>
			</select>
			<button class="min-h-11 rounded-lg bg-[var(--brand)] px-4 text-sm font-bold text-white disabled:opacity-50" type="submit" disabled><i class="fa-solid fa-id-card mr-2" aria-hidden="true"></i>Pratinjau unduhan ID Card</button>
		<?= form_close() ?>
	<?php endif; ?>
	<?php if ($search !== '' || $group_id): ?>
		<p class="border-b border-[var(--line)] px-5 py-3 text-sm text-[var(--muted)]"><?= count($participants) ?> partisipan ditemukan</p>
	<?php endif; ?>
	<div class="overflow-x-auto">
		<table class="w-full min-w-[960px] text-left text-sm">
			<thead class="bg-[var(--surface-muted)] text-[11px] uppercase tracking-wide text-[var(--muted)]"><tr><?php if ( ! $archived): ?><th class="px-4 py-3 font-bold" scope="col">Pilih</th><?php endif; ?><th class="px-5 py-3 font-bold">Nama</th><th class="px-5 py-3 font-bold">Klasifikasi</th><th class="px-5 py-3 font-bold">Jabatan / Alamat</th><th class="px-5 py-3 font-bold">Delegasi</th><th class="px-5 py-3 font-bold">Status</th><th class="px-5 py-3 font-bold">Kartu / QR</th><th class="px-5 py-3"><span class="sr-only">Aksi</span></th></tr></thead>
			<tbody class="divide-y divide-[var(--line)]">
			<?php foreach ($participants as $person): ?>
				<tr class="hover:bg-[var(--surface)]">
					<?php if ( ! $archived): ?>
						<td class="px-4 py-4">
							<?php if ($person['is_active']): ?><input class="size-4 accent-[var(--brand)]" type="checkbox" data-participant-card-id="<?= (int) $person['id'] ?>" aria-label="Pilih <?= html_escape($person['name']) ?> untuk unduhan ID Card"><?php endif; ?>
						</td>
					<?php endif; ?>
					<td class="px-5 py-4 font-semibold"><?= html_escape($person['name']) ?></td>
					<td class="px-5 py-4"><?= html_escape($person['group_name']) ?></td>
					<td class="max-w-64 px-5 py-4 text-[var(--muted)]"><?= html_escape($person['kind'] !== 'guest' ? ($person['title'] ?: '—') : ($person['address'] ?: '—')) ?></td>
					<td class="px-5 py-4"><?= html_escape($person['delegation_name'] ?: '—') ?></td>
					<td class="px-5 py-4"><span class="rounded-full px-2.5 py-1 text-xs <?= $person['is_active'] ? 'bg-green-50 text-green-900' : 'bg-gray-100 text-gray-600' ?>"><?= $archived ? 'Diarsipkan' : ($person['is_active'] ? 'Aktif' : 'Nonaktif') ?></span></td>
					<td class="px-5 py-4">
						<?php $is_nfc = $person['kind'] === 'participant'; $credential_id = (int) $person['credential_id']; ?>
						<p class="inline-flex items-center gap-2 rounded-full px-2.5 py-1 text-xs font-semibold <?= $credential_id ? 'bg-[var(--brand-soft)] text-[var(--brand)]' : 'bg-[var(--surface-muted)] text-[var(--muted)]' ?>">
							<i class="fa-solid <?= $is_nfc ? 'fa-id-card' : 'fa-qrcode' ?>" aria-hidden="true"></i>
							<?= $is_nfc ? ($credential_id ? 'UID ' . html_escape($person['nfc_uid'] ?? $person['nfc_web_uid']) : 'Belum ada kartu NFC') : ($credential_id ? 'QR aktif' : 'Belum ada QR') ?>
						</p>
					</td>
					<td class="px-5 py-4 text-right">
						<?php if ($archived): ?>
							<?= form_open('partisipan/pulihkan/' . (int) $person['id']) ?>
								<button class="min-h-11 rounded-lg border border-[var(--line)] px-3 text-xs font-bold text-[var(--brand)] hover:bg-[var(--page)]" type="submit">Pulihkan</button>
							<?= form_close() ?>
							<button type="button" class="mt-1 min-h-11 rounded-lg px-3 text-xs font-bold text-[var(--danger)] hover:bg-red-50"
								data-permanent-delete="<?= html_escape(site_url('partisipan/hapus_permanen/' . (int) $person['id'])) ?>"
								data-record-name="<?= html_escape($person['name']) ?>"
								data-delete-detail="Data partisipan, kartu NFC atau QR, daftar kepesertaan, presensi, foto, dan surat mandatnya akan dihapus.">Hapus permanen</button>
						<?php else: ?>
						<?php $actions_id = 'participant-actions-' . (int) $person['id']; ?>
						<button class="inline-flex min-h-11 items-center gap-2 rounded-lg border border-[var(--line)] bg-white px-3 text-sm font-semibold hover:bg-[var(--surface-muted)]" type="button" popovertarget="<?= $actions_id ?>" aria-label="Aksi untuk <?= html_escape($person['name']) ?>">
							Aksi <i class="fa-solid fa-chevron-down text-[10px]" aria-hidden="true"></i>
						</button>
						<div class="participant-actions m-0 w-60 overflow-auto rounded-xl border border-[var(--line)] bg-white p-1.5 text-left text-sm text-[var(--ink)] shadow-[0_12px_30px_rgba(0,72,75,.15)]" id="<?= $actions_id ?>" popover>
							<p class="px-3 pb-1 pt-2 text-xs font-semibold text-[var(--muted)]">Partisipan</p>
							<a href="<?= site_url('partisipan/edit/' . $person['id']) ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i> Ubah data</a>
							<?php if ($person['is_active']): ?>
								<?= form_open('id_card/cetak/' . (int) $person['group_id']) ?>
									<input type="hidden" name="participant_id" value="<?= (int) $person['id'] ?>">
									<button type="submit"><i class="fa-solid fa-id-badge" aria-hidden="true"></i> Buat ID Card</button>
								<?= form_close() ?>
							<?php endif; ?>
							<?= form_open('partisipan/status/' . $person['id']) ?>
								<button type="submit"><i class="fa-solid <?= $person['is_active'] ? 'fa-user-slash' : 'fa-user-check' ?>" aria-hidden="true"></i> <?= $person['is_active'] ? 'Nonaktifkan partisipan' : 'Aktifkan partisipan' ?></button>
							<?= form_close() ?>
							<?php if ($person['is_active'] || $credential_id): ?>
								<p class="mt-1 border-t border-[var(--line)] px-3 pb-1 pt-2 text-xs font-semibold text-[var(--muted)]"><?= $is_nfc ? 'Kartu NFC' : 'Kode QR' ?></p>
								<?php if ($person['is_active'] && $is_nfc): ?>
									<a href="<?= site_url('kartu/nfc/' . $person['id']) ?>"><i class="fa-solid fa-id-card" aria-hidden="true"></i> <?= $credential_id ? 'Ganti kartu' : 'Daftarkan NFC' ?></a>
									<?php if ($credential_id): ?>
										<a href="<?= site_url('kartu/publik/' . $credential_id) ?>"><i class="fa-solid fa-link" aria-hidden="true"></i> Halaman publik / NDEF</a>
									<?php endif; ?>
								<?php elseif ($person['is_active']): ?>
									<?php if ($person['can_print_qr']): ?>
										<a href="<?= site_url('kartu/cetak_qr/' . (int) $person['id']) ?>"><i class="fa-solid fa-print" aria-hidden="true"></i> Cetak QR</a>
									<?php endif; ?>
									<?= form_open('kartu/qr/' . $person['id'], $credential_id ? array('onsubmit' => "return confirm('Terbitkan QR baru? QR sebelumnya tidak dapat digunakan lagi.')") : array()) ?>
										<button type="submit"><i class="fa-solid fa-qrcode" aria-hidden="true"></i> <?= $credential_id ? 'Terbitkan ulang QR' : 'Terbitkan QR' ?></button>
									<?= form_close() ?>
								<?php endif; ?>
								<?php if ($credential_id): ?>
									<?= form_open('kartu/revoke/' . $credential_id, array('onsubmit' => "return confirm('Cabut kredensial ini? Kredensial tidak dapat digunakan lagi untuk presensi.')")) ?>
										<button class="text-[var(--danger)]" type="submit"><i class="fa-solid fa-ban" aria-hidden="true"></i> <?= $is_nfc ? 'Cabut kartu' : 'Cabut QR' ?></button>
									<?= form_close() ?>
								<?php endif; ?>
							<?php endif; ?>
							<?= form_open('partisipan/hapus/' . (int) $person['id'], array('class' => 'mt-1 border-t border-[var(--line)] pt-1', 'onsubmit' => "return confirm('Pindahkan partisipan ini ke arsip? Riwayat presensi tetap tersimpan.')")) ?>
								<button class="text-[var(--danger)]" type="submit"><i class="fa-solid fa-box-archive" aria-hidden="true"></i> Hapus partisipan</button>
							<?= form_close() ?>
						</div>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
			<?php if (empty($participants)): ?><tr><td class="px-5 py-14 text-center text-sm text-[var(--muted)]" colspan="<?= $archived ? 7 : 8 ?>"><?= $search !== '' || $group_id ? 'Tidak ada partisipan yang cocok. Coba kata kunci lain atau reset filter.' : ($archived ? 'Belum ada partisipan di arsip.' : 'Belum ada partisipan.') ?></td></tr><?php endif; ?>
			</tbody>
		</table>
	</div>
</section>
<?php if ($archived && $participants) $this->load->view('components/permanent_delete', array(
	'dialog_title' => 'Hapus partisipan permanen?', 'return_route' => 'partisipan'
)); ?>

<script>
(function () {
	const form = document.getElementById('participant-card-batch');
	if (!form) return;
	const boxes = Array.from(document.querySelectorAll('[data-participant-card-id]'));
	const all = document.getElementById('participant-card-select-all');
	const count = document.getElementById('participant-card-selection-count');
	const submit = form.querySelector('button[type="submit"]');
	const updateSelection = function () {
		const selected = boxes.filter(function (box) { return box.checked; });
		form.elements.participant_ids.value = selected.map(function (box) { return box.dataset.participantCardId; }).join(',');
		count.textContent = selected.length + ' dipilih';
		submit.disabled = selected.length === 0;
		all.checked = selected.length > 0 && selected.length === boxes.length;
		all.indeterminate = selected.length > 0 && selected.length < boxes.length;
	};
	all.disabled = boxes.length === 0;
	all.addEventListener('change', function () {
		boxes.forEach(function (box) { box.checked = all.checked; });
		updateSelection();
	});
	boxes.forEach(function (box) { box.addEventListener('change', updateSelection); });
	window.addEventListener('pageshow', updateSelection);
	updateSelection();
}());

document.querySelectorAll('button[popovertarget^="participant-actions-"]').forEach(function (trigger) {
	const panel = document.getElementById(trigger.getAttribute('popovertarget'));
	panel.addEventListener('beforetoggle', function (event) {
		if (event.newState !== 'open') return;
		const edge = trigger.getBoundingClientRect();
		const below = window.innerHeight - edge.bottom - 16;
		const above = edge.top - 16;
		const openAbove = below < 280 && above > below;
		panel.style.left = Math.max(8, edge.right - Math.min(240, window.innerWidth - 16)) + 'px';
		panel.style.maxHeight = (openAbove ? above : below) + 'px';
		panel.style.top = openAbove ? 'auto' : (edge.bottom + 8) + 'px';
		panel.style.bottom = openAbove ? (window.innerHeight - edge.top + 8) + 'px' : 'auto';
	});
});
function closeParticipantActions(event) {
	const panel = document.querySelector('.participant-actions:popover-open');
	if (panel && (!(event.target instanceof Node) || !panel.contains(event.target))) panel.hidePopover();
}
window.addEventListener('scroll', closeParticipantActions, true);
window.addEventListener('resize', closeParticipantActions);
</script>
