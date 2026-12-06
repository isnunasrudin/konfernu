<div class="mt-4" data-web-nfc <?= ! empty($single_scan) ? 'data-web-nfc-once' : '' ?> <?= ! empty($unavailable_reason) ? 'data-web-nfc-blocked' : '' ?>>
	<button class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-[var(--line)] bg-white px-4 text-sm font-bold text-[var(--brand)] hover:bg-[var(--page)] disabled:opacity-60" type="button" data-web-nfc-toggle aria-pressed="false" disabled>
		<i class="fa-solid fa-mobile-screen-button" aria-hidden="true"></i><span>Pindai dengan NFC HP</span>
	</button>
	<p class="mt-2 text-xs text-[var(--muted)]" data-web-nfc-status role="status"><?= html_escape($unavailable_reason ?? '') ?></p>
</div>
