<section class="mb-6">
	<h2 class="text-3xl font-semibold tracking-tight">Log aktivitas</h2>
	<p class="mt-2 text-sm text-[var(--muted)]">Riwayat autentikasi, presensi, perubahan data, dan akses dokumen.</p>
</section>
<section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white">
	<form method="get" action="<?= site_url('aktivitas') ?>" class="flex flex-wrap items-end gap-3 border-b border-[var(--line)] p-4">
		<label class="grid min-w-0 basis-full gap-1 text-xs font-bold sm:basis-auto sm:flex-1">Cari aktor atau aksi
			<input class="min-h-11 w-full rounded-lg border border-[var(--line)] px-3 text-sm font-normal" name="q" type="search" maxlength="100" value="<?= html_escape($filters['q']) ?>">
		</label>
		<label class="grid gap-1 text-xs font-bold">Modul
			<select class="min-h-11 rounded-lg border border-[var(--line)] bg-white px-3 text-sm font-normal" name="module">
				<option value="">Semua modul</option>
				<?php foreach ($modules as $value => $label): ?>
					<option value="<?= html_escape($value) ?>" <?= $filters['module'] === $value ? 'selected' : '' ?>><?= html_escape($label) ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label class="grid gap-1 text-xs font-bold">Hasil
			<select class="min-h-11 rounded-lg border border-[var(--line)] bg-white px-3 text-sm font-normal" name="outcome">
				<option value="">Semua hasil</option>
				<?php foreach ($outcomes as $value => $label): ?>
					<option value="<?= html_escape($value) ?>" <?= $filters['outcome'] === $value ? 'selected' : '' ?>><?= html_escape($label) ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<button type="submit" class="min-h-11 rounded-lg bg-[var(--brand)] px-4 text-sm font-bold text-white hover:bg-[var(--brand-strong)]">Cari</button>
		<a href="<?= site_url('aktivitas') ?>" class="inline-flex min-h-11 items-center rounded-lg border border-[var(--line)] px-4 text-sm font-bold">Reset</a>
	</form>
	<div class="overflow-x-auto">
		<table class="w-full min-w-[760px] text-left text-sm">
			<thead class="bg-[var(--surface-muted)] text-xs">
				<tr><th scope="col" class="px-4 py-3">Waktu (WIB)</th><th scope="col" class="px-4 py-3">Aktor</th><th scope="col" class="px-4 py-3">Modul dan aksi</th><th scope="col" class="px-4 py-3">Hasil</th></tr>
			</thead>
			<tbody class="divide-y divide-[var(--line)]">
				<?php
				$utc = new DateTimeZone('UTC');
				$local = new DateTimeZone('Asia/Jakarta');
				$colors = array('berhasil' => 'bg-green-50 text-green-900', 'ditolak' => 'bg-amber-50 text-amber-950', 'gagal' => 'bg-red-50 text-red-900');
				foreach ($logs as $log):
					$time = (new DateTimeImmutable($log['occurred_at'], $utc))->setTimezone($local);
					$actor = $log['actor_name'] ?? ($log['request_method'] === 'CLI' ? 'Sistem (CLI)' : 'Pengunjung');
				?>
				<tr>
					<td class="whitespace-nowrap px-4 py-3 align-top tabular-nums"><?= html_escape($time->format('d/m/Y H:i:s')) ?></td>
					<td class="px-4 py-3 align-top"><strong class="font-semibold"><?= html_escape($actor) ?></strong>
						<?php if ($log['actor_id']): ?><p class="mt-1 text-xs text-[var(--muted)]"><?= html_escape($log['actor_role']) ?> · #<?= (int) $log['actor_id'] ?></p><?php endif; ?>
					</td>
					<td class="px-4 py-3 align-top">
						<strong class="font-semibold"><?= html_escape($log['action_name']) ?></strong>
						<p class="mt-1 text-xs text-[var(--muted)]"><?= html_escape($modules[$log['module']] ?? $log['module']) ?><?= $log['target_id'] ? ' · #'. (int) $log['target_id'] : '' ?></p>
						<?php if ($log['detail']): ?><p class="mt-1 text-xs text-[var(--muted)]"><?= html_escape($log['detail']) ?></p><?php endif; ?>
					</td>
					<td class="px-4 py-3 align-top">
						<span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold <?= $colors[$log['outcome']] ?? '' ?>"><?= html_escape($outcomes[$log['outcome']] ?? $log['outcome']) ?></span>
						<p class="mt-1 text-xs text-[var(--muted)]"><?= html_escape($log['request_method']) ?><?= $log['status_code'] ? ' · HTTP ' . (int) $log['status_code'] : '' ?></p>
					</td>
				</tr>
				<?php endforeach; ?>
				<?php if ( ! $logs): ?><tr><td colspan="4" class="px-4 py-10 text-center text-[var(--muted)]">Tidak ada aktivitas pada filter ini.</td></tr><?php endif; ?>
			</tbody>
		</table>
	</div>
	<?php if ($total): ?>
		<footer class="flex flex-wrap items-center justify-between gap-3 border-t border-[var(--line)] px-4 py-3 text-sm">
			<p class="text-[var(--muted)]"><?= $offset + 1 ?>–<?= $offset + count($logs) ?> dari <?= $total ?> aktivitas</p>
			<?php if ($page_count > 1): ?>
				<nav class="flex items-center gap-2" aria-label="Halaman log aktivitas">
					<?php if ($page > 1): ?><a class="inline-flex min-h-11 items-center rounded-lg border border-[var(--line)] px-3 font-semibold" href="<?= html_escape(site_url('aktivitas') . '?' . http_build_query($filters + array('page' => $page - 1))) ?>">Sebelumnya</a><?php endif; ?>
					<span><?= $page ?> / <?= $page_count ?></span>
					<?php if ($page < $page_count): ?><a class="inline-flex min-h-11 items-center rounded-lg border border-[var(--line)] px-3 font-semibold" href="<?= html_escape(site_url('aktivitas') . '?' . http_build_query($filters + array('page' => $page + 1))) ?>">Berikutnya</a><?php endif; ?>
				</nav>
			<?php endif; ?>
		</footer>
	<?php endif; ?>
</section>
