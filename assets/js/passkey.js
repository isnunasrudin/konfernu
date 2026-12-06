(function () {
	const control = document.querySelector('[data-passkey]');
	if (!control) return;
	const button = control.querySelector('button');
	const status = control.querySelector('[role="status"]');
	const password = control.querySelector('input[type="password"]');
	const registering = control.dataset.passkey === 'register';
	if (!window.isSecureContext || !window.PublicKeyCredential || !navigator.credentials) {
		status.textContent = 'Passkey tersedia di browser yang mendukung WebAuthn melalui HTTPS atau localhost.';
		return;
	}
	button.disabled = false;

	const decode = function (value) {
		const base64 = value.replace(/-/g, '+').replace(/_/g, '/');
		return Uint8Array.from(atob(base64), function (character) { return character.charCodeAt(0); });
	};
	const encode = function (buffer) {
		return btoa(Array.from(new Uint8Array(buffer), function (byte) {
			return String.fromCharCode(byte);
		}).join('')).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
	};

	const post = async function (url, fields) {
		const body = new URLSearchParams(fields);
		body.set(control.dataset.csrfName, control.dataset.csrfToken);
		const response = await fetch(url, {
			method: 'POST',
			credentials: 'same-origin',
			body: body
		});
		if (!(response.headers.get('content-type') || '').includes('application/json')) {
			throw new Error('Verifikasi tidak dapat dimulai. Muat ulang halaman dan coba lagi.');
		}
		const data = await response.json();
		if (!response.ok) throw new Error(data.message || 'Verifikasi passkey gagal.');
		return data;
	};

	const activate = async function (event) {
		event.preventDefault();
		if (button.disabled) return;
		button.disabled = true;
		status.textContent = 'Menunggu verifikasi perangkat…';
		try {
			const fields = registering ? { password: password.value } : {};
			const { publicKey } = await post(control.dataset.options, fields);
			if (password) password.value = '';
			publicKey.challenge = decode(publicKey.challenge);
			if (registering) {
				publicKey.user.id = decode(publicKey.user.id);
				for (const item of publicKey.excludeCredentials || []) item.id = decode(item.id);
			}
			const credential = registering
				? await navigator.credentials.create({ publicKey })
				: await navigator.credentials.get({ publicKey });
			if (!credential) throw new Error('Verifikasi passkey dibatalkan.');

			const result = {
				rawId: encode(credential.rawId),
				clientDataJSON: encode(credential.response.clientDataJSON)
			};
			if (registering) {
				result.attestationObject = encode(credential.response.attestationObject);
			} else {
				result.authenticatorData = encode(credential.response.authenticatorData);
				result.signature = encode(credential.response.signature);
				result.userHandle = credential.response.userHandle ? encode(credential.response.userHandle) : '';
			}
			const completed = await post(control.dataset.finish, result);
			window.location.assign(completed.redirect);
		} catch (error) {
			status.textContent = error.name === 'NotAllowedError'
				? 'Verifikasi dibatalkan atau perangkat tidak menemukan passkey.'
				: error.name === 'InvalidStateError'
					? 'Passkey untuk akun ini sudah terdaftar di perangkat.'
					: error.message;
			button.disabled = false;
		}
	};

	control.addEventListener(registering ? 'submit' : 'click', registering ? activate : function (event) {
		if (event.target.closest('button') === button) activate(event);
	});
}());
