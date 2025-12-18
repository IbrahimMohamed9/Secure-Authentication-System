/* eslint-disable @typescript-eslint/no-explicit-any */
"use client";

import React, { useState, useEffect } from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { useAuth } from "@/context/AuthContext";
import { useToken } from "@/context/TokenContext";
import AuthLayout from "@/components/AuthLayout";
import authService from "@/services/auth.service";
import dynamic from "next/dynamic";
import countryList from "country-list";
import { TwoFactorVerifyRequest } from "@/types/auth";
import toast from "react-hot-toast";

const Select = dynamic(() => import("react-select"), { ssr: false });

type TwoFactorMethod = {
  id: number;
  method: "sms" | "totp" | "email" | "recovery_code";
  active: boolean;
  created_at: string;
};

export default function TwoFactorAuth() {
  const [code, setCode] = useState("");
  const [method, setMethod] = useState<
    "sms" | "totp" | "email" | "recovery_code"
  >("email");
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(false);
  const [requestingCode, setRequestingCode] = useState(false);
  const [availableMethods, setAvailableMethods] = useState<TwoFactorMethod[]>(
    []
  );
  const [loadingMethods, setLoadingMethods] = useState(true);
  const [phoneNumber, setPhoneNumber] = useState("");
  const [region, setRegion] = useState("BA");

  const router = useRouter();
  const { requestOTP, validateOTP } = useAuth();
  const { setToken } = useToken();

  const initialRequestMade = React.useRef(false);

  useEffect(() => {
    if (initialRequestMade.current) return;

    const fetchMethods = async () => {
      try {
        const pendingAuth = sessionStorage.getItem("pendingAuth");
        if (!pendingAuth) {
          setError(
            "No authentication in progress. You may need to log in first."
          );
          setLoadingMethods(false);
          return;
        }

        setLoadingMethods(true);
        setMethod("email");

        try {
          const methods = await authService.getTwoFactorMethods();

          if (methods && Array.isArray(methods)) {
            setAvailableMethods(methods as TwoFactorMethod[]);

            if (methods.length > 0) {
              const defaultMethod = methods[0].method;
              setMethod(defaultMethod as typeof method);
            }
          }
        } catch (error: any) {
          toast.error(error.response.data.message || "Failed to load 2FA methods");
        }
      } catch (error: any) {
        toast.error(error.response.data.message || "Failed to set up authentication. Please try again.");
      } finally {
        setLoadingMethods(false);
      }
    };

    fetchMethods();
  }, []);

  const requestCode = async (selectedMethod: typeof method) => {
    setRequestingCode(true);
    setError("");

    try {
      await requestOTP(selectedMethod);
      setMethod(selectedMethod);
    } catch (err: any) {
      setError(
        err.response?.data?.message ||
          `Failed to send verification code via ${selectedMethod}`
      );
    } finally {
      setRequestingCode(false);
    }
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError("");

    const data: TwoFactorVerifyRequest = {
      method,
      code,
    };
    if (method === "sms") {
      data.phone_number = phoneNumber;
      data.region = region;
    }

    try {
      const response = await validateOTP(data);

      if (response && response.session_token) {
        setToken(
          response.session_token,
          response.token_type,
          response.user?.id
        );

        await new Promise((resolve) => setTimeout(resolve, 2000));
      }

      sessionStorage.removeItem("pendingAuth");
      router.push("/");
    } catch (err: any) {
      setError(
        err.response?.data?.message ||
          "Invalid verification code. Please try again."
      );
    } finally {
      setLoading(false);
    }
  };

  return (
    <AuthLayout
      title="Two-Factor Authentication"
      subtitle="Please enter the verification code to complete your login"
    >
      {error && (
        <div className="p-3 text-sm text-red-700 bg-red-100 rounded-md">
          {error}
        </div>
      )}

      <form onSubmit={handleSubmit} className="mt-8 space-y-6">
        <div>
          <label
            htmlFor="method"
            className="block text-sm font-medium text-gray-700"
          >
            Verification Method
          </label>
          {loadingMethods ? (
            <div className="w-full px-3 py-2 mt-1 text-gray-500 border border-gray-300 rounded-md">
              Loading authentication methods...
            </div>
          ) : (
            <select
              id="method"
              value={method}
              onChange={(e) => {
                const newMethod = e.target.value as typeof method;
                setMethod(newMethod);
                requestCode(newMethod);
              }}
              disabled={requestingCode || availableMethods.length === 0}
              className="w-full px-3 py-2 mt-1 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
            >
              {availableMethods.length === 0 ? (
                <>
                  <option key="email-default" value="email">
                    Email
                  </option>
                  <option key="sms-default" value="sms">
                    SMS
                  </option>
                  <option key="totp-default" value="totp">
                    Authenticator App
                  </option>
                </>
              ) : (
                availableMethods
                  .filter(
                    (m) =>
                      !(
                        m.method === "recovery_code" &&
                        availableMethods.length === 1
                      )
                  )
                  .map((m) => {
                    let methodName = "";
                    switch (m.method) {
                      case "email":
                        methodName = "Email";
                        break;
                      case "sms":
                        methodName = "SMS";
                        break;
                      case "totp":
                        methodName = "Authenticator App";
                        break;
                      case "recovery_code":
                        methodName = "Recovery Code";
                        break;
                    }

                    return (
                      <option key={m.method} value={m.method}>
                        {methodName}
                      </option>
                    );
                  })
              )}
            </select>
          )}
        </div>

        {method === "sms" && (
          <div className="space-y-4">
            <div>
              <label
                htmlFor="region"
                className="block text-sm font-medium text-gray-700"
              >
                Region
              </label>
              {typeof window !== "undefined" && (
                <Select
                  id="region"
                  name="region"
                  options={countryList
                    .getData()
                    .map((country: { code: string; name: string }) => ({
                      value: country.code,
                      label: country.name,
                    }))}
                  value={{
                    value: region,
                    label:
                      countryList.getName(region) || "Bosnia and Herzegovina",
                  }}
                  onChange={(selectedOption) => {
                    if (
                      selectedOption &&
                      typeof selectedOption === "object" &&
                      "value" in selectedOption
                    ) {
                      setRegion(selectedOption.value as string);
                    }
                  }}
                  className="basic-single"
                  classNamePrefix="select"
                  placeholder="Select country"
                  instanceId={`region-select-${Math.random()
                    .toString(36)
                    .substr(2, 9)}`}
                  defaultValue={{
                    value: "BA",
                    label: "Bosnia and Herzegovina",
                  }}
                />
              )}
              <p className="mt-1 text-xs text-gray-500">
                Select your country/region
              </p>
            </div>

            <div>
              <label
                htmlFor="phoneNumber"
                className="block text-sm font-medium text-gray-700"
              >
                Phone Number
              </label>
              <input
                id="phoneNumber"
                name="phoneNumber"
                type="tel"
                value={phoneNumber}
                onChange={(e) => setPhoneNumber(e.target.value)}
                className="w-full px-3 py-2 mt-1 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                placeholder="Enter your phone number"
              />
              <p className="mt-1 text-xs text-gray-500">
                We&apos;ll send a verification code to this number
              </p>
            </div>
          </div>
        )}

        <div>
          <label
            htmlFor="code"
            className="block text-sm font-medium text-gray-700"
          >
            Verification Code
          </label>
          <input
            id="code"
            name="code"
            type="text"
            required
            value={code}
            onChange={(e) => setCode(e.target.value)}
            className="w-full px-3 py-2 mt-1 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
            placeholder="Enter verification code"
          />
        </div>

        <div className="flex items-center justify-between">
          <button
            type="button"
            onClick={() => requestCode(method)}
            disabled={requestingCode}
            className="text-sm font-medium text-indigo-600 hover:text-indigo-500"
          >
            {requestingCode ? "Sending..." : "Resend Code"}
          </button>
        </div>

        <div>
          <button
            type="submit"
            disabled={loading || !code}
            className="w-full px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
          >
            {loading ? "Verifying..." : "Verify"}
          </button>
        </div>

        <div className="text-center">
          <Link
            href="/auth/login"
            className="text-sm text-indigo-600 hover:text-indigo-500"
            onClick={() => sessionStorage.removeItem("pendingAuth")}
          >
            Cancel and return to login
          </Link>
        </div>
      </form>
    </AuthLayout>
  );
}
