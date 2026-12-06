<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Updater
{
	private $run_id;
	private $CI;
	private $config;
	private $storage;
	private $progress_file;
	private $error = '';

	public function __construct()
	{
		$this->CI =& get_instance();
		$this->CI->config->load('update', TRUE);
		$this->config = $this->CI->config->item('update');
		$this->CI->load->model('Settings_model');
		$this->storage = rtrim(getenv('KONFERNU_PRIVATE_STORAGE') ?: dirname(rtrim(FCPATH, '/')) . '/konfernu-private-storage', '/');
		$this->progress_file = $this->storage . '/update-progress.json';
	}

	public function local_version()
	{
		$data = json_decode((string) @file_get_contents(FCPATH . 'version.json'), TRUE);
		return is_array($data) && ! empty($data['version']) ? $data : FALSE;
	}

	public function settings()
	{
		return array('enabled' => ! empty($this->config['update_enabled']), 'repo' => $this->config['update_repo'], 'branch' => $this->config['update_branch']);
	}

	public function history()
	{
		return $this->CI->db->order_by('started_at', 'DESC')->limit(10)->get('update_runs')->result_array();
	}

	public function progress()
	{
		$data = json_decode((string) @file_get_contents($this->progress_file), TRUE);
		return is_array($data) ? $data : array('state' => 'idle', 'message' => 'Belum ada proses pembaruan.', 'percent' => 0);
	}

	public function error()
	{
		return $this->error;
	}

	public function check()
	{
		$this->error = '';
		if (empty($this->config['update_enabled'])) return $this->fail('Repositori pembaruan belum ditetapkan pada konfigurasi server.');
		$local = $this->local_version();
		if ( ! $local) return $this->fail('version.json lokal tidak valid.');
		try {
			$repo = $this->config['update_repo'];
			$branch = $this->config['update_branch'];
			if ( ! preg_match('/^[A-Za-z0-9_.-]+$/', $branch)) return $this->fail('Nama branch pembaruan tidak valid.');
			$headers = $this->github_headers();
			$commit = $this->http_get('https://api.github.com/repos/' . $repo . '/commits/' . rawurlencode($branch), $headers, 1024 * 1024);
			$commit_data = json_decode($commit, TRUE);
			$sha = $commit_data['sha'] ?? '';
			if ( ! preg_match('/^[a-f0-9]{40}$/i', $sha)) return $this->fail('GitHub tidak mengembalikan commit yang valid.');
			$remote_json = $this->http_get('https://raw.githubusercontent.com/' . $repo . '/' . $sha . '/version.json', $headers, 1024 * 1024);
			$remote = json_decode($remote_json, TRUE);
			if ( ! is_array($remote) || empty($remote['version'])) return $this->fail('version.json dari repositori tidak valid.');
			$remote['sha'] = $sha;
			$remote['is_newer'] = version_compare((string) $remote['version'], (string) $local['version'], '>');
			return $remote;
		} catch (Throwable $exception) {
			return $this->fail($exception->getMessage());
		}
	}

	public function preflight()
	{
		$errors = array();
		if (empty($this->config['update_enabled'])) $errors[] = 'Repositori pembaruan belum dikonfigurasi.';
		if ( ! class_exists('ZipArchive')) $errors[] = 'Ekstensi ZipArchive tidak tersedia.';
		if ( ! function_exists('curl_init')) $errors[] = 'Ekstensi cURL tidak tersedia untuk unduhan HTTPS.';
		foreach (array(FCPATH, FCPATH . 'application', FCPATH . 'assets', FCPATH . 'system') as $directory) {
			if ( ! is_dir($directory) || ! is_writable($directory)) $errors[] = 'Folder aplikasi tidak dapat ditulis: ' . basename($directory);
		}
		if ( ! $this->local_version()) $errors[] = 'version.json lokal tidak valid.';
		if (is_file($this->maintenance_path())) $errors[] = 'Mode maintenance masih aktif. Periksa proses pembaruan sebelumnya.';
		if ( ! is_dir($this->storage) && ! @mkdir($this->storage, DIR_WRITE_MODE, TRUE)) $errors[] = 'Folder backup privat tidak dapat dibuat.';
		elseif (is_dir($this->storage) && ! is_writable($this->storage)) $errors[] = 'Folder backup privat tidak dapat ditulis.';
		return $errors;
	}

	public function run($expected_sha, $run_id)
	{
		$this->error = '';
		$this->run_id = $run_id;
		$problems = $this->preflight();
		if ($problems) return $this->fail(implode(' ', $problems));
		$remote = $this->check();
		$local = $this->local_version();
		if ( ! $remote || empty($remote['is_newer']) || ! hash_equals((string) $remote['sha'], (string) $expected_sha)) return $this->fail('Versi yang diperiksa sudah berubah atau tidak lebih baru. Periksa pembaruan kembali.');
		$lock_path = $this->storage . '/update.lock';
		$lock = @fopen($lock_path, 'x');
		if ( ! $lock) return $this->fail('Pembaruan lain sedang berjalan.');
		fwrite($lock, (string) getmypid());
		$run_dir = $this->storage . '/updates/' . gmdate('Ymd_His') . '-' . bin2hex(random_bytes(4));
		$backup_zip = $run_dir . '/code.zip';
		$backup_sql = $run_dir . '/database.sql';
		$package_zip = $run_dir . '/package.zip';
		$package_dir = $run_dir . '/package';
		$installed = array();
		$original = array();
		$database_backed_up = FALSE;
		$migration_started = FALSE;
		$code_changed = FALSE;
		$log_id = NULL;
		try {
			if ( ! @mkdir($run_dir, DIR_WRITE_MODE, TRUE)) throw new RuntimeException('Folder kerja update tidak dapat dibuat.');
			$remote_version = (string) $remote['version'];
			$this->CI->db->insert('update_runs', array('from_version' => (string) $local['version'], 'to_version' => $remote_version, 'status' => 'failed', 'started_at' => gmdate('Y-m-d H:i:s'), 'backup_path' => basename($run_dir)));
			$log_id = (int) $this->CI->db->insert_id();
			$this->set_progress('running', 'Mengaktifkan mode maintenance…', 5);
			file_put_contents($this->maintenance_path(), gmdate('c'));
			$this->set_progress('running', 'Mencadangkan database…', 15);
			$this->backup_database($backup_sql);
			$database_backed_up = TRUE;
			$this->set_progress('running', 'Mencadangkan kode aplikasi…', 25);
			$original = $this->backup_code($backup_zip);
			$this->set_progress('running', 'Mengunduh paket pembaruan…', 38);
			$this->download($package_zip, 'https://api.github.com/repos/' . $this->config['update_repo'] . '/zipball/' . $remote['sha'], $this->github_headers(), (int) $this->config['update_max_zip']);
			$this->set_progress('running', 'Memeriksa dan mengekstrak paket…', 50);
			$package_root = $this->extract_package($package_zip, $package_dir);
			$package_version = json_decode((string) file_get_contents($package_root . '/version.json'), TRUE);
			if ( ! is_array($package_version) || ($package_version['version'] ?? '') !== $remote_version) throw new RuntimeException('Versi paket tidak cocok dengan versi yang diperiksa.');
			if (isset($package_version['min_php']) && version_compare(PHP_VERSION, $package_version['min_php'], '<')) throw new RuntimeException('Paket memerlukan PHP ' . $package_version['min_php'] . ' atau lebih baru.');
			$this->set_progress('running', 'Memasang berkas aplikasi…', 65);
			$code_changed = TRUE;
			$obsolete = $this->obsolete_files($package_root, $run_dir);
			$this->install_files($package_root, $installed);
			foreach ($obsolete as $relative) {
				if ( ! unlink(FCPATH . $relative)) throw new RuntimeException('Berkas lama tidak dapat dihapus: ' . $relative);
			}
			$this->set_progress('running', 'Menjalankan migrasi database…', 78);
			$migration_started = TRUE;
			$this->CI->load->library('migration');
			if ($this->CI->migration->latest() === FALSE) throw new RuntimeException('Migrasi gagal: ' . strip_tags($this->CI->migration->error_string()));
			$this->set_progress('running', 'Memeriksa aplikasi…', 92);
			if ( ! $this->local_version() || ! $this->CI->db->simple_query('SELECT 1')) throw new RuntimeException('Pemeriksaan aplikasi setelah pembaruan gagal.');
			$this->CI->db->where('id', $log_id)->update('update_runs', array('status' => 'success', 'finished_at' => gmdate('Y-m-d H:i:s'), 'message' => 'Pembaruan berhasil.'));
			$this->save_file_manifest($installed, $run_dir);
			@unlink($this->maintenance_path());
			$this->set_progress('success', 'Pembaruan berhasil dipasang.', 100);
			$this->cleanup_backups();
			return array('from' => $local['version'], 'to' => $remote_version);
		} catch (Throwable $exception) {
			$message = $exception->getMessage();
			$progress = $this->progress();
			$failed_at = ($progress['run_id'] ?? NULL) === $this->run_id ? (int) $progress['percent'] : 0;
			$restored = TRUE;
			if ($code_changed || ($database_backed_up && $migration_started)) {
				$this->set_progress('rolling_back', 'Memulihkan kode dan database dari cadangan…', $failed_at);
			}
			if ($code_changed) {
				try { $this->restore_code($backup_zip, $installed, $original); }
				catch (Throwable $restore_error) { $restored = FALSE; $message .= ' Pemulihan kode gagal: ' . $restore_error->getMessage(); }
			}
			if ($database_backed_up && $migration_started) {
				try { $this->restore_database($backup_sql); }
				catch (Throwable $restore_error) { $restored = FALSE; $message .= ' Pemulihan database gagal: ' . $restore_error->getMessage(); }
			}
			if ($log_id) $this->CI->db->where('id', $log_id)->update('update_runs', array('status' => $restored ? 'rolled_back' : 'failed', 'finished_at' => gmdate('Y-m-d H:i:s'), 'message' => $message));
			if ($restored) @unlink($this->maintenance_path());
			$this->set_progress('error', $message, $failed_at);
			return $this->fail($message);
		} finally {
			fclose($lock);
			@unlink($lock_path);
		}
	}

	private function backup_database($path)
	{
		$file = fopen($path, 'wb');
		if ( ! $file) throw new RuntimeException('Backup database tidak dapat dibuat.');
		fwrite($file, "SET FOREIGN_KEY_CHECKS=0;\n");
		foreach ($this->CI->db->list_tables() as $table) {
			$escaped_table = $this->CI->db->escape_identifiers($table);
			$create = $this->CI->db->query('SHOW CREATE TABLE ' . $escaped_table)->row_array();
			fwrite($file, 'DROP TABLE IF EXISTS ' . $escaped_table . ";\n" . $create['Create Table'] . ";\n");
			$query = $this->CI->db->query('SELECT * FROM ' . $escaped_table);
			$fields = array_map(array($this->CI->db, 'escape_identifiers'), $query->list_fields());
			$rows = $query->result_array();
			foreach (array_chunk($rows, 100) as $chunk) {
				$values = array();
				foreach ($chunk as $row) {
					$values[] = '(' . implode(',', array_map(array($this->CI->db, 'escape'), array_values($row))) . ')';
				}
				fwrite($file, 'INSERT INTO ' . $escaped_table . ' (' . implode(',', $fields) . ') VALUES ' . implode(',', $values) . ";\n");
			}
		}
		fwrite($file, "SET FOREIGN_KEY_CHECKS=1;\n");
		fclose($file);
	}

	private function restore_database($path)
	{
		$sql = file_get_contents($path);
		if ($sql === FALSE || ! $this->CI->db->conn_id->multi_query($sql)) throw new RuntimeException('Database backup tidak dapat dipulihkan.');
		do { if ($result = $this->CI->db->conn_id->store_result()) $result->free(); } while ($this->CI->db->conn_id->more_results() && $this->CI->db->conn_id->next_result());
		if ($this->CI->db->conn_id->errno) throw new RuntimeException($this->CI->db->conn_id->error);
	}

	private function backup_code($path)
	{
		$zip = new ZipArchive();
		if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) throw new RuntimeException('Backup kode tidak dapat dibuat.');
		$root = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
		$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
		$files = array();
		foreach ($iterator as $file) {
			if ( ! $file->isFile()) continue;
			$relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($root)));
			if ($this->preserved_path($relative)) continue;
			$zip->addFile($file->getPathname(), $relative);
			$files[] = $relative;
		}
		$zip->close();
		return $files;
	}

	private function extract_package($zip_path, $target)
	{
		$zip = new ZipArchive();
		if ($zip->open($zip_path) !== TRUE) throw new RuntimeException('Paket yang diunduh tidak dapat dibuka sebagai ZIP.');
		if ($zip->numFiles > (int) $this->config['update_max_files']) throw new RuntimeException('Jumlah berkas dalam paket melebihi batas ' . $this->config['update_max_files'] . '.');
		if ( ! @mkdir($target, DIR_WRITE_MODE, TRUE) && ! is_dir($target)) throw new RuntimeException('Folder ekstraksi tidak dapat dibuat. Periksa izin tulis dan ruang disk.');
		$total = 0;
		$root = NULL;
		for ($i = 0; $i < $zip->numFiles; $i++) {
			$entry = $zip->getNameIndex($i);
			$name = str_replace('\\', '/', $entry);
			$parts = explode('/', trim($name, '/'));
			if (count($parts) === 1 && substr($name, -1) === '/') {
				if ($root === NULL) $root = $parts[0];
				continue;
			}
			if (count($parts) < 2 || in_array('..', $parts, TRUE) || strpos($name, '/') === 0) throw new RuntimeException('Arsip berisi path yang tidak aman.');
			if ($root === NULL) $root = $parts[0];
			if ($parts[0] !== $root) throw new RuntimeException('Arsip memiliki lebih dari satu direktori akar.');
			$relative = implode('/', array_slice($parts, 1));
			if ($relative === '' || substr($name, -1) === '/') continue;
			$stats = $zip->statIndex($i);
			$total += (int) $stats['size'];
			if ($total > (int) $this->config['update_max_extract']) throw new RuntimeException('Ukuran hasil ekstraksi melebihi batas.');
			$destination = $target . '/' . $relative;
			$directory = dirname($destination);
			if ( ! is_dir($directory) && ! @mkdir($directory, DIR_WRITE_MODE, TRUE) && ! is_dir($directory)) throw new RuntimeException('Folder paket tidak dapat dibuat: ' . dirname($relative));
			$source = $zip->getStream($entry);
			if ( ! $source) throw new RuntimeException('Berkas dalam ZIP tidak dapat dibaca: ' . $relative);
			try {
				$output = @fopen($destination, 'wb');
				if ( ! $output) throw new RuntimeException('Berkas paket tidak dapat ditulis: ' . $relative . '. Periksa izin tulis dan ruang disk.');
				try {
					$bytes = @stream_copy_to_stream($source, $output, (int) $stats['size'] + 1);
				} finally {
					$closed = fclose($output);
				}
				if ($bytes !== (int) $stats['size'] || ! $closed) throw new RuntimeException('Ekstraksi berkas tidak selesai: ' . $relative . '. Periksa integritas arsip dan ruang disk.');
			} finally {
				fclose($source);
			}
		}
		$zip->close();
		if ( ! $root || ! is_file($target . '/version.json') || ! is_file($target . '/index.php')) throw new RuntimeException('Paket tidak memiliki struktur aplikasi yang benar.');
		return $target;
	}

	private function install_files($package_root, &$installed)
	{
		$root = rtrim($package_root, '/') . '/';
		$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($package_root, FilesystemIterator::SKIP_DOTS));
		foreach ($iterator as $file) {
			if ( ! $file->isFile()) continue;
			$relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($root)));
			if ($this->preserved_path($relative)) continue;
			$target = FCPATH . $relative;
			$directory = dirname($target);
			if ( ! is_dir($directory) && ! mkdir($directory, DIR_WRITE_MODE, TRUE) && ! is_dir($directory)) throw new RuntimeException('Folder aplikasi tidak dapat dibuat.');
			$temp = $target . '.update-' . bin2hex(random_bytes(3));
			if ( ! copy($file->getPathname(), $temp) || ! rename($temp, $target)) { @unlink($temp); throw new RuntimeException('Berkas aplikasi tidak dapat dipasang: ' . $relative); }
			$installed[] = $relative;
		}
	}

	private function obsolete_files($package_root, $run_dir)
	{
		$manifest = json_decode((string) @file_get_contents($this->storage . '/managed-files.json'), TRUE);
		if ( ! is_array($manifest) || ! is_callable('proc_open')) return array();

		$candidates = array();
		foreach ($manifest as $relative => $hash) {
			if ( ! is_string($relative) || ! is_string($hash) || $this->preserved_path($relative)) continue;
			$target = FCPATH . $relative;
			if (realpath($target) !== $target || ! is_file($target)) continue;
			if (file_exists($package_root . '/' . $relative) || hash_file('sha256', $target) !== $hash) continue;
			$candidates[] = $relative;
		}
		if ( ! $candidates) return array();

		// Use Git's own matcher even when the deployed application is a ZIP checkout.
		$git_dir = $run_dir . '/ignore-check.git';
		if ($this->git_exit_code(array('git', 'init', '--bare', '--quiet', $git_dir), $run_dir) !== 0) return array();

		$obsolete = array();
		foreach ($candidates as $relative) {
			$can_delete = TRUE;
			foreach (array(FCPATH, $package_root) as $tree) {
				$status = $this->git_exit_code(array(
					'git', '--git-dir=' . $git_dir, '--work-tree=' . $tree,
					'check-ignore', '--no-index', '--quiet', '--', $relative
				), $tree);
				// Exit 1 means the path is not ignored. Any other result protects it.
				if ($status !== 1) {
					$can_delete = FALSE;
					break;
				}
			}
			if ($can_delete) $obsolete[] = $relative;
		}
		return $obsolete;
	}

	private function git_exit_code($command, $directory)
	{
		$descriptors = array(
			0 => array('pipe', 'r'), 1 => array('pipe', 'w'), 2 => array('pipe', 'w')
		);
		$environment = getenv();
		foreach (array_keys($environment) as $key) {
			if (strpos($key, 'GIT_') === 0) unset($environment[$key]);
		}
		$process = @proc_open($command, $descriptors, $pipes, $directory, $environment);
		if ( ! is_resource($process)) return -1;
		foreach ($pipes as $pipe) fclose($pipe);
		return proc_close($process);
	}

	private function save_file_manifest($installed, $run_dir)
	{
		$manifest = array();
		foreach ($installed as $relative) {
			$hash = hash_file('sha256', FCPATH . $relative);
			if ($hash === FALSE) throw new RuntimeException('Daftar berkas pemasangan tidak dapat dibuat.');
			$manifest[$relative] = $hash;
		}
		$temp = $run_dir . '/managed-files.json';
		$json = json_encode($manifest, JSON_INVALID_UTF8_SUBSTITUTE);
		if ($json === FALSE || file_put_contents($temp, $json) !== strlen($json) ||
			! rename($temp, $this->storage . '/managed-files.json')) {
			throw new RuntimeException('Daftar berkas pemasangan tidak dapat disimpan.');
		}
	}

	private function restore_code($backup_path, $installed, $original)
	{
		$zip = new ZipArchive();
		if ($zip->open($backup_path) !== TRUE) throw new RuntimeException('Backup kode tidak dapat dibuka.');
		$original_map = array_fill_keys($original, TRUE);
		foreach ($installed as $relative) {
			if (isset($original_map[$relative])) continue;
			$path = FCPATH . $relative;
			if (is_file($path)) @unlink($path);
		}
		for ($i = 0; $i < $zip->numFiles; $i++) {
			$relative = $zip->getNameIndex($i);
			$target = FCPATH . $relative;
			if ( ! is_dir(dirname($target))) mkdir(dirname($target), DIR_WRITE_MODE, TRUE);
			file_put_contents($target, $zip->getFromIndex($i));
		}
		$zip->close();
	}

	private function preserved_path($relative)
	{
		if ($relative === 'files/.gitkeep') return FALSE;
		if (strpos($relative, 'files/') === 0) return TRUE;
		$private_prefix = rtrim(str_replace('\\', '/', $this->storage), '/') . '/';
		$absolute = str_replace('\\', '/', FCPATH . $relative);
		$private_storage = strpos($absolute, $private_prefix) === 0;
		return $private_storage || in_array($relative, array('application/config/database.php', 'application/config/installation.php'), TRUE) || strpos($relative, 'application/config/.installation-') === 0 || $relative === '.env' || strpos($relative, '.git/') === 0 || strpos($relative, 'application/logs/') === 0 || strpos($relative, 'application/cache/') === 0 || strpos($relative, 'assets/uploads/') === 0 || strpos($relative, 'konfernu-private-storage/') === 0;
	}

	private function github_headers()
	{
		$headers = array('Accept: application/vnd.github+json', 'User-Agent: Konfernu-Updater');
		$token = $this->CI->Settings_model->get_secret('update_github_token');
		if ($token !== '') $headers[] = 'Authorization: Bearer ' . $token;
		return $headers;
	}

	private function http_get($url, $headers, $limit)
	{
		$handle = curl_init($url);
		curl_setopt_array($handle, array(CURLOPT_RETURNTRANSFER => TRUE, CURLOPT_FOLLOWLOCATION => FALSE, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 30, CURLOPT_HTTPHEADER => $headers, CURLOPT_USERAGENT => 'Konfernu-Updater'));
		$body = curl_exec($handle);
		$status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
		$error = curl_error($handle);
		curl_close($handle);
		if ($body === FALSE || strlen($body) > $limit) throw new RuntimeException($error ?: 'Respons GitHub melebihi batas.');
		if ($status < 200 || $status >= 300) throw new RuntimeException('GitHub mengembalikan HTTP ' . $status . '.');
		return $body;
	}

	private function download($path, $url, $headers, $limit)
	{
		$handle = curl_init($url);
		$file = fopen($path, 'wb');
		$bytes = 0;
		curl_setopt_array($handle, array(
			CURLOPT_FILE => $file, CURLOPT_FOLLOWLOCATION => TRUE, CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 180,
			CURLOPT_HTTPHEADER => $headers, CURLOPT_USERAGENT => 'Konfernu-Updater',
			CURLOPT_NOPROGRESS => FALSE, CURLOPT_XFERINFOFUNCTION => function ($handle, $total, $now) use (&$bytes, $limit) { $bytes = $now; return $now > $limit ? 1 : 0; }
		));
		$success = curl_exec($handle);
		$status = curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
		$error = curl_error($handle);
		curl_close($handle);
		fclose($file);
		if ( ! $success || $status < 200 || $status >= 300 || $bytes > $limit) { @unlink($path); throw new RuntimeException($error ?: 'Paket pembaruan gagal diunduh.'); }
	}

	private function maintenance_path()
	{
		return $this->storage . '/maintenance';
	}

	private function set_progress($state, $message, $percent)
	{
		if ( ! is_dir($this->storage)) @mkdir($this->storage, DIR_WRITE_MODE, TRUE);
		file_put_contents($this->progress_file, json_encode(array('run_id' => $this->run_id, 'state' => $state, 'message' => $message, 'percent' => $percent, 'updated_at' => gmdate('c'))), LOCK_EX);
	}

	private function fail($message)
	{
		$this->error = $message;
		return FALSE;
	}

	private function cleanup_backups()
	{
		$directories = glob($this->storage . '/updates/*', GLOB_ONLYDIR) ?: array();
		rsort($directories, SORT_STRING);
		foreach (array_slice($directories, 3) as $directory) {
			$iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
			foreach ($iterator as $file) $file->isDir() ? @rmdir($file->getPathname()) : @unlink($file->getPathname());
			@rmdir($directory);
		}
	}
}
