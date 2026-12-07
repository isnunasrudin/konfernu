<?php
$width = (float) $template['print_width'];
$image_width = (int) $template['width'];
$image_height = (int) $template['height'];
$batch = count($participants) > 1;
?>
<style>
	.id-card-output { width: <?= $width ?>mm; flex: none; }
</style>
<header class="id-card-toolbar border-b border-[var(--line)] bg-white">
	<div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-4">
		<div>
			<a class="text-sm font-semibold text-[var(--brand)]" href="<?= site_url('id_card/index/' . (int) $group['id']) ?>">Kembali ke editor</a>
			<h1 class="mt-1 text-xl font-bold">Pratinjau <?= count($participants) ?> ID Card</h1>
			<p class="mt-1 text-sm text-[var(--muted)]">PNG · <?= $image_width ?> × <?= $image_height ?> piksel per kartu</p>
		</div>
		<button class="min-h-11 rounded-xl bg-[var(--brand)] px-4 text-sm font-bold text-white disabled:opacity-50" id="download-id-cards" type="button" data-width="<?= $image_width ?>" data-height="<?= $image_height ?>" <?= $missing_qr ? 'disabled' : '' ?>><i class="fa-solid fa-download" aria-hidden="true"></i> <?= $batch ? 'Unduh semua (ZIP)' : 'Unduh PNG' ?></button>
		<?php if ($missing_qr): ?>
			<p class="w-full text-sm text-[var(--danger)]" role="alert"><?= $missing_qr ?> partisipan belum memiliki QR yang bisa dimuat. Terbitkan QR dari menu Partisipan sebelum mengunduh ID Card.</p>
		<?php endif; ?>
		<p class="w-full text-sm text-[var(--muted)]" id="id-card-export-status" role="status" hidden></p>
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
		<article class="id-card-canvas id-card-output" aria-label="ID Card <?= html_escape($participant['name']) ?>" data-participant-id="<?= (int) $participant['id'] ?>" data-participant-name="<?= html_escape($participant['name']) ?>">
			<img class="id-card-frame" src="<?= site_url('id_card/frame/' . (int) $group['id']) ?>" width="<?= (int) $template['width'] ?>" height="<?= (int) $template['height'] ?>" alt="">
			<?php foreach ($template['fields'] as $key => $field): ?>
				<?php if ($key === 'qr'): ?>
					<?php if ($include_qr && $participant['qr_value'] !== ''): ?>
						<canvas class="id-card-layer id-card-qr" data-attendance-qr="<?= html_escape($participant['qr_value']) ?>" width="640" height="640" role="img" aria-label="QR presensi" style="--card-x:<?= (float) $field['x'] ?>%;--card-y:<?= (float) $field['y'] ?>%;--card-size:<?= (float) $field['size'] ?>cqw"></canvas>
					<?php endif; ?>
					<?php continue; ?>
				<?php endif; ?>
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
<?php if ($include_qr): ?>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js" defer></script>
<?php endif; ?>
<?php if ($batch): ?>
<script src="https://cdn.jsdelivr.net/npm/fflate@0.8.2/umd/index.js" integrity="sha384-DT0Ls0mO7JmjTnT+oBuMhEJzYJO1zUqzuuMXNdnOmOQRIpN2BgSjvBV/j50NngIT" crossorigin="anonymous" defer></script>
<?php endif; ?>
<script src="<?= base_url('assets/js/id-card-export.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/id-card-export.js') ?>" defer></script>
