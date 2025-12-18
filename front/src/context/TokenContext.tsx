"use client";

import React, {
  createContext,
  useContext,
  useState,
  useEffect,
  ReactNode,
} from "react";
import { TokenData, TokenType } from "@/types/auth";

interface TokenContextType {
  tokenData: TokenData;
  setToken: (token: string, type: NonNullable<TokenType>, userId?: number) => void;
  clearToken: () => void;
  isAuthenticated: boolean;
  isPendingTwoFactor: boolean;
}

const TokenContext = createContext<TokenContextType | undefined>(undefined);

export const TokenProvider: React.FC<{ children: ReactNode }> = ({
  children,
}) => {
  const [tokenData, setTokenData] = useState<TokenData>({
    session_token: null,
    token_type: null,
    user_id: null,
  });

  const [isAuthenticated, setIsAuthenticated] = useState(false);
  const [isPendingTwoFactor, setIsPendingTwoFactor] = useState(false);

  useEffect(() => {
    if (typeof window !== "undefined") {
      const sessionToken = localStorage.getItem("session_token");
      const tokenType = localStorage.getItem("token_type") as
        | "long"
        | "temp"
        | null;
      const userId = localStorage.getItem("user_id");
      const pendingUserId = localStorage.getItem("pending_user_id");

      setTokenData({
        session_token: sessionToken,
        token_type: tokenType,
        user_id: userId ? parseInt(userId, 10) : null,
      });

      setIsAuthenticated(!!(sessionToken && tokenType === "long"));
      setIsPendingTwoFactor(
        !!(sessionToken && tokenType === "temp" && pendingUserId)
      );
    }
  }, []);

  const setToken = (token: string, type: NonNullable<TokenType>, userId?: number) => {
    localStorage.setItem("session_token", token);
    localStorage.setItem("token_type", type);

    if (userId) {
      if (type === "temp") {
        localStorage.setItem("pending_user_id", userId.toString());
      } else {
        localStorage.setItem("user_id", userId.toString());
        localStorage.removeItem("pending_user_id");
      }
    }

    setTokenData({
      session_token: token,
      token_type: type,
      user_id: userId || null,
    });

    setIsAuthenticated(type === "long");
    setIsPendingTwoFactor(type === "temp" && !!userId);
  };

  const clearToken = () => {
    localStorage.removeItem("session_token");
    localStorage.removeItem("token_type");
    localStorage.removeItem("user_id");
    localStorage.removeItem("pending_user_id");

    setTokenData({
      session_token: null,
      token_type: null,
      user_id: null,
    });

    setIsAuthenticated(false);
    setIsPendingTwoFactor(false);
  };

  const value = {
    tokenData,
    setToken,
    clearToken,
    isAuthenticated,
    isPendingTwoFactor,
  };

  return (
    <TokenContext.Provider value={value}>{children}</TokenContext.Provider>
  );
};

export const useToken = (): TokenContextType => {
  const context = useContext(TokenContext);
  if (context === undefined) {
    throw new Error("useToken must be used within a TokenProvider");
  }
  return context;
};
