<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pembaruan extends MY_Controller
{
	public function __construct()
	{
		parent::__construct();
		$this->require_role('admin');
		$this->load->library('updater');
	}

	public function index()
	{
		$this->render('system/update', array(
			'title' => 'Pembaruan',
			'local' => $this->updater->local_version(),
			'settings' => $this->updater->settings(),
			'preflight' => $this->updater->preflight(),
			'history' => $this->updater->history()
		));
	}

	public function check()
	{
		if ($this->input->method() !== 'post') show_404();
		$remote = $this->updater->check();
		if ($remote === FALSE) {
			return $this->json(array('ok' => FALSE, 'message' => $this->updater->error()));
		}
		return $this->json(array('ok' => TRUE, 'remote' => $remote));
	}

	public function run()
	{
		if ($this->input->method() !== 'post') show_404();
		if ((string) $this->input->post('confirmation') !== 'UPDATE') {
			return $this->json(array('ok' => FALSE, 'message' => 'Ketik UPDATE untuk mengonfirmasi pemasangan.'));
		}
		$sha = (string) $this->input->post('sha', TRUE);
		if ( ! preg_match('/^[a-f0-9]{40}$/i', $sha)) {
			return $this->json(array('ok' => FALSE, 'message' => 'Commit pembaruan tidak valid. Periksa versi kembali.'));
		}
		$run_id = (string) $this->input->post('run_id');
		if ( ! preg_match('/^[a-f0-9]{32}$/D', $run_id)) {
			return $this->json(array('ok' => FALSE, 'message' => 'Identitas proses tidak valid. Periksa versi kembali.'));
		}
		if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
		$result = $this->updater->run($sha, $run_id);
		if ($result === FALSE) {
			$progress = $this->updater->progress();
			return $this->json(array(
				'ok' => FALSE,
				'message' => $this->updater->error(),
				'percent' => ($progress['run_id'] ?? NULL) === $run_id ? (int) $progress['percent'] : 0
			));
		}
		return $this->json(array('ok' => TRUE, 'message' => 'Pembaruan ' . $result['to'] . ' berhasil dipasang.'));
	}

	public function progress()
	{
		$this->output->set_header('Cache-Control: no-store');
		return $this->json($this->updater->progress());
	}

	private function json($data)
	{
		$this->output->set_content_type('application/json')->set_output(json_encode($data));
	}
}
