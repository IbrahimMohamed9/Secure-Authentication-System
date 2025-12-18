/* eslint-disable @typescript-eslint/no-unused-vars */
/* eslint-disable @typescript-eslint/no-explicit-any */
"use client";

import { useState, useRef } from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { useAuth } from "@/context/AuthContext";
import { useToken } from "@/context/TokenContext";
import AuthLayout from "@/components/AuthLayout";
import HCaptcha from "@hcaptcha/react-hcaptcha";
import GoogleButton from "@/components/GoogleButton";
import googleAuthService from "@/services/google-auth.service";

export default function Login() {
  const [userNameOrEmail, setUserNameOrEmail] = useState("");
  const [password, setPassword] = useState("");
  const [error, setError] = useState("");
  const [showVerifyOption, setShowVerifyOption] = useState(false);
  const [unverifiedEmail, setUnverifiedEmail] = useState("");
  const [loading, setLoading] = useState(false);
  const [captchaToken, setCaptchaToken] = useState<string | null>(null);
  const captchaRef = useRef<HCaptcha | null>(null);
  const [requiresCaptcha, setRequiresCaptcha] = useState(false);
  const router = useRouter();
  const { login } = useAuth();
  const { setToken } = useToken();

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError("");

    try {
      localStorage.setItem("login", JSON.stringify(userNameOrEmail));

      const response = await login(
        userNameOrEmail,
        password,
        captchaToken ?? undefined
      );

      localStorage.setItem("login", JSON.stringify(userNameOrEmail));

      setToken(response.session_token, response.token_type, response.user_id);

      await new Promise((resolve) => setTimeout(resolve, 1000));

      if (response.requires_2fa === true) {
        sessionStorage.setItem(
          "pendingAuth",
          JSON.stringify({
            userId: response.user_id,
            twoFactorMethod: response.two_factor_method,
          })
        );
        router.push("/auth/2fa");
      } else {
        if (!response.user.has_2fa) {
          router.push("/auth/setup2fa");
        } else {
          router.push("/");
        }
      }
    } catch (err: any) {
      setRequiresCaptcha(err.response?.data?.requires_captcha);
      const errorMessage =
        err.response?.data?.message || "Login failed. Please try again.";
      setError(errorMessage);

      if (errorMessage.includes("verify your email")) {
        setShowVerifyOption(true);
        setUnverifiedEmail(userNameOrEmail);
      }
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
      title="Sign In"
      subtitle="Welcome back! Please sign in to your account"
    >
      {error && (
        <div className="p-3 text-sm text-red-700 bg-red-100 rounded-md">
          {error}
          {showVerifyOption && (
            <div className="mt-2">
              <button
                onClick={() => {
                  localStorage.setItem(
                    "pendingVerification",
                    JSON.stringify({
                      email: unverifiedEmail,
                    })
                  );
                  router.push("/auth/verifyEmail");
                }}
                className="text-indigo-600 hover:text-indigo-800 font-medium"
              >
                Resend verification email
              </button>
            </div>
          )}
        </div>
      )}

      <form onSubmit={handleSubmit} className="mt-8 space-y-6">
        <div>
          <label
            htmlFor="login"
            className="block text-sm font-medium text-gray-700"
          >
            Email Address or Username
          </label>
          <input
            id="login"
            name="login"
            type="text"
            autoComplete="username"
            required
            value={userNameOrEmail}
            onChange={(e) => setUserNameOrEmail(e.target.value)}
            className="w-full px-3 py-2 mt-1 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
          />
        </div>

        <div>
          <div className="flex items-center justify-between">
            <label
              htmlFor="password"
              className="block text-sm font-medium text-gray-700"
            >
              Password
            </label>
            <Link
              href="/auth/resetPassword"
              className="text-sm text-indigo-600 hover:text-indigo-500"
            >
              Forgot password?
            </Link>
          </div>
          <input
            id="password"
            name="password"
            type="password"
            autoComplete="current-password"
            required
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            className="w-full px-3 py-2 mt-1 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
          />
        </div>

        <div className="mb-4">
          {requiresCaptcha && (
            <HCaptcha
              sitekey={process.env.NEXT_PUBLIC_HCAPTCHA_SITE_KEY as string}
              onVerify={setCaptchaToken}
              onExpire={() => setCaptchaToken(null)}
              ref={captchaRef}
              size="normal"
            />
          )}
        </div>

        <div>
          <button
            type="submit"
            disabled={loading}
            className="w-full px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
          >
            {loading ? "Signing in..." : "Sign In"}
          </button>
        </div>

        <div className="relative mt-6">
          <div className="absolute inset-0 flex items-center">
            <div className="w-full border-t border-gray-300"></div>
          </div>
          <div className="relative flex justify-center text-sm">
            <span className="px-2 text-gray-500 bg-white">
              Or continue with
            </span>
          </div>
        </div>

        <div className="mt-6">
          <GoogleButton
            label="Sign in with Google"
            onClick={async () => {
              try {
                await googleAuthService.initiateGoogleLogin();
              } catch (_err: any) {
                setError("Failed to initiate Google login. Please try again.");
              }
            }}
          />
        </div>

        <div className="text-center space-y-2">
          <p className="text-sm text-gray-600">
            Don&apos;t have an account?{" "}
            <Link
              href="/auth/register"
              className="font-medium text-indigo-600 hover:text-indigo-500"
            >
              Sign up
            </Link>
          </p>
          <p className="text-sm text-gray-600">
            Need to verify your email?{" "}
            <Link
              href="/auth/verifyEmail"
              className="font-medium text-indigo-600 hover:text-indigo-500"
              onClick={() => {
                if (userNameOrEmail && userNameOrEmail.includes("@")) {
                  localStorage.setItem(
                    "pendingVerification",
                    JSON.stringify({
                      email: userNameOrEmail,
                    })
                  );
                }
              }}
            >
              Verify email
            </Link>
          </p>
        </div>
      </form>
    </AuthLayout>
  );
}
