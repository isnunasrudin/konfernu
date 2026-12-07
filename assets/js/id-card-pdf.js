(function () {
	const button = document.getElementById('download-id-cards');
	if (!button) return;

	const cards = Array.from(document.querySelectorAll('.id-card-output'));
	const status = document.getElementById('id-card-pdf-status');
	const width = Number(button.dataset.width);
	const height = Number(button.dataset.height);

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

	function drawCard(canvas, card) {
		const bounds = card.getBoundingClientRect();
		const context = canvas.getContext('2d', { alpha: false });
		context.setTransform(canvas.width / bounds.width, 0, 0, canvas.height / bounds.height, 0, 0);
		context.fillStyle = '#fff';
		context.fillRect(0, 0, bounds.width, bounds.height);

		for (const layer of card.children) {
			const rect = layer.getBoundingClientRect();
			const x = rect.left - bounds.left;
			const y = rect.top - bounds.top;
			if (layer instanceof HTMLImageElement) {
				drawImage(context, layer, x, y, rect.width, rect.height);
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

	button.addEventListener('click', async function () {
		button.disabled = true;
		status.hidden = false;
		status.textContent = 'Menyiapkan PDF…';
		try {
			if (!window.jspdf) {
				status.textContent = 'Pustaka PDF gagal dimuat. Muat ulang halaman lalu coba lagi.';
				return;
			}
			const images = Array.from(document.querySelectorAll('.id-card-output img'));
			try {
				await Promise.all(images.map(function (image) { return image.decode(); }));
			} catch (error) {
				status.textContent = 'Gambar bingkai atau foto gagal dimuat. Muat ulang halaman lalu coba lagi.';
				return;
			}
			if (document.fonts) await document.fonts.ready;

			const orientation = width > height ? 'landscape' : 'portrait';
			const pdf = new window.jspdf.jsPDF({ unit: 'mm', format: [width, height], orientation, compress: true });
			const canvas = document.createElement('canvas');
			const dpi = Math.min(300, 4096 * 25.4 / Math.max(width, height));
			canvas.width = Math.max(1, Math.round(width * dpi / 25.4));
			canvas.height = Math.max(1, Math.round(height * dpi / 25.4));

			for (const [index, card] of cards.entries()) {
				if (index > 0) pdf.addPage([width, height], orientation);
				drawCard(canvas, card);
				pdf.addImage(canvas.toDataURL('image/jpeg', 0.94), 'JPEG', 0, 0, width, height);
				if (index % 5 === 4) {
					status.textContent = 'Menyiapkan PDF… ' + (index + 1) + ' / ' + cards.length;
					await new Promise(function (resolve) { window.setTimeout(resolve, 0); });
				}
			}
			pdf.save('id-card.pdf');
			status.hidden = true;
		} catch (error) {
			status.textContent = 'PDF gagal dibuat. Pastikan semua gambar tampil lalu coba lagi.';
		} finally {
			button.disabled = false;
		}
	});
}());
