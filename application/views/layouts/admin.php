<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= html_escape(isset($title) ? $title : 'Konfernu') ?> · Konfernu</title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
	<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
	<link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/app.css') ?>">
</head>
<body class="app-admin bg-[var(--page)] text-[var(--ink)]">
	<div class="grid min-h-dvh grid-cols-1 md:grid-cols-[15.5rem_minmax(0,1fr)]">
		<aside class="app-sidebar sticky top-0 z-20 flex h-auto flex-col border-b border-[var(--line)] bg-[var(--surface)] p-3 md:h-dvh md:border-b-0 md:border-r md:p-4">
			<a class="mb-3 flex items-center gap-3 px-2 py-1 md:mb-6" href="<?= site_url('admin') ?>">
				<img class="app-brand-logo" src="<?= base_url('assets/logo-ui.png') ?>" width="44" height="44" alt="">
				<span><strong class="block text-sm tracking-tight">Konfernu</strong><small class="mt-0.5 block text-[11px] text-[var(--muted)]">Presensi konferensi</small></span>
			</a>
			<?php
			$controller = strtolower($this->router->fetch_class());
			if ($controller === 'id_card') $controller = 'kelompok';
			if ($controller === 'kartu') $controller = 'partisipan';
			if ($controller === 'surat_sk') $controller = 'delegasi';
			$navigation = array(
				'Umum' => array(
					array('admin', 'fa-grip', 'Ringkasan'),
					array('operator', 'fa-id-card', 'SIRKULASI')
				),
				'Data konferensi' => array(
					array('partisipan', 'fa-users', 'Partisipan'),
					array('kelompok', 'fa-layer-group', 'Kelompok'),
					array('delegasi', 'fa-people-group', 'Delegasi'),
					array('mandat', 'fa-file-signature', 'Surat Mandat')
				),
				'Presensi' => array(
					array('kegiatan', 'fa-calendar-check', 'Kegiatan'),
					array('rekap', 'fa-chart-column', 'Rekap')
				),
				'Sistem' => array(
					array('akun', 'fa-user-shield', 'Manajemen akun'),
					array('pengaturan', 'fa-sliders', 'Pengaturan'),
					array('migrasi', 'fa-database', 'Migrasi'),
					array('pembaruan', 'fa-cloud-arrow-down', 'Pembaruan')
				)
			);
			?>
			<nav class="flex gap-4 overflow-x-auto pb-2 md:min-h-0 md:flex-1 md:flex-col md:gap-4 md:overflow-x-hidden md:overflow-y-auto" aria-label="Navigasi utama">
				<?php foreach ($navigation as $label => $items): ?>
					<div class="shrink-0 md:min-w-0" role="group" aria-label="<?= html_escape($label) ?>">
						<p class="mb-1 px-3 text-[10px] font-bold uppercase tracking-[.14em] opacity-75" aria-hidden="true"><?= html_escape($label) ?></p>
						<div class="flex gap-1 <?= $label === 'Umum' ? 'flex-col' : 'md:flex-col' ?>">
							<?php foreach ($items as list($route, $icon, $text)): ?>
								<a class="flex min-h-11 items-center gap-3 whitespace-nowrap rounded-lg px-3 text-xs font-semibold transition md:whitespace-normal <?= $route === 'operator' ? 'nav-circulation' : '' ?>" <?= $controller === $route ? 'aria-current="page"' : '' ?> href="<?= site_url($route) ?>">
									<i class="fa-solid <?= html_escape($icon) ?>" aria-hidden="true"></i>
									<span><?= html_escape($text) ?></span>
									<?php if ($route === 'operator'): ?><i class="fa-solid fa-arrow-right ml-auto" aria-hidden="true"></i><?php endif; ?>
								</a>
							<?php endforeach; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</nav>
			<div class="mt-auto hidden border-t border-[var(--line)] pt-4 md:block">
				<div class="flex items-center gap-3 rounded-xl bg-[var(--surface-muted)] p-3"><span class="grid size-8 place-items-center rounded-lg bg-white text-[var(--brand)]" aria-hidden="true"><i class="fa-solid fa-calendar-day"></i></span><span><strong class="block text-xs">Konferensi Cabang</strong><small class="mt-0.5 block text-[10px] text-[var(--muted)]"><?= html_escape($conference_name) ?></small></span></div>
			</div>
		</aside>
		<div class="min-w-0">
			<header class="app-topbar flex min-h-20 items-center justify-between gap-4 border-b border-[var(--line)] bg-white/90 px-4 sm:px-8">
				<div><div class="text-[11px] text-[var(--muted)]"><?= html_escape($conference_name) ?></div><h1 class="mt-0.5 text-base font-bold tracking-tight"><?= html_escape(isset($title) ? $title : 'Konfernu') ?></h1></div>
				<div class="flex items-center gap-3">
					<span class="grid size-9 place-items-center rounded-xl bg-[var(--brand-soft)] text-sm font-bold text-[var(--brand)]" aria-hidden="true"><?= html_escape(strtoupper(substr($current_user['name'], 0, 1))) ?></span>
					<span class="hidden sm:block"><strong class="block max-w-40 truncate text-xs"><?= html_escape($current_user['name']) ?></strong><small class="block text-[10px] text-[var(--muted)]">Administrator</small></span>
					<a class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-bold hover:bg-[var(--page)]" href="<?= site_url('passkey') ?>"><i class="fa-solid fa-fingerprint" aria-hidden="true"></i>Passkey</a>
					<a class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-bold text-[var(--ink)] transition hover:bg-[var(--page)]" href="<?= site_url('logout') ?>"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i><span>Keluar</span></a>
				</div>
			</header>
			<main class="app-workspace mx-auto w-full max-w-screen-2xl p-4 sm:p-8"><?php $this->load->view($content_view, isset($view_data) ? $view_data : array()); ?></main>
		</div>
	</div>
</body>
</html>
