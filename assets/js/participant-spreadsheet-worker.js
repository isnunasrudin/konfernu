importScripts('../vendor/sheetjs/xlsx.full.min.js');

function excelRows(buffer, extension) {
	const bytes = new Uint8Array(buffer);
	const compoundFile = [0xd0, 0xcf, 0x11, 0xe0, 0xa1, 0xb1, 0x1a, 0xe1].every((byte, index) => bytes[index] === byte);
	const rawBiff = bytes[0] === 0x09 && [0x00, 0x02, 0x04, 0x08].includes(bytes[1]);
	const zipFile = bytes[0] === 0x50 && bytes[1] === 0x4b && bytes[2] === 0x03 && bytes[3] === 0x04;
	if (!(extension === 'xls' && (compoundFile || rawBiff)) && !(extension === 'xlsx' && zipFile)) {
		throw new Error('Isi file tidak sesuai dengan format Excel .xls atau .xlsx.');
	}

	let workbook;
	try {
		workbook = XLSX.read(buffer, { type: 'array', sheets: 0, cellFormula: false, cellHTML: false });
	} catch (error) {
		throw new Error('File Excel tidak dapat dibaca. Periksa apakah file rusak atau dilindungi kata sandi.');
	}
	const sheet = workbook.Sheets[workbook.SheetNames[0]];
	if (!sheet) throw new Error('File Excel belum berisi sheet.');
	const rows = new Map();
	let firstColumn = Infinity;
	let lastColumn = -1;
	for (const address of Object.keys(sheet)) {
		if (address.startsWith('!')) continue;
		const cell = sheet[address];
		const value = String(cell.w ?? cell.v ?? '').trim();
		if (!value) continue;
		const position = XLSX.utils.decode_cell(address);
		firstColumn = Math.min(firstColumn, position.c);
		lastColumn = Math.max(lastColumn, position.c);
		if (lastColumn - firstColumn >= 3) throw new Error('Sheet pertama memiliki kolom tambahan. Gunakan template sesuai kelompok.');
		if (!rows.has(position.r)) rows.set(position.r, new Map());
		rows.get(position.r).set(position.c, value);
		if (rows.size > 201) throw new Error('Maksimal 200 partisipan per impor.');
	}
	return Array.from(rows).sort((a, b) => a[0] - b[0]).map(function ([, cells]) {
		return Array.from({ length: lastColumn - firstColumn + 1 }, function (_, index) {
			return cells.get(firstColumn + index) || '';
		});
	});
}

self.onmessage = function ({ data }) {
	try {
		if (data.action === 'template') {
			const workbook = XLSX.utils.book_new();
			const sheet = XLSX.utils.aoa_to_sheet([data.columns]);
			sheet['!cols'] = data.columns.map(() => ({ wch: 28 }));
			XLSX.utils.book_append_sheet(workbook, sheet, 'Partisipan');
			const buffer = XLSX.write(workbook, { bookType: 'biff8', type: 'array' });
			self.postMessage({ value: buffer }, [buffer]);
		} else {
			self.postMessage({ value: excelRows(data.buffer, data.extension) });
		}
	} catch (error) {
		self.postMessage({ error: error.message || 'File Excel tidak dapat diproses.' });
	}
};
