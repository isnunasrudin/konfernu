<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Activity_audit_hook
{
	public function register()
	{
		register_shutdown_function(function () {
			$last_error = error_get_last();
			$ci =& get_instance();
			if ( ! $ci || ! isset($ci->db, $ci->load)) return;

			try {
				$ci->load->library('activity_audit');
				$ci->activity_audit->record($last_error);
			} catch (Throwable $failure) {
				log_message('error', 'Log aktivitas gagal ditulis.');
			}
		});
	}
}
