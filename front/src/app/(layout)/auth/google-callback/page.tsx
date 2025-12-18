/* eslint-disable react-hooks/exhaustive-deps */
/* eslint-disable @typescript-eslint/no-explicit-any */
"use client";

import { useEffect, useRef, useState } from "react";
import { useRouter, useSearchParams } from "next/navigation";
import googleAuthService from "@/services/google-auth.service";
import { useToken } from "@/context/TokenContext";
import AuthLayout from "@/components/AuthLayout";
import toast from "react-hot-toast";

export default function GoogleCallback() {
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [isMounted, setIsMounted] = useState(false);
  const router = useRouter();
  const searchParams = useSearchParams();
  const { setToken } = useToken();
  const codeRef = useRef<string | null>(null);

  useEffect(() => {
    setIsMounted(true);
  }, []);

  useEffect(() => {
    const handleGoogleCallback = async () => {
      if (!isMounted) return;

      try {
        const code = searchParams.get("code");

        if (code && !codeRef.current) {
          codeRef.current = code;

          if (typeof window !== "undefined") {
            const url = new URL(window.location.href);
            url.searchParams.delete("code");
            window.history.replaceState({}, document.title, url.toString());
          }

          const response = await googleAuthService.handleCallback(code);

          setToken(
            response.session_token,
            response.token_type,
            response.user_id
          );

          localStorage.setItem("user", JSON.stringify(response.user));

          setTimeout(() => {
            if (!response.has_2fa) {
              router.push("/auth/setup2fa");
            } else {
              router.push("/");
            }
          }, 1000);
        } else if (!code) {
          setError("Authentication code not provided");
          setLoading(false);
        }
      } catch (error: any) {
        toast.error(
          error.response?.data?.message || "Failed to authenticate with Google"
        );
        setLoading(false);
      }
    };

    if (isMounted) {
      handleGoogleCallback();
    }

    return () => {};
  }, [isMounted]);

  return (
    <AuthLayout
      title="Google Authentication"
      subtitle="Processing your Google sign-in"
    >
      <div className="flex flex-col items-center justify-center space-y-4">
        {loading ? (
          <div className="text-center">
            <div className="inline-block w-10 h-10 border-4 border-indigo-500 border-t-transparent rounded-full animate-spin"></div>
            <p className="mt-4 text-gray-600">Authenticating with Google...</p>
          </div>
        ) : error ? (
          <div className="p-4 text-sm text-red-700 bg-red-100 rounded-md">
            <p className="font-bold">Authentication Error</p>
            <p>{error}</p>
            <button
              onClick={() => router.push("/auth/login")}
              className="px-4 py-2 mt-4 text-sm font-medium text-white bg-indigo-600 rounded-md hover:bg-indigo-700"
            >
              Return to Login
            </button>
          </div>
        ) : null}
      </div>
    </AuthLayout>
  );
}
