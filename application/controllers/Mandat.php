<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Mandat extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role('admin');
		$this->load->model('Document_model');
		$this->load->library('private_documents');
	}

	public function index()
	{
		$this->render('documents/mandates', array('title' => 'Surat Mandat', 'mandates' => $this->Document_model->mandates()));
	}

	public function create()
	{
		$error = NULL;
		if ($this->input->method() === 'post') {
			$this->form_validation->set_rules('participant_id', 'Peserta yang diwakili', 'required|integer');
			$this->form_validation->set_rules('representative_name', 'Nama penerima mandat', 'required|trim|max_length[190]');
			$this->form_validation->set_rules('representative_title', 'Jabatan penerima mandat', 'trim|max_length[150]');
			$this->form_validation->set_rules('number', 'Nomor surat mandat', 'required|trim|max_length[100]');
			$this->form_validation->set_rules('mandate_date', 'Tanggal surat mandat', 'required|callback_valid_date');
			if ($this->form_validation->run()) {
				$participant_id = (int) $this->input->post('participant_id');
				$participant = $this->Document_model->participant($participant_id);
				$event_ids = $this->input->post('event_ids');
				$event_ids = is_array($event_ids) ? array_map('intval', $event_ids) : array();
				$valid_events = array_map('intval', array_column($this->Document_model->events(), 'id'));
				if ( ! $participant || $participant['deleted_at'] !== NULL || $participant['kind'] !== 'participant' || ! $participant['delegation_id'] || ! $event_ids || array_diff($event_ids, $valid_events)) {
					$error = 'Pilih peserta dan minimal satu kegiatan yang valid. Peserta harus terhubung ke delegasi.';
				} else {
					$file = $this->private_documents->upload('document', 'mandates');
					if (isset($file['error'])) {
						$error = $file['error'];
					} else {
						$id = $this->Document_model->create_mandate(array(
							'participant_id' => $participant_id,
							'representative_name' => trim((string) $this->input->post('representative_name', TRUE)),
							'representative_title' => trim((string) $this->input->post('representative_title', TRUE)) ?: NULL,
							'number' => trim((string) $this->input->post('number', TRUE)),
							'mandate_date' => $this->input->post('mandate_date', TRUE),
							'file_path' => $file['path'],
							'original_name' => $file['name'],
							'status' => 'pending',
							'created_by' => $this->current_user['id']
						), $event_ids);
						if ($id) {
							$this->activity_audit->describe('Mandat menunggu verifikasi.', $id);
							$this->session->set_flashdata('success', 'Surat mandat berhasil diunggah dan menunggu verifikasi.');
							redirect('mandat/detail/' . $id);
						}
						$path = $this->private_documents->absolute_path($file['path']);
						if ($path) unlink($path);
						$error = 'Surat mandat tidak dapat disimpan.';
					}
				}
			}
		}
		$this->render('documents/mandate_form', array(
			'title' => 'Tambah surat mandat',
			'participants' => $this->db->order_by('name')->get_where('participants', array('kind' => 'participant', 'is_active' => 1))->result_array(),
			'events' => $this->Document_model->events(),
			'error' => $error
		));
	}

	public function detail($id)
	{
		$mandate = $this->Document_model->mandate((int) $id);
		if ( ! $mandate) show_404();
		$participant = $this->Document_model->participant($mandate['participant_id']);
		$error = NULL;
		if ($this->input->method() === 'post') {
			$status = (string) $this->input->post('status', TRUE);
			$note = trim((string) $this->input->post('verification_note', TRUE));
			$sk_id = (int) $this->input->post('verified_sk_id');
			if ( ! in_array($status, array('approved', 'revoked', 'archived'), TRUE)) {
				$error = 'Pilih keputusan verifikasi yang valid.';
			} elseif ($status === 'approved' && ! $this->valid_approval($mandate, $participant, $sk_id, $error)) {
				// The verifier returns a specific explanation in $error.
			} elseif ($this->Document_model->decide_mandate((int) $id, $status, $sk_id, $this->current_user['id'], $note)) {
				$decisions = array('approved' => 'Mandat disetujui.', 'revoked' => 'Mandat dicabut.', 'archived' => 'Mandat diarsipkan.');
				$this->activity_audit->describe($decisions[$status], (int) $id);
				$this->session->set_flashdata('success', 'Keputusan surat mandat berhasil disimpan.');
				redirect('mandat/detail/' . (int) $id);
			} else {
				$error = 'Keputusan surat mandat tidak dapat disimpan.';
			}
		}
		$this->render('documents/mandate_detail', array(
			'title' => 'Verifikasi surat mandat',
			'mandate' => $mandate,
			'participant' => $participant,
			'sks' => $participant['delegation_id'] ? $this->Document_model->active_sk($participant['delegation_id']) : array(),
			'events' => $this->Document_model->events(TRUE),
			'error' => $error
		));
	}

	private function valid_approval($mandate, $participant, $sk_id, &$error)
	{
		if ( ! $mandate['event_ids']) {
			$error = 'Mandat ini sudah tidak terkait dengan kegiatan.';
			return FALSE;
		}
		$sk = $this->db->get_where('delegation_sks', array(
			'id' => $sk_id,
			'delegation_id' => $participant['delegation_id'],
			'is_active' => 1
		))->row_array();
		if ( ! $sk) {
			$error = 'Pilih SK aktif dari delegasi peserta yang diwakili.';
			return FALSE;
		}
		$overlap = $this->db->select('mandates.id')->from('mandates')
			->join('mandate_events', 'mandate_events.mandate_id = mandates.id')
			->where('mandates.participant_id', $mandate['participant_id'])
			->where('mandates.status', 'approved')
			->where('mandates.id !=', $mandate['id'])
			->where_in('mandate_events.event_id', $mandate['event_ids'])
			->limit(1)->get()->row_array();
		if ($overlap) {
			$error = 'Sudah ada mandat disetujui untuk peserta dan kegiatan yang bertumpang tindih. Cabut mandat lama terlebih dahulu.';
			return FALSE;
		}
		return TRUE;
	}

	public function valid_date($value)
	{
		$date = DateTime::createFromFormat('!Y-m-d', $value);
		$valid = $date && $date->format('Y-m-d') === $value;
		if ( ! $valid) $this->form_validation->set_message('valid_date', 'Masukkan tanggal yang valid.');
		return $valid;
	}

	public function file($id)
	{
		$row = $this->db->get_where('mandates', array('id' => (int) $id))->row_array();
		if ( ! $row) show_404();
		$path = $this->private_documents->absolute_path($row['file_path']);
		if ( ! $path) show_404();
		$mime = mime_content_type($path);
		if ( ! in_array($mime, array('application/pdf', 'image/jpeg', 'image/png'), TRUE)) show_404();
		$this->output->set_content_type($mime)->set_header('Content-Disposition: inline; filename="' . rawurlencode($row['original_name']) . '"')->set_header('X-Content-Type-Options: nosniff')->set_output(file_get_contents($path));
	}
}
