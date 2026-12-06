(function () {
	const panel = document.getElementById('participant-import');
	const toggle = document.getElementById('open-participant-import');
	const upload = document.getElementById('participant-import-upload');
	const picker = upload.elements.group_id;
	const fileInput = document.getElementById('participant-import-file');
	const templateButton = document.getElementById('participant-import-template');
	const modal = document.getElementById('participant-import-preview');
	const edit = document.getElementById('participant-import-edit');
	const container = document.getElementById('participant-import-rows');
	const count = document.getElementById('participant-import-count');
	const format = document.getElementById('participant-import-format');
	const uploadError = document.getElementById('participant-import-error');
	const saveError = document.getElementById('participant-import-save-error');
	const previewButton = upload.querySelector('button[type="submit"]');
	const saveButton = edit.querySelector('button[type="submit"]');
	const columns = { participant: ['nama', 'jabatan', 'delegasi'], guest: ['nama', 'alamat'], committee: ['nama', 'jabatan'] };
	const inputClass = 'min-h-11 w-full rounded-lg border border-[var(--line)] bg-white px-3 text-sm font-normal';
	let draft;
	let saving = false;

	function updateFormat() {
		const selected = picker.selectedOptions[0];
		if (!selected) return;
		const kind = selected.dataset.kind;
		format.textContent = 'Sheet pertama: ' + columns[kind].join(', ') + '. File .xls atau .xlsx, maksimal 1 MB dan 200 baris.'
			+ (kind === 'committee' ? ' Foto 3:4 dapat ditambahkan di pratinjau.' : '');
	}

	toggle.addEventListener('click', function () {
		panel.hidden = !panel.hidden;
		toggle.setAttribute('aria-expanded', String(!panel.hidden));
		if (!panel.hidden) picker.focus();
	});
	picker.addEventListener('change', updateFormat);
	updateFormat();

	function runSpreadsheet(task, transfer = []) {
		return new Promise(function (resolve, reject) {
			const worker = new Worker(upload.dataset.workerUrl);
			const finish = function () { window.clearTimeout(timer); worker.terminate(); };
			const timer = window.setTimeout(function () {
				finish();
				reject(new Error('Pemrosesan Excel terlalu lama. Coba file dengan ukuran lebih kecil.'));
			}, 15000);
			worker.onmessage = function ({ data }) {
				finish();
				if (data.error) reject(new Error(data.error));
				else resolve(data.value);
			};
			worker.onerror = function () {
				finish();
				reject(new Error('Pembaca Excel gagal dimuat. Muat ulang halaman dan coba lagi.'));
			};
			worker.postMessage(task, transfer);
		});
	}

	templateButton.addEventListener('click', async function () {
		const selected = picker.selectedOptions[0];
		if (!selected) return;
		templateButton.disabled = true;
		uploadError.textContent = '';
		try {
			const buffer = await runSpreadsheet({ action: 'template', columns: columns[selected.dataset.kind] });
			const url = URL.createObjectURL(new Blob([buffer], { type: 'application/vnd.ms-excel' }));
			const link = document.createElement('a');
			link.href = url;
			link.download = 'konfernu-' + selected.textContent.trim().toLowerCase() + '.xls';
			link.click();
			window.setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
		} catch (error) {
			uploadError.textContent = error.message;
		} finally {
			templateButton.disabled = false;
		}
	});

	async function post(url, body) {
		const response = await fetch(url, { method: 'POST', body: body, credentials: 'same-origin' });
		if (!(response.headers.get('content-type') || '').includes('application/json')) {
			throw new Error('Permintaan gagal. Periksa ukuran file dan sesi login.');
		}
		const data = await response.json();
		if (!response.ok) {
			const failure = new Error(data.message);
			failure.row = data.row;
			throw failure;
		}
		return data;
	}

	function field(row, control, label, key) {
		const wrapper = document.createElement('label');
		wrapper.className = 'grid min-w-0 gap-1.5 text-xs font-bold';
		wrapper.append(label, control);
		control.className = inputClass;
		control.dataset.column = key;
		row.append(wrapper);
		return control;
	}

	function textField(row, label, key, value, limit, required) {
		const control = field(row, document.createElement('input'), label, key);
		control.type = 'text';
		control.value = value;
		control.dataset.limit = limit;
		control.required = required;
	}

	function updateCount() {
		const rows = container.children.length;
		count.textContent = draft.group + ' · ' + rows + ' partisipan';
		saveButton.disabled = rows === 0 || saving;
	}

	function addRow(record, index) {
		const row = document.createElement('div');
		row.className = 'grid gap-3 rounded-xl border border-[var(--line)] bg-white p-3 sm:items-end '
			+ (draft.kind === 'guest' ? 'sm:grid-cols-[auto_repeat(2,minmax(0,1fr))_auto]' : 'sm:grid-cols-[auto_repeat(3,minmax(0,1fr))_auto]');
		const number = document.createElement('span');
		number.className = 'self-center text-xs font-semibold text-[var(--muted)]';
		number.textContent = 'Baris ' + (index + 1);
		row.append(number);
		textField(row, 'Nama', 'nama', record.nama, 190, true);
		if (draft.kind === 'guest') textField(row, 'Alamat', 'alamat', record.alamat, 4000, false);
		else textField(row, 'Jabatan', 'jabatan', record.jabatan, 150, false);

		if (draft.kind === 'participant') {
			const select = field(row, document.createElement('select'), 'Delegasi', 'delegation_id');
			select.add(new Option('Tanpa delegasi', ''));
			draft.delegations.forEach(function (item) { select.add(new Option(item.name, item.id)); });
			if (record.delegasi && !record.delegation_id) {
				const unresolved = new Option('Periksa: ' + record.delegasi, '');
				unresolved.disabled = true;
				select.add(unresolved, 0);
				select.selectedIndex = 0;
			} else select.value = record.delegation_id || '';
		} else if (draft.kind === 'committee') {
			const photo = field(row, document.createElement('input'), 'Foto 3:4 (opsional)', 'photo');
			photo.type = 'file';
			photo.accept = 'image/jpeg,image/png,image/webp';
			photo.classList.add('py-2');
		}
		const remove = document.createElement('button');
		remove.className = 'min-h-11 justify-self-start rounded-lg border border-[var(--line)] px-3 text-xs font-bold text-[var(--danger)]';
		remove.type = 'button';
		remove.textContent = 'Hapus baris';
		remove.setAttribute('aria-label', 'Hapus baris ' + (index + 1));
		remove.addEventListener('click', function () { row.remove(); updateCount(); });
		row.append(remove);
		container.append(row);
	}

	upload.addEventListener('submit', async function (event) {
		event.preventDefault();
		if (previewButton.disabled) return;
		previewButton.disabled = true;
		uploadError.textContent = '';
		try {
			const file = fileInput.files[0];
			const extension = file?.name.toLowerCase().split('.').pop();
			if (!file || !['xls', 'xlsx'].includes(extension) || file.size > 1024 * 1024) {
				throw new Error('Pilih file .xls atau .xlsx dengan ukuran maksimal 1 MB.');
			}
			const body = new FormData(upload);
			const buffer = await file.arrayBuffer();
			const worksheet = await runSpreadsheet({ action: 'read', buffer, extension }, [buffer]);
			body.set('worksheet', JSON.stringify(worksheet));
			draft = await post(upload.action, body);
			container.replaceChildren();
			draft.rows.forEach(addRow);
			updateCount();
			saveError.hidden = true;
			modal.showModal();
		} catch (error) {
			uploadError.textContent = error.message;
		} finally {
			previewButton.disabled = false;
		}
	});

	edit.querySelectorAll('[data-import-close]').forEach(function (button) {
		button.addEventListener('click', function () { if (!saving) modal.close(); });
	});
	modal.addEventListener('cancel', function (event) { if (saving) event.preventDefault(); });
	modal.addEventListener('close', function () { previewButton.focus(); });

	edit.addEventListener('submit', async function (event) {
		event.preventDefault();
		if (saving || !container.children.length) return;
		const body = new FormData(upload);
		body.set('draft', draft.token);
		const rows = Array.from(container.children);
		saveError.hidden = true;
		try {
			const data = rows.map(function (row, index) {
				const record = {};
				row.querySelectorAll('[data-column]').forEach(function (control) {
					const key = control.dataset.column;
					if (control.type === 'file') {
						const file = control.files[0];
						if (file && file.size > 2 * 1024 * 1024) {
							throw Object.assign(new Error('Foto maksimal 2 MB.'), { row: index });
						}
						if (file) body.set('photo_' + index, file);
						record.photo = Boolean(file);
					} else {
						if (control.tagName === 'SELECT' && control.selectedOptions[0].disabled) {
							throw Object.assign(new Error('Periksa pilihan delegasi.'), { row: index });
						}
						if (control.dataset.limit && Array.from(control.value.trim()).length > Number(control.dataset.limit)) {
							throw Object.assign(new Error('Isian melebihi batas ' + control.dataset.limit + ' karakter.'), { row: index });
						}
						record[key] = control.value;
					}
				});
				return record;
			});
			body.set('rows', JSON.stringify(data));
			saving = true;
			saveButton.disabled = true;
			const result = await post(upload.dataset.saveUrl, body);
			window.location.assign(result.redirect);
		} catch (error) {
			saveError.textContent = error.message;
			saveError.hidden = false;
			if (Number.isInteger(error.row) && rows[error.row]) {
				const row = rows[error.row];
				saveError.textContent = row.firstElementChild.textContent + ' · ' + error.message;
				row.scrollIntoView({ block: 'nearest' });
				row.querySelector('input, select').focus({ preventScroll: true });
			}
		} finally {
			saving = false;
			updateCount();
		}
	});
}());
