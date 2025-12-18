/* eslint-disable @typescript-eslint/no-explicit-any */
import api from "./api";
import { getCachedTwoFactorMethods, clearAllCaches } from "@/utils/cacheUtils";
import {
  LoginRequest,
  RegisterRequest,
  ForgotPasswordRequest,
  ResetPasswordRequest,
  TwoFactorSetupRequest,
  TwoFactorVerifyRequest,
  TokenData,
  TokenType,
} from "@/types/auth";
import toast from "react-hot-toast";

let tokenContextInstance: {
  setToken: (
    token: string,
    type: NonNullable<TokenType>,
    userId?: number
  ) => void;
  clearToken: () => void;
  tokenData: TokenData;
} | null = null;

export const setTokenContextForService = (
  instance: typeof tokenContextInstance
) => {
  tokenContextInstance = instance;
};

class AuthService {
  async login(data: LoginRequest) {
    const response = await api.post("/login", data);
    if (response.data.session_token) {
      if (tokenContextInstance) {
        tokenContextInstance.setToken(
          response.data.session_token,
          response.data.token_type,
          response.data.user?.id
        );
      } else {
        localStorage.setItem("session_token", response.data.session_token);
        localStorage.setItem("token_type", response.data.token_type);
      }

      if (response.data.user) {
        localStorage.setItem("user", JSON.stringify(response.data.user));
      }
    }
    return response.data;
  }

  async register(data: RegisterRequest) {
    return api.post("/register", data);
  }

  async logout() {
    try {
      await api.post("/logout");

      if (tokenContextInstance) {
        tokenContextInstance.clearToken();
      } else {
        localStorage.removeItem("session_token");
        localStorage.removeItem("token_type");
        localStorage.removeItem("pending_user_id");
      }

      localStorage.removeItem("user");
      localStorage.removeItem("two_factor_method");

      clearAllCaches();
    } catch (error: any) {
      toast.error(error?.response?.data?.message || "Error during logout:");
    }
  }

  async sendVerificationEmail() {
    return api.post("/send-verification-email");
  }

  async verifyEmail(token: string) {
    return api.get(`/verify-email?token=${token}`);
  }

  async forgotPassword(data: ForgotPasswordRequest) {
    return api.post("/forgot-password", data);
  }

  async resetPassword(data: ResetPasswordRequest) {
    return api.post("/reset-password", data);
  }

  async setupTwoFactor(data: TwoFactorSetupRequest) {
    const response = await api.post("/setup-2fa", data);
    return response.data;
  }

  async generateOTP() {
    return api.post("/generate-otp");
  }

  async validateOTP(data: TwoFactorVerifyRequest) {
    const response = await api.post("/validate-otp", data);

    if (response.data.status === "success" && response.data.token) {
      if (tokenContextInstance) {
        tokenContextInstance.setToken(
          response.data.token,
          response.data.token_type,
          response.data.user?.id
        );
      } else {
        localStorage.setItem("session_token", response.data.token);
        localStorage.setItem("token_type", response.data.token_type);
      }

      if (response.data.user) {
        localStorage.setItem("user", JSON.stringify(response.data.user));
      }
    }

    return response.data;
  }

  async requestOTP(method: string, phone_number?: string, region?: string) {
    const payload: { method: string; phone_number?: string; region?: string } =
      {
        method,
      };

    if (phone_number && region && method === "sms") {
      payload.phone_number = phone_number;
      payload.region = region;
    }

    return api.post("/request-otp", payload);
  }

  async getTwoFactorMethods() {
    try {
      const response = await getCachedTwoFactorMethods();
      return response.methods || [];
    } catch (error: any) {
      toast.error(
        error?.response?.data?.message || "Error fetching 2FA methods:"
      );
      return [];
    }
  }

  async needsToSetup2FA() {
    const methods = await this.getTwoFactorMethods();
    return (
      methods.length === 0 ||
      !methods.some((m) => {
        return m && typeof m === "object" && "active" in m && m.active;
      })
    );
  }

  getCurrentUser() {
    const userStr = localStorage.getItem("user");
    if (userStr) {
      return JSON.parse(userStr);
    }
    return null;
  }

  isLoggedIn() {
    if (tokenContextInstance) {
      const { session_token, token_type } = tokenContextInstance.tokenData;
      return !!session_token && token_type === "long";
    } else {
      const token = localStorage.getItem("session_token");
      const tokenType = localStorage.getItem("token_type");
      return !!token && tokenType === "long";
    }
  }

  hasTempToken() {
    if (tokenContextInstance) {
      const { session_token, token_type } = tokenContextInstance.tokenData;
      return !!session_token && token_type === "temp";
    } else {
      const token = localStorage.getItem("session_token");
      const tokenType = localStorage.getItem("token_type");
      return !!token && tokenType === "temp";
    }
  }
}

const authServiceInstance = new AuthService();
export default authServiceInstance;
