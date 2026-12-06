<?php
$width = (float) $template['print_width'];
$height = round($width * (int) $template['height'] / max(1, (int) $template['width']), 2);
?>
<style>
	@page { size: <?= $width ?>mm <?= $height ?>mm; margin: 0; }
	.id-card-output { width: <?= $width ?>mm; }
	@media print {
		html, body { margin: 0; padding: 0; background: white; }
		.id-card-sheet { display: block !important; margin: 0 !important; padding: 0 !important; }
		.id-card-toolbar { display: none !important; }
		.id-card-output { margin: 0; break-inside: avoid; }
		.id-card-output:not(:last-child) { break-after: page; }
	}
</style>
<header class="id-card-toolbar border-b border-[var(--line)] bg-white">
	<div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-4">
		<div>
			<a class="text-sm font-semibold text-[var(--brand)]" href="<?= site_url('id_card/index/' . (int) $group['id']) ?>">Kembali ke editor</a>
			<h1 class="mt-1 text-xl font-bold">Cetak <?= count($participants) ?> ID Card</h1>
			<p class="mt-1 text-sm text-[var(--muted)]">Satu kartu per halaman · <?= $width ?> × <?= $height ?> mm. Gunakan skala 100% untuk mempertahankan ukuran.</p>
		</div>
		<button class="min-h-11 rounded-xl bg-[var(--brand)] px-4 text-sm font-bold text-white disabled:opacity-50" id="print-id-cards" type="button" disabled><i class="fa-solid fa-print" aria-hidden="true"></i> Cetak / simpan PDF</button>
		<p class="w-full text-sm text-[var(--danger)]" id="print-frame-error" role="alert" hidden>Gambar bingkai atau foto tidak dapat dimuat.</p>
	</div>
</header>
<main class="id-card-sheet mx-auto flex max-w-5xl flex-wrap items-start justify-center gap-6 p-5">
	<?php foreach ($participants as $participant): ?>
		<?php $values = array(
			'name' => $participant['card_name'],
			'title' => $participant['title'],
			'address' => $participant['address'],
			'delegation' => $participant['delegation_name'],
			'group' => $participant['group_name']
		); ?>
		<article class="id-card-canvas id-card-output" aria-label="ID Card <?= html_escape($participant['name']) ?>">
			<img class="id-card-frame" src="<?= site_url('id_card/frame/' . (int) $group['id']) ?>" width="<?= (int) $template['width'] ?>" height="<?= (int) $template['height'] ?>" alt="">
			<?php foreach ($template['fields'] as $key => $field): ?>
				<?php if ($key === 'photo'): ?>
					<?php if ($field['enabled'] && $participant['photo_path']): ?>
						<img class="id-card-layer id-card-photo" src="<?= site_url('partisipan/foto/' . (int) $participant['id']) ?>" alt="" style="--card-x:<?= (float) $field['x'] ?>%;--card-y:<?= (float) $field['y'] ?>%;--card-size:<?= (float) $field['size'] ?>cqw">
					<?php endif; ?>
					<?php continue; ?>
				<?php endif; ?>
				<?php if ( ! $field['enabled'] || ($values[$key] ?? '') === '') continue; ?>
				<p class="id-card-layer" data-card-align="<?= html_escape($field['align']) ?>" style="--card-x:<?= (float) $field['x'] ?>%;--card-y:<?= (float) $field['y'] ?>%;--card-size:<?= (float) $field['size'] ?>cqw;--card-color:<?= html_escape($field['color']) ?>;--card-weight:<?= (int) $field['weight'] ?>"><?= html_escape($values[$key]) ?></p>
			<?php endforeach; ?>
		</article>
	<?php endforeach; ?>
</main>
<script>
(function () {
	const printButton = document.getElementById('print-id-cards');
	const frames = Array.from(document.querySelectorAll('.id-card-output img'));
	Promise.all(frames.map(function (image) {
		if (image.complete) return image.naturalWidth > 0;
		return new Promise(function (resolve) {
			image.addEventListener('load', function () { resolve(true); }, { once: true });
			image.addEventListener('error', function () { resolve(false); }, { once: true });
		});
	})).then(function (loaded) {
		if (loaded.every(Boolean)) printButton.disabled = false;
		else document.getElementById('print-frame-error').hidden = false;
	});
	printButton.addEventListener('click', async function () {
		if (document.fonts) await document.fonts.ready;
		window.print();
	});
}());
</script>
