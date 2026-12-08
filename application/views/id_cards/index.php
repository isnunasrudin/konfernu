<section class="mb-6">
	<a class="mb-3 inline-flex items-center gap-2 text-sm font-semibold text-[var(--brand)]" href="<?= site_url('kelompok') ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke Kelompok</a>
	<h2 class="text-3xl font-bold tracking-tight">ID Card · <?= html_escape($group['name']) ?></h2>
	<p class="mt-2 text-sm text-[var(--muted)]">Atur bingkai dan posisi elemen untuk setiap sisi kartu.</p>
</section>
<nav class="mb-5 flex flex-wrap gap-2" aria-label="Sisi kartu">
	<?php foreach (array('front' => 'Depan', 'back' => 'Belakang') as $key => $side_label): ?>
		<a class="inline-flex min-h-11 items-center rounded-xl border border-[var(--line)] px-4 text-sm font-bold <?= $key === $side ? 'bg-[var(--brand-soft)] text-[var(--brand)]' : 'bg-white' ?>" href="<?= site_url('id_card/index/' . (int) $group['id'] . ($key === 'back' ? '/back' : '')) ?>" <?= $key === $side ? 'aria-current="page"' : '' ?>><?= $side_label ?></a>
	<?php endforeach; ?>
</nav>
<?php foreach (array('success' => 'bg-green-50 text-green-900', 'error' => 'bg-red-50 text-red-900') as $key => $style): ?>
	<?php if ($message = $this->session->flashdata($key)): ?><p class="mb-4 rounded-xl p-4 text-sm <?= $style ?>" role="status"><?= html_escape($message) ?></p><?php endif; ?>
<?php endforeach; ?>
<?php if ($error): ?><p class="mb-4 rounded-xl bg-red-50 p-4 text-sm text-red-900" role="alert"><?= html_escape($error) ?></p><?php endif; ?>

