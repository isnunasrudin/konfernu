<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Installer extends CI_Controller
{
	private $fields = array(
		'db_host' => '127.0.0.1', 'db_port' => '3306', 'db_name' => 'konfernu',
		'db_user' => '', 'admin_name' => '', 'admin_email' => ''
	);

	public function index()
	{
		if ( ! defined('KONFERNU_INSTALLER')) show_404();
		$this->output->set_header('Cache-Control: no-store');
		$error = NULL;
		$installed = FALSE;

		if ($this->input->method() === 'post') {
			$this->load->library('activity_audit');
			foreach ($this->fields as $field => $default) {
				$value = $this->input->post($field);
				$this->fields[$field] = is_string($value) ? trim($value) : '';
			}
			try {
				$this->install();
				$installed = TRUE;
			} catch (Installer_exception $exception) {
				$this->activity_audit->reject('Instalasi tidak selesai.');
				$error = $exception->getMessage();
			} catch (Throwable $exception) {
				$this->activity_audit->fail('Instalasi tidak selesai.');
				$error = 'Instalasi gagal. Periksa koneksi, izin database, dan log server.';
			}
		}

		$this->load->view('installer/index', array(
			'fields' => $this->fields, 'error' => $error, 'installed' => $installed
		));
	}

	private function install()
	{
		if ( ! extension_loaded('mysqli') || ! extension_loaded('openssl') || ! extension_loaded('mbstring')) {
			throw new Installer_exception('Aktifkan ekstensi PHP mysqli, openssl, dan mbstring.');
		}
		$fields = $this->fields;
		$port = filter_var($fields['db_port'], FILTER_VALIDATE_INT, array('options' => array('min_range' => 1, 'max_range' => 65535)));
		$password = $this->input->post('admin_password');
		$db_password = $this->input->post('db_password');
		if ( ! $port || ! preg_match('/^[A-Za-z0-9._:\-]+$/D', $fields['db_host']) ||
			! preg_match('/^[A-Za-z0-9_]{1,64}$/D', $fields['db_name']) || $fields['db_user'] === '' ||
			! is_string($db_password) || ! filter_var($fields['admin_email'], FILTER_VALIDATE_EMAIL) ||
			strlen($fields['admin_email']) > 190 || $fields['admin_name'] === '' || mb_strlen($fields['admin_name']) > 150 ||
			! is_string($password) || strlen($password) < 12 || strlen($password) > 72 || strpos($password, "\0") !== FALSE) {
			throw new Installer_exception('Periksa data database, nama, dan email. Kata sandi admin harus 12–72 byte.');
		}

		$path = APPPATH . 'config/installation.php';
		$lock = @fopen(APPPATH . 'config/.installation-lock', 'c');
		if ( ! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
			if ($lock) fclose($lock);
			throw new Installer_exception('Instalasi sedang berjalan atau folder konfigurasi tidak dapat ditulis.');
		}

		$temp = NULL;
		try {
			clearstatcache(TRUE, $path);
			if (is_file($path)) throw new Installer_exception('Aplikasi sudah dipasang.');
			$database = array(
				'hostname' => $fields['db_host'], 'port' => $port, 'username' => $fields['db_user'],
				'password' => $db_password, 'database' => $fields['db_name']
			);
			$temp = APPPATH . 'config/.installation-' . bin2hex(random_bytes(16)) . '.php';
			$stream = @fopen($temp, 'x');
			if ( ! $stream) throw new Installer_exception('Folder konfigurasi tidak dapat ditulis.');
			fclose($stream);
			if ( ! chmod($temp, 0600)) throw new Installer_exception('Izin berkas konfigurasi tidak dapat diatur.');
			$configuration = array('database' => $database, 'encryption_key' => bin2hex(random_bytes(32)));
			$content = "<?php\ndefined('BASEPATH') OR exit('No direct script access allowed');\nreturn " . var_export($configuration, TRUE) . ";\n";
			if (file_put_contents($temp, $content) !== strlen($content)) {
				throw new Installer_exception('Konfigurasi instalasi tidak dapat ditulis.');
			}

			require APPPATH . 'config/database.php';
			$this->load->database(array_replace($db['default'], $database, array('db_debug' => FALSE)));
			if ( ! $this->db->conn_id) throw new Installer_exception('Gagal terhubung ke database. Periksa host, port, nama database, dan akun.');
			$tables = $this->db->list_tables();
			if ($tables === FALSE) throw new Installer_exception('Daftar tabel tidak dapat dibaca. Periksa hak akses akun database.');
			if ($tables !== array()) throw new Installer_exception('Gunakan database kosong khusus aplikasi ini.');
			$this->load->library('migration');
			if ($this->migration->latest() === FALSE) {
				throw new Installer_exception('Migrasi gagal. Periksa izin database dan gunakan database kosong untuk percobaan berikutnya.');
			}

			$admin = array(
				'name' => $fields['admin_name'], 'email' => strtolower($fields['admin_email']),
				'password_hash' => password_hash($password, PASSWORD_DEFAULT), 'role' => 'admin',
				'is_active' => 1, 'created_at' => gmdate('Y-m-d H:i:s')
			);
			if ( ! $this->db->insert('users', $admin)) throw new Installer_exception('Akun admin gagal dibuat.');
			if ( ! rename($temp, $path)) throw new Installer_exception('Skema dan akun admin sudah dibuat, tetapi konfigurasi gagal diaktifkan. Periksa izin folder konfigurasi.');
			$temp = NULL;
		} finally {
			if ($temp && is_file($temp)) unlink($temp);
			fclose($lock);
		}
	}
}

class Installer_exception extends RuntimeException {}
