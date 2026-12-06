<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Fix_users_indexes extends CI_Migration
{
	public function up()
	{
		$this->db->query('ALTER TABLE `users` DROP PRIMARY KEY, ADD PRIMARY KEY (`id`), ADD UNIQUE KEY `uq_users_email` (`email`)');
	}

	public function down()
	{
		$this->db->query('ALTER TABLE `users` DROP INDEX `uq_users_email`, DROP PRIMARY KEY, ADD PRIMARY KEY (`id`, `email`)');
	}
}
