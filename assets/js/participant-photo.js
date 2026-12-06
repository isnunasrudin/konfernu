(function () {
	const form = document.getElementById('participant-form');
	const input = document.getElementById('photo');
	const editor = document.getElementById('photo-crop');
	const error = document.getElementById('photo-crop-error');
	const canvas = document.getElementById('photo-crop-preview');
	const context = canvas.getContext('2d', { alpha: false });
	const zoom = document.getElementById('photo-crop-zoom');
	const horizontal = document.getElementById('photo-crop-x');
	const vertical = document.getElementById('photo-crop-y');
	let image;
	const pointers = new Map();
	let overflowX = 0;
	let overflowY = 0;
	let cropped;
	let encoding = false;

	const setError = function (message) {
		input.setCustomValidity(message);
		error.textContent = message;
	};

	const measure = function () {
		const scale = Math.max(canvas.width / image.naturalWidth, canvas.height / image.naturalHeight) * Number(zoom.value);
		const width = image.naturalWidth * scale;
		const height = image.naturalHeight * scale;
		overflowX = Math.max(0, width - canvas.width);
		overflowY = Math.max(0, height - canvas.height);
		return { width, height };
	};

	const draw = function (size = measure()) {
		horizontal.disabled = overflowX < 0.01;
		vertical.disabled = overflowY < 0.01;

		context.fillStyle = '#fff';
		context.fillRect(0, 0, canvas.width, canvas.height);
		context.drawImage(image, -overflowX * Number(horizontal.value) / 100, -overflowY * Number(vertical.value) / 100, size.width, size.height);
	};

	const reset = function () {
		zoom.value = 1;
		horizontal.value = vertical.value = 50;
		draw();
	};

	input.addEventListener('change', function () {
		editor.hidden = true;
		image = null;
		pointers.clear();
		setError('');
		const source = input.files[0];
		if (!source) return;
		if (!context || source.size > 2 * 1024 * 1024) {
			setError(context ? 'Ukuran foto maksimal 2 MB.' : 'Browser tidak dapat menyiapkan potongan foto.');
			return;
		}
		input.setCustomValidity('Tunggu sampai foto selesai dimuat.');
		const url = URL.createObjectURL(source);
		const selected = new Image();
		selected.onload = function () {
			URL.revokeObjectURL(url);
			if (input.files[0] !== source) return;
			image = selected;
			reset();
			editor.hidden = false;
			setError('');
		};
		selected.onerror = function () {
			URL.revokeObjectURL(url);
			if (input.files[0] === source) setError('Foto tidak dapat dibuka. Pilih JPEG, PNG, atau WebP.');
		};
		selected.src = url;
	});

	[zoom, horizontal, vertical].forEach(function (control) {
		control.addEventListener('input', function () { draw(); });
	});
	document.getElementById('photo-crop-reset').addEventListener('click', reset);

	const gesture = function () {
		const [first, second] = pointers.values();
		if (!second) return { x: first.clientX, y: first.clientY, distance: 0 };
		return {
			x: (first.clientX + second.clientX) / 2,
			y: (first.clientY + second.clientY) / 2,
			distance: Math.hypot(first.clientX - second.clientX, first.clientY - second.clientY)
		};
	};
	const setPosition = function (control, offset, overflow) {
		if (overflow < 0.01) return;
		control.value = Math.max(0, Math.min(100, offset / overflow * 100));
	};

	canvas.addEventListener('pointerdown', function (event) {
		if (!image || event.button !== 0 || pointers.size >= 2) return;
		if (pointers.size && event.pointerType !== 'touch') return;
		canvas.setPointerCapture(event.pointerId);
		pointers.set(event.pointerId, event);
	});
	canvas.addEventListener('pointermove', function (event) {
		if (!pointers.has(event.pointerId)) return;
		const previous = gesture();
		pointers.set(event.pointerId, event);
		const current = gesture();
		const bounds = canvas.getBoundingClientRect();
		if (!bounds.width || !bounds.height) return;
		const startZoom = Number(zoom.value);
		const offsetX = overflowX * Number(horizontal.value) / 100;
		const offsetY = overflowY * Number(vertical.value) / 100;
		if (previous.distance > 0 && current.distance > 0) {
			zoom.value = Math.max(Number(zoom.min), Math.min(Number(zoom.max), startZoom * current.distance / previous.distance));
		}
		const scale = Number(zoom.value) / startZoom;
		const size = measure();
		setPosition(horizontal, offsetX * scale + ((previous.x - bounds.left) * scale - (current.x - bounds.left)) * canvas.width / bounds.width, overflowX);
		setPosition(vertical, offsetY * scale + ((previous.y - bounds.top) * scale - (current.y - bounds.top)) * canvas.height / bounds.height, overflowY);
		draw(size);
	});
	const releasePointer = function (event) { pointers.delete(event.pointerId); };
	canvas.addEventListener('pointerup', releasePointer);
	canvas.addEventListener('pointercancel', releasePointer);
	canvas.addEventListener('lostpointercapture', releasePointer);

	form.addEventListener('formdata', function (event) {
		if (cropped && !input.disabled) event.formData.set(input.name, cropped, 'foto.jpg');
	});
	form.addEventListener('submit', function (event) {
		if (cropped || input.disabled || !input.files.length) return;
		event.preventDefault();
		if (!image || encoding) return;
		const source = input.files[0];
		encoding = true;
		canvas.toBlob(function (blob) {
			encoding = false;
			if (input.disabled || input.files[0] !== source) return;
			if (!blob) {
				error.textContent = 'Potongan foto gagal dibuat. Coba simpan kembali.';
				return;
			}
			cropped = blob;
			try {
				form.requestSubmit(event.submitter || undefined);
			} finally {
				cropped = null;
			}
		}, 'image/jpeg', 0.92);
	});
}());
