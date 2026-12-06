<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Private_documents
{
	private $directory;

	public function __construct()
	{
		$this->directory = rtrim(getenv('KONFERNU_PRIVATE_STORAGE') ?: dirname(rtrim(FCPATH, '/')) . '/konfernu-private-storage', '/');
	}

	public function upload($field, $folder)
	{
		$target = $this->directory . '/' . trim($folder, '/');
		if ( ! is_dir($target) && ! mkdir($target, DIR_WRITE_MODE, TRUE) && ! is_dir($target)) {
			return array('error' => 'Folder dokumen privat tidak dapat dibuat.');
		}

		$CI =& get_instance();
		$config = array(
			'upload_path' => $target,
			'allowed_types' => 'pdf|jpg|jpeg|png',
			'max_size' => 10240,
			'encrypt_name' => TRUE,
			'remove_spaces' => TRUE,
			'detect_mime' => TRUE,
			'mod_mime_check' => TRUE
		);
		$CI->load->library('upload', $config, 'private_upload');
		if ( ! $CI->private_upload->do_upload($field)) {
			return array('error' => trim(strip_tags($CI->private_upload->display_errors('', ''))));
		}
		$file = $CI->private_upload->data();
		return array(
			'path' => trim($folder, '/') . '/' . $file['file_name'],
			'name' => $file['client_name'],
			'mime' => $file['file_type']
		);
	}

	public function absolute_path($relative)
	{
		$path = $this->directory . '/' . ltrim($relative, '/');
		$root = realpath($this->directory);
		$resolved = realpath($path);
		if ( ! $root || ! $resolved || strpos($resolved, $root . DIRECTORY_SEPARATOR) !== 0) {
			return FALSE;
		}
		return $resolved;
	}
}
