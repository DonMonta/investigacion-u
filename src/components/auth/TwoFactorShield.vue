<template>
  <div class="w-full max-w-md mx-auto animate-shield-enter">
    <!-- Tarjeta Principal con borde luminoso -->
    <div
      class="relative overflow-hidden rounded-2xl border border-brand-500/30 bg-white/95 dark:bg-gray-900/95 p-6 sm:p-8 shadow-[0_0_40px_rgba(59,130,246,0.18)] backdrop-blur-xl"
    >
      <!-- Barra superior de progreso / escaneo activo -->
      <div
        class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-transparent via-brand-500 to-transparent animate-pulse"
      ></div>

      <!-- Botón Volver -->
      <div class="flex items-center justify-between mb-6">
        <button
          type="button"
          @click="$emit('cancel')"
          class="inline-flex items-center gap-1.5 text-xs font-medium text-gray-500 hover:text-brand-600 dark:text-gray-400 dark:hover:text-brand-400 transition-colors"
        >
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
          </svg>
          Cambiar usuario
        </button>

        <span
          class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-brand-500/10 text-brand-600 dark:text-brand-400 border border-brand-500/20"
        >
          <span class="w-1.5 h-1.5 rounded-full bg-brand-500 animate-ping"></span>
          2FA DIARIO ACTIVO
        </span>
      </div>

      <!-- NÚCLEO BIOMÉTRICO ANIMADO -->
      <div class="relative w-28 h-28 mx-auto mb-6 flex items-center justify-center">
        <!-- Ondas expansivas -->
        <div
          class="absolute inset-0 rounded-full border border-brand-500/40 animate-[ping_2.5s_cubic-bezier(0,0,0.2,1)_infinite]"
        ></div>
        <div
          class="absolute inset-2 rounded-full border-2 border-dashed border-brand-400/50 animate-[spin_12s_linear_infinite]"
        ></div>

        <!-- Núcleo central -->
        <div
          :class="[
            'relative z-10 w-20 h-20 rounded-2xl flex items-center justify-center shadow-lg transition-all duration-500',
            statusState === 'success'
              ? 'bg-emerald-500 text-white shadow-emerald-500/40 scale-105'
              : statusState === 'error'
              ? 'bg-red-500 text-white shadow-red-500/40'
              : 'bg-gradient-to-br from-brand-500 to-brand-700 text-white shadow-brand-500/40',
          ]"
        >
          <!-- Ícono Huella / Escudo -->
          <svg
            v-if="statusState !== 'success'"
            class="w-10 h-10"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
          >
            <path
              stroke-linecap="round"
              stroke-linejoin="round"
              stroke-width="1.7"
              d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4"
            />
          </svg>
          <!-- Check de éxito -->
          <svg v-else class="w-10 h-10 animate-bounce" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
          </svg>

          <!-- Láser de escaneo vertical -->
          <div
            v-if="isProcessing"
            class="absolute left-1 right-1 h-0.5 bg-white shadow-[0_0_8px_#fff] animate-bio-scan"
          ></div>
        </div>
      </div>

      <!-- Saludo y Contexto del Dispositivo -->
      <div class="text-center mb-6">
        <h2 class="text-lg font-bold text-gray-800 dark:text-white">
          Verificación de Identidad
        </h2>
        <p class="text-xs font-medium text-brand-600 dark:text-brand-400 mt-0.5">
          {{ twoFactorData.user_name }}
        </p>
        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2 leading-relaxed">
          Por seguridad institucional, validamos este equipo
          <span class="font-semibold text-gray-700 dark:text-gray-300">({{ deviceInfo.device_name }})</span>
          una vez al día.
        </p>
      </div>

      <!-- SELECTOR DE MODO: PASSKEY vs MÉTODO ALTERNATIVO -->
      <div class="grid grid-cols-2 gap-1.5 p-1 mb-5 rounded-xl bg-gray-100 dark:bg-gray-800">
        <button
          type="button"
          @click="activeTab = 'passkey'"
          :class="[
            'py-2 px-3 rounded-lg text-xs font-semibold transition-all',
            activeTab === 'passkey'
              ? 'bg-white dark:bg-gray-700 text-brand-600 dark:text-white shadow-sm'
              : 'text-gray-500 hover:text-gray-700 dark:text-gray-400',
          ]"
        >
          Passkey / Biometría
        </button>
        <button
          type="button"
          @click="switchToTotpTab"
          :class="[
            'py-2 px-3 rounded-lg text-xs font-semibold transition-all',
            activeTab === 'totp'
              ? 'bg-white dark:bg-gray-700 text-brand-600 dark:text-white shadow-sm'
              : 'text-gray-500 hover:text-gray-700 dark:text-gray-400',
          ]"
        >
          App Autenticadora
        </button>
      </div>

      <!-- =================================================================== -->
      <!-- PESTAÑA 1: PASSKEYS / BIOMETRÍA / WINDOWS HELLO                     -->
      <!-- =================================================================== -->
      <div v-if="activeTab === 'passkey'" class="space-y-4">
        <!-- Alerta si el equipo no tiene seguridad nativa o está en HTTP -->
        <div
          v-if="!deviceSupport.supported"
          class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-xs text-amber-800 dark:text-amber-300 space-y-2"
        >
          <p class="font-semibold flex items-center gap-1.5">
            <span>Seguridad biométrica no disponible en este equipo</span>
          </p>
          <p class="leading-relaxed opacity-90">{{ deviceSupport.reason }}</p>
          <p class="font-medium">
            Es obligatorio que el equipo cuente con seguridad activa. Puedes validar hoy usando la pestaña
            <button type="button" @click="switchToTotpTab" class="underline font-bold">
              App Autenticadora
            </button>.
          </p>
        </div>

        <!-- CASO A: El equipo YA tiene Passkey vinculada -> Verificar ahora -->
        <div v-else-if="twoFactorData.has_device_passkey" class="space-y-3">
          <div
            class="p-3 rounded-xl bg-brand-50/70 dark:bg-brand-950/30 border border-brand-200/70 dark:border-brand-800/50 text-xs text-gray-600 dark:text-gray-300 flex items-center gap-3"
          >
            <div class="w-8 h-8 rounded-lg bg-brand-500/15 text-brand-600 flex items-center justify-center shrink-0">
              🔐
            </div>
            <div>
              <p class="font-semibold text-gray-800 dark:text-white">Dispositivo reconocido</p>
              <p class="text-[11px] text-gray-500 dark:text-gray-400">
                Usa tu huella, rostro o PIN de Windows Hello para desbloquear el acceso de hoy.
              </p>
            </div>
          </div>

          <button
            type="button"
            :disabled="isProcessing"
            @click="handlePasskeyVerify"
            class="w-full py-3 px-4 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold shadow-lg shadow-brand-500/30 transition-all flex items-center justify-center gap-2 disabled:opacity-60"
          >
            <span>{{ isProcessing ? 'Esperando sensor del dispositivo...' : 'Verificar con Biometría / PIN' }}</span>
          </button>
        </div>

        <!-- CASO B: Usuario nuevo o dispositivo nuevo sin Passkey -> Vincular este equipo -->
        <div v-else class="space-y-3">
          <div
            class="p-3.5 rounded-xl bg-indigo-50/80 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800/50 text-xs space-y-1.5"
          >
            <p class="font-semibold text-indigo-900 dark:text-indigo-300">
              🛡️ Vincular seguridad de este dispositivo
            </p>
            <p class="text-indigo-700/90 dark:text-indigo-300/80 leading-relaxed">
              Este equipo aún no tiene una Passkey vinculada a tu cuenta. Regístrala ahora usando la huella, rostro o PIN de seguridad de tu computadora/celular.
            </p>
          </div>

          <button
            type="button"
            :disabled="isProcessing"
            @click="handlePasskeyRegister"
            class="relative overflow-hidden group flex items-center justify-center w-full px-4 py-3 text-sm font-medium text-white transition-all duration-300 rounded-lg bg-brand-500 shadow-theme-xs hover:bg-brand-600 hover:shadow-lg disabled:opacity-70 disabled:cursor-not-allowed"
          >
            <span>{{ isProcessing ? 'Configurando Passkey...' : 'Registrar Passkey en este Equipo' }}</span>
          </button>
        </div>
      </div>

      <!-- =================================================================== -->
      <!-- PESTAÑA 2: MÉTODO ALTERNATIVO (APP AUTENTICADORA / CÓDIGO RESPALDO)  -->
      <!-- =================================================================== -->
      <div v-if="activeTab === 'totp'" class="space-y-4">
        <div v-if="loadingTotpSetup" class="text-center py-6 text-xs text-gray-500">
          Cargando configuración de seguridad...
        </div>

        <template v-else>
          <!-- Si nunca ha vinculado App Autenticadora, mostrar clave de vinculación -->
          <div
            v-if="totpSetupData && !totpSetupData.is_confirmed"
            class="p-3.5 rounded-xl bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700 space-y-3 text-xs"
          >
            <p class="font-semibold text-gray-800 dark:text-white">
              1. Vincula Google o Microsoft Authenticator (Solo primera vez):
            </p>
            <p class="text-gray-500 dark:text-gray-400">
              Abre tu app autenticadora, elige <strong>"Ingresar clave de configuración"</strong> y pega este código:
            </p>
            <div class="flex items-center justify-between p-2.5 rounded-lg bg-white dark:bg-gray-900 border border-dashed border-brand-400 font-mono text-sm font-bold tracking-widest text-brand-600">
              <span>{{ totpSetupData.secret }}</span>
              <button
                type="button"
                @click="copySecret(totpSetupData.secret)"
                class="text-[11px] font-sans font-semibold px-2 py-1 rounded bg-brand-500/10 text-brand-600 hover:bg-brand-500/20"
              >
                {{ copied ? '¡Copiado!' : 'Copiar' }}
              </button>
            </div>

            <!-- Códigos de respaldo -->
            <div v-if="totpSetupData.backup_codes?.length" class="pt-1">
              <p class="text-[11px] font-semibold text-amber-600 dark:text-amber-400 mb-1">
                Guarda tus códigos de respaldo de emergencia:
              </p>
              <div class="grid grid-cols-3 gap-1.5 font-mono text-[11px] text-center">
                <span
                  v-for="c in totpSetupData.backup_codes"
                  :key="c"
                  class="py-1 px-1.5 rounded bg-gray-200/70 dark:bg-gray-700 text-gray-700 dark:text-gray-200"
                >
                  {{ c }}
                </span>
              </div>
            </div>
          </div>

          <!-- Input del código de 6 dígitos o código de respaldo -->
          <div>
            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1.5">
              Ingresa el código de 6 dígitos (o código de respaldo):
            </label>
            <input
              v-model="totpCode"
              type="text"
              maxlength="10"
              placeholder="000000"
              @keyup.enter="handleTotpVerify"
              class="w-full h-12 text-center font-mono text-xl tracking-[0.35em] rounded-xl border border-gray-300 dark:border-gray-700 bg-transparent text-gray-800 dark:text-white focus:border-brand-500 focus:ring-3 focus:ring-brand-500/15"
            />
          </div>

          <button
            type="button"
            :disabled="isProcessing || !totpCode.trim()"
            @click="handleTotpVerify"
            class="w-full py-3 px-4 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold shadow-lg shadow-brand-500/30 transition-all disabled:opacity-50"
          >
            {{ isProcessing ? 'Validando código...' : 'Confirmar Código de Seguridad' }}
          </button>
        </template>
      </div>

      <!-- Mensaje de error inline -->
      <p
        v-if="errorMessage"
        class="mt-4 p-3 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800/60 text-xs text-red-600 dark:text-red-400 text-center font-medium"
      >
        {{ errorMessage }}
      </p>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from "vue";
