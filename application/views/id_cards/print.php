<?php
$batch = count($participants) > 1;
$use_zip = $batch || isset($layouts[$participants[0]['group_id']]['back']);
?>
<style>
	.id-card-output { width: min(var(--card-preview-width), calc(100vw - 2.5rem)); }
</style>
<header class="id-card-toolbar border-b border-[var(--line)] bg-white">
	<div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-4">
		<div>
			<a class="text-sm font-semibold text-[var(--brand)]" href="<?= site_url($return_path) ?>">Kembali ke <?= $from_list ? 'Partisipan' : 'editor' ?></a>
			<h1 class="mt-1 text-xl font-bold">Pratinjau <?= count($participants) ?> ID Card</h1>
			<p class="mt-1 text-sm text-[var(--muted)]"><?= $batch ? 'Satu PDF per partisipan dalam satu ZIP.' : 'Pilih format unduhan ID Card.' ?></p>
		</div>
		<div class="flex flex-wrap gap-2" id="id-card-downloads">
			<button class="min-h-11 rounded-xl border border-[var(--line)] px-4 text-sm font-bold disabled:opacity-50" data-download-format="png" type="button" <?= $missing_qr ? 'disabled' : '' ?>><i class="fa-solid fa-download" aria-hidden="true"></i> <?= $use_zip ? 'Unduh PNG (ZIP)' : 'Unduh PNG' ?></button>
			<button class="min-h-11 rounded-xl border border-[var(--line)] px-4 text-sm font-bold disabled:opacity-50" data-download-format="jpg" type="button" <?= $missing_qr ? 'disabled' : '' ?>><i class="fa-solid fa-download" aria-hidden="true"></i> <?= $use_zip ? 'Unduh JPG (ZIP)' : 'Unduh JPG' ?></button>
			<button class="min-h-11 rounded-xl bg-[var(--brand)] px-4 text-sm font-bold text-white disabled:opacity-50" data-download-format="pdf" type="button" <?= $missing_qr ? 'disabled' : '' ?>><i class="fa-solid fa-file-pdf" aria-hidden="true"></i> <?= $batch ? 'Unduh PDF (ZIP)' : 'Unduh PDF' ?></button>
		</div>
		<?php if ($missing_qr): ?>
			<p class="w-full text-sm text-[var(--danger)]" role="alert"><?= $missing_qr ?> partisipan belum memiliki QR yang bisa dimuat. Terbitkan QR dari menu Partisipan sebelum mengunduh ID Card.</p>
		<?php endif; ?>
		<p class="w-full text-sm text-[var(--muted)]" id="id-card-export-status" role="status" hidden></p>
	</div>
</header>
<main class="id-card-sheet mx-auto flex max-w-5xl flex-wrap items-start justify-center gap-6 p-5">
	<?php foreach ($participants as $participant): ?>
		<?php
		$group_id = (int) $participant['group_id'];
		$sides = $layouts[$group_id];
		$two_sided = isset($sides['back']);
		$pdf_width = (float) $sides['front']['print_width'];
		$pdf_height = $pdf_width * (int) $sides['front']['height'] / max(1, (int) $sides['front']['width']);
		?>
		<section class="flex flex-wrap items-start justify-center gap-3" aria-label="<?= html_escape($participant['name']) ?>">
			<?php foreach ($sides as $side => $layout): ?>
				<?php $label = $side === 'back' ? 'belakang' : 'depan'; ?>
				<div>
					<?php $values = array(
						'name' => $participant['card_names'][$side],
						'title' => $participant['title'],
						'address' => $participant['address'],
						'delegation' => $participant['delegation_name'],
						'group' => $participant['group_name']
					); ?>
					<?php if ($two_sided): ?><p class="mb-2 text-sm font-semibold"><?= ucfirst($label) ?></p><?php endif; ?>
					<article class="id-card-canvas id-card-output" aria-label="ID Card <?= html_escape($participant['name']) ?>, <?= $label ?>" data-side="<?= $two_sided ? $label : '' ?>" data-pdf-width="<?= $pdf_width ?>" data-pdf-height="<?= $pdf_height ?>" style="--card-preview-width:<?= $pdf_width ?>mm" data-width="<?= (int) $layout['width'] ?>" data-height="<?= (int) $layout['height'] ?>" data-participant-id="<?= (int) $participant['id'] ?>" data-participant-name="<?= html_escape($participant['name']) ?>" data-participant-address="<?= html_escape(trim((string) $participant['address']) ?: ($participant['delegation_name'] ?? '')) ?>">
						<img class="id-card-frame" src="<?= site_url('id_card/frame/' . $group_id . ($side === 'back' ? '/back' : '')) ?>" width="<?= (int) $layout['width'] ?>" height="<?= (int) $layout['height'] ?>" alt="">
						<?php foreach ($layout['fields'] as $key => $field): ?>
							<?php if ($key === 'qr'): ?>
								<?php if ($field['enabled'] && $participant['qr_value'] !== ''): ?>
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
				</div>
			<?php endforeach; ?>
		</section>
	<?php endforeach; ?>
</main>
<?php if ($include_qr): ?>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js" defer></script>
<?php endif; ?>
<?php if ($use_zip): ?>
<script src="https://cdn.jsdelivr.net/npm/fflate@0.8.2/umd/index.js" integrity="sha384-DT0Ls0mO7JmjTnT+oBuMhEJzYJO1zUqzuuMXNdnOmOQRIpN2BgSjvBV/j50NngIT" crossorigin="anonymous" defer></script>
<?php endif; ?>
<script src="https://cdn.jsdelivr.net/npm/jspdf@4.2.1/dist/jspdf.umd.min.js" integrity="sha384-qovJwSBbRDPP5cEjCp8S0UP66wrvnjaa60XMOGzTNanrThcrGfXfnZkvgY8N1KT3" crossorigin="anonymous" defer></script>
<script src="<?= base_url('assets/js/id-card-export.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/id-card-export.js') ?>" defer></script>
