import axios from "axios";
import store from "@/store";
import { getDeviceIdentity } from "@/assets/js/function/webauthn_helper";

export function commitUserSession(data) {
  if (!data || !data.token) return null;

  const role = data.Role;

  if (["sotics", "atics", "sa", "inv"].includes(role)) {
    store.commit("setRol_inves", role);
    store.commit("setemail_inves", data.email);
    store.commit("setid_inves", data.cedula);
    store.commit("setname_inves", data.name);
    store.commit("setToken_inves", data.token);
    store.commit("setTokenType_inves", data.token_type || "Bearer");
    store.commit("setDepartamento_inves", data.IdDepeart);

    return {
      token: data.token,
      Rol: role,
      id: data.cedula,
      name: data.name,
      email: data.email,
      departamento: data.IdDepeart,
    };
  }

  if (["D", "A", "TDO", "T"].includes(role)) {
    store.commit("setRol_inves", role);
    store.commit("setemail_inves", data.email);
    store.commit("setid_inves", data.cedula);
    store.commit("setname_inves", data.name);
    store.commit("setToken_inves", data.token);
    store.commit("setTokenType_inves", data.token_type || "Bearer");
    store.commit("setDepartamento_inves", data.IdDepeart);

    if (data.proyectos_ids) {
      store.commit("setProyectosIds_inves", data.proyectos_ids || []);
      store.commit("setProyectosDetalles_inves", data.proyectos_detalles || []);

      return {
        token: data.token,
        Rol: role,
        id: data.cedula,
        name: data.name,
        email: data.email,
        proyectos_ids: data.proyectos_ids,
        proyectos_detalles: data.proyectos_detalles,
        departamento: data.IdDepeart,
      };
    }

    return {
      token: data.token,
      Rol: role,
      id: data.cedula,
      name: data.name,
      email: data.email,
      departamento: data.IdDepeart,
    };
  }

  if (role === "est") {
    store.commit("setRol_inves", role);
    store.commit("setemail_inves", data.email);
    store.commit("setCarrera_inves", data.carrera);
    store.commit("setNivel_inves", data.nivel);
    store.commit("setid_inves", data.cedula);
    store.commit("setname_inves", data.name);
    store.commit("setToken_inves", data.token);
    store.commit("setTokenType_inves", data.token_type || "Bearer");
    store.commit("setIdcarrera_inves", data.IDCarrera);
    store.commit("setFacultad_inves", data.facultad);

    return {
      token: data.token,
      Rol: role,
      id: data.cedula,
      name: data.name,
      email: data.email,
      carrera: data.carrera,
      nivel: data.nivel,
      idcarrera: data.IDCarrera,
      facultad: data.facultad,
    };
  }

  console.error("Rol no reconocido en respuesta:", data);
  return null;
}

export async function enviarsolilogin(method, parametros, url) {
  try {
    const device = getDeviceIdentity();
    const response = await axios({
      method: method,
      url: url,
      data: {
        ...parametros,
        device_id: device.device_id,
        device_name: device.device_name,
      },
    });

    if (response.data?.error) {
      return {
        error: response.data.error,
        clave: response.data.clave,
        mensaje: response.data.mensaje,
      };
    }

    // Requiere verificación 2FA diaria en este dispositivo
    if (response.data?.requires_2fa) {
      return {
        requires_2fa: true,
        twoFactorData: response.data,
      };
    }

    // Dispositivo ya verificado hoy: iniciar sesión directamente
    if (response.data && response.data.token) {
      return commitUserSession(response.data);
    }

    console.error("Respuesta inesperada:", response);
    return null;
  } catch (error) {
    console.error("Error:", error.response?.data || error);
    throw error;
  }
}