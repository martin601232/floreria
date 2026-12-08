import { BrowserQRCodeReader } from '@zxing/browser';

const scanner = document.querySelector('[data-qr-scanner]');

if (scanner) {
	const video = scanner.querySelector('[data-qr-video]');
	const idle = scanner.querySelector('[data-qr-idle]');
	const status = scanner.querySelector('[data-qr-status]');
	const startButton = scanner.querySelector('[data-qr-start]');
	const stopButton = scanner.querySelector('[data-qr-stop]');
	const captureButton = scanner.querySelector('[data-qr-capture]');
	const imageInput = scanner.querySelector('[data-qr-image]');
	const manualForm = scanner.querySelector('[data-qr-manual]');
	const codeInput = scanner.querySelector('[data-qr-code]');
	const reader = new BrowserQRCodeReader();
	let controls = null;
	let isOpeningVoucher = false;

	const setStatus = (message) => {
		status.textContent = message;
	};

	const stopCamera = () => {
		controls?.stop();
		controls = null;
		startButton.hidden = false;
		stopButton.hidden = true;
		idle.hidden = false;
	};

	const openVoucher = (value) => {
		const code = value.trim();
		let voucherCode = code;

		try {
			const scannedUrl = new URL(code, window.location.origin);
			const routeMatch = scannedUrl.pathname.match(/^\/v\/([^/]+)\/?$/);

			if (routeMatch) {
				voucherCode = decodeURIComponent(routeMatch[1]);
			} else if (code.includes('://')) {
				return false;
			}
		} catch {
			return false;
		}

		if (!/^(?:[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}|[a-z0-9]{48})$/i.test(voucherCode)) {
			return false;
		}

		window.location.assign(`/v/${encodeURIComponent(voucherCode)}`);

		return true;
	};

	startButton.addEventListener('click', async () => {
		if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
			setStatus('La cámara en vivo requiere HTTPS en este navegador. Probá tomar una foto del QR o abrir la página con HTTPS.');

			return;
		}

		startButton.disabled = true;
		setStatus('Solicitando permiso para usar la cámara...');

		try {
			controls = await reader.decodeFromConstraints(
				{ audio: false, video: { facingMode: { ideal: 'environment' } } },
				video,
				(result, _error, scanControls) => {
					if (!result || isOpeningVoucher) {
						return;
					}

					isOpeningVoucher = true;

					if (!openVoucher(result.getText())) {
						isOpeningVoucher = false;
						setStatus('Ese QR no corresponde a un voucher de Flora.');

						return;
					}

					scanControls.stop();
					setStatus('Voucher detectado. Abriendo...');
				},
			);

			idle.hidden = true;
			startButton.hidden = true;
			stopButton.hidden = false;
			setStatus('Cámara activa. Encuadrá el código QR.');
		} catch {
			setStatus('No se pudo abrir la cámara. Permití el acceso en los ajustes del navegador o usá “Tomar foto del QR”.');
		} finally {
			startButton.disabled = false;
		}
	});

	captureButton.addEventListener('click', () => {
		imageInput.click();
	});

	imageInput.addEventListener('change', async () => {
		const image = imageInput.files?.[0];

		if (!image) {
			return;
		}

		captureButton.disabled = true;
		setStatus('Leyendo el QR de la foto...');

		const imageUrl = URL.createObjectURL(image);

		try {
			const result = await reader.decodeFromImageUrl(imageUrl);

			if (!openVoucher(result.getText())) {
				setStatus('Ese QR no corresponde a un voucher de Flora.');
			}
		} catch {
			setStatus('No se encontró un QR legible. Volvé a tomar la foto con el código enfocado.');
		} finally {
			URL.revokeObjectURL(imageUrl);
			imageInput.value = '';
			captureButton.disabled = false;
		}
	});

	stopButton.addEventListener('click', () => {
		stopCamera();
		setStatus('Cámara detenida.');
	});

	manualForm.addEventListener('submit', (event) => {
		event.preventDefault();

		if (!openVoucher(codeInput.value)) {
			setStatus('Ingresá un UUID o código de voucher válido.');
		}
	});

	window.addEventListener('pagehide', stopCamera, { once: true });
}
