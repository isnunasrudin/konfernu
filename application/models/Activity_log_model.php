<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Activity_log_model extends CI_Model
{
	public function modules()
	{
		$labels = array(
			'admin' => 'Ringkasan', 'auth' => 'Autentikasi', 'passkey' => 'Passkey',
			'akun' => 'Akun', 'partisipan' => 'Partisipan', 'kelompok' => 'Kelompok',
			'kartu' => 'Kartu NFC dan QR', 'delegasi' => 'Delegasi dan SK', 'mandat' => 'Surat mandat',
			'id_card' => 'ID Card', 'kegiatan' => 'Kegiatan', 'operator' => 'Sirkulasi',
			'display' => 'Display TV', 'rekap' => 'Rekap', 'publik' => 'Kartu publik',
			'pengaturan' => 'Pengaturan', 'pembaruan' => 'Pembaruan', 'migrasi' => 'Migrasi',
			'migrate' => 'Migrasi CLI', 'installer' => 'Instalasi', 'aktivitas' => 'Log aktivitas'
		);
		asort($labels);
		return $labels;
	}

	public function last_id()
	{
		$row = $this->db->select_max('id')->get('activity_logs')->row_array();
		return (int) ($row['id'] ?? 0);
	}

	public function count($filters)
	{
		$this->filter($filters);
		return $this->db->count_all_results('activity_logs');
	}

	public function page($filters, $limit, $offset)
	{
		$this->filter($filters);
		return $this->db->order_by('id', 'DESC')->limit($limit, $offset)->get('activity_logs')->result_array();
	}

	private function filter($filters)
	{
		$this->db->where('id <=', $filters['snapshot']);
		$this->db->group_start()
			->where_not_in('request_method', array('GET', 'HEAD', 'OPTIONS'))
			->or_where_in('action_name', array_values(Activity_audit::READ_ACTIONS))
			->group_end();
		foreach (array('module', 'outcome') as $key) {
			if ($filters[$key] !== '') $this->db->where($key, $filters[$key]);
		}
		if ($filters['q'] !== '') {
			$this->db->group_start()->like('actor_name', $filters['q'])->or_like('action_name', $filters['q'])
				->or_like('detail', $filters['q'])->group_end();
		}
	}
}
