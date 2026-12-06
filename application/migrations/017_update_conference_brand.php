<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Update_conference_brand extends CI_Migration
{
	public function up()
	{
		if ( ! $this->db->where('setting_key', 'conference_name')->where('is_secret', 0)
			->where_in('setting_value', array('Konfernu', 'Konferensi Cabang PCNU Trenggalek'))
			->update('settings', array('setting_value' => KONFERNU_APP_NAME, 'updated_at' => gmdate('Y-m-d H:i:s')))) {
			throw new RuntimeException('Nama bawaan konferensi tidak dapat diperbarui.');
		}
	}

	public function down()
	{
		$this->db->where('setting_key', 'conference_name')->where('is_secret', 0)->where('setting_value', KONFERNU_APP_NAME)
			->update('settings', array('setting_value' => 'Konferensi Cabang PCNU Trenggalek', 'updated_at' => gmdate('Y-m-d H:i:s')));
	}
}
