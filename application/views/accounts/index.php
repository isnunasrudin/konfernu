<section class="mb-6 flex flex-wrap items-end justify-between gap-4">
	<div>
		<h2 class="text-3xl font-bold tracking-tight">Manajemen akun</h2>
		<p class="mt-2 text-sm text-[var(--muted)]">Kelola akses administrator dan operator presensi.</p>
	</div>
	<a class="inline-flex min-h-11 items-center gap-2 rounded-xl bg-[var(--brand)] px-4 text-sm font-bold text-white" href="<?= site_url('akun/tambah') ?>"><i class="fa-solid fa-user-plus" aria-hidden="true"></i> Tambah akun</a>
</section>
<?php foreach (array('success' => 'bg-green-50 text-green-900', 'error' => 'bg-red-50 text-red-900') as $key => $style): ?>
	<?php if ($message = $this->session->flashdata($key)): ?>
		<p class="mb-4 rounded-xl px-4 py-3 text-sm <?= $style ?>" role="status"><?= html_escape($message) ?></p>
	<?php endif; ?>
<?php endforeach; ?>

<section class="overflow-hidden rounded-2xl border border-[var(--line)] bg-white">
	<form class="flex flex-wrap items-center gap-2 border-b border-[var(--line)] p-4" method="get" action="<?= site_url('akun') ?>">
		<label class="sr-only" for="account-search">Cari akun</label>
		<input class="min-h-11 min-w-0 flex-1 rounded-lg border border-[var(--line)] px-3 text-sm" id="account-search" type="search" name="q" value="<?= html_escape($search) ?>" placeholder="Cari nama atau email">
		<button class="min-h-11 rounded-lg border border-[var(--line)] px-4 text-sm font-semibold" type="submit">Cari</button>
		<?php if ($search !== ''): ?><a class="px-3 py-2 text-sm text-[var(--brand)]" href="<?= site_url('akun') ?>">Reset</a><?php endif; ?>
	</form>
	<div class="overflow-x-auto">
		<table class="w-full min-w-[38rem] text-left text-sm">
			<thead><tr><th class="px-5 py-3">Akun</th><th class="px-5 py-3">Peran</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th></tr></thead>
			<tbody class="divide-y divide-[var(--line)]">
				<?php foreach ($accounts as $account): ?>
					<?php $own_account = (int) $account['id'] === (int) $current_user['id']; ?>
					<tr>
						<td class="px-5 py-3">
							<p class="font-semibold"><?= html_escape($account['name']) ?><?= $own_account ? ' · Anda' : '' ?></p>
							<p class="text-sm text-[var(--muted)]"><?= html_escape($account['email']) ?></p>
						</td>
						<td class="px-5 py-3"><?= $account['role'] === 'admin' ? 'Administrator' : 'Operator' ?></td>
						<td class="px-5 py-3"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold <?= $account['is_active'] ? 'bg-[var(--brand-soft)] text-[var(--brand)]' : 'bg-gray-100 text-gray-700' ?>"><?= $account['is_active'] ? 'Aktif' : 'Nonaktif' ?></span></td>
						<td class="px-5 py-3">
							<div class="flex items-center justify-end gap-2">
								<a class="inline-flex min-h-11 items-center rounded-lg border border-[var(--line)] px-3 font-semibold text-[var(--brand)]" href="<?= site_url('akun/ubah/' . $account['id']) ?>">Ubah</a>
								<?php if ( ! $own_account): ?>
									<?= form_open('akun/status/' . $account['id'], $account['is_active'] ? array('onsubmit' => "return confirm('Nonaktifkan akun ini? Aksesnya akan dicabut.')") : array()) ?>
										<button class="min-h-11 rounded-lg px-3 font-semibold <?= $account['is_active'] ? 'text-[var(--danger)]' : 'text-[var(--brand)]' ?>" name="action" value="<?= $account['is_active'] ? 'deactivate' : 'activate' ?>" type="submit"><?= $account['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
									<?= form_close() ?>
								<?php endif; ?>
							</div>
						</td>
					</tr>
				<?php endforeach; ?>
				<?php if ( ! $accounts): ?><tr><td class="px-5 py-8 text-center text-[var(--muted)]" colspan="4">Tidak ada akun yang cocok.</td></tr><?php endif; ?>
			</tbody>
		</table>
	</div>
</section>
