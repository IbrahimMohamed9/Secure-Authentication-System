/* eslint-disable @typescript-eslint/no-explicit-any */
"use client";

import React, {
  createContext,
  useContext,
  useState,
  useEffect,
  useCallback,
  ReactNode,
} from "react";
import authService, {
  setTokenContextForService,
} from "@/services/auth.service";
import { setTokenContextForAPI } from "@/services/api";
import { getCachedUserInfo, clearUserInfoCache } from "@/utils/cacheUtils";
import { useToken } from "./TokenContext";
import { TwoFactorVerifyRequest } from "@/types/auth";
import toast from "react-hot-toast";

interface User {
  id: number;
  email: string;
  name: string;
  surname: string;
  username: string;
  phone_number: string;
  region: string;
  is_email_verified: number;
  created_at: string;
  updated_at: string;
  [key: string]: any;
}

interface AuthContextType {
  user: User | null;
  loading: boolean;
  error: string | null;
  isLoggedIn: boolean | (() => boolean) | undefined;
  needs2FASetup: boolean;
  login: (
    email: string,
    password: string,
    captchaToken?: string
  ) => Promise<any>;
  register: (formData: any) => Promise<any>;
  logout: () => Promise<void>;
  sendVerificationEmail: () => Promise<any>;
  forgotPassword: (email: string) => Promise<any>;
  resetPassword: (
    token: string,
    password: string,
    passwordConfirm: string
  ) => Promise<any>;
  setupTwoFactor: (
    method: "sms" | "totp" | "email" | "recovery_code",
    phone?: string
  ) => Promise<any>;
  validateOTP: (data: TwoFactorVerifyRequest) => Promise<any>;
  requestOTP: (
    method: "sms" | "totp" | "email" | "recovery_code"
  ) => Promise<any>;
  check2FAStatus: () => Promise<void>;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

export const AuthProvider: React.FC<{ children: ReactNode }> = ({
  children,
}) => {
  const [user, setUser] = useState<User | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [needs2FASetup, setNeeds2FASetup] = useState(false);

  const tokenContext = useToken();
  const { tokenData, isAuthenticated } = tokenContext;
  const [isLoggedIn, setIsLoggedIn] = useState(isAuthenticated);

  useEffect(() => {
    setTokenContextForService(tokenContext);
    setTokenContextForAPI(tokenContext);
  }, [tokenContext]);

  const check2FAStatus = useCallback(async () => {
    if (isLoggedIn && user) {
      try {
        const needs2FA = await authService.needsToSetup2FA();
        setNeeds2FASetup(needs2FA);
      } catch (error: any) {
        toast.error(
          error?.response?.data?.message || "Error checking 2FA status"
        );
      }
    }
  }, [isLoggedIn, user]);

  useEffect(() => {
    const checkAuth = async () => {
      if (typeof window === "undefined") {
        setLoading(false);
        return;
      }

      try {
        const { session_token, token_type } = tokenData;

        if (session_token && token_type === "long") {
          setIsLoggedIn(true);

          const storedUser = localStorage.getItem("user");
          if (storedUser) {
            try {
              setUser(JSON.parse(storedUser));
            } catch (e: any) {
              toast.error(
                e?.response?.data?.message || "Error parsing stored user:"
              );
            }
          }

          try {
            const data = await getCachedUserInfo();

            if (data && data.status === "success") {
              setUser(data.user);
              localStorage.setItem("user", JSON.stringify(data.user));
            }
          } catch (error: any) {
            toast.error(
              error?.response?.data?.message ||
                "Error verifying user info, using stored data:"
            );
          }
        } else if (session_token && token_type === "temp") {
          const pendingUserId =
            tokenData.user_id || localStorage.getItem("pending_user_id");
          if (!pendingUserId) {
            tokenContext.clearToken();
          }
        }
      } catch (err: any) {
        toast.error(
          err?.response?.data?.message || "Error checking authentication:"
        );
      }

      setLoading(false);
    };

    checkAuth();
  }, [tokenData, tokenContext]);

  useEffect(() => {
    if (isLoggedIn && user) {
      check2FAStatus();
    }
  }, [isLoggedIn, user, check2FAStatus]);

  useEffect(() => {
    setIsLoggedIn(isAuthenticated);
  }, [isAuthenticated]);

  const login = async (
    emailOrUser: string,
    password: string,
    captchaToken?: string
  ) => {
    try {
      setLoading(true);
      setError(null);

      const loginData = {
        login: emailOrUser,
        password,
        captchaToken,
      };

      const response = await authService.login(loginData);

      if (response.status === "success") {
        tokenContext.setToken(
          response.session_token,
          response.token_type,
          response.requires_2fa ? response.user_id : undefined
        );

        if (response.requires_2fa) {
          if (response.two_factor_method) {
            localStorage.setItem(
              "two_factor_method",
              response.two_factor_method
            );
          }
          return response;
        }

        setUser(response.user);
        localStorage.setItem("user", JSON.stringify(response.user));
        setIsLoggedIn(true);
      }

      return response;
    } catch (err: any) {
      setError(err.response?.data?.message || "An error occurred during login");
      throw err;
    } finally {
      setLoading(false);
    }
  };

  const register = async (formData: any) => {
    try {
      setLoading(true);
      setError(null);
      const response = await authService.register(formData);
      return response;
    } catch (err: any) {
      setError(
        err.response?.data?.message || "An error occurred during registration"
      );
      throw err;
    } finally {
      setLoading(false);
    }
  };

  const logout = async () => {
    try {
      setLoading(true);
      await authService.logout();
      setUser(null);
      setIsLoggedIn(false);
      clearUserInfoCache();
    } catch (err: any) {
      setError(
        err.response?.data?.message || "An error occurred during logout"
      );
    } finally {
      setLoading(false);
    }
  };

  const sendVerificationEmail = async () => {
    try {
      setLoading(true);
      setError(null);
      return await authService.sendVerificationEmail();
    } catch (err: any) {
      setError(
        err.response?.data?.message ||
          "An error occurred sending verification email"
      );
      throw err;
    } finally {
      setLoading(false);
    }
  };

  const forgotPassword = async (email: string) => {
    try {
      setLoading(true);
      setError(null);
      return await authService.forgotPassword({ email });
    } catch (err: any) {
      setError(
        err.response?.data?.message ||
          "An error occurred requesting password reset"
      );
      throw err;
    } finally {
      setLoading(false);
    }
  };

  const resetPassword = async (token: string, password: string) => {
    try {
      setLoading(true);
      setError(null);
      return await authService.resetPassword({
        token,
        password,
      });
    } catch (err: any) {
      setError(
        err.response?.data?.message || "An error occurred resetting password"
      );
      throw err;
    } finally {
      setLoading(false);
    }
  };

  const setupTwoFactor = async (
    method: "sms" | "totp" | "email" | "recovery_code",
    phone?: string,
    region?: string
  ) => {
    try {
      setLoading(true);
      setError(null);
      return await authService.setupTwoFactor({
        method,
        phone_number: phone,
        region,
      });
    } catch (err: any) {
      setError(
        err.response?.data?.message ||
          "An error occurred setting up two-factor authentication"
      );
      throw err;
    } finally {
      setLoading(false);
    }
  };

  const validateOTP = async (data: TwoFactorVerifyRequest) => {
    try {
      setLoading(true);
      setError(null);

      const response = await authService.validateOTP(data);

      if (response && response.status === "success") {
        localStorage.removeItem("two_factor_method");

        const currentUser = authService.getCurrentUser();
        if (currentUser) {
          setUser(currentUser);
        }
        setIsLoggedIn(true);
      }

      return response;
    } catch (err: any) {
      setError(
        err.response?.data?.message || "An error occurred validating OTP"
      );
      throw err;
    } finally {
      setLoading(false);
    }
  };

  const requestOTP = async (
    method: "sms" | "totp" | "email" | "recovery_code"
  ) => {
    try {
      setLoading(true);
      setError(null);
      return await authService.requestOTP(method);
    } catch (err: any) {
      setError(
        err.response?.data?.message || "An error occurred requesting OTP"
      );
      throw err;
    } finally {
      setLoading(false);
    }
  };

  const value = {
    user,
    loading,
    error,
    isLoggedIn,
    needs2FASetup,
    login,
    register,
    logout,
    sendVerificationEmail,
    forgotPassword,
    resetPassword,
    setupTwoFactor,
    validateOTP,
    requestOTP,
    check2FAStatus,
  };

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>;
};

export const useAuth = (): AuthContextType => {
  const context = useContext(AuthContext);
  if (context === undefined) {
    throw new Error("useAuth must be used within an AuthProvider");
  }
  return context;
};
