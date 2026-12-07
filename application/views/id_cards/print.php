<?php
$width = (float) $template['print_width'];
$height = round($width * (int) $template['height'] / max(1, (int) $template['width']), 2);
?>
<style>
	.id-card-output { width: <?= $width ?>mm; flex: none; }
</style>
<header class="id-card-toolbar border-b border-[var(--line)] bg-white">
	<div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-4">
		<div>
			<a class="text-sm font-semibold text-[var(--brand)]" href="<?= site_url('id_card/index/' . (int) $group['id']) ?>">Kembali ke editor</a>
			<h1 class="mt-1 text-xl font-bold">Pratinjau <?= count($participants) ?> ID Card</h1>
			<p class="mt-1 text-sm text-[var(--muted)]">Satu kartu per halaman · <?= $width ?> × <?= $height ?> mm.</p>
		</div>
		<button class="min-h-11 rounded-xl bg-[var(--brand)] px-4 text-sm font-bold text-white disabled:opacity-50" id="download-id-cards" type="button" data-width="<?= $width ?>" data-height="<?= $height ?>"><i class="fa-solid fa-download" aria-hidden="true"></i> Unduh PDF</button>
		<p class="w-full text-sm text-[var(--muted)]" id="id-card-pdf-status" role="status" hidden></p>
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
<script src="https://cdn.jsdelivr.net/npm/jspdf@4.2.1/dist/jspdf.umd.min.js" integrity="sha384-qovJwSBbRDPP5cEjCp8S0UP66wrvnjaa60XMOGzTNanrThcrGfXfnZkvgY8N1KT3" crossorigin="anonymous" defer></script>
<script src="<?= base_url('assets/js/id-card-pdf.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/id-card-pdf.js') ?>" defer></script>
