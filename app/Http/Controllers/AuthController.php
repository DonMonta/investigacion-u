<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Bitacora;
use App\Models\InformacionPersonalD;
use App\Models\Invi_deta_inte;
use App\Models\User;
use App\Models\UserDeviceVerification;
use App\Models\UserTwoFactorSecret;
use App\Models\UserWebauthnCredential;
use App\Services\WebAuthnService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Exceptions\TokenInvalidException;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    private const APP_NAME = 'Investigacion-Dashboard';
    private const RP_NAME = 'Sistema de Investigación UTLVTE';
    private const TOTP_ISSUER = 'UTLVTE-Investigacion';

    protected WebAuthnService $webAuthn;

    public function __construct(WebAuthnService $webAuthn)
    {
        $this->webAuthn = $webAuthn;
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'LoginUsu'    => 'required|string',
            'ClaveUsu'    => 'required|string',
            'device_id'   => 'required|string|max:100',
            'device_name' => 'nullable|string|max:150',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'error' => $validator->errors(),
            ], Response::HTTP_BAD_REQUEST);
        }

        $CIInfPer = $request->input('LoginUsu');
        $codigo_dactilar = $request->input('ClaveUsu');
        $perfilesPermitidos = ['sotics', 'atics', 'sa', 'inv'];

        $user = User::select('ciinfper', 'NombUsu', 'LoginUsu', 'email', 'idperfil', 'ClaveUsu', 'StatusUsu')
            ->where('LoginUsu', $CIInfPer)
            ->where('StatusUsu', 1)
            ->whereIn('idperfil', $perfilesPermitidos)
            ->first();

        $docente = InformacionPersonalD::select('CIInfPer', 'LoginUsu', 'ClaveUsu', 'ApellInfPer', 'mailPer', 'TipoInfPer')
            ->where('LoginUsu', $CIInfPer)
            ->where('StatusPer', 1)
            ->first();

        if ($user) {
            if (md5($codigo_dactilar) !== $user->ClaveUsu) {
                return response()->json([
                    'error'   => true,
                    'mensaje' => 'Usuario correcto pero la clave es incorrecta',
                ], Response::HTTP_UNAUTHORIZED);
            }

            return $this->handleTwoFactorOrLogin(
                'user',
                $user,
                (string) $user->ciinfper,
                (string) $user->LoginUsu,
                (string) $user->NombUsu,
                $request
            );
        }

        if ($docente) {
            if (md5($codigo_dactilar) !== $docente->ClaveUsu) {
                return response()->json([
                    'error'   => true,
                    'mensaje' => 'Usuario correcto pero la clave es incorrecta',
                ], Response::HTTP_UNAUTHORIZED);
            }

            $nombreDocente = trim(
                ($docente->NombInfPer ?? '') . ' ' .
                ($docente->ApellInfPer ?? '') . ' ' .
                ($docente->ApellMatInfPer ?? '')
            );

            return $this->handleTwoFactorOrLogin(
                'docente',
                $docente,
                (string) $docente->CIInfPer,
                (string) $docente->LoginUsu,
                $nombreDocente !== '' ? $nombreDocente : (string) $docente->LoginUsu,
                $request
            );
        }

        return response()->json([
            'error'   => true,
            'mensaje' => "El Usuario: $CIInfPer no Existe",
        ], Response::HTTP_NOT_FOUND);
    }

    // =========================================================================
    // WEBAUTHN: REGISTRO DE PASSKEY / BIOMETRÍA DEL DISPOSITIVO
    // =========================================================================

    public function webauthnRegisterOptions(Request $request)
    {
        $session = $this->getPreAuthSession($request->input('pre_auth_token'));
        $this->resolveAccountFromSession($session);

        $ciinfper = $session['ciinfper'];
        $challenge = $this->webAuthn->generateChallenge();
        Cache::put($this->regChallengeCacheKey($ciinfper), $challenge, now()->addMinutes(5));

        $existingCreds = UserWebauthnCredential::where('ciinfper', $ciinfper)
            ->where('app', self::APP_NAME)
            ->pluck('credential_id')
            ->map(fn($id) => ['type' => 'public-key', 'id' => $id])
            ->values();

        return response()->json([
            'challenge' => $challenge,
            'rp' => [
                'name' => self::RP_NAME,
                'id'   => $this->resolveRpId($request),
            ],
            'user' => [
                // Prefijado con APP_NAME para que el navegador no colisione con credenciales de otras apps en el mismo dominio
                'id'          => $this->webAuthn->base64UrlEncode(self::APP_NAME . ':' . $ciinfper),
                'name'        => $session['login_usu'] . ' (' . self::APP_NAME . ')',
                'displayName' => $session['display_name'],
            ],
            'pubKeyCredParams' => [
                ['type' => 'public-key', 'alg' => -7],   // ES256 (Windows Hello / TouchID / Android)
                ['type' => 'public-key', 'alg' => -257], // RS256
            ],
            'authenticatorSelection' => [
                'authenticatorAttachment' => 'platform',
                'userVerification'        => 'required',
                'residentKey'             => 'preferred',
            ],
            'excludeCredentials' => $existingCreds,
            'timeout'            => 60000,
            'attestation'        => 'none',
        ]);
    }

    public function webauthnRegisterVerify(Request $request)
    {
        $session = $this->getPreAuthSession($request->input('pre_auth_token'));
        $account = $this->resolveAccountFromSession($session);
        $ciinfper = $session['ciinfper'];

        $expectedChallenge = Cache::pull($this->regChallengeCacheKey($ciinfper));
        if (!$expectedChallenge) {
            return response()->json(['error' => true, 'mensaje' => 'El tiempo de registro expiró.'], 400);
        }

        try {
            $verifiedData = $this->webAuthn->verifyAttestation(
                $request->input('clientDataJSON'),
                $request->input('attestationObject'),
                $expectedChallenge,
                $this->resolveRpId($request)
            );

            UserWebauthnCredential::create([
                'ciinfper'      => $ciinfper,
                'credential_id' => $verifiedData['credential_id'],
                'public_key'    => $verifiedData['public_key'],
                'algorithm'     => $verifiedData['algorithm'],
                'device_name'   => $session['device_name'],
                'device_id'     => $session['device_id'],
                'counter'       => $verifiedData['counter'],
                'app'           => self::APP_NAME,
                'last_used_at'  => Carbon::now(),
            ]);

            $this->markDeviceVerifiedToday($ciinfper, $session, $request, 'passkey');
            Cache::forget($this->preAuthCacheKey($request->input('pre_auth_token')));

            return $this->completeLoginByType(
                $session['account_type'],
                $account,
                $request,
                'REGISTRO Y VERIFICACIÓN PASSKEY EXITOSA'
            );
        } catch (\Exception $e) {
            return response()->json([
                'error'   => true,
                'mensaje' => $e->getMessage(),
            ], 422);
        }
    }

    // =========================================================================
    // WEBAUTHN: VERIFICACIÓN DIARIA CON PASSKEY / BIOMETRÍA
    // =========================================================================

    public function webauthnLoginOptions(Request $request)
    {
        $session = $this->getPreAuthSession($request->input('pre_auth_token'));
        $this->resolveAccountFromSession($session);
        $ciinfper = $session['ciinfper'];

        $credentials = UserWebauthnCredential::where('ciinfper', $ciinfper)
            ->where('app', self::APP_NAME)
            ->get();

        if ($credentials->isEmpty()) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'No tienes Passkeys registradas para esta aplicación. Vincula este dispositivo primero.',
            ], 404);
        }

        $challenge = $this->webAuthn->generateChallenge();
        Cache::put($this->authChallengeCacheKey($ciinfper), $challenge, now()->addMinutes(5));

        return response()->json([
            'challenge'        => $challenge,
            'rpId'             => $this->resolveRpId($request),
            'allowCredentials' => $credentials->map(fn($c) => [
                'type' => 'public-key',
                'id'   => $c->credential_id,
            ])->values(),
            'userVerification' => 'required',
            'timeout'          => 60000,
        ]);
    }

    public function webauthnLoginVerify(Request $request)
    {
        $session = $this->getPreAuthSession($request->input('pre_auth_token'));
        $account = $this->resolveAccountFromSession($session);
        $ciinfper = $session['ciinfper'];

        $expectedChallenge = Cache::pull($this->authChallengeCacheKey($ciinfper));
        if (!$expectedChallenge) {
            return response()->json(['error' => true, 'mensaje' => 'La solicitud de verificación expiró.'], 400);
        }

        $credential = UserWebauthnCredential::where('ciinfper', $ciinfper)
            ->where('app', self::APP_NAME)
            ->where('credential_id', $request->input('credentialId'))
            ->first();

        if (!$credential) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'Este dispositivo no coincide con la Passkey registrada en esta aplicación. Vincúlalo o usa el método alternativo.',
            ], 404);
        }

        try {
            $newCounter = $this->webAuthn->verifyAssertion(
                $request->input('clientDataJSON'),
                $request->input('authenticatorData'),
                $request->input('signature'),
                $expectedChallenge,
                $this->resolveRpId($request),
                $credential->public_key
            );

            $credential->update([
                'counter'      => $newCounter,
                'last_used_at' => Carbon::now(),
            ]);

            $this->markDeviceVerifiedToday($ciinfper, $session, $request, 'passkey');
            Cache::forget($this->preAuthCacheKey($request->input('pre_auth_token')));

            return $this->completeLoginByType(
                $session['account_type'],
                $account,
                $request,
                'VERIFICACIÓN 2FA BIOMÉTRICA EXITOSA'
            );
        } catch (\Exception $e) {
            return response()->json([
                'error'   => true,
                'mensaje' => $e->getMessage(),
            ], 422);
        }
    }

    // =========================================================================
    // MÉTODO ALTERNATIVO: APP AUTENTICADORA TOTP / CÓDIGO DE RESPALDO
    // =========================================================================

    public function totpSetup(Request $request)
    {
        $session = $this->getPreAuthSession($request->input('pre_auth_token'));
        $this->resolveAccountFromSession($session);
        $ciinfper = $session['ciinfper'];

        $record = UserTwoFactorSecret::where('ciinfper', $ciinfper)
            ->where('app', self::APP_NAME)
            ->first();

        if (!$record) {
            $secret = $this->webAuthn->generateTotpSecret();
            $backupCodes = collect(range(1, 6))
                ->map(fn() => strtoupper(Str::random(4) . '-' . Str::random(4)))
                ->toArray();

            $record = UserTwoFactorSecret::create([
                'ciinfper'     => $ciinfper,
                'totp_secret'  => $secret,
                'app'          => self::APP_NAME,
                'backup_codes' => $backupCodes,
                'is_confirmed' => false,
            ]);
        }

        $issuer = rawurlencode(self::TOTP_ISSUER);
        $accountName = rawurlencode($session['login_usu']);
        $otpauthUrl = "otpauth://totp/{$issuer}:{$accountName}?secret={$record->totp_secret}&issuer={$issuer}";

        return response()->json([
            'is_confirmed' => $record->is_confirmed,
            'secret'       => $record->is_confirmed ? null : $record->totp_secret,
            'otpauth_url'  => $record->is_confirmed ? null : $otpauthUrl,
            'backup_codes' => $record->is_confirmed ? [] : $record->backup_codes,
        ]);
    }

    public function totpVerify(Request $request)
    {
        $session = $this->getPreAuthSession($request->input('pre_auth_token'));
        $account = $this->resolveAccountFromSession($session);
        $ciinfper = $session['ciinfper'];

        $code = trim((string) $request->input('code'));
        $record = UserTwoFactorSecret::where('ciinfper', $ciinfper)
            ->where('app', self::APP_NAME)
            ->first();

        if (!$record) {
            return response()->json(['error' => true, 'mensaje' => 'Configuración TOTP no encontrada para esta aplicación.'], 404);
        }

        $method = 'totp';
        $valid = $this->webAuthn->verifyTotpCode($record->totp_secret, $code);

        if (!$valid) {
            $upperCode = strtoupper($code);
            $codes = $record->backup_codes ?? [];
            if (in_array($upperCode, $codes, true)) {
                $valid = true;
                $method = 'backup_code';
                $record->backup_codes = array_values(array_diff($codes, [$upperCode]));
                $record->save();
            }
        }

        if (!$valid) {
            return response()->json([
                'error'   => true,
                'mensaje' => 'Código inválido o expirado. Verifica la hora de tu dispositivo.',
            ], 422);
        }

        if (!$record->is_confirmed) {
            $record->is_confirmed = true;
            $record->save();
        }

        $this->markDeviceVerifiedToday($ciinfper, $session, $request, $method);
        Cache::forget($this->preAuthCacheKey($request->input('pre_auth_token')));

        return $this->completeLoginByType(
            $session['account_type'],
            $account,
            $request,
            "VERIFICACIÓN 2FA ({$method}) EXITOSA"
        );
    }

    // =========================================================================
    // HELPERS INTERNOS DE 2FA Y RESPUESTA DE LOGIN
    // =========================================================================

    private function handleTwoFactorOrLogin(
        string $accountType,
        $model,
        string $ciinfper,
        string $loginUsu,
        string $displayName,
        Request $request
    ) {
        $deviceId = $request->input('device_id');
        $today = Carbon::today()->toDateString();

        $alreadyVerifiedToday = UserDeviceVerification::where('ciinfper', $ciinfper)
            ->where('device_id', $deviceId)
            ->where('app', self::APP_NAME)
            ->where('verified_date', $today)
            ->exists();

        if ($alreadyVerifiedToday) {
            return $this->completeLoginByType(
                $accountType,
                $model,
                $request,
                'ACCESO DIRECTO (DISPOSITIVO YA VERIFICADO HOY)'
            );
        }

        $preAuthToken = Str::random(64);
        Cache::put($this->preAuthCacheKey($preAuthToken), [
            'account_type' => $accountType,
            'ciinfper'     => $ciinfper,
            'login_usu'    => $loginUsu,
            'display_name' => $displayName,
            'device_id'    => $deviceId,
            'device_name'  => $request->input('device_name', 'Equipo Web'),
        ], now()->addMinutes(5));

        $hasPasskeyOnThisDevice = UserWebauthnCredential::where('ciinfper', $ciinfper)
            ->where('device_id', $deviceId)
            ->where('app', self::APP_NAME)
            ->exists();

        $hasAnyPasskey = UserWebauthnCredential::where('ciinfper', $ciinfper)
            ->where('app', self::APP_NAME)
            ->exists();

        $totpRecord = UserTwoFactorSecret::where('ciinfper', $ciinfper)
            ->where('app', self::APP_NAME)
            ->first();

        return response()->json([
            'requires_2fa'        => true,
            'pre_auth_token'      => $preAuthToken,
            'user_name'           => $displayName,
            'has_device_passkey'  => $hasPasskeyOnThisDevice,
            'has_any_passkey'     => $hasAnyPasskey,
            'has_totp_configured' => $totpRecord ? $totpRecord->is_confirmed : false,
            'mensaje'             => 'Verificación de seguridad diaria requerida para este dispositivo.',
        ]);
    }

    private function getPreAuthSession(?string $token): array
    {
        if (!$token || !Cache::has($this->preAuthCacheKey($token))) {
            abort(response()->json([
                'error'   => true,
                'mensaje' => 'La sesión de verificación expiró. Vuelve a ingresar usuario y contraseña.',
            ], 401));
        }

        return Cache::get($this->preAuthCacheKey($token));
    }

    private function preAuthCacheKey(string $token): string
    {
        return '2fa_preauth_' . self::APP_NAME . "_{$token}";
    }

    private function regChallengeCacheKey(string $ciinfper): string
    {
        return 'webauthn_reg_challenge_' . self::APP_NAME . "_{$ciinfper}";
    }

    private function authChallengeCacheKey(string $ciinfper): string
    {
        return 'webauthn_auth_challenge_' . self::APP_NAME . "_{$ciinfper}";
    }

    private function resolveAccountFromSession(array $session)
    {
        if (($session['account_type'] ?? 'user') === 'docente') {
            $docente = InformacionPersonalD::select('CIInfPer', 'LoginUsu', 'ClaveUsu', 'ApellInfPer', 'mailPer', 'TipoInfPer')
                ->where('CIInfPer', $session['ciinfper'])
                ->where('StatusPer', 1)
                ->first();

            if (!$docente) {
                abort(response()->json(['error' => true, 'mensaje' => 'Docente no encontrado o inactivo.'], 404));
            }

            return $docente;
        }

        $user = User::select('ciinfper', 'NombUsu', 'LoginUsu', 'email', 'idperfil', 'ClaveUsu', 'StatusUsu')
            ->where('ciinfper', $session['ciinfper'])
            ->where('StatusUsu', 1)
            ->first();

        if (!$user) {
            abort(response()->json(['error' => true, 'mensaje' => 'Usuario no encontrado o inactivo.'], 404));
        }

        return $user;
    }

    private function resolveRpId(Request $request): string
    {
        $origin = $request->header('Origin');
        if ($origin) {
            $host = parse_url($origin, PHP_URL_HOST);
            if ($host) {
                return $host;
            }
        }

        return $request->getHost();
    }

    private function markDeviceVerifiedToday(string $ciinfper, array $session, Request $request, string $method): void
    {
        UserDeviceVerification::updateOrCreate(
            [
                'ciinfper'      => $ciinfper,
                'device_id'     => $session['device_id'],
                'app'           => self::APP_NAME,
                'verified_date' => Carbon::today()->toDateString(),
            ],
            [
                'device_name' => $session['device_name'],
                'ip_address'  => $request->ip(),
                'user_agent'  => substr((string) $request->userAgent(), 0, 250),
                'method'      => $method,
                'verified_at' => Carbon::now(),
            ]
        );
    }

    private function completeLoginByType(string $accountType, $model, Request $request, string $detalleBitacora)
    {
        if ($accountType === 'docente') {
            return $this->completeDocenteLoginResponse($model, $request, $detalleBitacora);
        }

        return $this->completeUserLoginResponse($model, $request, $detalleBitacora);
    }

    private function completeUserLoginResponse(User $user, Request $request, string $detalleBitacora)
    {
        try {
            Bitacora::create([
                'bt_usuario'     => $user->LoginUsu,
                'bt_fechahora'   => Carbon::now(),
                'bt_accion'      => 'INICIO DE SESIÓN INVESTIGACIÓN-DASHBOARD',
                'bt_ippc'        => $request->ip(),
                'bt_observacion' => "{$detalleBitacora} - USUARIO: {$user->LoginUsu}",
            ]);
        } catch (\Exception $e) {
            Log::error("Error al registrar bitácora: " . $e->getMessage());
        }

        $token = auth()->login($user);

        return response()->json([
            'requires_2fa' => false,
            'mensaje'      => 'Autenticación exitosa',
            'token'        => $token,
            'token_type'   => 'bearer',
            'expires_in'   => config('jwt.ttl') * 180,
            'name'         => $user->NombUsu,
            'email'        => $user->email,
            'Role'         => $user->idperfil,
            'IdDepeart'    => 23,
            'cedula'       => $user->ciinfper,
        ]);
    }

    private function completeDocenteLoginResponse(InformacionPersonalD $docente, Request $request, string $detalleBitacora)
    {
        try {
            Bitacora::create([
                'bt_usuario'     => $docente->CIInfPer,
                'bt_fechahora'   => Carbon::now(),
                'bt_accion'      => 'INICIO DE SESIÓN DOCENTE INVESTIGACIÓN',
                'bt_ippc'        => $request->ip(),
                'bt_observacion' => "{$detalleBitacora} - DOCENTE: {$docente->ApellInfPer}",
            ]);
        } catch (\Exception $e) {
            Log::error("Error al registrar bitácora DOCENTE: " . $e->getMessage());
        }

        $asignacionesProyectos = Invi_deta_inte::with(['invi_proyectos.invi_convocatoria', 'funciones'])
            ->where('ciinfper_doc', $docente->CIInfPer)
            ->whereHas('invi_proyectos', function ($query) {
                $query->where('proyect_tipo', 'INVESTIGACIÓN')
                    ->orWhere('proyect_tipo', 'INVESTIGACION');
            })
            ->get();

        $token = auth('docente')->login($docente);
        $nombreCompleto = trim(
            ($docente->NombInfPer ?? '') . ' ' .
            ($docente->ApellInfPer ?? '') . ' ' .
            ($docente->ApellMatInfPer ?? '')
        );

        if ($asignacionesProyectos->isEmpty()) {
            return response()->json([
                'requires_2fa' => false,
                'mensaje'      => 'No se encontraron proyectos asignados al docente',
                'token'        => $token,
                'token_type'   => 'bearer',
                'expires_in'   => config('jwt.ttl') * 60,
                'name'         => $nombreCompleto,
                'email'        => $docente->mailPer,
                'cedula'       => $docente->CIInfPer,
                'Role'         => $docente->TipoInfPer,
                'IdDepeart'    => 23,
            ]);
        }

        $ids_proyectos = [];
        $detalles_proyectos = [];

        foreach ($asignacionesProyectos as $asignacion) {
            if ($asignacion->invi_proyectos) {
                $ids_proyectos[] = $asignacion->proyect_id;
                $detalles_proyectos[] = [
                    'proyect_id'      => $asignacion->proyect_id,
                    'proyect_cod'     => $asignacion->invi_proyectos->proyect_cod,
                    'proyect_titulo'  => $asignacion->invi_proyectos->proyect_titulo,
                    'id_funcion'      => $asignacion->id_funcion,
                    'id_convocatoria' => $asignacion->invi_proyectos->id_convocatoria,
                    'funcion'         => $asignacion->funciones ? $asignacion->funciones->nombre_funcion : 'Sin función asignada',
                ];
            }
        }

        $ids_proyectos = array_values(array_unique($ids_proyectos));

        return response()->json([
            'requires_2fa'       => false,
            'mensaje'            => 'Autenticación exitosa',
            'token'              => $token,
            'token_type'         => 'bearer',
            'expires_in'         => config('jwt.ttl') * 60,
            'name'               => $nombreCompleto,
            'email'              => $docente->mailPer,
            'cedula'             => $docente->CIInfPer,
            'Role'               => $docente->TipoInfPer,
            'IdDepeart'          => 23,
            'proyectos_ids'      => $ids_proyectos,
            'proyectos_detalles' => $detalles_proyectos,
        ]);
    }

    // =========================================================================
    // SESIÓN JWT
    // =========================================================================

    public function me()
    {
        return response()->json(auth()->user());
    }

    public function logout()
    {
        try {
            $token = JWTAuth::getToken();
            if (!$token) {
                return response()->json(['error' => 'No hay token'], Response::HTTP_BAD_REQUEST);
            }
            JWTAuth::invalidate($token);
            return response()->json(['message' => 'Has cerrado sesion'], Response::HTTP_OK);
        } catch (TokenInvalidException $e) {
            return response()->json(['error' => 'Token inválido'], Response::HTTP_UNAUTHORIZED);
        } catch (\Exception $e) {
            return response()->json(['error' => 'No se pudo cerrar sesion'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    public function refresh()
    {
        try {
            $token = JWTAuth::getToken();
            if (!$token) {
                return response()->json(['error' => 'No hay token'], Response::HTTP_BAD_REQUEST);
            }
            $nuevo_token = JWTAuth::refresh();
            JWTAuth::invalidate($token);
            return $this->respondWithToken($nuevo_token);
        } catch (TokenInvalidException $e) {
            return response()->json(['error' => 'Token inválido'], Response::HTTP_UNAUTHORIZED);
        } catch (\Exception $e) {
            return response()->json(['error' => 'No se pudo refrescar sesion'], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }

    protected function respondWithToken($token)
    {
        return response()->json([
            'token'      => $token,
            'token_type' => 'bearer',
            'expires_in' => JWTAuth::factory()->getTTL() * 60,
        ], Response::HTTP_OK);
    }
}