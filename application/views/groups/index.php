<section class="mb-7"><p class="mb-2 text-[10px] font-bold uppercase tracking-[.14em] text-[var(--brand)]">Pengelompokan data</p><h2 class="text-3xl font-semibold tracking-[-.06em]">Kelompok</h2><p class="mt-2 text-sm text-[var(--muted)]">Kelompok membantu panitia menyiapkan daftar anggota untuk kegiatan.</p></section>
<div class="grid items-start gap-5">
	<section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white">
		<div class="border-b border-[var(--line)] px-5 py-4"><h3 class="text-sm font-bold">Daftar kelompok</h3></div>
		<div class="divide-y divide-[var(--line)]">
			<?php foreach ($groups as $group): ?>
			<div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
				<div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><strong class="text-sm"><?= html_escape($group['name']) ?></strong><?php if ($group['is_system']): ?><span class="rounded-full bg-[var(--surface-muted)] px-2 py-1 text-[10px] font-semibold text-[var(--muted)]">Bawaan</span><?php endif; ?><?php if ( ! $group['is_active']): ?><span class="rounded-full bg-gray-100 px-2 py-1 text-[10px] text-gray-600">Nonaktif</span><?php endif; ?></div><p class="mt-1 text-xs text-[var(--muted)]"><?= (int) $group['member_count'] ?> partisipan · <?= $group['kind'] === 'participant' ? 'NFC' : 'QR' ?></p></div>
				<div class="flex flex-wrap items-center gap-2">
					<a class="inline-flex min-h-11 items-center gap-2 rounded-lg bg-[var(--brand-soft)] px-3 text-xs font-bold text-[var(--brand)]" href="<?= site_url('id_card/index/' . (int) $group['id']) ?>"><i class="fa-solid fa-id-badge" aria-hidden="true"></i> Kelola ID Card</a>
				</div>
			</div>
			<?php endforeach; ?>
		</div>
	</section>
</div>