<?= form_open_multipart($editor_route, array('id' => 'id-card-editor', 'class' => 'grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_minmax(20rem,26rem)]')) ?>
	<section class="rounded-2xl border border-[var(--line)] bg-white p-5">
		<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
			<h3 class="font-bold">Sisi <?= $side === 'back' ? 'belakang' : 'depan' ?></h3>
			<span class="text-xs text-[var(--muted)]">Data contoh</span>
		</div>
		<div class="mb-3 flex flex-wrap items-center gap-2 text-sm" id="id-card-tools" role="group" aria-label="Kontrol kanvas" <?= $template['frame'] ? '' : 'hidden' ?>>
			<button class="id-card-tool" type="button" data-card-tool="out" aria-label="Perkecil kanvas"><i class="fa-solid fa-minus" aria-hidden="true"></i></button>
			<output class="min-w-12 text-center tabular-nums" id="id-card-zoom">100%</output>
			<button class="id-card-tool" type="button" data-card-tool="in" aria-label="Perbesar kanvas"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
			<button class="id-card-tool" type="button" data-card-tool="reset">Reset tampilan</button>
			<button class="id-card-tool" type="button" data-card-tool="pan" aria-pressed="false"><i class="fa-solid fa-hand" aria-hidden="true"></i> Geser kanvas</button>
		</div>
		<div class="rounded-xl bg-[var(--surface-muted)]">
			<p id="id-card-placeholder" class="py-10 text-center text-sm text-[var(--muted)]" <?= $template['frame'] ? 'hidden' : '' ?>>Unggah gambar bingkai untuk mulai mengatur tulisan.</p>
			<div class="id-card-workspace" id="id-card-workspace" tabindex="0" role="region" aria-label="Kanvas ID Card" <?= $template['frame'] ? '' : 'hidden' ?>>
				<div class="id-card-canvas" id="id-card-canvas">
					<img class="id-card-frame" id="id-card-frame" <?php if ($template['frame']): ?>src="<?= site_url('id_card/frame/' . (int) $group['id'] . ($side === 'back' ? '/back' : '')) ?>"<?php endif; ?> alt="" draggable="false">
					<?php foreach ($template['fields'] as $key => $field): ?>
						<?php $preview_text = $field['preview_text'] ?? ''; ?>
						<button class="id-card-layer id-card-drag-label<?= $key === 'photo' ? ' id-card-photo' : ($key === 'qr' ? ' id-card-qr' : '') ?>" type="button" data-id-layer="<?= $key ?>" data-card-align="<?= html_escape($field['align']) ?>" aria-label="Atur <?= html_escape($field['label']) ?>" aria-controls="id-card-field-<?= $key ?>"
							style="--card-x:<?= (float) $field['x'] ?>%;--card-y:<?= (float) $field['y'] ?>%;--card-size:<?= (float) $field['size'] ?>cqw;--card-color:<?= html_escape($field['color']) ?>;--card-weight:<?= (int) $field['weight'] ?>"
							<?= $field['enabled'] ? '' : 'hidden' ?>>
							<?php if ($key === 'qr'): ?>
								<i class="fa-solid fa-qrcode" aria-hidden="true"></i>
							<?php else: ?>
								<span data-id-layer-text data-default-sample="<?= html_escape($field['sample']) ?>"><?= html_escape($preview_text !== '' ? $preview_text : $field['sample']) ?><?= $key === 'photo' ? ' 3:4' : '' ?></span>
							<?php endif; ?>
							<?php foreach (array('nw' => array(-1, -1), 'n' => array(0, -1), 'ne' => array(1, -1), 'w' => array(-1, 0), 'e' => array(1, 0), 'sw' => array(-1, 1), 's' => array(0, 1), 'se' => array(1, 1)) as $direction => $axis): ?>
								<span class="id-card-resize id-card-resize-<?= $direction ?>" data-resize-x="<?= $axis[0] ?>" data-resize-y="<?= $axis[1] ?>" aria-hidden="true"></span>
							<?php endforeach; ?>
						</button>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<p class="mt-4 text-sm text-[var(--muted)]">Gunakan Ctrl + scroll di kanvas untuk zoom. Tarik area kosong atau aktifkan Geser kanvas untuk menggeser tampilan. Pilih tulisan atau foto untuk membuka propertinya dan menampilkan pegangan ukuran.</p>
		<p class="mt-2 text-sm text-[var(--danger)]" id="id-card-preview-error" role="alert" hidden>Gambar tidak dapat ditampilkan. Pilih bingkai PNG atau JPG yang valid.</p>
	</section>

	<section class="grid gap-4 rounded-2xl border border-[var(--line)] bg-white p-5">
		<h3 class="font-bold">Pengaturan template</h3>
		<label class="grid gap-2 text-sm font-semibold">Bingkai PNG atau JPG
			<input class="w-full rounded-xl border border-[var(--line)] p-2 text-sm" type="file" name="frame" id="id-card-upload" accept="image/png,image/jpeg" <?= $template['frame'] ? '' : 'required' ?>>
		</label>
		<?php if ($side === 'front'): ?>
			<label class="grid gap-2 text-sm font-semibold">Lebar PDF (mm)
				<input class="min-h-11 w-full rounded-xl border border-[var(--line)] px-3" type="number" name="print_width" min="30" max="200" step="0.01" required value="<?= (float) $template['print_width'] ?>">
			</label>
			<p class="text-xs text-[var(--muted)]">Tinggi PDF mengikuti rasio bingkai depan.</p>
		<?php else: ?>
			<p class="text-xs text-[var(--muted)]">Gunakan rasio bingkai yang sama dengan sisi depan agar kedua sisi memenuhi halaman PDF.</p>
		<?php endif; ?>
		<?php foreach ($template['fields'] as $key => $field): ?>
			<?php $is_text = $key !== 'photo' && $key !== 'qr'; ?>
			<details class="rounded-xl border border-[var(--line)]" id="id-card-field-<?= $key ?>" name="id-card-properties" data-id-field="<?= $key ?>" <?= $key === 'name' ? 'open' : '' ?>>
				<summary class="cursor-pointer px-4 py-3 text-sm font-bold"><?= html_escape($field['label']) ?></summary>
				<div class="grid grid-cols-2 gap-3 border-t border-[var(--line)] px-4 py-3 text-xs font-semibold">
					<label class="col-span-2 flex items-center gap-2"><input name="fields[<?= $key ?>][enabled]" data-prop="enabled" type="checkbox" value="1" <?= $field['enabled'] ? 'checked' : '' ?>> Tampilkan <?= $key === 'photo' ? 'foto' : ($key === 'qr' ? 'QR presensi' : 'tulisan') ?></label>
					<?php if ($is_text): ?>
						<label class="col-span-2 grid gap-1">Teks contoh
							<input class="min-h-10 w-full rounded-lg border border-[var(--line)] px-2" type="text" name="fields[<?= $key ?>][preview_text]" data-prop="preview_text" maxlength="190" placeholder="<?= html_escape($field['sample']) ?>" value="<?= html_escape($field['preview_text'] ?? '') ?>">
						</label>
					<?php endif; ?>
					<?php if ($key === 'name'): ?>
						<label class="col-span-2 grid gap-1">Maksimal karakter nama
							<input class="min-h-10 w-full rounded-lg border border-[var(--line)] px-2" type="number" name="fields[name][max_chars]" data-prop="max_chars" min="1" max="190" step="1" placeholder="Tanpa batas" value="<?= html_escape($field['max_chars'] ?? '') ?>">
							<span class="font-normal text-[var(--muted)]">Kosongkan untuk nama lengkap. Spasi dan titik ikut dihitung.</span>
						</label>
					<?php endif; ?>
					<?php foreach (array('x' => 'X (%)', 'y' => 'Y (%)', 'size' => 'Ukuran (% lebar kartu)') as $property => $label): ?>
						<label class="grid gap-1"><?= $label ?>
							<input class="min-h-10 w-full rounded-lg border border-[var(--line)] px-2" type="number" name="fields[<?= $key ?>][<?= $property ?>]" data-prop="<?= $property ?>" min="0" <?= $property === 'size' ? 'step="any"' : 'max="95" step="0.01"' ?> required value="<?= (float) $field[$property] ?>">
						</label>
					<?php endforeach; ?>
					<?php if ($is_text): ?>
					<label class="grid gap-1">Warna teks
						<input class="h-10 w-full rounded-lg border border-[var(--line)]" type="color" name="fields[<?= $key ?>][color]" data-prop="color" value="<?= html_escape($field['color']) ?>">
					</label>
					<label class="col-span-2 grid gap-1">Perataan tulisan
						<select class="min-h-10 rounded-lg border border-[var(--line)] px-2" name="fields[<?= $key ?>][align]" data-prop="align">
							<?php foreach (array('left' => 'Rata kiri', 'center' => 'Tengah', 'right' => 'Rata kanan') as $align => $label): ?>
								<option value="<?= $align ?>" <?= $field['align'] === $align ? 'selected' : '' ?>><?= $label ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label class="col-span-2 grid gap-1">Ketebalan
						<select class="min-h-10 rounded-lg border border-[var(--line)] px-2" name="fields[<?= $key ?>][weight]" data-prop="weight">
							<option value="500" <?= (int) $field['weight'] === 500 ? 'selected' : '' ?>>Sedang</option>
							<option value="700" <?= (int) $field['weight'] === 700 ? 'selected' : '' ?>>Tebal</option>
						</select>
					</label>
					<?php endif; ?>
				</div>
			</details>
		<?php endforeach; ?>
		<button class="min-h-11 rounded-xl bg-[var(--brand)] px-4 text-sm font-bold text-white" type="submit">Simpan template</button>
	</section>
