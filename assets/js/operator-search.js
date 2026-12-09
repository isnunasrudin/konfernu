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
		const actions = document.createElement('div');
		actions.className = 'flex flex-wrap items-center gap-2';
		actions.append(badge);
		if (form.dataset.eventOpen === '1' && enrolled && !attended) {
			const manual = document.createElement('button');
			manual.type = 'button';
			manual.className = 'min-h-11 rounded-xl border border-[var(--line)] px-3 text-xs font-bold text-[var(--brand)] disabled:opacity-60';
			manual.textContent = 'Absen manual';
			manual.setAttribute('aria-label', 'Absen manual untuk ' + person.name);
			manual.addEventListener('click', function () {
				manual.disabled = true;
				status.textContent = 'Memproses presensi ' + person.name + '…';
				document.dispatchEvent(new CustomEvent('manual-attendance', { detail: {
					participantId: person.id,
					onResult: function (outcome, message) {
						status.textContent = person.name + ' · ' + message;
						if (outcome === 'success' || outcome === 'already') {
							badge.textContent = 'Sudah hadir';
							badge.className = 'rounded-full px-3 py-1 text-xs font-semibold bg-green-50 text-green-900';
							manual.remove();
						} else {
							manual.disabled = false;
						}
					}
				} }));
			});
			actions.append(manual);
		}
		entry.append(identity, actions);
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
