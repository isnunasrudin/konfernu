<?php if ($passkey_available): ?>
	<div class="mt-5 space-y-2 border-t border-[var(--line)] pt-5" data-passkey="login"
		data-options="<?= site_url('passkey/options/login') ?>" data-finish="<?= site_url('passkey/finish/login') ?>"
		data-csrf-name="<?= html_escape($this->security->get_csrf_token_name()) ?>" data-csrf-token="<?= html_escape($this->security->get_csrf_hash()) ?>">
		<button class="min-h-11 w-full rounded-xl border border-[var(--line)] px-4 text-sm font-bold disabled:opacity-60" type="button" disabled><i class="fa-solid fa-fingerprint mr-2" aria-hidden="true"></i>Masuk dengan passkey</button>
		<p class="text-sm text-[var(--muted)]" role="status"></p>
	</div>
	<script src="<?= base_url('assets/js/passkey.js') ?>?v=<?= filemtime(FCPATH . 'assets/js/passkey.js') ?>" defer></script>
<?php endif; ?>