<?= form_close() ?>

<section class="mt-5 rounded-2xl border border-[var(--line)] bg-white p-5">
	<h3 class="font-bold">Unduh ID Card</h3>
	<p class="mt-2 text-sm text-[var(--muted)]">Pilih delegasi atau satu kelompok untuk mengunduh ID Card partisipan aktif.</p>
	<?= form_open('id_card/cetak/' . (int) $group['id'], array('class' => 'mt-4 flex flex-wrap items-end gap-3')) ?>
		<?php if ($delegations): ?>
		<label class="grid gap-2 text-sm font-semibold">Delegasi
			<select class="min-h-11 rounded-xl border border-[var(--line)] px-3" name="delegation_id">
				<option value="">Semua delegasi</option>
				<?php foreach ($delegations as $delegation): ?><option value="<?= (int) $delegation['id'] ?>"><?= html_escape($delegation['name']) ?></option><?php endforeach; ?>
			</select>
		</label>
		<?php endif; ?>
		<?php if ($back_ready): ?>
			<label class="grid gap-2 text-sm font-semibold">Sisi kartu
				<select class="min-h-11 rounded-xl border border-[var(--line)] px-3" name="sides">
					<option value="both">Depan dan belakang</option>
					<option value="front">Depan saja</option>
				</select>
			</label>
		<?php endif; ?>
		<button class="min-h-11 rounded-xl bg-[var(--brand)] px-4 text-sm font-bold text-white disabled:opacity-50" type="submit" <?= $front_ready ? '' : 'disabled' ?>>Pratinjau ID Card</button>
	<?= form_close() ?>
</section>
<script src="<?= base_url('assets/js/id-card.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/id-card.js') ?>" defer></script>
