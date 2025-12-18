/* eslint-disable @typescript-eslint/no-explicit-any */
"use client";

import React, { useState, useEffect } from "react";
import Link from "next/link";
import AuthLayout from "@/components/AuthLayout";
import ResetPasswordClient from "./ResetPasswordClient";
import api from "@/services/api";
import toast from "react-hot-toast";

export default function ResetPasswordPage({
  params,
}: {
  params: Promise<{ token: string }>;
}) {
  const unwrappedParams = React.use(params);
  const { token } = unwrappedParams;
  const [isValid, setIsValid] = useState<boolean | null>(null);
  const [isLoading, setIsLoading] = useState(true);

  useEffect(() => {
    const validateToken = async () => {
      try {
        const response = await api.get(`/password/validate-token/${token}`);
        setIsValid(response.data.valid === true);
      } catch (error: any) {
        toast.error(error.response.data.message || "Failed to validate token");
        setIsValid(false);
      } finally {
        setIsLoading(false);
      }
    };

    validateToken();
  }, [token]);

  if (isLoading) {
    return (
      <AuthLayout
        title="Verifying Reset Link"
        subtitle="Please wait while we verify your reset link"
      >
        <div className="flex justify-center items-center py-8">
          <div className="animate-spin rounded-full h-10 w-10 border-b-2 border-indigo-600"></div>
        </div>
      </AuthLayout>
    );
  }

  if (isValid === false) {
    return (
      <AuthLayout
        title="Invalid Token"
        subtitle="The password reset link is invalid or has expired."
      >
        <div className="p-3 mb-4 text-sm text-red-700 bg-red-100 rounded-md">
          This password reset link is invalid or has expired. Please request a
          new one.
        </div>
        <div className="mt-6 text-center">
          <Link
            href="/auth/resetPassword"
            className="text-sm font-medium text-indigo-600 hover:text-indigo-500"
          >
            Request a new password reset link
          </Link>
        </div>
      </AuthLayout>
    );
  }

  return <ResetPasswordClient token={token} />;
}
