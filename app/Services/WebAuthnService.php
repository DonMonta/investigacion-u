<?php

namespace App\Services;

use Exception;

class WebAuthnService
{
    public function generateChallenge(int $bytes = 32): string
    {
        return $this->base64UrlEncode(random_bytes($bytes));
    }

    public function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        return base64_decode(strtr($data, '-_', '+/'));
    }

    /**
     * Valida la respuesta de registro (navigator.credentials.create)
     * y extrae el credentialId y la llave pública en formato PEM.
     */
    public function verifyAttestation(
        string $clientDataJSONB64,
        string $attestationObjectB64,
        string $expectedChallenge,
        string $expectedRpId
    ): array {
        $clientDataRaw = $this->base64UrlDecode($clientDataJSONB64);
        $clientData = json_decode($clientDataRaw, true);

        if (!$clientData || ($clientData['type'] ?? '') !== 'webauthn.create') {
            throw new Exception('Tipo de operación WebAuthn inválido.');
        }

        if (!hash_equals($expectedChallenge, $clientData['challenge'] ?? '')) {
            throw new Exception('El desafío (challenge) criptográfico expiró o no coincide.');
        }

        $attestationRaw = $this->base64UrlDecode($attestationObjectB64);
        $offset = 0;
        $attestation = $this->decodeCbor($attestationRaw, $offset);

        if (!isset($attestation['authData'])) {
            throw new Exception('Datos de autenticación ausentes en el dispositivo.');
        }

        $authData = $attestation['authData'];
        if (strlen($authData) < 55) {
            throw new Exception('Estructura authData incompleta.');
        }

        // Verificar RP ID Hash (primeros 32 bytes)
        $rpIdHash = substr($authData, 0, 32);
        if (!hash_equals(hash('sha256', $expectedRpId, true), $rpIdHash)) {
            throw new Exception('El dominio (RP ID) no coincide con el certificado del dispositivo.');
        }

        // Verificar Flags (byte 32): Bit 0 = User Present, Bit 2 = User Verified, Bit 6 = Attested Data
        $flags = ord($authData[32]);
        if (($flags & 0x01) === 0 || ($flags & 0x04) === 0) {
            throw new Exception('El dispositivo no confirmó verificación biométrica o PIN (User Verification).');
        }
        if (($flags & 0x40) === 0) {
            throw new Exception('El autenticador no envió llave pública atestada.');
        }

        $counter = unpack('N', substr($authData, 33, 4))[1];
        $credIdLen = unpack('n', substr($authData, 53, 2))[1];
        $credentialIdRaw = substr($authData, 55, $credIdLen);
        $coseKeyRaw = substr($authData, 55 + $credIdLen);

        $coseOffset = 0;
        $coseKey = $this->decodeCbor($coseKeyRaw, $coseOffset);

        $alg = $coseKey[3] ?? -7;
        $pem = $this->coseToPem($coseKey, $alg);

        return [
            'credential_id' => $this->base64UrlEncode($credentialIdRaw),
            'public_key'    => $pem,
            'algorithm'     => $alg,
            'counter'       => $counter,
        ];
    }

    /**
     * Valida la firma biométrica diaria (navigator.credentials.get)
     */
    public function verifyAssertion(
        string $clientDataJSONB64,
        string $authenticatorDataB64,
        string $signatureB64,
        string $expectedChallenge,
        string $expectedRpId,
        string $publicKeyPem
    ): int {
        $clientDataRaw = $this->base64UrlDecode($clientDataJSONB64);
        $clientData = json_decode($clientDataRaw, true);

        if (!$clientData || ($clientData['type'] ?? '') !== 'webauthn.get') {
            throw new Exception('Tipo de aserción WebAuthn inválido.');
        }

        if (!hash_equals($expectedChallenge, $clientData['challenge'] ?? '')) {
            throw new Exception('El desafío de seguridad expiró. Intenta nuevamente.');
        }

        $authDataRaw = $this->base64UrlDecode($authenticatorDataB64);
        if (strlen($authDataRaw) < 37) {
            throw new Exception('Datos del autenticador corruptos.');
        }

        $rpIdHash = substr($authDataRaw, 0, 32);
        if (!hash_equals(hash('sha256', $expectedRpId, true), $rpIdHash)) {
            throw new Exception('Dominio de verificación inválido.');
        }

        $flags = ord($authDataRaw[32]);
        if (($flags & 0x01) === 0 || ($flags & 0x04) === 0) {
            throw new Exception('Se requiere confirmación biométrica o PIN del dispositivo.');
        }

        $counter = unpack('N', substr($authDataRaw, 33, 4))[1];
        $signatureRaw = $this->base64UrlDecode($signatureB64);
        $clientDataHash = hash('sha256', $clientDataRaw, true);
        $signedData = $authDataRaw . $clientDataHash;

        $verified = openssl_verify($signedData, $signatureRaw, $publicKeyPem, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            throw new Exception('La firma biométrica del dispositivo no es válida.');
        }

        return $counter;
    }

    /**
     * Convierte llave pública COSE (ES256 o RS256) a formato PEM estándar
     */
    private function coseToPem(array $coseKey, int $alg): string
    {
        if ($alg === -7) { // ES256 (P-256)
            $x = $coseKey[-2] ?? '';
            $y = $coseKey[-3] ?? '';
            if (strlen($x) !== 32 || strlen($y) !== 32) {
                throw new Exception('Coordenadas ECDSA P-256 inválidas.');
            }
            $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d03010703420004') . $x . $y;
            return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
        }

        if ($alg === -257) { // RS256
            $n = $coseKey[-1] ?? '';
            $e = $coseKey[-2] ?? '';
            if (empty($n) || empty($e)) {
                throw new Exception('Parámetros RSA inválidos.');
            }
            $nInt = $this->derInt($n);
            $eInt = $this->derInt($e);
            $rsaSeq = "\x30" . $this->derLen(strlen($nInt . $eInt)) . $nInt . $eInt;
            $bitStr = "\x03" . $this->derLen(strlen($rsaSeq) + 1) . "\x00" . $rsaSeq;
            $algId  = hex2bin('300d06092a864886f70d0101010500');
            $der    = "\x30" . $this->derLen(strlen($algId . $bitStr)) . $algId . $bitStr;
            return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
        }

        throw new Exception("Algoritmo criptográfico no soportado: {$alg}");
    }

    private function derLen(int $len): string
    {
        if ($len < 0x80) {
            return chr($len);
        }
        $bin = ltrim(pack('N', $len), "\x00");
        return chr(0x80 | strlen($bin)) . $bin;
    }

    private function derInt(string $bytes): string
    {
        if ((ord($bytes[0]) & 0x80) !== 0) {
            $bytes = "\x00" . $bytes;
        }
        return "\x02" . $this->derLen(strlen($bytes)) . $bytes;
    }

    /**
     * Decodificador CBOR nativo para estructuras WebAuthn
     */
    private function decodeCbor(string $data, int &$offset)
    {
        $initial = ord($data[$offset++]);
        $majorType = $initial >> 5;
        $additional = $initial & 0x1f;
        $length = $this->readCborLength($data, $offset, $additional);

        switch ($majorType) {
            case 0: // Unsigned int
                return $length;
            case 1: // Negative int
                return -1 - $length;
            case 2: // Byte string
                $res = substr($data, $offset, $length);
                $offset += $length;
                return $res;
            case 3: // Text string
                $res = substr($data, $offset, $length);
                $offset += $length;
                return $res;
            case 4: // Array
                $arr = [];
                for ($i = 0; $i < $length; $i++) {
                    $arr[] = $this->decodeCbor($data, $offset);
                }
                return $arr;
            case 5: // Map
                $map = [];
                for ($i = 0; $i < $length; $i++) {
                    $k = $this->decodeCbor($data, $offset);
                    $v = $this->decodeCbor($data, $offset);
                    $map[$k] = $v;
                }
                return $map;
            case 7: // Simple / Boolean / Null
                if ($additional === 20) return false;
                if ($additional === 21) return true;
                return null;
            default:
                throw new Exception("Tipo CBOR no soportado: {$majorType}");
        }
    }

    private function readCborLength(string $data, int &$offset, int $additional): int
    {
        if ($additional < 24) return $additional;
        if ($additional === 24) return ord($data[$offset++]);
        if ($additional === 25) {
            $val = unpack('n', substr($data, $offset, 2))[1];
            $offset += 2;
            return $val;
        }
        if ($additional === 26) {
            $val = unpack('N', substr($data, $offset, 4))[1];
            $offset += 4;
            return $val;
        }
        throw new Exception('Longitud CBOR no soportada.');
    }

    // =========================================================================
    // MÉTODO ALTERNATIVO: TOTP (GOOGLE / MICROSOFT AUTHENTICATOR - SIN CORREOS)
    // =========================================================================

    public function generateTotpSecret(int $length = 16): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= $alphabet[random_int(0, 31)];
        }
        return $secret;
    }

    public function verifyTotpCode(string $secret, string $code, int $window = 1): bool
    {
        $code = trim($code);
        if (!preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $secretBin = $this->base32Decode($secret);
        $currentSlice = (int) floor(time() / 30);

        for ($i = -$window; $i <= $window; $i++) {
            $timeBytes = pack('N*', 0, $currentSlice + $i);
            $hash = hash_hmac('sha1', $timeBytes, $secretBin, true);
            $offset = ord(substr($hash, -1)) & 0x0F;
            $truncated = (
                ((ord($hash[$offset]) & 0x7F) << 24) |
                ((ord($hash[$offset + 1]) & 0xFF) << 16) |
                ((ord($hash[$offset + 2]) & 0xFF) << 8) |
                (ord($hash[$offset + 3]) & 0xFF)
            ) % 1000000;

            $expectedCode = str_pad((string) $truncated, 6, '0', STR_PAD_LEFT);
            if (hash_equals($expectedCode, $code)) {
                return true;
            }
        }

        return false;
    }

    private function base32Decode(string $b32): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $b32 = strtoupper(rtrim($b32, '='));
        $buffer = 0;
        $bitsLeft = 0;
        $output = '';

        for ($i = 0; $i < strlen($b32); $i++) {
            $val = strpos($alphabet, $b32[$i]);
            if ($val === false) continue;
            $buffer = ($buffer << 5) | $val;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }
}