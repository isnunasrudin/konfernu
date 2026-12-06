<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Make_delegation_sk_metadata_optional extends CI_Migration
{
	public function up()
	{
		$this->db->query('ALTER TABLE delegation_sks MODIFY number VARCHAR(100) NULL DEFAULT NULL, MODIFY document_date DATE NULL DEFAULT NULL');
	}

	public function down()
	{
		// Legacy versions require these values. Use placeholders only on rollback.
		$this->db->query("UPDATE delegation_sks SET number = COALESCE(number, ''), document_date = COALESCE(document_date, DATE(created_at)) WHERE number IS NULL OR document_date IS NULL");
		$this->db->query('ALTER TABLE delegation_sks MODIFY number VARCHAR(100) NOT NULL, MODIFY document_date DATE NOT NULL');
	}
}
