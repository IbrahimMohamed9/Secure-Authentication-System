/* eslint-disable @typescript-eslint/no-explicit-any */
import { AxiosInstance } from "axios";
import React from "react";
import toast from "react-hot-toast";

export const AUTH_EXEMPT_PATHS = [
  "/auth/login",
  "/auth/register",
  "/auth/verifyEmail",
  "/auth/forgotPassword",
  "/auth/resetPassword",
  "/auth/2fa",
  "/auth/setup2fa",
  "/auth/google-callback",
];

export const verifyLogin = async (api: AxiosInstance): Promise<boolean> => {
  const cachedLoggedIn = sessionStorage.getItem("isLoggedIn");

  if (cachedLoggedIn === "true") {
    return true;
  }

  try {
    const isLoggedInResponse = await api.get("/is-logged-in");
    const isLoggedIn = isLoggedInResponse.data.isLoggedIn;

    if (isLoggedIn) {
      sessionStorage.setItem("isLoggedIn", "true");
    }

    return isLoggedIn;
  } catch (error: any) {
    toast.error(
      error?.response?.data?.message || "Error verifying login status:"
    );
    return false;
  }
};

export const verifyEmail = async (api: AxiosInstance): Promise<boolean> => {
  const cachedEmailVerified = sessionStorage.getItem("emailVerified");

  if (cachedEmailVerified === "true") {
    return true;
  }

  try {
    const emailResponse = await api.get("/is-email-verified");
    const isEmailVerified = emailResponse.data.isEmailVerified;

    if (isEmailVerified) {
      sessionStorage.setItem("emailVerified", "true");
    }

    return isEmailVerified;
  } catch (error: any) {
    toast.error(
      error?.response?.data?.message ||
        "Error checking email verification status:"
    );
    return false;
  }
};

export const verifyTwoFactor = async (api: AxiosInstance): Promise<boolean> => {
  const cachedTwoFactorEnabled = sessionStorage.getItem("twoFactorEnabled");

  if (cachedTwoFactorEnabled === "true") {
    return true;
  }

  try {
    const twoFAResponse = await api.get("/is-2fa-enabled");
    const is2FAEnabled = twoFAResponse.data.is2FAEnabled;

    if (is2FAEnabled) {
      sessionStorage.setItem("twoFactorEnabled", "true");
    }

    return is2FAEnabled;
  } catch (error: any) {
    toast.error(error?.response?.data?.message || "Error checking 2FA status:");
    return false;
  }
};

export const clearSecurityStorage = (): void => {
  sessionStorage.removeItem("isLoggedIn");
  sessionStorage.removeItem("emailVerified");
  sessionStorage.removeItem("twoFactorEnabled");
};

export const updateSecurityStatus = (
  setSecurityStatus: React.Dispatch<
    React.SetStateAction<{
      emailVerified: boolean;
      twoFactorEnabled: boolean;
    }>
  >,
  key: "emailVerified" | "twoFactorEnabled",
  value: boolean
): void => {
  setSecurityStatus((prevState) => ({
    ...prevState,
    [key]: value,
  }));
};
