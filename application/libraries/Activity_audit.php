<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Activity_audit
{
	public const READ_ACTIONS = array(
		'auth/logout' => 'Keluar dari akun',
		'delegasi/sk_file' => 'Buka file Surat Keputusan',
		'mandat/file' => 'Buka file surat mandat'
	);

	private $ci;
	private $actor;
	private $outcome;
	private $detail;
	private $target_id;

	public function __construct()
	{
		$this->ci =& get_instance();
	}

	public function remember_actor($actor)
	{
		$this->actor = $actor;
	}

	public function reject($detail)
	{
		$this->outcome = 'ditolak';
		$this->detail = $detail;
	}

	public function describe($detail, $target_id = NULL)
	{
		$this->detail = $detail;
		$this->target_id = $target_id;
	}

	public function fail($detail)
	{
		$this->outcome = 'gagal';
		$this->detail = $detail;
	}

	public function record($last_error)
	{
		$module = strtolower($this->ci->router->fetch_class());
		$action = strtolower($this->ci->router->fetch_method());
		$route = $module . '/' . $action;
		$method = is_cli() ? 'CLI' : $this->ci->input->method(TRUE);
		if (in_array($method, array('GET', 'HEAD', 'OPTIONS'), TRUE) && ! isset(self::READ_ACTIONS[$route])) return;
		$status = is_cli() ? 0 : (http_response_code() ?: 200);
		if ($status >= 500 || in_array($last_error['type'] ?? 0, array(E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR, E_PARSE, E_RECOVERABLE_ERROR), TRUE)) {
			$this->outcome = 'gagal';
		} elseif ($status >= 400 && $this->outcome === NULL) {
			$this->outcome = 'ditolak';
		}
		if (($this->ci->session->flashdata('error') ?? NULL) && ($_SESSION['__ci_vars']['error'] ?? NULL) === 'new'
			&& $this->outcome === NULL) {
			$this->reject('Operasi tidak selesai.');
		}
		$this->response_details($route);

		$actor = $this->actor ?: ($this->ci->session->userdata('user') ?? array());
		$target = $this->target_id;
		if ($target === NULL && in_array($route, array(
			'partisipan/edit', 'partisipan/status', 'partisipan/hapus', 'partisipan/pulihkan', 'partisipan/hapus_permanen',
			'kartu/nfc', 'kartu/qr', 'kartu/cetak_qr', 'kartu/revoke', 'kartu/publik',
			'delegasi/edit', 'delegasi/sk_file', 'delegasi/peserta', 'delegasi/tambah_peserta', 'mandat/detail', 'mandat/file',
			'kegiatan/detail', 'kegiatan/status', 'kegiatan/hapus', 'kegiatan/pulihkan', 'kegiatan/hapus_permanen',
			'id_card/index', 'id_card/cetak', 'akun/ubah', 'akun/status'
		), TRUE)) {
			$target = $this->ci->uri->rsegment(3);
		}
		$target = is_scalar($target) && ctype_digit((string) $target) && (int) $target > 0 ? (int) $target : NULL;
		$db = $this->ci->db;
		if ($db->trans_active()) $db = $this->ci->load->database('', TRUE);
		$debug = $db->db_debug;
		$db->db_debug = FALSE;
		try {
			$written = $db->insert('activity_logs', array(
				'occurred_at' => gmdate('Y-m-d H:i:s'),
				'actor_id' => $actor['id'] ?? NULL,
				'actor_name' => $actor['name'] ?? NULL,
				'actor_role' => $actor['role'] ?? NULL,
				'module' => substr($module, 0, 48),
				'action_name' => $this->action_label($route, $method, $action),
				'request_method' => substr($method, 0, 8),
				'status_code' => $status,
				'outcome' => $this->outcome ?? 'berhasil',
				'target_id' => $target,
				'detail' => $this->detail
			));
			if ( ! $written) log_message('error', 'Log aktivitas gagal ditulis.');
		} finally {
			$db->db_debug = $debug;
		}
	}

	private function response_details($route)
	{
		if ( ! in_array($route, array('operator/scan', 'pembaruan/check', 'pembaruan/run'), TRUE)) return;
		$data = json_decode($this->ci->output->get_output(), TRUE);
		if (($data['ok'] ?? NULL) === FALSE) {
			$this->fail('Operasi pembaruan tidak selesai.');
		}
		if ($route !== 'operator/scan' || ! is_array($data)) return;
		$labels = array(
			'success' => 'Presensi tercatat.',
			'already' => 'Partisipan sudah tercatat hadir.',
			'event_closed' => 'Presensi kegiatan ditutup.',
			'unknown' => 'Kartu atau QR tidak dikenali.',
			'inactive' => 'Partisipan tidak aktif.',
			'not_enrolled' => 'Partisipan belum terdaftar pada kegiatan.',
			'mandate_pending' => 'Mandat menunggu verifikasi.',
			'mandate_required' => 'Presensi menunggu konfirmasi mandat.',
			'mandate_invalid' => 'Mandat tidak berlaku.',
			'error' => 'Presensi gagal disimpan.'
		);
		$result = $data['status'] ?? '';
		if ( ! isset($labels[$result])) return;
		$detail = $labels[$result];
		$event_id = (int) $this->ci->input->post('event_id');
		if ($event_id > 0) $detail .= ' Kegiatan #' . $event_id . '.';
		if ( ! empty($data['attendance_id'])) $detail .= ' Presensi #' . (int) $data['attendance_id'] . '.';
		if ($result === 'error') $this->fail($detail);
		elseif ( ! in_array($result, array('success', 'already', 'mandate_required'), TRUE)) $this->reject($detail);
		else $this->describe($detail, $data['participant_id'] ?? NULL);
	}

	private function action_label($route, $method, $action)
	{
		if ($route === 'operator/scan' && $this->ci->input->post('participant_id') !== NULL) return 'Catat presensi manual';
		$common = self::READ_ACTIONS + array(
			'operator/scan' => 'Pindai presensi',
			'partisipan/import_preview' => 'Pratinjau impor partisipan',
			'partisipan/import_save' => 'Simpan impor partisipan',
			'id_card/cetak' => 'Siapkan unduhan ID Card',
			'pembaruan/check' => 'Periksa versi terbaru',
			'pembaruan/run' => 'Pasang pembaruan',
			'migrate/latest' => 'Jalankan migrasi lewat CLI'
		);
		if (isset($common[$route])) return $common[$route];

		if (in_array($route, array('passkey/options', 'passkey/finish'), TRUE)) {
			$purpose = $this->ci->uri->rsegment(3) === 'register' ? 'pendaftaran passkey' : 'login passkey';
			return ($action === 'options' ? 'Mulai ' : 'Verifikasi ') . $purpose;
		}

		$writes = array(
			'auth/login' => 'Masuk dengan kata sandi',
			'partisipan/create' => 'Tambah partisipan',
			'partisipan/edit' => 'Ubah partisipan',
			'partisipan/status' => 'Ubah status partisipan',
			'partisipan/hapus' => 'Arsipkan partisipan',
			'partisipan/pulihkan' => 'Pulihkan partisipan',
			'partisipan/hapus_permanen' => 'Hapus permanen partisipan',
			'kartu/nfc' => 'Daftarkan kartu NFC',
			'kartu/qr' => 'Terbitkan kode QR',
			'kartu/revoke' => 'Cabut kredensial kartu',
			'kartu/publik' => 'Kelola informasi publik atau NDEF',
			'delegasi/index' => 'Tambah delegasi',
			'delegasi/edit' => 'Ubah delegasi',
			'delegasi/peserta' => 'Tambah peserta dari delegasi',
			'delegasi/tambah_peserta' => 'Tambah peserta dari delegasi',
			'mandat/create' => 'Unggah surat mandat',
			'mandat/detail' => 'Verifikasi surat mandat',
			'kegiatan/index' => 'Tambah kegiatan',
			'kegiatan/detail' => 'Ubah peserta kegiatan',
			'kegiatan/status' => 'Ubah status kegiatan',
			'kegiatan/hapus' => 'Arsipkan kegiatan',
			'kegiatan/pulihkan' => 'Pulihkan kegiatan',
			'kegiatan/hapus_permanen' => 'Hapus permanen kegiatan',
			'id_card/index' => 'Simpan template ID Card',
			'akun/tambah' => 'Tambah akun',
			'akun/ubah' => 'Ubah akun',
			'akun/status' => 'Ubah status akun',
			'passkey/revoke' => 'Cabut passkey',
			'pengaturan/index' => 'Simpan pengaturan',
			'migrasi/index' => 'Jalankan migrasi',
			'installer/index' => 'Pasang aplikasi'
		);
		if ($method === 'POST' && $route === 'delegasi/edit' && $this->ci->input->post('action') === 'upload_sk') {
			return 'Unggah Surat Keputusan';
		}
		return $writes[$route] ?? ('Proses ' . str_replace('_', ' ', $action));
	}
}