import axios from "axios";
import {
  getDeviceIdentity,
  checkDeviceSecuritySupport,
  startWebAuthnRegistration,
  startWebAuthnAssertion,
} from "@/assets/js/function/webauthn_helper";

const props = defineProps({
  twoFactorData: { type: Object, required: true },
  apiBaseUrl: { type: String, required: true },
});

const emit = defineEmits(["verified", "cancel"]);

const deviceInfo = getDeviceIdentity();
const deviceSupport = ref({ supported: true, reason: null });
const activeTab = ref("passkey");
const isProcessing = ref(false);
const statusState = ref("idle"); // idle | success | error
const errorMessage = ref("");

// Estado para TOTP alternativo
const loadingTotpSetup = ref(false);
const totpSetupData = ref(null);
const totpCode = ref("");
const copied = ref(false);

onMounted(async () => {
  deviceSupport.value = await checkDeviceSecuritySupport();

  if (!deviceSupport.value.supported) {
    // Si el dispositivo no tiene biometría/PIN o no es HTTPS, pasar al método alternativo
    await switchToTotpTab();
  } else if (props.twoFactorData.has_device_passkey) {
    // Disparar automáticamente la solicitud biométrica para mayor fluidez
    handlePasskeyVerify();
  }
});

const handlePasskeyRegister = async () => {
  errorMessage.value = "";
  isProcessing.value = true;
  statusState.value = "idle";

  try {
    const optRes = await axios.post(`${props.apiBaseUrl}/inves/2fa/webauthn/register-options`, {
      pre_auth_token: props.twoFactorData.pre_auth_token,
    });

    const attestation = await startWebAuthnRegistration(optRes.data);

    const verifyRes = await axios.post(`${props.apiBaseUrl}/inves/2fa/webauthn/register-verify`, {
      pre_auth_token: props.twoFactorData.pre_auth_token,
      ...attestation,
    });

    statusState.value = "success";
    setTimeout(() => emit("verified", verifyRes.data), 600);
  } catch (err) {
    statusState.value = "error";
    if (err.name === "NotAllowedError") {
      errorMessage.value =
        "Operación cancelada o el equipo no tiene PIN/biometría configurado en el sistema operativo.";
    } else {
      errorMessage.value =
        err.response?.data?.mensaje || err.message || "Error al vincular la Passkey del equipo.";
    }
  } finally {
    isProcessing.value = false;
  }
};

