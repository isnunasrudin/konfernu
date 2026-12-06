<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Participant_spreadsheet
{
	const MAX_ROWS = 200;

	public function rows($input, $kind)
	{
		if ( ! is_string($input) || strlen($input) > 1024 * 1024) {
			throw new InvalidArgumentException('Data Excel terlalu besar untuk diimpor sekaligus.');
		}
		$sheet = json_decode($input, TRUE);
		if ( ! is_array($sheet) || ! isset($sheet[0]) || ! is_array($sheet[0])) {
			throw new InvalidArgumentException('Sheet Excel belum berisi header.');
		}
		$columns = array(
			'participant' => array('nama', 'jabatan', 'delegasi'),
			'guest' => array('nama', 'alamat'),
			'committee' => array('nama', 'jabatan')
		)[$kind];
		$header = array_map('strtolower', $this->cells(array_shift($sheet)));
		if (count($header) !== count($columns) || array_diff($columns, $header)) {
			throw new InvalidArgumentException('Header untuk kelompok ini harus berisi ' . implode(', ', $columns) . '.');
		}

		$rows = array();
		foreach ($sheet as $index => $cells) {
			$values = $this->cells($cells);
			if ( ! array_filter($values, 'strlen')) continue;
			if (count($values) > count($header)) {
				throw new InvalidArgumentException('Rekaman Excel ' . ($index + 2) . ' memiliki terlalu banyak kolom.');
			}
			if (count($rows) === self::MAX_ROWS) {
				throw new InvalidArgumentException('Maksimal ' . self::MAX_ROWS . ' partisipan per impor.');
			}
			$rows[] = array_combine($header, array_pad($values, count($header), ''));
		}
		if ( ! $rows) throw new InvalidArgumentException('Sheet pertama belum berisi data partisipan.');
		return $rows;
	}

	private function cells($row)
	{
		if ( ! is_array($row)) throw new InvalidArgumentException('Baris Excel tidak valid.');
		$values = array();
		foreach ($row as $value) {
			if ($value !== NULL && ! is_string($value)) throw new InvalidArgumentException('Isi sel Excel tidak valid.');
			$values[] = trim((string) $value);
		}
		return $values;
	}
}
