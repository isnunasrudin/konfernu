<section class="mb-7 flex items-end justify-between gap-6">
	<div><p class="mb-2 text-[10px] font-bold uppercase tracking-[.14em] text-[var(--brand)]">Ruang kendali konferensi</p><h2 class="text-2xl font-semibold tracking-[-.06em] sm:text-4xl">Assalamu’alaikum, <?= html_escape($current_user['name']) ?>.</h2><p class="mt-2 max-w-xl text-sm leading-6 text-[var(--muted)]">Persiapan presensi konferensi dimulai dari sini. Pilih layar kerja untuk melanjutkan.</p></div>
</section>
<div class="grid gap-4 lg:grid-cols-[1.55fr_.85fr]">
	<section class="app-dashboard-hero relative flex min-h-60 flex-col justify-between overflow-hidden rounded-2xl bg-[radial-gradient(ellipse_at_94%_15%,rgba(181,211,173,.18),transparent_40%),linear-gradient(125deg,var(--forest-raised),var(--forest))] p-6 text-[var(--surface-muted)] sm:p-9" aria-label="Konferensi Cabang PCNU Trenggalek">
		<div class="relative z-10"><span class="inline-flex items-center gap-2 text-[10px] font-bold uppercase tracking-[.12em] text-[var(--leaf)]"><i class="fa-solid fa-sun" aria-hidden="true"></i> Khidmah dalam kebersamaan</span><h3 class="mt-4 max-w-[16ch] font-sans text-3xl leading-tight tracking-tight sm:text-4xl">Menata langkah untuk konferensi yang tertib dan bermakna.</h3></div>
		<div class="relative z-10 mt-8 flex flex-wrap items-center gap-2 text-xs text-white/70"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span>Trenggalek, Jawa Timur</span><span aria-hidden="true">·</span><span>Sistem presensi Konfernu</span></div>
	</section>
	<aside class="flex flex-col justify-between rounded-2xl border border-[var(--line)] bg-white p-6">
		<div><p class="text-[10px] font-bold uppercase tracking-[.12em] text-[#79857c]">Akses cepat</p><h2 class="mb-1 mt-2 text-lg font-bold tracking-tight">Lanjutkan pekerjaan</h2><p class="text-xs text-[var(--muted)]">Masuk ke layar yang dibutuhkan panitia.</p></div>
		<nav class="mt-6 grid" aria-label="Akses cepat">
			<a class="flex min-h-12 items-center justify-between gap-3 border-b border-[var(--surface-muted)] text-xs font-bold text-[var(--ink)] transition hover:text-[var(--brand)] last:border-0" href="<?= site_url('operator') ?>"><span class="flex items-center gap-3"><i class="fa-solid fa-address-card" aria-hidden="true"></i>Monitor 1</span><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></a>
			<a class="flex min-h-12 items-center justify-between gap-3 border-b border-[var(--surface-muted)] text-xs font-bold text-[var(--ink)] transition hover:text-[var(--brand)] last:border-0" href="<?= site_url('display') ?>"><span class="flex items-center gap-3"><i class="fa-solid fa-display" aria-hidden="true"></i>Display TV</span><i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i></a>
		</nav>
	</aside>
</div>
<section class="mt-9" aria-labelledby="setup-title">
	<h2 class="mb-4 text-lg font-bold tracking-tight" id="setup-title">Kelola konferensi</h2>
	<div class="grid gap-3 sm:grid-cols-3">
		<?php foreach (array(
			array('partisipan', 'fa-users', 'Partisipan', 'Kelola data peserta dan tamu undangan.'),
			array('kegiatan', 'fa-calendar-check', 'Kegiatan', 'Atur sesi dan daftar peserta.'),
			array('rekap', 'fa-chart-column', 'Rekap presensi', 'Lihat kehadiran per kegiatan.')
		) as $shortcut): ?>
			<a class="group flex flex-col gap-3 rounded-2xl border border-[var(--line)] bg-white p-5 transition hover:border-[var(--focus)]" href="<?= site_url($shortcut[0]) ?>">
				<span class="flex items-center justify-between text-[var(--brand)]">
					<i class="fa-solid <?= $shortcut[1] ?>" aria-hidden="true"></i>
					<i class="fa-solid fa-arrow-up-right-from-square text-xs" aria-hidden="true"></i>
				</span>
				<span class="font-semibold"><?= $shortcut[2] ?></span>
				<span class="text-sm text-[var(--muted)]"><?= $shortcut[3] ?></span>
			</a>
		<?php endforeach; ?>
	</div>
</section>
