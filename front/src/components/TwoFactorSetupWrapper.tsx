"use client";

import React, { useEffect } from "react";
import { useAuth } from "@/context/AuthContext";

interface TwoFactorSetupWrapperProps {
  children: React.ReactNode;
}

const TwoFactorSetupWrapper: React.FC<TwoFactorSetupWrapperProps> = ({
  children,
}) => {
  const { isLoggedIn, check2FAStatus } = useAuth();

  useEffect(() => {
    if (isLoggedIn) {
      check2FAStatus();
    }
  }, [isLoggedIn, check2FAStatus]);

  return <>{children}</>;
};

export default TwoFactorSetupWrapper;
