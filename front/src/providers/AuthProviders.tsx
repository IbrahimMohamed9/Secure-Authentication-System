"use client";

import React, { ReactNode } from "react";
import { AuthProvider } from "@/context/AuthContext";
import { TokenProvider } from "@/context/TokenContext";

interface AuthProvidersProps {
  children: ReactNode;
}

export const AuthProviders: React.FC<AuthProvidersProps> = ({ children }) => {
  return (
    <TokenProvider>
      <AuthProvider>{children}</AuthProvider>
    </TokenProvider>
  );
};

export default AuthProviders;
