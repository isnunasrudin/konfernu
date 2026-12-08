(function () {
	const toolbar = document.getElementById('id-card-downloads');
	if (!toolbar) return;

	const buttons = Array.from(toolbar.querySelectorAll('[data-download-format]'));
	const cards = Array.from(document.querySelectorAll('.id-card-output'));
	const batch = new Set(cards.map(function (card) { return card.dataset.participantId; })).size > 1;
	const status = document.getElementById('id-card-export-status');

	try {
		for (const qr of document.querySelectorAll('[data-attendance-qr]')) {
			const container = document.createElement('div');
			new QRCode(container, {
				text: qr.dataset.attendanceQr,
				width: 512,
				height: 512,
				correctLevel: QRCode.CorrectLevel.M
			});
			const context = qr.getContext('2d');
			context.fillStyle = '#fff';
			context.fillRect(0, 0, qr.width, qr.height);
			context.drawImage(container.querySelector('canvas'), 64, 64);
		}
	} catch (error) {
		buttons.forEach(function (button) { button.disabled = true; });
		status.hidden = false;
		status.textContent = 'QR presensi gagal dimuat. Muat ulang halaman sebelum mengunduh.';
	}

	function drawImage(context, image, x, y, width, height) {
		if (getComputedStyle(image).objectFit === 'cover') {
			const scale = Math.max(width / image.naturalWidth, height / image.naturalHeight);
			const sourceWidth = width / scale;
			const sourceHeight = height / scale;
			context.drawImage(image, (image.naturalWidth - sourceWidth) / 2, (image.naturalHeight - sourceHeight) / 2,
				sourceWidth, sourceHeight, x, y, width, height);
		} else {
			context.drawImage(image, x, y, width, height);
		}
	}

	function drawCard(canvas, card, opaque) {
		const bounds = card.getBoundingClientRect();
		const context = canvas.getContext('2d');
		context.setTransform(canvas.width / bounds.width, 0, 0, canvas.height / bounds.height, 0, 0);
		context.clearRect(0, 0, bounds.width, bounds.height);
		if (opaque) {
			context.fillStyle = '#fff';
			context.fillRect(0, 0, bounds.width, bounds.height);
		}

		for (const layer of card.children) {
			const rect = layer.getBoundingClientRect();
			const x = rect.left - bounds.left;
			const y = rect.top - bounds.top;
			if (layer instanceof HTMLImageElement) {
				drawImage(context, layer, x, y, rect.width, rect.height);
				continue;
			}
			if (layer instanceof HTMLCanvasElement) {
				context.imageSmoothingEnabled = false;
				context.drawImage(layer, x, y, rect.width, rect.height);
				context.imageSmoothingEnabled = true;
				continue;
			}

			const style = getComputedStyle(layer);
			const text = layer.textContent.trim().replace(/[\t\r\n\f ]+/g, ' ');
			context.font = style.fontWeight + ' ' + style.fontSize + ' ' + style.fontFamily;
			context.fillStyle = style.color;
			context.textAlign = style.textAlign;
			const metrics = context.measureText(text);
			const baseline = Number.isFinite(metrics.fontBoundingBoxAscent)
				? (rect.height + metrics.fontBoundingBoxAscent - metrics.fontBoundingBoxDescent) / 2
				: (rect.height + parseFloat(style.fontSize) * 0.6) / 2;
			const anchor = style.textAlign === 'center' ? rect.width / 2 : style.textAlign === 'right' ? rect.width : 0;
			context.fillText(text, x + anchor, y + baseline);
		}
	}

	function normalizeFilePart(value, maxBytes) {
		const normalized = value.normalize('NFC').toLowerCase().replace(/[^\p{L}\p{N}\p{M}]+/gu, '-').replace(/^-|-$/g, '');
		const { read } = new TextEncoder().encodeInto(normalized, new Uint8Array(maxBytes));
		return normalized.slice(0, read).replace(/-$/, '');
	}

	function fileName(card, extension) {
		const name = normalizeFilePart(card.dataset.participantName, 72);
		const address = normalizeFilePart(card.dataset.participantAddress ?? '', 130);
		const side = extension === 'pdf' ? '' : card.dataset.side;
		return ['id-card', card.dataset.participantId, name, address, side].filter(Boolean).join('-') + '.' + extension;
	}

	function encodeCard(canvas, format) {
		const mimeType = format === 'png' ? 'image/png' : 'image/jpeg';
		const quality = format === 'pdf' ? 0.94 : 0.85;
		return new Promise(function (resolve, reject) {
			canvas.toBlob(function (blob) {
				if (blob && blob.type === mimeType) resolve(blob);
				else reject(new Error('Gambar gagal dibuat pada ukuran asli template.'));
			}, mimeType, quality);
		});
	}

	function download(blob, name) {
		const url = URL.createObjectURL(blob);
		const link = document.createElement('a');
		link.href = url;
		link.download = name;
		document.body.appendChild(link);
		link.click();
		link.remove();
		window.setTimeout(function () { URL.revokeObjectURL(url); }, 60000);
	}

	toolbar.addEventListener('click', async function (event) {
		const selected = event.target.closest('[data-download-format]');
		if (!selected || selected.disabled) return;
		const format = selected.dataset.downloadFormat;
		const asPdf = format === 'pdf';
		const useZip = asPdf ? batch : cards.length > 1;
		buttons.forEach(function (button) { button.disabled = true; });
		status.hidden = false;
		status.textContent = 'Menyiapkan ' + format.toUpperCase() + '…';
		try {
			if (useZip && !window.fflate) {
				status.textContent = 'Pustaka ZIP gagal dimuat. Muat ulang halaman lalu coba lagi.';
				return;
			}
			if (asPdf && !window.jspdf) {
				status.textContent = 'Pustaka PDF gagal dimuat. Muat ulang halaman lalu coba lagi.';
				return;
			}
			if (document.fonts) await document.fonts.ready;
			const canvas = document.createElement('canvas');
			const files = Object.create(null);
			let pdf;

			for (const [index, card] of cards.entries()) {
				status.textContent = 'Menyiapkan ' + format.toUpperCase() + ' ' + (index + 1) + ' / ' + cards.length + '…';
				try {
					await Promise.all(Array.from(card.querySelectorAll('img'), function (image) { return image.decode(); }));
				} catch (error) {
					status.textContent = 'Gambar bingkai atau foto gagal dimuat. Muat ulang halaman lalu coba lagi.';
					return;
				}

				const width = Number(card.dataset.width);
				const height = Number(card.dataset.height);
				if (canvas.width !== width) canvas.width = width;
				if (canvas.height !== height) canvas.height = height;
				drawCard(canvas, card, format !== 'png');
				const image = await encodeCard(canvas, format);
				if (asPdf) {
					const pdfWidth = Number(card.dataset.pdfWidth);
					const pdfHeight = Number(card.dataset.pdfHeight);
					const pageSize = [pdfWidth, pdfHeight];
					const orientation = pdfWidth > pdfHeight ? 'landscape' : 'portrait';
					const millimetersPerPixel = Math.min(pdfWidth / width, pdfHeight / height);
					const imageWidth = width * millimetersPerPixel;
					const imageHeight = height * millimetersPerPixel;
					if (!pdf) {
						pdf = new window.jspdf.jsPDF({ unit: 'mm', format: pageSize, orientation, compress: false });
					} else {
						pdf.addPage(pageSize, orientation);
					}
					pdf.addImage(new Uint8Array(await image.arrayBuffer()), 'JPEG',
						(pdfWidth - imageWidth) / 2, (pdfHeight - imageHeight) / 2, imageWidth, imageHeight);
					if (cards[index + 1]?.dataset.participantId !== card.dataset.participantId) {
						const name = fileName(card, 'pdf');
						if (useZip) files[name] = new Uint8Array(pdf.output('arraybuffer'));
						else pdf.save(name);
						pdf = null;
					}
				} else if (useZip) {
					files[fileName(card, format)] = new Uint8Array(await image.arrayBuffer());
				} else {
					download(image, fileName(card, format));
				}
			}

			if (useZip) {
				const archive = window.fflate.zipSync(files, { level: 0 });
				const archiveName = format === 'png' ? 'id-card-batch.zip' : 'id-card-' + format + '-batch.zip';
				download(new Blob([archive], { type: 'application/zip' }), archiveName);
			}
			status.hidden = true;
		} catch (error) {
			status.textContent = 'Unduhan gagal dibuat. Pastikan bingkai dan foto tampil, lalu coba lagi.';
		} finally {
			buttons.forEach(function (button) { button.disabled = false; });
		}
	});
}());
