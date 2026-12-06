<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Settings_model extends CI_Model
{
	public function get($key, $default = '')
	{
		$row = $this->db->get_where('settings', array('setting_key' => $key, 'is_secret' => 0))->row_array();
		return $row ? $row['setting_value'] : $default;
	}

	public function set($key, $value)
	{
		return $this->db->replace('settings', array(
			'setting_key' => $key,
			'setting_value' => (string) $value,
			'is_secret' => 0,
			'updated_at' => gmdate('Y-m-d H:i:s')
		));
	}

	public function secret_is_set($key)
	{
		return $this->db->where('setting_key', $key)->where('is_secret', 1)->count_all_results('settings') > 0;
	}

	public function get_secret($key)
	{
		$row = $this->db->get_where('settings', array('setting_key' => $key, 'is_secret' => 1))->row_array();
		if ( ! $row) return '';
		$payload = base64_decode($row['setting_value'], TRUE);
		if ($payload === FALSE || strlen($payload) < 29) throw new RuntimeException('Rahasia tersimpan tidak valid.');
		$nonce = substr($payload, 0, 12);
		$tag = substr($payload, 12, 16);
		$ciphertext = substr($payload, 28);
		$plain = openssl_decrypt($ciphertext, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $nonce, $tag);
		if ($plain === FALSE) throw new RuntimeException('Kunci enkripsi aplikasi tidak cocok dengan rahasia yang tersimpan.');
		return $plain;
	}

	public function set_secret($key, $value)
	{
		if ($value === NULL) {
			return $this->db->delete('settings', array('setting_key' => $key, 'is_secret' => 1));
		}
		return $this->db->replace('settings', array(
			'setting_key' => $key,
			'setting_value' => $this->encrypt_value($value),
			'is_secret' => 1,
			'updated_at' => gmdate('Y-m-d H:i:s')
		));
	}

	public function encrypt_value($value)
	{
		$nonce = random_bytes(12);
		$tag = '';
		$ciphertext = openssl_encrypt($value, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $nonce, $tag, '', 16);
		if ($ciphertext === FALSE) throw new RuntimeException('Rahasia tidak dapat dienkripsi.');
		return base64_encode($nonce . $tag . $ciphertext);
	}

	public function decrypt_value($encoded)
	{
		$payload = base64_decode($encoded, TRUE);
		if ($payload === FALSE || strlen($payload) < 29) throw new RuntimeException('Rahasia tersimpan tidak valid.');
		$plain = openssl_decrypt(substr($payload, 28), 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, substr($payload, 0, 12), substr($payload, 12, 16));
		if ($plain === FALSE) throw new RuntimeException('Kunci enkripsi aplikasi tidak cocok dengan rahasia yang tersimpan.');
		return $plain;
	}

	private function key()
	{
		$key = (string) $this->config->item('encryption_key');
		if ($key === '') throw new RuntimeException('KONFERNU_ENCRYPTION_KEY harus diatur sebelum menyimpan rahasia.');
		return hash('sha256', $key, TRUE);
	}
}
