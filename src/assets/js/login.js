import { mostraralertas } from "@/assets/js/function/funciones";
import { enviarsolilogin, commitUserSession } from "@/assets/js/function/login_function";
import store from "@/store";
import { getMe } from "@/store/auth";

export default {
  data() {
    return {
      email: "",
      password: "",
      apiBaseUrl: `${__API_INVESTIGACION__}`,
      url2: `${__API_INVESTIGACION__}/inves/login`,
      isLoggingIn: false,
      showTwoFactor: false,
      twoFactorData: null,
    };
  },
  methods: {
    async login() {
      if (this.isLoggingIn) return;
      try {
        this.isLoggingIn = true;
        const parametros = {
          LoginUsu: this.email.trim(),
          ClaveUsu: this.password.trim(),
        };

        const response = await enviarsolilogin("POST", parametros, this.url2);

        if (response?.error) {
          mostraralertas(response.mensaje, "warning");
          this.isLoggingIn = false;
        } else if (response?.requires_2fa) {
          this.twoFactorData = response.twoFactorData;
          this.showTwoFactor = true;
          this.isLoggingIn = false;
        } else if (response?.token) {
          this.redirectByRole(response, false);
        } else {
          this.isLoggingIn = false;
          mostraralertas("Respuesta inesperada del servidor.", "warning");
        }
      } catch (error) {
        this.isLoggingIn = false;
        console.error("Error en login:", error);
        if (error.response?.data?.mensaje) {
          mostraralertas(error.response.data.mensaje, "warning");
        } else {
          mostraralertas("No se pudo conectar con el servidor o error inesperado.", "error");
        }
      }
    },

    onTwoFactorVerified(payload) {
      const session = commitUserSession(payload);
      if (session) {
        this.showTwoFactor = false;
        this.redirectByRole(session, true);
      } else {
        mostraralertas("No se pudo iniciar sesión con el perfil recibido.", "warning");
      }
    },

    redirectByRole(session, isFrom2FA = false) {
      const role = session.Rol;
      const name = session.name || "";
      const prefix = isFrom2FA ? "VERIFICACIÓN EXITOSA. BIENVENIDO" : "LE DAMOS LA BIENVENIDA";

      if (["sotics", "atics", "sa", "inv"].includes(role)) {
        mostraralertas(`${prefix} ADMIN ${name}`.trim(), "success");
        this.$router.push("/site-admin");
      } else if (["D", "A", "TDO", "T"].includes(role)) {
        mostraralertas(`${prefix} ${name}`.trim(), "success");
        this.$router.push("/site-admin/docperfil");
      } else if (role === "est") {
        mostraralertas(`${prefix} ESTUDIANTE ${name}`.trim(), "success");
        this.$router.push("/site-admin/perfil");
      }
    },

    cancelTwoFactor() {
      this.showTwoFactor = false;
      this.twoFactorData = null;
      this.password = "";
    },
  },
};