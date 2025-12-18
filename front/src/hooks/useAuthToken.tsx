"use client";

import { useAuth } from "@/context/AuthContext";
import { useToken } from "@/context/TokenContext";

export const useAuthToken = () => {
  const auth = useAuth();
  const token = useToken();

  return {
    user: auth.user,
    loading: auth.loading,
    error: auth.error,
    needs2FASetup: auth.needs2FASetup,

    session_token: token.tokenData.session_token,
    token_type: token.tokenData.token_type,
    user_id: token.tokenData.user_id,
    isAuthenticated: token.isAuthenticated,
    isPendingTwoFactor: token.isPendingTwoFactor,

    login: auth.login,
    register: auth.register,
    logout: async () => {
      await auth.logout();
      token.clearToken();
    },

    setToken: token.setToken,
    clearToken: token.clearToken,

    validateOTP: auth.validateOTP,
    requestOTP: auth.requestOTP,
    setupTwoFactor: auth.setupTwoFactor,
    check2FAStatus: auth.check2FAStatus,

    sendVerificationEmail: auth.sendVerificationEmail,
    forgotPassword: auth.forgotPassword,
    resetPassword: auth.resetPassword,
  };
};
