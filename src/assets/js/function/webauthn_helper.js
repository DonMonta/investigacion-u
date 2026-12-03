const DEVICE_KEY = "utlvte_inves_device_id";

function setPersistentCookie(name, value, days = 365) {
  const maxAge = days * 24 * 60 * 60;
  document.cookie = `${name}=${encodeURIComponent(value)}; path=/; max-age=${maxAge}; SameSite=Lax`;
}

function getPersistentCookie(name) {
  const match = document.cookie
    .split("; ")
    .find((row) => row.startsWith(`${name}=`));
  return match ? decodeURIComponent(match.split("=")[1]) : null;
}

// Genera y persiste un identificador único inmune a localStorage.clear()
export function getDeviceIdentity() {
  let deviceId = localStorage.getItem(DEVICE_KEY) || getPersistentCookie(DEVICE_KEY);

  if (!deviceId) {
    const randomPart = crypto.randomUUID
      ? crypto.randomUUID()
      : `${Date.now()}-${Math.random().toString(36).substring(2, 12)}`;
    deviceId = `DEV-${randomPart}`;
  }

  // Sincronizar en ambos almacenamientos para evitar pérdida al cerrar sesión
  localStorage.setItem(DEVICE_KEY, deviceId);
  setPersistentCookie(DEVICE_KEY, deviceId, 365);

  const ua = navigator.userAgent;
  let os = "Equipo Escritorio";
  if (/Windows/i.test(ua)) os = "Windows PC";
  else if (/Mac/i.test(ua)) os = "macOS";
  else if (/Android/i.test(ua)) os = "Android";
  else if (/iPhone|iPad/i.test(ua)) os = "iOS";
  else if (/Linux/i.test(ua)) os = "Linux";

  let browser = "Navegador";
  if (/Edg/i.test(ua)) browser = "Edge";
  else if (/Chrome/i.test(ua)) browser = "Chrome";
  else if (/Firefox/i.test(ua)) browser = "Firefox";
  else if (/Safari/i.test(ua)) browser = "Safari";

  return {
    device_id: deviceId,
    device_name: `${os} (${browser})`,
  };
}

// Verifica si el dispositivo tiene seguridad biométrica / Windows Hello / PIN activa
export async function checkDeviceSecuritySupport() {
  if (!window.isSecureContext || !window.PublicKeyCredential) {
    return {
      supported: false,
      reason:
        "El navegador no está en contexto seguro (HTTPS) o no soporta WebAuthn.",
    };
  }

  try {
    const available =
      await PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable();
    if (!available) {
      return {
        supported: false,
        reason:
          "Este dispositivo no tiene Windows Hello, huella dactilar, Face ID ni PIN de bloqueo configurado.",
      };
    }
    return { supported: true, reason: null };
  } catch (e) {
    return {
      supported: false,
      reason: "No se pudo verificar el hardware de seguridad del equipo.",
    };
  }
}

export function base64UrlToBuffer(base64url) {
  const padding = "=".repeat((4 - (base64url.length % 4)) % 4);
  const base64 = (base64url + padding).replace(/-/g, "+").replace(/_/g, "/");
  const rawData = window.atob(base64);
  const outputArray = new Uint8Array(rawData.length);
  for (let i = 0; i < rawData.length; ++i) {
    outputArray[i] = rawData.charCodeAt(i);
  }
  return outputArray.buffer;
}

export function bufferToBase64Url(buffer) {
  const bytes = new Uint8Array(buffer);
  let binary = "";
  for (let i = 0; i < bytes.byteLength; i++) {
    binary += String.fromCharCode(bytes[i]);
  }
  return window
    .btoa(binary)
    .replace(/\+/g, "-")
    .replace(/\//g, "_")
    .replace(/=+$/, "");
}

// Ejecutar registro biométrico (navigator.credentials.create)
export async function startWebAuthnRegistration(options) {
  const publicKey = {
    ...options,
    challenge: base64UrlToBuffer(options.challenge),
    user: {
      ...options.user,
      id: base64UrlToBuffer(options.user.id),
    },
    excludeCredentials: (options.excludeCredentials || []).map((cred) => ({
      ...cred,
      id: base64UrlToBuffer(cred.id),
    })),
  };

  const credential = await navigator.credentials.create({ publicKey });
  return {
    id: credential.id,
    clientDataJSON: bufferToBase64Url(credential.response.clientDataJSON),
    attestationObject: bufferToBase64Url(credential.response.attestationObject),
  };
}

// Ejecutar verificación biométrica diaria (navigator.credentials.get)
export async function startWebAuthnAssertion(options) {
  const publicKey = {
    ...options,
    challenge: base64UrlToBuffer(options.challenge),
    allowCredentials: (options.allowCredentials || []).map((cred) => ({
      ...cred,
      id: base64UrlToBuffer(cred.id),
    })),
  };

  const assertion = await navigator.credentials.get({ publicKey });
  return {
    credentialId: assertion.id,
    clientDataJSON: bufferToBase64Url(assertion.response.clientDataJSON),
    authenticatorData: bufferToBase64Url(assertion.response.authenticatorData),
    signature: bufferToBase64Url(assertion.response.signature),
  };
}