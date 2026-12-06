<main class="mx-auto flex min-h-dvh max-w-lg flex-col justify-center gap-4 px-4 py-8 print:min-h-0 print:p-0">
	<div class="flex items-center justify-between gap-3 print:hidden">
		<a class="inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-[var(--brand)]" href="<?= site_url('partisipan') ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Partisipan</a>
		<button class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-[var(--brand)] px-4 text-sm font-bold text-white disabled:opacity-50" id="print-qr" type="button" disabled><i class="fa-solid fa-print" aria-hidden="true"></i> Cetak QR</button>
	</div>
	<section class="overflow-hidden rounded-3xl border border-[var(--line)] bg-white text-center shadow-sm print:rounded-none print:shadow-none">
		<header class="bg-[var(--forest)] px-5 py-6 text-white print:bg-white print:text-black">
			<img class="mx-auto mb-3 rounded-lg bg-white object-contain p-1" src="<?= base_url($conference_logo ?: 'assets/logo-ui.png') ?>" width="48" height="48" alt="">
			<p class="text-sm font-semibold"><?= html_escape($conference_name) ?></p>
		</header>
		<div class="px-4 py-6 sm:px-8">
			<p class="text-xs font-bold uppercase tracking-wider text-[var(--brand)]"><?= html_escape($classification) ?></p>
			<h1 class="mt-2 break-words text-2xl font-bold tracking-tight"><?= html_escape($issued['name']) ?></h1>
			<div class="mx-auto mt-5 w-fit max-w-full rounded-2xl border border-[var(--line)] bg-white p-4">
				<div class="[&>canvas]:max-w-full [&>canvas]:h-auto [&>img]:max-w-full [&>img]:h-auto" id="qr-code" role="img" aria-label="QR presensi untuk <?= html_escape($issued['name']) ?>"></div>
			</div>
			<p class="mt-4 text-sm text-[var(--muted)]">Tunjukkan QR ini kepada petugas presensi.</p>
			<p class="mt-3 text-sm text-[var(--danger)]" id="qr-error" role="alert" hidden>Gambar QR gagal dimuat. Periksa koneksi, lalu muat ulang halaman ini.</p>
		</div>
	</section>
</main>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script>
(function () {
	const printButton = document.getElementById('print-qr');
	try {
		new QRCode(document.getElementById('qr-code'), {
			text: <?= json_encode($issued['token'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
			width: 216,
			height: 216,
			colorDark: '#000000',
			colorLight: '#ffffff',
			correctLevel: QRCode.CorrectLevel.M
		});
		printButton.disabled = false;
		printButton.addEventListener('click', function () { window.print(); });
	} catch (error) {
		document.getElementById('qr-error').hidden = false;
	}
}());
</script>
