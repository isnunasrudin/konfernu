<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= html_escape($title) ?> · Konfernu</title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
	<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
	<link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body class="app-operator min-h-dvh bg-[radial-gradient(ellipse_at_50%_0%,#fff_0,var(--page)_72%)] text-[var(--ink)]">
	<header class="flex min-h-[4.5rem] items-center justify-between border-b border-[var(--line)] bg-white/80 px-4 sm:px-10">
		<a class="flex items-center gap-3 text-sm font-bold" href="<?= site_url('operator') ?>"><img class="app-brand-logo" src="<?= base_url('assets/logo-ui.png') ?>" width="44" height="44" alt=""><span>SIRKULASI <span class="text-xs font-medium text-[var(--muted)]">· <?= html_escape($conference_name) ?></span></span></a>
		<nav class="flex gap-2" aria-label="Aksi operator"><a class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-bold text-[var(--ink)] hover:bg-[var(--page)]" href="<?= site_url('display') ?>" target="_blank" rel="noopener"><i class="fa-solid fa-display" aria-hidden="true"></i><span>Buka TV</span></a><a class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-bold hover:bg-[var(--page)]" href="<?= site_url('passkey') ?>"><i class="fa-solid fa-fingerprint" aria-hidden="true"></i>Passkey</a><a class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border border-[var(--line)] bg-white px-3 text-xs font-bold text-[var(--ink)] hover:bg-[var(--page)]" href="<?= site_url('logout') ?>">Keluar</a></nav>
	</header>
	<main class="mx-auto w-full max-w-5xl px-4 py-12 sm:py-20"><?php $this->load->view($content_view, isset($view_data) ? $view_data : array()); ?></main>
</body>
</html>