const handlePasskeyVerify = async () => {
  errorMessage.value = "";
  isProcessing.value = true;
  statusState.value = "idle";

  try {
    const optRes = await axios.post(`${props.apiBaseUrl}/inves/2fa/webauthn/login-options`, {
      pre_auth_token: props.twoFactorData.pre_auth_token,
    });

    const assertion = await startWebAuthnAssertion(optRes.data);

    const verifyRes = await axios.post(`${props.apiBaseUrl}/inves/2fa/webauthn/login-verify`, {
      pre_auth_token: props.twoFactorData.pre_auth_token,
      ...assertion,
    });

    statusState.value = "success";
    setTimeout(() => emit("verified", verifyRes.data), 600);
  } catch (err) {
    statusState.value = "error";
    if (err.name === "NotAllowedError") {
      errorMessage.value =
        "Verificación biométrica cancelada. Intenta nuevamente o usa la App Autenticadora.";
    } else {
      errorMessage.value =
        err.response?.data?.mensaje || err.message || "No se pudo verificar la Passkey.";
    }
  } finally {
    isProcessing.value = false;
  }
};

const switchToTotpTab = async () => {
  activeTab.value = "totp";
  errorMessage.value = "";
  if (totpSetupData.value) return;

  loadingTotpSetup.value = true;
  try {
    const res = await axios.post(`${props.apiBaseUrl}/inves/2fa/totp/setup`, {
      pre_auth_token: props.twoFactorData.pre_auth_token,
    });
    totpSetupData.value = res.data;
  } catch (err) {
    errorMessage.value = err.response?.data?.mensaje || "No se pudo cargar el autenticador.";
  } finally {
    loadingTotpSetup.value = false;
  }
};

