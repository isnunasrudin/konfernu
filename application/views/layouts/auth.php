<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#062626">
	<title><?= html_escape($title) ?> · <?= KONFERNU_APP_NAME ?></title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
	<?php $this->load->view('layouts/styles'); ?>
</head>
	<body class="app-auth min-h-dvh bg-[var(--surface)] text-[var(--ink)]">
		<main class="app-entry-stage grid min-h-dvh place-items-center bg-[radial-gradient(ellipse_at_50%_0%,var(--brand-soft)_0%,var(--surface)_48%,var(--page)_100%)] px-5 py-10">
			<section class="app-entry-card w-full max-w-md" aria-labelledby="login-title">
				<div class="mb-8 text-center">
					<a class="mx-auto mb-7 inline-flex items-center gap-3 rounded-2xl bg-white px-4 py-3 shadow-[0_8px_28px_rgba(0,72,75,.06)]" href="<?= site_url('login') ?>" aria-label="<?= KONFERNU_APP_NAME ?>">
						<img class="app-brand-logo" src="<?= base_url('assets/logo-ui.png') ?>" width="44" height="44" alt="">
						<span class="text-left"><strong class="block text-sm leading-tight tracking-tight"><?= KONFERNU_APP_NAME ?></strong><small class="mt-0.5 block text-[11px] text-[var(--muted)]"><?= html_escape($conference_name === KONFERNU_APP_NAME ? 'Sistem presensi konferensi' : $conference_name) ?></small></span>
					</a>
					<p class="mb-2 text-[10px] font-bold uppercase tracking-[.16em] text-[var(--brand)]">AREA PANITIA</p>
				<h2 class="text-3xl font-semibold tracking-[-.055em] sm:text-4xl" id="login-title">Selamat datang kembali</h2>
				<p class="mt-2 text-sm text-[var(--muted)]">Masuk untuk melanjutkan pengelolaan konferensi.</p>
				</div>
				<div class="rounded-2xl border border-[var(--line)] bg-white p-6 shadow-[0_18px_55px_rgba(0,72,75,.06)] sm:p-8">
				<?php if ($error): ?><div class="mb-5 flex items-start gap-2.5 rounded-xl bg-[#fff1ef] px-4 py-3 text-sm text-[#8f2820]" role="alert"><i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i><span><?= html_escape($error) ?></span></div><?php endif; ?>
				<?= form_open('login', array('class' => 'grid gap-5')) ?>
					<div><label class="mb-2 block text-sm font-bold" for="email">Email</label><div class="relative"><i class="fa-regular fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-[var(--muted)]" aria-hidden="true"></i><input class="min-h-13 w-full rounded-xl border border-[var(--line)] bg-white py-3 pl-11 pr-4 text-sm outline-none transition placeholder:text-[#9aa59d] focus:border-[var(--focus)] focus:ring-4 focus:ring-green-900/10" id="email" name="email" type="email" autocomplete="username" placeholder="nama@organisasi.id" required autofocus></div></div>
					<div><label class="mb-2 block text-sm font-bold" for="password">Kata sandi</label><div class="relative"><i class="fa-solid fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-[var(--muted)]" aria-hidden="true"></i><input class="min-h-13 w-full rounded-xl border border-[var(--line)] bg-white py-3 pl-11 pr-4 text-sm outline-none transition placeholder:text-[#9aa59d] focus:border-[var(--focus)] focus:ring-4 focus:ring-green-900/10" id="password" name="password" type="password" autocomplete="current-password" placeholder="Masukkan kata sandi" required></div></div>
					<button class="mt-2 flex min-h-13 items-center justify-between rounded-xl bg-[var(--brand)] px-5 text-sm font-bold text-white transition hover:bg-[var(--brand-strong)] active:translate-y-px" type="submit"><span>Masuk ke dashboard</span><i class="grid size-8 place-items-center rounded-lg bg-white/15 fa-solid fa-arrow-right" aria-hidden="true"></i></button>
				<?= form_close() ?>
				<?php $this->load->view('auth/passkey_login'); ?>
				</div>
				<p class="mt-5 flex justify-center items-center gap-2 text-xs text-[#758178]"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Akses khusus panitia konferensi</p>
				<footer class="mt-9 text-center text-[11px] text-[#859087]">© <?= date('Y') ?> PCNU Trenggalek <span>·</span> Sistem presensi konferensi</footer>
			</section>
	</main>
</body>
</html>
