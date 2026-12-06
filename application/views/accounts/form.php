<section class="mx-auto max-w-xl">
	<a class="mb-4 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-[var(--brand)]" href="<?= site_url('akun') ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke manajemen akun</a>
	<h2 class="mb-5 text-3xl font-bold tracking-tight"><?= html_escape($title) ?></h2>
	<?php if ($error || validation_errors()): ?>
		<p class="mb-4 rounded-xl bg-red-50 p-4 text-sm text-red-900" role="alert"><?= html_escape($error ?: strip_tags(validation_errors())) ?></p>
	<?php endif; ?>
	<?= form_open(current_url(), array('class' => 'grid gap-5 rounded-2xl border border-[var(--line)] bg-white p-5 sm:p-7')) ?>
		<label class="grid gap-2 text-sm font-semibold">Nama
			<input class="min-h-11 rounded-xl border border-[var(--line)] px-3" name="name" maxlength="150" autocomplete="name" value="<?= set_value('name', $account['name']) ?>" required>
		</label>
		<label class="grid gap-2 text-sm font-semibold">Email
			<input class="min-h-11 rounded-xl border border-[var(--line)] px-3" type="email" name="email" maxlength="190" autocomplete="username" value="<?= set_value('email', $account['email']) ?>" required>
		</label>
		<?php if ($editing): ?>
			<p class="text-sm"><strong>Peran</strong> · <?= $account['role'] === 'admin' ? 'Administrator' : 'Operator' ?></p>
		<?php else: ?>
			<label class="grid gap-2 text-sm font-semibold">Peran
				<select class="min-h-11 rounded-xl border border-[var(--line)] px-3" name="role" required>
					<option value="operator" <?= set_select('role', 'operator', TRUE) ?>>Operator presensi</option>
					<option value="admin" <?= set_select('role', 'admin') ?>>Administrator</option>
				</select>
			</label>
		<?php endif; ?>
		<div>
			<label class="mb-2 block text-sm font-semibold" for="account-password"><?= $editing ? 'Kata sandi baru' : 'Kata sandi' ?></label>
			<input class="min-h-11 w-full rounded-xl border border-[var(--line)] px-3" type="password" id="account-password" name="password" autocomplete="new-password" minlength="12" aria-describedby="password-hint" <?= $editing ? '' : 'required' ?>>
			<p class="mt-2 text-xs text-[var(--muted)]" id="password-hint"><?= $editing ? 'Kosongkan jika tetap memakai kata sandi lama. ' : '' ?>Minimal 12 karakter.</p>
		</div>
		<button class="min-h-11 justify-self-end rounded-xl bg-[var(--brand)] px-5 text-sm font-bold text-white" type="submit">Simpan akun</button>
	<?= form_close() ?>
</section>