const handleTotpVerify = async () => {
  if (!totpCode.value.trim()) return;
  errorMessage.value = "";
  isProcessing.value = true;
  statusState.value = "idle";

  try {
    const res = await axios.post(`${props.apiBaseUrl}/inves/2fa/totp/verify`, {
      pre_auth_token: props.twoFactorData.pre_auth_token,
      code: totpCode.value.trim(),
    });

    statusState.value = "success";
    setTimeout(() => emit("verified", res.data), 600);
  } catch (err) {
    statusState.value = "error";
    errorMessage.value = err.response?.data?.mensaje || "Código incorrecto.";
  } finally {
    isProcessing.value = false;
  }
};

const copySecret = async (text) => {
  await navigator.clipboard.writeText(text);
  copied.value = true;
  setTimeout(() => (copied.value = false), 2000);
};
</script>

<style scoped>
.animate-shield-enter {
  animation: shieldEnter 0.55s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

@keyframes shieldEnter {
  from {
    opacity: 0;
    transform: scale(0.94) translateY(16px);
  }
  to {
    opacity: 1;
    transform: scale(1) translateY(0);
  }
}

.animate-bio-scan {
  animation: bioScan 1.6s ease-in-out infinite;
}

@keyframes bioScan {
  0%, 100% {
    top: 12%;
    opacity: 0.3;
  }
  50% {
    top: 86%;
    opacity: 1;
  }
}
</style>