<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_manual_attendance_method extends CI_Migration
{
	public function up()
	{
		if ( ! $this->db->query("ALTER TABLE attendance MODIFY method ENUM('nfc', 'qr', 'manual') NOT NULL")) {
			throw new RuntimeException('Metode presensi manual tidak dapat ditambahkan.');
		}
	}

	public function down()
	{
		if ($this->db->where('method', 'manual')->count_all_results('attendance') > 0) {
			throw new RuntimeException('Metode manual masih digunakan oleh catatan presensi.');
		}
		if ( ! $this->db->query("ALTER TABLE attendance MODIFY method ENUM('nfc', 'qr') NOT NULL")) {
			throw new RuntimeException('Metode presensi manual tidak dapat dihapus.');
		}
	}
}
