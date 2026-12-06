<section class="mx-auto max-w-2xl space-y-6">
	<h1 class="text-3xl font-semibold tracking-tight">Passkey akun</h1>

	<?php if ($passkey_available): ?>
		<form class="space-y-4 rounded-2xl border border-[var(--line)] bg-white p-5" method="post" action="<?= site_url('passkey') ?>"
			data-passkey="register" data-options="<?= site_url('passkey/options/register') ?>" data-finish="<?= site_url('passkey/finish/register') ?>"
			data-csrf-name="<?= html_escape($this->security->get_csrf_token_name()) ?>" data-csrf-token="<?= html_escape($this->security->get_csrf_hash()) ?>">
			<h2 class="font-bold">Tambahkan passkey</h2>
			<p class="text-sm text-[var(--muted)]">Konfirmasi kata sandi akun, lalu ikuti dialog verifikasi perangkat.</p>
			<div>
				<label for="passkey-password" class="mb-2 block text-sm font-bold">Kata sandi saat ini</label>
				<div class="relative">
					<i class="fa-solid fa-lock pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-sm text-[var(--muted)]" aria-hidden="true"></i>
					<input class="min-h-13 w-full rounded-xl border border-[var(--line)] bg-white py-3 pl-11 pr-4 text-sm transition focus:border-[var(--focus)] focus:outline-2 focus:outline-offset-2 focus:outline-[var(--focus)]" id="passkey-password" type="password" autocomplete="current-password" required>
				</div>
			</div>
			<button class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-[var(--brand)] px-5 text-sm font-bold text-white transition enabled:hover:bg-[var(--brand-strong)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--focus)] disabled:cursor-not-allowed disabled:opacity-60" type="submit" disabled>
				<i class="fa-solid fa-fingerprint" aria-hidden="true"></i> Buat passkey
			</button>
			<p class="text-sm text-[var(--muted)]" role="status"></p>
		</form>
	<?php else: ?>
		<p class="rounded-xl border border-[var(--line)] bg-white p-4 text-sm">Pendaftaran passkey tersedia melalui HTTPS atau localhost.</p>
	<?php endif; ?>

	<section class="rounded-2xl border border-[var(--line)] bg-white p-5">
		<h2 class="mb-4 font-bold">Passkey tersimpan</h2>
		<?php if ( ! $passkeys): ?><p class="text-sm text-[var(--muted)]">Belum ada passkey.</p><?php endif; ?>
		<ul class="divide-y divide-[var(--line)]">
			<?php foreach ($passkeys as $item): ?>
				<li class="flex flex-wrap items-center justify-between gap-3 py-3">
					<div>
						<p class="text-sm font-semibold"><?= html_escape($item['rp_id']) ?></p>
						<p class="text-xs text-[var(--muted)]">Dibuat <?= html_escape($item['created_at']) ?> UTC</p>
						<?php if ($item['last_used_at']): ?><p class="text-xs text-[var(--muted)]">Terakhir digunakan <?= html_escape($item['last_used_at']) ?> UTC</p><?php endif; ?>
						<?php if ($item['password_stamp'] !== $current_user['password_stamp']): ?><p class="text-xs text-[var(--muted)]">Kedaluwarsa setelah kata sandi diubah.</p><?php endif; ?>
					</div>
					<?= form_open('passkey/revoke/' . $item['credential_hash']) ?>
						<button type="submit" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-[var(--line)] px-5 text-sm font-bold text-[var(--danger)] transition hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--focus)]">Cabut passkey</button>
					<?= form_close() ?>
				</li>
			<?php endforeach; ?>
		</ul>
	</section>
</section>
<script src="<?= base_url('assets/js/passkey.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/passkey.js') ?>" defer></script>
