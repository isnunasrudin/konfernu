<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Private_documents
{
	private $directory;
	private $legacy_directory;

	public function __construct()
	{
		$override = getenv('KONFERNU_PRIVATE_STORAGE');
		$this->directory = rtrim($override ?: FCPATH . 'files', '/');
		$this->legacy_directory = $override ? NULL : dirname(rtrim(FCPATH, '/')) . '/konfernu-private-storage';
	}

	public function upload($field, $folder, $allowed_types = 'pdf|jpg|jpeg|png', $max_size = 10240)
	{
		$target = $this->directory . '/' . trim($folder, '/');
		if ( ! is_dir($target) && ! mkdir($target, DIR_WRITE_MODE, TRUE) && ! is_dir($target)) {
			return array('error' => 'Folder dokumen privat tidak dapat dibuat.');
		}

		$CI =& get_instance();
		$config = array(
			'upload_path' => $target,
			'allowed_types' => $allowed_types,
			'max_size' => $max_size,
			'file_name' => bin2hex(random_bytes(16)),
			'remove_spaces' => TRUE,
			'detect_mime' => TRUE,
			'mod_mime_check' => TRUE
		);
		$CI->load->library('upload', NULL, 'private_upload');
		$CI->private_upload->initialize($config);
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
		foreach (array_filter(array($this->directory, $this->legacy_directory)) as $directory) {
			$root = realpath($directory);
			$resolved = $root ? realpath($root . '/' . ltrim($relative, '/')) : FALSE;
			if ($resolved && strpos($resolved, $root . DIRECTORY_SEPARATOR) === 0 && is_file($resolved)) {
				return $resolved;
			}
		}
		return FALSE;
	}
}
