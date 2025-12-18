/* eslint-disable @typescript-eslint/no-explicit-any */
"use client";

import { useState, useRef } from "react";
import Link from "next/link";
import AuthLayout from "@/components/AuthLayout";
import api from "@/services/api";
import { AxiosError } from "axios";
import HCaptcha from "@hcaptcha/react-hcaptcha";
import toast from "react-hot-toast";

export default function ForgotPasswordPage() {
  const [email, setEmail] = useState("");
  const [error, setError] = useState("");
  const [success, setSuccess] = useState(false);
  const [loading, setLoading] = useState(false);
  const [captchaToken, setCaptchaToken] = useState<string | null>(null);
  const captchaRef = useRef<HCaptcha | null>(null);
  const [requiresCaptcha, setRequiresCaptcha] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError("");
    setSuccess(false);

    try {
      await api.post("/forgot-password", {
        email,
        captcha: captchaToken || undefined,
      });
      setSuccess(true);
      setEmail("");
      toast.success("Password reset link sent to your email");
    } catch (err: any) {
      setRequiresCaptcha(
        err.response?.data?.requires_captcha || err.response?.status === 400
      );
      const axiosError = err as AxiosError<{ message?: string }>;
      setError(
        axiosError.response?.data?.message ||
          "Failed to send reset password link. Please try again."
      );
      toast.error(
        axiosError.response?.data?.message ||
          "Failed to send reset password link"
      );
    } finally {
      setLoading(false);
      if (captchaRef.current) {
        captchaRef.current.resetCaptcha();
      }
      setCaptchaToken(null);
    }
  };

  return (
    <AuthLayout
      title="Forgot Password"
      subtitle="Enter your email address and we'll send you a link to reset your password"
    >
      {error && (
        <div className="p-3 mb-4 text-sm text-red-700 bg-red-100 rounded-md">
          {error}
        </div>
      )}

      {success && (
        <div className="p-3 mb-4 text-sm text-green-700 bg-green-100 rounded-md">
          If your email exists in our system, you will receive a password reset
          link shortly. Please check your email inbox and spam folder.
        </div>
      )}

      <form onSubmit={handleSubmit} className="space-y-6">
        <div>
          <label
            htmlFor="email"
            className="block text-sm font-medium text-gray-700"
          >
            Email Address
          </label>
          <input
            id="email"
            name="email"
            type="email"
            autoComplete="email"
            required
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            className="w-full px-3 py-2 mt-1 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
            disabled={loading}
          />
        </div>

        <div className="mb-4">
          {requiresCaptcha && (
            <div className="my-4">
              <p className="text-sm text-gray-600 mb-2">
                Please complete the captcha to continue:
              </p>
              <HCaptcha
                sitekey={process.env.NEXT_PUBLIC_HCAPTCHA_SITE_KEY as string}
                onVerify={setCaptchaToken}
                onExpire={() => setCaptchaToken(null)}
                ref={captchaRef}
                size="normal"
              />
            </div>
          )}
        </div>

        <div>
          <button
            type="submit"
            className="w-full px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
            disabled={loading}
          >
            {loading ? "Sending Reset Link..." : "Send Reset Link"}
          </button>
        </div>

        <div className="text-center">
          <Link
            href="/auth/login"
            className="text-sm font-medium text-indigo-600 hover:text-indigo-500"
          >
            Back to Login
          </Link>
        </div>
      </form>
    </AuthLayout>
  );
}
