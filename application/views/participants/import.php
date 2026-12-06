<section id="participant-import" class="mb-5 rounded-2xl border border-[var(--line)] bg-white p-5" aria-labelledby="import-title" hidden>
	<h3 id="import-title" class="mb-4 font-bold">Impor partisipan</h3>
	<?= form_open('partisipan/import_preview', array('id' => 'participant-import-upload', 'class' => 'space-y-4', 'data-save-url' => site_url('partisipan/import_save'),
		'data-worker-url' => base_url('assets/js/participant-spreadsheet-worker.js') . '?v=' . filemtime(FCPATH . 'assets/js/participant-spreadsheet-worker.js'))) ?>
		<div class="grid gap-4 md:grid-cols-2">
			<label class="grid gap-2 text-sm font-semibold">Kelompok
				<select name="group_id" class="min-h-11 w-full rounded-lg border border-[var(--line)] bg-white px-3" required>
					<?php foreach ($groups as $group): ?>
						<option value="<?= (int) $group['id'] ?>" data-kind="<?= html_escape($group['kind']) ?>"><?= html_escape($group['name']) ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label class="grid min-w-0 gap-2 text-sm font-semibold">File Excel
				<input id="participant-import-file" type="file" accept=".xls,.xlsx" class="min-h-11 min-w-0 rounded-lg border border-[var(--line)] px-2 py-2 text-sm font-normal" required>
			</label>
		</div>
		<p id="participant-import-format" class="text-sm text-[var(--muted)]"></p>
		<p id="participant-import-error" class="text-sm text-[var(--danger)]" role="alert"></p>
		<div class="flex flex-wrap gap-3">
			<button id="participant-import-template" type="button" class="min-h-11 rounded-lg border border-[var(--line)] px-4 text-sm font-bold disabled:opacity-60">Unduh template .xls</button>
			<button class="min-h-11 rounded-lg bg-[var(--brand)] px-4 text-sm font-bold text-white disabled:opacity-60" type="submit">Pratinjau data</button>
		</div>
	<?= form_close() ?>
</section>
<dialog id="participant-import-preview" class="m-auto max-h-[calc(100dvh-1.5rem)] w-[calc(100%-1.5rem)] max-w-4xl overflow-hidden rounded-2xl border border-[var(--line)] bg-white p-0 text-[var(--ink)] shadow-2xl backdrop:bg-[var(--forest)]/65" aria-labelledby="participant-import-preview-title">
	<form class="flex max-h-[calc(100dvh-2rem)] flex-col" id="participant-import-edit">
		<header class="flex shrink-0 items-center justify-between gap-3 border-b border-[var(--line)] px-4 py-3 sm:px-6">
			<div>
				<h3 id="participant-import-preview-title" class="text-lg font-bold">Pratinjau impor</h3>
				<p id="participant-import-count" class="text-sm text-[var(--muted)]" aria-live="polite"></p>
			</div>
			<button type="button" data-import-close class="grid size-11 shrink-0 place-items-center rounded-lg border border-[var(--line)]" aria-label="Tutup pratinjau" autofocus><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
		</header>
		<div id="participant-import-rows" class="min-h-0 flex-1 space-y-3 overflow-y-auto overscroll-contain bg-[var(--page)] px-4 py-4 sm:px-6"></div>
		<footer class="shrink-0 border-t border-[var(--line)] px-4 py-3 sm:px-6">
			<p id="participant-import-save-error" class="mb-2 text-sm text-[var(--danger)]" role="alert" hidden></p>
			<div class="flex flex-wrap justify-end gap-2">
				<button type="button" data-import-close class="min-h-11 rounded-lg border border-[var(--line)] px-4 text-sm font-bold">Batal</button>
				<button type="submit" class="min-h-11 rounded-lg bg-[var(--brand)] px-4 text-sm font-bold text-white disabled:opacity-60">Simpan impor</button>
			</div>
		</footer>
	</form>
</dialog>
<script src="<?= base_url('assets/js/participant-import.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/participant-import.js') ?>" defer></script>
