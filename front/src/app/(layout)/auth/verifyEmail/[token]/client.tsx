/* eslint-disable @typescript-eslint/no-explicit-any */
"use client";

import { useState, useEffect } from "react";
import Link from "next/link";
import AuthLayout from "@/components/AuthLayout";
import { useParams } from "next/navigation";
import authService from "@/services/auth.service";

export default function VerifyEmailTokenClient() {
  const [status, setStatus] = useState<"pending" | "success" | "error">(
    "pending"
  );
  const [message, setMessage] = useState("");
  const [loading, setLoading] = useState(true);

  const params = useParams();
  const token = params.token as string;

  useEffect(() => {
    if (token) {
      verifyToken(token);
    }
  }, [token]);

  const verifyToken = async (token: string) => {
    try {
      await authService.verifyEmail(token);
      setStatus("success");
      setMessage(
        "Your email has been successfully verified! You can now log in."
      );
      localStorage.removeItem("pendingVerification");
    } catch (err: any) {
      setStatus("error");
      setMessage(
        err.response?.data?.message ||
          "Verification failed. The token may be invalid or expired."
      );
    } finally {
      setLoading(false);
    }
  };

  const title = "Email Verification";

  return (
    <AuthLayout title={title} subtitle="">
      {loading ? (
        <div className="flex justify-center">
          <div className="w-8 h-8 border-t-2 border-b-2 border-indigo-500 rounded-full animate-spin"></div>
          <span className="ml-2">Verifying your email...</span>
        </div>
      ) : (
        <>
          {status === "success" && (
            <div className="p-4 text-sm text-green-700 bg-green-100 rounded-md">
              <p>{message}</p>
              <div className="mt-4">
                <Link
                  href="/auth/login"
                  className="inline-flex items-center px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                >
                  Go to Login
                </Link>
              </div>
            </div>
          )}

          {status === "error" && (
            <div className="p-4 text-sm text-red-700 bg-red-100 rounded-md">
              <p>{message}</p>
              <div className="mt-4">
                <Link
                  href="/auth/verifyEmail"
                  className="text-sm text-indigo-600 hover:text-indigo-500"
                >
                  Request New Verification Email
                </Link>
              </div>
            </div>
          )}
        </>
      )}
    </AuthLayout>
  );
}
