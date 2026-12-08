<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Id_card extends MY_Controller
{
	private const FRAME_MAX_KB = 10240;

	private $group;
	private const DEFAULT_FIELDS = array(
		'name' => array('label' => 'Nama', 'sample' => 'Lorem Ipsum Dolor', 'x' => 8, 'y' => 52, 'size' => 8, 'weight' => 700, 'enabled' => TRUE, 'max_chars' => NULL),
		'title' => array('label' => 'Jabatan', 'sample' => 'Sit Amet', 'x' => 8, 'y' => 64, 'size' => 5, 'weight' => 500, 'enabled' => TRUE),
		'delegation' => array('label' => 'Delegasi', 'sample' => 'Consectetur Adipiscing', 'x' => 8, 'y' => 72, 'size' => 5, 'weight' => 500, 'enabled' => TRUE),
		'group' => array('label' => 'Klasifikasi', 'sample' => 'Elit', 'x' => 8, 'y' => 82, 'size' => 4, 'weight' => 700, 'enabled' => FALSE)
	);

	private $fields = self::DEFAULT_FIELDS;

	public function __construct()
	{
		parent::__construct();
		$this->require_role('admin');
		$this->load->model('Settings_model');
		$this->load->library('private_documents');
	}

	public function index($group_id = NULL, $side = 'front')
	{
		if ($group_id === NULL) redirect('kelompok');
		$this->select_group($group_id);
		$this->validate_side($side);
		$front = $this->template();
		$back = $this->template('back');
		$template = $side === 'back' ? $back : $front;
		$editor_route = 'id_card/index/' . (int) $this->group['id'] . ($side === 'back' ? '/back' : '');
		$error = NULL;
		if ($this->input->method() === 'post') {
			$data = $this->posted_layout($side === 'back' ? $front['print_width'] : NULL);
			if (isset($data['error'])) {
				$error = $data['error'];
			} else {
				$template['fields'] = $data['fields'];
				$template['print_width'] = $data['print_width'];
				try {
					$this->save_template($template, $side);
					$this->session->set_flashdata('success', 'Template ID Card berhasil disimpan.');
					redirect($editor_route);
				} catch (RuntimeException $exception) {
					$error = $exception->getMessage();
				}
			}
		}

		$this->render('id_cards/index', array(
			'title' => 'ID Card',
			'template' => $template,
			'side' => $side,
			'editor_route' => $editor_route,
			'front_ready' => (bool) $front['frame'],
			'back_ready' => (bool) $back['frame'],
			'group' => $this->group,
			'delegations' => $this->group['kind'] === 'participant' ? $this->db->order_by('name')->get('delegations')->result_array() : array(),
			'error' => $error
		));
	}

	public function frame($group_id, $side = 'front')
	{
		$this->select_group($group_id);
		$this->validate_side($side);
		$template = $this->template($side);
		$path = $this->frame_path($template);
		$image = $path ? @getimagesize($path) : FALSE;
		if ( ! $image || ! in_array($image[2], array(IMAGETYPE_PNG, IMAGETYPE_JPEG), TRUE)) show_404();
		$this->output->set_content_type($image['mime'])
			->set_header('Cache-Control: private, no-store')
			->set_header('X-Content-Type-Options: nosniff')
			->set_output(file_get_contents($path));
	}

	public function cetak($group_id = NULL)
	{
		if ($this->input->method() !== 'post') show_404();
		$from_list = $group_id === NULL;
		$return_path = $from_list ? 'partisipan' : 'id_card/index/' . (int) $group_id;
		$layouts = array();

		if ($from_list) {
			$selected = $this->input->post('participant_ids');
			if ( ! is_string($selected) || ! preg_match('/^[1-9][0-9]*(?:,[1-9][0-9]*)*$/D', $selected)) {
				$this->session->set_flashdata('error', 'Pilih partisipan aktif untuk mengunduh ID Card.');
				redirect($return_path);
			}
			$participant_ids = array_values(array_unique(array_map('intval', explode(',', $selected))));
		} else {
			$this->select_group($group_id);
			$delegation_id = $this->filter_id('delegation_id', 'delegations');
			$participant_id = $this->filter_id('participant_id', 'participants');
		}

		$this->db->select('participants.id, participants.group_id, participants.name, participants.title, participants.address, participants.photo_path, groups.name AS group_name, delegations.name AS delegation_name')
			->select("(SELECT c.qr_token_ciphertext FROM credentials c
				WHERE c.participant_id = participants.id AND c.method = 'qr' AND c.is_active = 1
				ORDER BY c.id DESC LIMIT 1) AS qr_token_ciphertext", FALSE)
			->from('participants')
			->join('groups', 'groups.id = participants.group_id')
			->join('delegations', 'delegations.id = participants.delegation_id', 'left')
			->where('participants.is_active', 1)->where('participants.deleted_at', NULL);
		if ($from_list) {
			$this->db->where_in('participants.id', $participant_ids);
		} else {
			$this->db->where('participants.group_id', (int) $group_id);
			if ($delegation_id) $this->db->where('participants.delegation_id', $delegation_id);
			if ($participant_id) $this->db->where('participants.id', $participant_id);
		}
		$participants = $this->db->order_by('participants.name')->order_by('participants.id')->get()->result_array();
		if ( ! $participants || ($from_list && count($participants) !== count($participant_ids))) {
			$this->session->set_flashdata('error', 'Pilihan ID Card berisi partisipan yang sudah tidak tersedia atau nonaktif. Pilih kembali dari daftar.');
			redirect($return_path);
		}

		try {
			foreach (array_unique(array_column($participants, 'group_id')) as $id) {
				if ($from_list) $this->select_group($id);
				$layouts[$id] = $this->export_layouts($this->input->post('sides') !== 'front');
			}
		} catch (RuntimeException $exception) {
			$this->session->set_flashdata('error', $exception->getMessage());
			redirect($return_path);
		}

		$include_qr = FALSE;
		$missing_qr = 0;
		foreach ($participants as &$participant) {
			$needs_qr = FALSE;
			foreach ($layouts[$participant['group_id']] as $side => $layout) {
				$needs_qr = $needs_qr || ! empty($layout['fields']['qr']['enabled']);
				$participant['card_names'][$side] = $this->shorten_name($participant['name'], (int) $layout['fields']['name']['max_chars']);
			}
			if ($needs_qr) {
				$include_qr = TRUE;
				$participant['qr_value'] = '';
				try {
					if ($participant['qr_token_ciphertext']) {
						$participant['qr_value'] = 'KNU-GUEST-' . $this->Settings_model->decrypt_value($participant['qr_token_ciphertext']);
					}
				} catch (RuntimeException $exception) {
					log_message('error', 'QR untuk ID Card tidak dapat dibuka. ID partisipan ' . (int) $participant['id']);
				}
				if ($participant['qr_value'] === '') $missing_qr++;
			}
		}
		unset($participant);

		$this->output->set_header('Cache-Control: private, no-store');
		$this->render('id_cards/print', array(
			'title' => 'Pratinjau ID Card',
			'layouts' => $layouts,
			'return_path' => $return_path,
			'from_list' => $from_list,
			'participants' => $participants,
			'include_qr' => $include_qr,
			'missing_qr' => $missing_qr
		), 'print');
	}

	private function export_layouts($include_back)
	{
		$front = $this->template();
		if ( ! $this->frame_path($front)) {
			throw new RuntimeException('Simpan bingkai depan ID Card untuk kelompok ' . $this->group['name'] . ' terlebih dahulu.');
		}
		$sides = array('front' => $front);
		if ($include_back) {
			$back = $this->template('back');
			if ($back['frame']) {
				if ( ! $this->frame_path($back)) {
					throw new RuntimeException('Bingkai belakang kelompok ' . $this->group['name'] . ' tidak ditemukan. Unggah ulang atau pilih sisi depan saja.');
				}
				$sides['back'] = $back;
			}
		}
		return $sides;
	}

	private function shorten_name($name, $limit)
	{
		if ($limit < 1 || mb_strlen($name, 'UTF-8') <= $limit) return $name;

		$words = preg_split('/\s+/u', $name, -1, PREG_SPLIT_NO_EMPTY);
		if ( ! $words) return '';
		$shortened = implode(' ', $words);
		if (mb_strlen($shortened, 'UTF-8') <= $limit) return $shortened;

		for ($index = count($words) - 1; $index > 0; $index--) {
			$words[$index] = mb_substr($words[$index], 0, 1, 'UTF-8') . '.';
			$shortened = implode(' ', $words);
			if (mb_strlen($shortened, 'UTF-8') <= $limit) return $shortened;
		}
		while (count($words) > 1) {
			array_pop($words);
			$shortened = implode(' ', $words);
			if (mb_strlen($shortened, 'UTF-8') <= $limit) return $shortened;
		}
		return $limit === 1 ? mb_substr($words[0], 0, 1, 'UTF-8') : mb_substr($words[0], 0, $limit - 1, 'UTF-8') . '…';
	}

	private function select_group($id)
	{
		$this->group = $this->db->get_where('groups', array('id' => (int) $id))->row_array();
		if ( ! $this->group) show_404();
		$this->fields = self::DEFAULT_FIELDS;

		if ($this->group['kind'] === 'guest') {
			unset($this->fields['title'], $this->fields['delegation']);
			$this->fields['address'] = array('label' => 'Alamat', 'sample' => 'Tempor Incididunt',
				'x' => 8, 'y' => 65, 'size' => 5, 'weight' => 500, 'enabled' => TRUE);
		}
		if ($this->group['kind'] === 'committee') {
			unset($this->fields['delegation']);
			$this->fields = array('photo' => array('label' => 'Foto', 'sample' => 'Foto', 'x' => 35, 'y' => 16, 'size' => 30, 'weight' => 500, 'enabled' => TRUE)) + $this->fields;
		}
		if (in_array($this->group['kind'], array('guest', 'committee'), TRUE)) {
			$this->fields['qr'] = array('label' => 'QR presensi', 'sample' => 'QR', 'x' => 38, 'y' => 72,
				'size' => 24, 'weight' => 500, 'enabled' => FALSE);
		}
		foreach ($this->fields as &$field) {
			$field['color'] = '#102c30';
			$field['align'] = 'left';
		}
		unset($field);
	}

	private function validate_side($side)
	{
		if ($side !== 'front' && $side !== 'back') show_404();
	}

	private function template_key($side = 'front')
	{
		return 'id_card_template_group_' . (int) $this->group['id'] . ($side === 'back' ? '_back' : '');
	}

	private function template($side = 'front')
	{
		$stored = $this->Settings_model->get($this->template_key($side));
		if ($side === 'front' && $stored === '' && $this->group['is_system'] && $this->group['kind'] === 'participant') {
			$stored = $this->Settings_model->get('id_card_template');
		}
		$saved = json_decode($stored, TRUE);
		$saved = is_array($saved) ? $saved : array();
		$template = $saved + array('frame' => '', 'width' => 0, 'height' => 0, 'print_width' => 54);
		$template['fields'] = $this->fields;
		foreach ($this->fields as $key => $defaults) {
			if ($side === 'back') $defaults['enabled'] = FALSE;
			$template['fields'][$key] = $defaults;
			if (isset($saved['fields'][$key]) && is_array($saved['fields'][$key])) {
				$template['fields'][$key] = array_replace($defaults, $saved['fields'][$key]);
			}
		}
		return $template;
	}

	private function posted_layout($shared_width = NULL)
	{
		$width = $shared_width ?? filter_var($this->input->post('print_width'), FILTER_VALIDATE_FLOAT);
		$raw = $this->input->post('fields');
		if ($width === FALSE || $width < 30 || $width > 200 || ! is_array($raw)) {
			return array('error' => 'Lebar cetak harus antara 30 dan 200 mm.');
		}
		$fields = $this->fields;
		foreach ($fields as $key => &$field) {
			$input = is_array($raw[$key] ?? NULL) ? $raw[$key] : array();
			foreach (array('x', 'y') as $property) {
				$value = filter_var($input[$property] ?? NULL, FILTER_VALIDATE_FLOAT);
				if ($value === FALSE || $value < 0 || $value > 95) {
					return array('error' => 'Periksa posisi untuk ' . $field['label'] . '.');
				}
				$field[$property] = round($value, 2);
			}
			$size = filter_var($input['size'] ?? NULL, FILTER_VALIDATE_FLOAT);
			if ($size === FALSE || ! is_finite($size) || $size <= 0) {
				return array('error' => 'Ukuran untuk ' . $field['label'] . ' harus lebih besar dari nol.');
			}
			$field['size'] = $size;
			if ($key === 'photo' || $key === 'qr') {
				$field['enabled'] = ($input['enabled'] ?? '') === '1';
				continue;
			}
			if ( ! is_string($input['color'] ?? NULL) || ! preg_match('/^#[0-9a-f]{6}$/iD', $input['color'])) {
				return array('error' => 'Pilih warna teks yang valid.');
			}
			$preview_text = $input['preview_text'] ?? '';
			if ( ! is_string($preview_text) || ! mb_check_encoding($preview_text, 'UTF-8') || mb_strlen($preview_text, 'UTF-8') > 190) {
				return array('error' => 'Teks contoh ' . $field['label'] . ' maksimal 190 karakter.');
			}
			$field['preview_text'] = trim($preview_text);
			$field['color'] = $input['color'];
			$field['align'] = in_array($input['align'] ?? '', array('left', 'center', 'right'), TRUE) ? $input['align'] : 'left';
			$field['weight'] = (int) ($input['weight'] ?? 500) === 700 ? 700 : 500;
			$field['enabled'] = ($input['enabled'] ?? '') === '1';
			if ($key === 'name' && ($input['max_chars'] ?? '') !== '') {
				$limit = filter_var($input['max_chars'], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 190)));
				if ($limit === FALSE) return array('error' => 'Batas karakter nama harus berupa angka bulat antara 1 dan 190.');
				$field['max_chars'] = $limit;
			}
		}
		return array('fields' => $fields, 'print_width' => round($width, 2));
	}

	private function save_template($template, $side = 'front')
	{
		$previous = $this->frame_path($template);
		$new_path = FALSE;
		if (isset($_FILES['frame']) && $_FILES['frame']['error'] !== UPLOAD_ERR_NO_FILE) {
			$upload = $_FILES['frame'];
			$upload_errors = array(
				UPLOAD_ERR_INI_SIZE => 'Ukuran file bingkai melebihi batas unggahan PHP (' . ini_get('upload_max_filesize') . ').',
				UPLOAD_ERR_FORM_SIZE => 'Ukuran file bingkai melebihi batas unggahan formulir.',
				UPLOAD_ERR_PARTIAL => 'Unggahan bingkai belum lengkap. Coba unggah kembali.',
				UPLOAD_ERR_NO_TMP_DIR => 'Folder sementara untuk unggahan belum tersedia di server.',
				UPLOAD_ERR_CANT_WRITE => 'Server gagal menyimpan file unggahan.',
				UPLOAD_ERR_EXTENSION => 'Unggahan dihentikan oleh ekstensi PHP di server.'
			);
			if ($upload['error'] !== UPLOAD_ERR_OK) {
				throw new RuntimeException($upload_errors[$upload['error']] ?? 'Unggahan bingkai gagal.');
			}
			if ( ! is_uploaded_file($upload['tmp_name'])) {
				throw new RuntimeException('File sementara unggahan bingkai tidak tersedia. Coba unggah kembali.');
			}
			if ($upload['size'] > self::FRAME_MAX_KB * 1024) {
				throw new RuntimeException('Ukuran file bingkai melebihi batas aplikasi 10 MB.');
			}
			$image = @getimagesize($upload['tmp_name']);
			if ( ! $image || ! in_array($image[2], array(IMAGETYPE_PNG, IMAGETYPE_JPEG), TRUE)) {
				throw new RuntimeException('Isi file bingkai tidak terbaca sebagai gambar PNG atau JPG.');
			}
			$file = $this->private_documents->upload('frame', 'id-card', 'png|jpg|jpeg', self::FRAME_MAX_KB);
			if (isset($file['error'])) throw new RuntimeException($file['error']);
			$new_path = $this->private_documents->absolute_path($file['path']);
			$template['frame'] = $file['path'];
			$template['width'] = $image[0];
			$template['height'] = $image[1];
		} elseif ( ! $previous) {
			throw new RuntimeException('Unggah gambar bingkai sebelum menyimpan template.');
		}

		$stored = $template;
		foreach ($stored['fields'] as &$field) unset($field['sample'], $field['label']);
		unset($field);
		if ( ! $this->Settings_model->set($this->template_key($side), json_encode($stored))) {
			if ($new_path) @unlink($new_path);
			throw new RuntimeException('Template ID Card tidak dapat disimpan.');
		}
		$legacy = json_decode($this->Settings_model->get('id_card_template', '{}'), TRUE);
		$legacy_path = is_array($legacy) ? $this->frame_path($legacy + array('frame' => '')) : FALSE;
		if ($new_path && $previous && $previous !== $legacy_path) @unlink($previous);
	}

	private function frame_path($template)
	{
		return $template['frame'] ? $this->private_documents->absolute_path($template['frame']) : FALSE;
	}

	private function filter_id($field, $table)
	{
		$value = $this->input->post($field);
		if ($value === NULL || $value === '') return 0;
		if ( ! is_string($value) || ! ctype_digit($value) || (int) $value < 1 ||
			! $this->db->where('id', (int) $value)->count_all_results($table)) show_error('Pilihan cetak tidak valid.', 400);
		return (int) $value;
	}
}
