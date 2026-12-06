<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Passkey_service
{
	private $origin;
	private $host;
	private $key;

	public function __construct()
	{
		$ci =& get_instance();
		$url = parse_url((string) $ci->config->item('base_url'));
		$host = strtolower($url['host'] ?? '');
		$scheme = strtolower($url['scheme'] ?? '');
		if ( ! preg_match('/\A[a-z0-9](?:[a-z0-9.-]{0,251}[a-z0-9])?\z/', $host)
			|| ($scheme !== 'https' && ($scheme !== 'http' || $host !== 'localhost'))) return;

		$port = $url['port'] ?? NULL;
		$default_port = $scheme === 'https' ? 443 : 80;
		$this->origin = $scheme . '://' . $host . ($port && $port !== $default_port ? ':' . $port : '');
		$this->host = $host;
		$this->key = (string) $ci->config->item('encryption_key');
	}

	public function available()
	{
		return $this->origin && $this->key !== '' && extension_loaded('openssl');
	}

	public function relying_party()
	{
		return $this->host;
	}

	public function verifier()
	{
		require_once APPPATH . 'third_party/webauthn/src/WebAuthn.php';
		return new \lbuchs\WebAuthn\WebAuthn(KONFERNU_APP_NAME, $this->host, array('none'), TRUE);
	}

	public function user_handle($id)
	{
		return hash_hmac('sha256', 'konfernu/passkey/' . $this->host . '/' . $id, $this->key, TRUE);
	}

	public function client_data($encoded)
	{
		$data = $this->decode($encoded, 4096);
		$client = json_decode($data, TRUE);
		if (($client['origin'] ?? NULL) !== $this->origin
			|| ($client['crossOrigin'] ?? FALSE) !== FALSE
			|| isset($client['topOrigin'])
			|| isset($client['tokenBinding'])) {
			throw new InvalidArgumentException('Origin passkey tidak valid.');
		}
		return $data;
	}

	public function decode($value, $max_size)
	{
		if ( ! is_string($value) || strlen($value) > (int) ceil($max_size * 4 / 3)
			|| ! preg_match('/\A[A-Za-z0-9_-]+\z/', $value)) {
			throw new InvalidArgumentException('Data passkey tidak valid.');
		}
		$data = base64_decode(strtr($value, '-_', '+/'), TRUE);
		if ($data === FALSE || strlen($data) > $max_size
			|| rtrim(strtr(base64_encode($data), '+/', '-_'), '=') !== $value) {
			throw new InvalidArgumentException('Data passkey tidak valid.');
		}
		return $data;
	}
}
