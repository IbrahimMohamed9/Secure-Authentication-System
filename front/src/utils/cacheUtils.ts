/* eslint-disable @typescript-eslint/no-explicit-any */
import api from "@/services/api";
import toast from "react-hot-toast";

interface UserInfoResponse {
  status: string;
  user: {
    id: number;
    name: string;
    surname: string;
    email: string;
    username: string;
    phone_number: string;
    region: string;
    is_email_verified: number;
    created_at: string;
    updated_at: string;
  };
  greeting: string;
}

interface TwoFactorMethod {
  method: string;
  active: boolean;
}

interface TwoFactorMethodsResponse {
  status: string;
  methods: TwoFactorMethod[];
}

let myInfoCache: UserInfoResponse | null = null;

let twoFactorMethodsCache: TwoFactorMethodsResponse | null = null;

export const getCachedUserInfo = async (): Promise<UserInfoResponse> => {
  if (myInfoCache) {
    return myInfoCache;
  }

  try {
    const response = await api.get("/my-info");

    if (response.data && response.data.status === "success") {
      myInfoCache = response.data;
    }

    return response.data;
  } catch (error: any) {
    toast.error(error?.response?.data?.message || "Error fetching user info:");
    throw error;
  }
};

export const getCachedTwoFactorMethods =
  async (): Promise<TwoFactorMethodsResponse> => {
    if (twoFactorMethodsCache) {
      return twoFactorMethodsCache;
    }

    try {
      const response = await api.get("/two-factor/methods");

      if (response.data && response.data.status === "success") {
        twoFactorMethodsCache = response.data;
      }

      return response.data;
    } catch (error: any) {
      toast.error(
        error?.response?.data?.message || "Error fetching two-factor methods:"
      );
      throw error;
    }
  };

export const clearUserInfoCache = (): void => {
  myInfoCache = null;
};

export const clearTwoFactorMethodsCache = (): void => {
  twoFactorMethodsCache = null;
};

export const clearAllCaches = (): void => {
  myInfoCache = null;
  twoFactorMethodsCache = null;
};
