<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex,nofollow">
	<meta name="referrer" content="no-referrer">
	<title><?= html_escape($conference_name) ?> · Informasi Kartu</title>
	<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
	<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
	<link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body class="app-public grid min-h-dvh place-items-center bg-[radial-gradient(ellipse_at_50%_0%,var(--brand-soft)_0%,var(--surface)_52%,var(--page)_100%)] p-5 text-[var(--ink)]">
	<main class="app-public-card w-full max-w-lg rounded-3xl border border-[var(--line)] bg-white p-7 text-center shadow-[0_18px_55px_rgba(0,72,75,.06)] sm:p-10">
		<?php if ($conference_logo): ?><img class="mx-auto mb-5 max-h-16 max-w-40 object-contain" src="<?= base_url($conference_logo) ?>" alt="Logo <?= html_escape($conference_name) ?>"><?php else: ?><img class="app-brand-logo" src="<?= base_url('assets/logo-ui.png') ?>" width="44" height="44" alt=""><?php endif; ?>
		<p class="text-[10px] font-bold uppercase tracking-[.16em] text-[var(--brand)]"><?= html_escape($conference_name) ?></p>
		<?php if ($card): ?>
			<?php if (in_array('name', $fields, TRUE)): ?><h1 class="mt-4 font-sans text-4xl tracking-tight"><?= html_escape($card['name']) ?></h1><?php endif; ?>
			<p class="mt-2 inline-flex rounded-full bg-green-50 px-3 py-1 text-xs font-bold text-green-900">Kartu terverifikasi</p>
			<?php if ($card['kind'] === 'participant' && in_array('title', $fields, TRUE) && $card['title']): ?><p class="mt-5 text-sm text-[var(--muted)]"><?= html_escape($card['title']) ?></p><?php endif; ?>
			<?php if ($card['kind'] === 'participant' && in_array('delegation', $fields, TRUE) && $card['delegation_name']): ?><p class="mt-1 text-sm text-[var(--muted)]"><?= html_escape($card['delegation_name']) ?></p><?php endif; ?>
		<?php else: ?>
			<h1 class="mt-5 text-xl font-semibold">Kartu tidak aktif</h1><p class="mt-2 text-sm text-[var(--muted)]">Tautan ini sudah dicabut atau tidak dikenali.</p>
		<?php endif; ?>
	</main>
</body>
</html>
