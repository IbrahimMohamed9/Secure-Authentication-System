/* eslint-disable @typescript-eslint/no-explicit-any */
"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import api from "@/services/api";
import toast from "react-hot-toast";

export default function ResetPassword() {
  const [password, setPassword] = useState("");
  const [loading, setLoading] = useState(false);
  const router = useRouter();

  // Password strength validation
  const validatePassword = (password: string) => {
    const minLength = password.length >= 8;
    const hasUpperCase = /[A-Z]/.test(password);
    const hasLowerCase = /[a-z]/.test(password);
    const hasNumbers = /\d/.test(password);
    const hasSpecialChars = /[!@#$%^&*()_+\-=[\]{};':"\\|,.<>/?]/.test(
      password
    );

    return {
      minLength,
      hasUpperCase,
      hasLowerCase,
      hasNumbers,
      hasSpecialChars,
      isValid:
        minLength &&
        hasUpperCase &&
        hasLowerCase &&
        hasNumbers &&
        hasSpecialChars,
    };
  };

  const passwordStrength = validatePassword(password);

  const getStrengthClass = () => {
    if (!password) return "";
    const score = Object.values(passwordStrength).filter(Boolean).length - 1; // -1 to exclude isValid
    if (score <= 2) return "bg-red-500";
    if (score <= 4) return "bg-yellow-500";
    return "bg-green-500";
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();

    setLoading(true);

    try {
      const response = await api.post("/reset-password", {
        password,
      });

      if (response.data.status === "success") {
        toast.success("Password changed successfully");
        setPassword("");
        setTimeout(() => {
          router.push("/dashboard");
        }, 2000);
      }
    } catch (error: any) {
      toast.error(error.response?.data?.message || "Failed to change password");
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="max-w-md mx-auto">
      <h2 className="text-2xl font-bold mb-6">Change Password</h2>

      <form onSubmit={handleSubmit} className="space-y-6">
        <div>
          <label
            htmlFor="password"
            className="block text-sm font-medium text-gray-700 mb-1"
          >
            New Password
          </label>
          <input
            id="password"
            type="password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            className="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
            required
          />

          {password && (
            <div className="mt-2">
              <div className="h-2 w-full bg-gray-200 rounded-full overflow-hidden">
                <div
                  className={`h-full ${getStrengthClass()} transition-all duration-300`}
                  style={{
                    width: `${
                      (Object.values(passwordStrength).filter(Boolean).length -
                        1) *
                      20
                    }%`,
                  }}
                ></div>
              </div>

              <ul className="mt-2 text-sm space-y-1">
                <li
                  className={
                    passwordStrength.minLength
                      ? "text-green-600"
                      : "text-red-600"
                  }
                >
                  {passwordStrength.minLength ? "✓" : "✗"} At least 8 characters
                </li>
                <li
                  className={
                    passwordStrength.hasUpperCase
                      ? "text-green-600"
                      : "text-red-600"
                  }
                >
                  {passwordStrength.hasUpperCase ? "✓" : "✗"} At least one
                  uppercase letter
                </li>
                <li
                  className={
                    passwordStrength.hasLowerCase
                      ? "text-green-600"
                      : "text-red-600"
                  }
                >
                  {passwordStrength.hasLowerCase ? "✓" : "✗"} At least one
                  lowercase letter
                </li>
                <li
                  className={
                    passwordStrength.hasNumbers
                      ? "text-green-600"
                      : "text-red-600"
                  }
                >
                  {passwordStrength.hasNumbers ? "✓" : "✗"} At least one number
                </li>
                <li
                  className={
                    passwordStrength.hasSpecialChars
                      ? "text-green-600"
                      : "text-red-600"
                  }
                >
                  {passwordStrength.hasSpecialChars ? "✓" : "✗"} At least one
                  special character
                </li>
              </ul>
            </div>
          )}
        </div>

        <div className="flex items-center justify-between">
          <button
            type="button"
            onClick={() => router.push("/dashboard")}
            className="px-4 py-2 text-sm font-medium text-gray-700 bg-gray-100 border border-transparent rounded-md hover:bg-gray-200 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500"
          >
            Cancel
          </button>

          <button
            type="submit"
            disabled={loading}
            className="px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
          >
            {loading ? "Changing Password..." : "Change Password"}
          </button>
        </div>
      </form>
    </div>
  );
}
