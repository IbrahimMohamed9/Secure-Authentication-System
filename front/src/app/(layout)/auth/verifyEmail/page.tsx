/* eslint-disable @typescript-eslint/no-explicit-any */
"use client";

import { useState, useEffect } from "react";
import Link from "next/link";
import { useAuth } from "@/context/AuthContext";
import AuthLayout from "@/components/AuthLayout";
import toast from "react-hot-toast";

export default function VerifyEmail() {
  const [message, setMessage] = useState("");
  const [resendLoading, setResendLoading] = useState(false);
  const [resendSuccess, setResendSuccess] = useState(false);
  const [emailInput, setEmailInput] = useState("");
  const { sendVerificationEmail } = useAuth();

  const [userInfo, setUserInfo] = useState<{
    userId: string;
    email: string;
  } | null>(null);

  useEffect(() => {
    const storedInfo = localStorage.getItem("pendingVerification");
    if (storedInfo) {
      try {
        const parsedInfo = JSON.parse(storedInfo);
        setUserInfo(parsedInfo);

        if (parsedInfo.email) {
          setEmailInput(parsedInfo.email);
        }
      } catch (e: any) {
        toast.error(
          e?.response?.data?.message || "Error parsing stored user info."
        );
      }
    }
  }, []);

  const handleResendVerification = async () => {
    setResendLoading(true);
    setResendSuccess(false);
    try {
      const emailToUse = emailInput || (userInfo && userInfo.email);

      if (emailToUse) {
        const api = (await import("@/services/api")).default;
        await api.post("/send-verification-email", { email: emailToUse });
        setResendSuccess(true);

        localStorage.setItem(
          "pendingVerification",
          JSON.stringify({
            email: emailToUse,
          })
        );
      } else {
        await sendVerificationEmail();
        setResendSuccess(true);
      }
    } catch (err: any) {
      setMessage(
        err.response?.data?.message ||
          "Failed to resend verification email. Please try again later."
      );
    } finally {
      setResendLoading(false);
    }
  };

  const title = "Email Verification";
  const subtitle =
    "Please check your email for a verification link. If you haven't received it, you can request a new one.";

  return (
    <AuthLayout title={title} subtitle={subtitle}>
      <div className="mt-6 space-y-4">
        {message && (
          <div className="p-4 text-sm text-red-700 bg-red-100 rounded-md">
            <p>{message}</p>
          </div>
        )}

        {/* Email input field */}
        <div>
          <label
            htmlFor="email"
            className="block text-sm font-medium text-gray-700"
          >
            Your Email Address
          </label>
          <input
            id="email"
            name="email"
            type="email"
            required
            value={emailInput}
            onChange={(e) => setEmailInput(e.target.value)}
            placeholder="Enter your email address"
            className="w-full px-3 py-2 mt-1 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
          />
          <p className="mt-1 text-xs text-gray-500">
            Enter the email address you used to register your account
          </p>
        </div>

        {resendSuccess ? (
          <div className="p-4 mb-4 text-sm text-green-700 bg-green-100 rounded-md">
            Verification email has been sent. Please check your inbox.
          </div>
        ) : (
          <button
            onClick={handleResendVerification}
            disabled={resendLoading || !emailInput}
            className="w-full px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
          >
            {resendLoading ? "Sending..." : "Resend Verification Email"}
          </button>
        )}
      </div>

      <div className="mt-4 text-center">
        <Link
          href="/auth/login"
          className="text-sm text-indigo-600 hover:text-indigo-500"
        >
          Back to Login
        </Link>
      </div>
    </AuthLayout>
  );
}
