import axios from "axios";

let tokenContextInstance: {
  tokenData: {
    session_token: string | null;
    token_type: "long" | "temp" | null;
    user_id: number | null;
  };
  clearToken: () => void;
} | null = null;

export const setTokenContextForAPI = (
  instance: typeof tokenContextInstance
) => {
  tokenContextInstance = instance;
};

const api = axios.create({
  baseURL: process.env.NEXT_PUBLIC_API_URL,
  headers: {
    "Content-Type": "application/json",
  },
});

api.interceptors.request.use(
  (config) => {
    let token = null;
    if (tokenContextInstance) {
      token = tokenContextInstance.tokenData.session_token;
    } else {
      token = localStorage.getItem("session_token");
    }

    if (token) {
      config.headers.Authentication = token;
    }
    return config;
  },
  (error) => {
    return Promise.reject(error);
  }
);

api.interceptors.response.use(
  (response) => {
    return response;
  },
  (error) => {
    const tokenMissing =
      error.response?.data?.message === "Unauthorized access. Token is missing";

    const tokenExpired =
      error.response?.data?.message ===
      "Unauthorized access. Token is invalid or expired";

    const enable2fa =
      error.response?.data?.message === "2FA is not enabled for this user.";

    if (error.response && error.response.status === 401 && tokenMissing) {
      if (window.location.pathname !== "/auth/login")
        window.location.href = "/auth/login";
    }
    if (error.response && error.response.status === 401 && tokenExpired) {
      if (tokenContextInstance) {
        tokenContextInstance.clearToken();
      } else {
        localStorage.removeItem("session_token");
      }

      localStorage.removeItem("user");
      if (window.location.pathname !== "/auth/login")
        window.location.href = "/auth/login";
    }
    if (error.response && error.response.status === 401 && enable2fa) {
      if (window.location.pathname !== "/auth/setup2fa")
        window.location.href = "/auth/setup2fa";
    }
    return Promise.reject(error);
  }
);

export default api;
