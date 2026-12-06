<h1 class="mb-2 text-2xl font-semibold">Masuk ke <?= KONFERNU_APP_NAME ?></h1>
<p class="mb-7 text-sm leading-6 text-[var(--muted)]">Gunakan akun panitia untuk membuka sistem presensi.</p>
<?php if ($error): ?><div class="mb-5 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert"><?= html_escape($error) ?></div><?php endif; ?>
<?= form_open('login', array('class' => 'space-y-5')) ?>
	<div><label class="field-label" for="email">Email</label><input class="field" id="email" name="email" type="email" autocomplete="username" required autofocus></div>
	<div><label class="field-label" for="password">Kata sandi</label><input class="field" id="password" name="password" type="password" autocomplete="current-password" required></div>
	<button class="button-primary w-full" type="submit"><i class="fa-solid fa-arrow-right-to-bracket mr-2" aria-hidden="true"></i>Masuk</button>
<?= form_close() ?>
