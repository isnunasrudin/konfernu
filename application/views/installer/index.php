<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title>Instalasi Konfernu</title>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
	<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
	<link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body class="app-auth min-h-dvh text-[var(--ink)]">
	<main class="mx-auto max-w-3xl px-4 py-10 sm:py-16">
		<header class="mb-8 flex items-center gap-4">
			<img class="app-brand-logo" src="<?= base_url('assets/logo-ui.png') ?>" alt="" width="44" height="44">
			<h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Instalasi Konfernu</h1>
		</header>
		<?php if ($error): ?>
			<p class="mb-5 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-900" role="alert"><?= html_escape($error) ?></p>
		<?php endif; ?>
		<?php if ($installed): ?>
			<section class="rounded-2xl border border-[var(--line)] bg-white p-6">
				<h2 class="text-lg font-bold">Instalasi berhasil</h2>
				<p class="mt-2 text-sm text-[var(--muted)]">Skema database dan akun admin sudah dibuat.</p>
				<a class="mt-5 inline-flex min-h-11 items-center rounded-xl bg-[var(--brand)] px-4 text-sm font-bold text-white" href="<?= site_url('login') ?>">Masuk ke Konfernu</a>
			</section>
		<?php else: ?>
			<form class="grid gap-6 rounded-2xl border border-[var(--line)] bg-white p-5 sm:p-8" method="post" action="<?= base_url('installer.php') ?>">
				<?= form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()) ?>
				<fieldset class="grid gap-4 border-t border-[var(--line)] pt-4 sm:grid-cols-2">
					<legend class="pr-3 font-bold">Database MySQL / MariaDB</legend>
					<p class="text-sm text-[var(--muted)] sm:col-span-2">Siapkan database kosong dan akun yang bisa mengubah skemanya.</p>
					<?php foreach (array('db_host' => 'Host', 'db_port' => 'Port', 'db_name' => 'Nama database', 'db_user' => 'Pengguna database') as $field => $label): ?>
						<label class="grid gap-2 text-sm font-semibold" for="<?= $field ?>"><?= $label ?>
							<input class="min-h-11 w-full rounded-xl border border-[var(--line)] px-3" type="text" id="<?= $field ?>" name="<?= $field ?>" value="<?= html_escape($fields[$field]) ?>" required>
						</label>
					<?php endforeach; ?>
					<label class="grid gap-2 text-sm font-semibold sm:col-span-2" for="db_password">Kata sandi database
						<input class="min-h-11 w-full rounded-xl border border-[var(--line)] px-3" type="password" id="db_password" name="db_password" autocomplete="off">
					</label>
				</fieldset>
				<fieldset class="grid gap-4 border-t border-[var(--line)] pt-4 sm:grid-cols-2">
					<legend class="pr-3 font-bold">Akun admin pertama</legend>
					<label class="grid gap-2 text-sm font-semibold" for="admin_name">Nama
						<input class="min-h-11 w-full rounded-xl border border-[var(--line)] px-3" type="text" id="admin_name" name="admin_name" value="<?= html_escape($fields['admin_name']) ?>" autocomplete="name" maxlength="150" required>
					</label>
					<label class="grid gap-2 text-sm font-semibold" for="admin_email">Email
						<input class="min-h-11 w-full rounded-xl border border-[var(--line)] px-3" type="email" id="admin_email" name="admin_email" value="<?= html_escape($fields['admin_email']) ?>" autocomplete="username" maxlength="190" required>
					</label>
					<label class="grid gap-2 text-sm font-semibold sm:col-span-2" for="admin_password">Kata sandi admin
						<input class="min-h-11 w-full rounded-xl border border-[var(--line)] px-3" type="password" id="admin_password" name="admin_password" autocomplete="new-password" minlength="12" required>
					</label>
				</fieldset>
				<button class="min-h-11 justify-self-end rounded-xl bg-[var(--brand)] px-5 text-sm font-bold text-white" type="submit">Pasang Konfernu</button>
			</form>
		<?php endif; ?>
	</main>
</body>
</html>
