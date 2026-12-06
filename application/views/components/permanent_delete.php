<dialog id="permanent-delete-dialog" class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-[var(--line)] bg-white p-5 text-[var(--ink)] shadow-2xl backdrop:bg-[var(--forest)]/65 sm:p-6" aria-labelledby="permanent-delete-title">
	<h3 id="permanent-delete-title" class="text-lg font-bold"><?= html_escape($dialog_title) ?></h3>
	<p class="mt-2 break-words text-sm font-semibold" id="permanent-delete-name"></p>
	<p class="mt-2 text-sm leading-6 text-[var(--muted)]"><span id="permanent-delete-description"></span> Tindakan ini tidak bisa dipulihkan.</p>
	<?= form_open($return_route, array('id' => 'permanent-delete-form', 'class' => 'mt-5 space-y-4')) ?>
		<label class="grid gap-2 text-sm font-semibold" for="permanent-delete-confirmation">Ketik HAPUS untuk melanjutkan
			<input id="permanent-delete-confirmation" class="min-h-11 w-full rounded-lg border border-[var(--line)] px-3 font-normal" type="text" name="confirmation" pattern="HAPUS" autocomplete="off" required>
		</label>
		<div class="flex flex-wrap justify-end gap-2">
			<button type="button" id="cancel-permanent-delete" class="min-h-11 rounded-lg border border-[var(--line)] px-4 text-sm font-bold">Batal</button>
			<button type="submit" class="min-h-11 rounded-lg bg-[var(--danger)] px-4 text-sm font-bold text-white disabled:opacity-60" disabled>Hapus permanen</button>
		</div>
	<?= form_close() ?>
</dialog>
<script>
(function () {
	const dialog = document.getElementById('permanent-delete-dialog');
	const form = document.getElementById('permanent-delete-form');
	const input = document.getElementById('permanent-delete-confirmation');
	const submit = form.querySelector('button[type="submit"]');
	document.querySelectorAll('[data-permanent-delete]').forEach(function (button) {
		button.addEventListener('click', function () {
			form.reset();
			form.action = button.dataset.permanentDelete;
			document.getElementById('permanent-delete-name').textContent = button.dataset.recordName;
			document.getElementById('permanent-delete-description').textContent = button.dataset.deleteDetail;
			submit.disabled = true;
			dialog.showModal();
			input.focus();
		});
	});
	input.addEventListener('input', function () { submit.disabled = input.value !== 'HAPUS'; });
	document.getElementById('cancel-permanent-delete').addEventListener('click', function () { dialog.close(); });
	form.addEventListener('submit', function () { submit.disabled = true; });
}());
</script>
