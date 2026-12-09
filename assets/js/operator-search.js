(function () {
	const form = document.getElementById('operator-participant-search');
	if (!form) return;

	const button = form.querySelector('button[type="submit"]');
	const status = document.getElementById('operator-search-status');
	const results = document.getElementById('operator-search-results');

	function createResult(person) {
		const entry = document.createElement('li');
		entry.className = 'flex flex-wrap items-center justify-between gap-2 py-3';

		const identity = document.createElement('div');
		const name = document.createElement('p');
		name.className = 'text-sm font-semibold';
		name.textContent = person.name;
		const details = document.createElement('p');
		details.className = 'text-xs text-[var(--muted)]';
		details.textContent = [person.group_name, person.title, person.delegation_name].filter(Boolean).join(' · ');
		identity.append(name, details);

		const badge = document.createElement('span');
		const attended = Number(person.attended) === 1;
		const enrolled = Number(person.enrolled) === 1;
		badge.className = 'rounded-full px-3 py-1 text-xs font-semibold ' + (attended ? 'bg-green-50 text-green-900' : 'bg-[var(--surface-muted)] text-[var(--muted)]');
		badge.textContent = attended ? 'Sudah hadir' : enrolled ? 'Belum hadir' : 'Tidak terdaftar di kegiatan';
		entry.append(identity, badge);
		return entry;
	}

	form.addEventListener('submit', async function (event) {
		event.preventDefault();
		if (button.disabled) return;

		const params = new URLSearchParams(new FormData(form));
		params.set('q', params.get('q').trim());
		button.disabled = true;
		results.replaceChildren();
		status.textContent = 'Mencari…';
		try {
			const url = new URL(form.action);
			params.forEach(function (value, field) { url.searchParams.set(field, value); });
			const response = await fetch(url, { headers: { Accept: 'application/json' } });
			const data = await response.json();
			if (!response.ok) {
				status.textContent = data.message || 'Pencarian gagal. Coba lagi.';
				return;
			}
			results.replaceChildren(...data.participants.map(createResult));
			status.textContent = data.more ? 'Menampilkan 25 hasil pertama. Persempit kata kunci.' :
				(data.participants.length ? data.participants.length + ' partisipan ditemukan.' : 'Tidak ada partisipan yang cocok.');
		} catch (error) {
			status.textContent = 'Pencarian gagal. Muat ulang halaman atau coba lagi.';
		} finally {
			button.disabled = false;
		}
	});
}());
