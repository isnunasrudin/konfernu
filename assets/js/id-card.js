(function () {
	const editor = document.getElementById('id-card-editor');
	if (!editor) return;

	const canvas = document.getElementById('id-card-canvas');
	const workspace = document.getElementById('id-card-workspace');
	const tools = document.getElementById('id-card-tools');
	const zoomOutput = document.getElementById('id-card-zoom');
	const zoomOut = tools.querySelector('[data-card-tool="out"]');
	const zoomIn = tools.querySelector('[data-card-tool="in"]');
	const panTool = tools.querySelector('[data-card-tool="pan"]');
	const frame = document.getElementById('id-card-frame');
	const placeholder = document.getElementById('id-card-placeholder');
	const previewError = document.getElementById('id-card-preview-error');
	const upload = document.getElementById('id-card-upload');
	const savedSource = frame.getAttribute('src');
	let previewUrl = null;
	let zoom = 100;
	let panX = 0;
	let panY = 0;
	let pan = null;

	const updateWorkspace = function () {
		const scale = zoom / 100;
		const limitX = Math.max(0, (workspace.clientWidth + canvas.offsetWidth * scale) / 2 - 32);
		const limitY = Math.max(0, (workspace.clientHeight + canvas.offsetHeight * scale) / 2 - 32);
		panX = Math.max(-limitX, Math.min(limitX, panX));
		panY = Math.max(-limitY, Math.min(limitY, panY));
		canvas.style.transform = 'translate(' + panX + 'px, ' + panY + 'px) scale(' + scale + ')';
		canvas.style.setProperty('--handle-scale', 1 / scale);
		zoomOutput.value = zoom + '%';
		zoomOut.disabled = zoom === 50;
		zoomIn.disabled = zoom === 300;
	};
	tools.addEventListener('click', function (event) {
		const tool = event.target.closest('[data-card-tool]');
		if (!tool) return;
		switch (tool.dataset.cardTool) {
			case 'out': zoom = Math.max(50, zoom - 25); break;
			case 'in': zoom = Math.min(300, zoom + 25); break;
			case 'reset': zoom = 100; panX = 0; panY = 0; break;
			case 'pan': {
				const active = workspace.toggleAttribute('data-pan-mode');
				panTool.setAttribute('aria-pressed', String(active));
				break;
			}
		}
		updateWorkspace();
	});
	workspace.addEventListener('wheel', function (event) {
		if (!event.ctrlKey || !event.deltaY) return;
		event.preventDefault();
		const unit = event.deltaMode === 1 ? 16 : event.deltaMode === 2 ? workspace.clientHeight : 1;
		const step = Math.max(1, Math.min(25, Math.round(Math.abs(event.deltaY) * unit / 4)));
		const nextZoom = Math.max(50, Math.min(300, zoom - Math.sign(event.deltaY) * step));
		if (nextZoom === zoom) return;

		const bounds = canvas.getBoundingClientRect();
		const scaleChange = 1 - nextZoom / zoom;
		panX += (event.clientX - bounds.left - bounds.width / 2) * scaleChange;
		panY += (event.clientY - bounds.top - bounds.height / 2) * scaleChange;
		zoom = nextZoom;
		updateWorkspace();
	}, { passive: false });
	workspace.addEventListener('pointerdown', function (event) {
		if (!event.isPrimary || event.button !== 0) return;
		if (!workspace.hasAttribute('data-pan-mode') && event.target.closest('[data-id-layer]')) return;
		event.preventDefault();
		workspace.focus({ preventScroll: true });
		workspace.setPointerCapture(event.pointerId);
		pan = { id: event.pointerId, x: event.clientX - panX, y: event.clientY - panY };
		workspace.setAttribute('data-panning', '');
	});
	workspace.addEventListener('pointermove', function (event) {
		if (!pan || pan.id !== event.pointerId) return;
		panX = event.clientX - pan.x;
		panY = event.clientY - pan.y;
		updateWorkspace();
	});
	workspace.addEventListener('lostpointercapture', function (event) {
		if (!pan || pan.id !== event.pointerId) return;
		pan = null;
		workspace.removeAttribute('data-panning');
	});
	workspace.addEventListener('keydown', function (event) {
		if (event.target !== workspace) return;
		const direction = {
			ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1]
		}[event.key];
		if (!direction) return;
		event.preventDefault();
		panX += direction[0] * 24;
		panY += direction[1] * 24;
		updateWorkspace();
	});

	upload.addEventListener('change', function () {
		if (previewUrl) URL.revokeObjectURL(previewUrl);
		previewUrl = upload.files.length ? URL.createObjectURL(upload.files[0]) : null;
		previewError.hidden = true;
		if (previewUrl || savedSource) frame.src = previewUrl || savedSource;
		else {
			frame.removeAttribute('src');
			workspace.hidden = tools.hidden = true;
			placeholder.hidden = false;
		}
	});
	frame.addEventListener('load', function () {
		workspace.hidden = tools.hidden = false;
		placeholder.hidden = true;
		previewError.hidden = true;
		updateWorkspace();
	});
	frame.addEventListener('error', function () {
		workspace.hidden = tools.hidden = true;
		placeholder.hidden = false;
		previewError.hidden = false;
	});

	const lorem = 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. ';
	let showingInvalidPanel = false;

	editor.querySelectorAll('[data-id-layer]').forEach(function (layer) {
		const panel = editor.querySelector('[data-id-field="' + layer.dataset.idLayer + '"]');
		const input = function (property) { return panel.querySelector('[data-prop="' + property + '"]'); };
		const openPanel = function () { panel.open = true; };
		layer.addEventListener('focus', openPanel);
		layer.addEventListener('click', function () {
			if (!workspace.hasAttribute('data-pan-mode')) openPanel();
		});
		const preview = input('preview_text');
		if (preview) {
			const limit = input('max_chars');
			const label = layer.querySelector('[data-id-layer-text]');
			const updatePreview = function () {
				const length = limit && limit.validity.valid ? Number(limit.value) : 0;
				const custom = preview.value.trim();
				if (!length) {
					label.textContent = custom || label.dataset.defaultSample;
				} else if (custom) {
					label.textContent = Array.from(custom).slice(0, length).join('').trimEnd();
				} else {
					const sample = lorem.repeat(Math.ceil(length / lorem.length)).slice(0, length);
					label.textContent = sample.replace(/ $/, '.');
				}
			};
			preview.addEventListener('input', updatePreview);
			if (limit) limit.addEventListener('input', updatePreview);
			updatePreview();
		}
		const updateLayer = function () {
			layer.hidden = !input('enabled').checked;
			size.setCustomValidity(size.value !== '' && size.valueAsNumber <= 0 ? 'Ukuran harus lebih besar dari nol.' : '');
			const alignment = input('align');
			if (alignment) layer.dataset.cardAlign = alignment.value;
			['x', 'y', 'size', 'color', 'weight'].forEach(function (property) {
				const field = input(property);
				if (!field || !field.validity.valid) return;
				const unit = property === 'x' || property === 'y' ? '%' : property === 'size' ? 'cqw' : '';
				layer.style.setProperty('--card-' + property, field.value + unit);
			});
		};
		panel.addEventListener('input', updateLayer);
		panel.addEventListener('invalid', function () {
			if (showingInvalidPanel) return;
			showingInvalidPanel = true;
			openPanel();
			window.setTimeout(function () { showingInvalidPanel = false; }, 0);
		}, true);

		const x = input('x');
		const y = input('y');
		const size = input('size');
		let drag = null;
		const move = function (field, position) {
			field.value = Math.max(Number(field.min), Math.min(Number(field.max), position)).toFixed(2);
		};
		layer.addEventListener('pointerdown', function (event) {
			if (!event.isPrimary || event.button !== 0 || workspace.hasAttribute('data-pan-mode')) return;
			const bounds = canvas.getBoundingClientRect();
			if (!bounds.width || !bounds.height) return;

			event.preventDefault();
			layer.focus({ preventScroll: true });
			layer.setPointerCapture(event.pointerId);
			const handle = event.target.closest('[data-resize-x]');
			const rect = layer.getBoundingClientRect();
			drag = {
				id: event.pointerId,
				handle: handle,
				startX: event.clientX,
				startY: event.clientY,
				startSize: parseFloat(layer.style.getPropertyValue('--card-size')),
				x: parseFloat(layer.style.getPropertyValue('--card-x')),
				y: parseFloat(layer.style.getPropertyValue('--card-y')),
				width: rect.width,
				height: rect.height
			};
			layer.setAttribute('data-dragging', '');
		});
		layer.addEventListener('pointermove', function (event) {
			if (!drag || drag.id !== event.pointerId) return;
			const bounds = canvas.getBoundingClientRect();
			if (!bounds.width || !bounds.height) return;
			const dx = event.clientX - drag.startX;
			const dy = event.clientY - drag.startY;
			if (drag.handle) {
				const axisX = Number(drag.handle.dataset.resizeX);
				const axisY = Number(drag.handle.dataset.resizeY);
				const vectorX = drag.width * axisX;
				const vectorY = drag.height * axisY;
				const scaleDelta = (dx * vectorX + dy * vectorY) / (vectorX ** 2 + vectorY ** 2);
				const nextSize = drag.startSize * (1 + scaleDelta);
				if (!Number.isFinite(nextSize) || nextSize <= 0) return;
				size.value = Number(nextSize.toPrecision(10));
				const before = layer.getBoundingClientRect();
				updateLayer();
				const after = layer.getBoundingClientRect();
				const anchorX = (1 - axisX) / 2;
				const anchorY = (1 - axisY) / 2;
				move(x, Number(x.value) + (before.left - after.left + (before.width - after.width) * anchorX) / bounds.width * 100);
				move(y, Number(y.value) + (before.top - after.top + (before.height - after.height) * anchorY) / bounds.height * 100);
			} else {
				move(x, drag.x + dx / bounds.width * 100);
				move(y, drag.y + dy / bounds.height * 100);
			}
			updateLayer();
		});
		const endDrag = function (event) {
			if (!drag || drag.id !== event.pointerId) return;
			drag = null;
			layer.removeAttribute('data-dragging');
		};
		layer.addEventListener('pointerup', endDrag);
		layer.addEventListener('pointercancel', endDrag);
		layer.addEventListener('lostpointercapture', endDrag);
		layer.addEventListener('keydown', function (event) {
			const direction = {
				ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1]
			}[event.key];
			if (!direction) return;
			event.preventDefault();
			const step = event.shiftKey ? 2 : .25;
			move(x, Number(x.value) + direction[0] * step);
			move(y, Number(y.value) + direction[1] * step);
			updateLayer();
		});
	});
}());
