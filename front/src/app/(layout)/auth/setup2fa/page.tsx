/* eslint-disable @typescript-eslint/no-explicit-any */
"use client";

import { useState, useEffect, Suspense } from "react";
import { useRouter } from "next/navigation";
import { useAuth } from "@/context/AuthContext";
import AuthLayout from "@/components/AuthLayout";
import { AxiosError } from "axios";
import Image from "next/image";
import api from "@/services/api";
import { ClipboardIcon, CheckIcon } from "@heroicons/react/24/outline";
import dynamic from "next/dynamic";
import countryList from "country-list";
import authServiceInstance from "@/services/auth.service";
import { TwoFactorMethodType, TwoFactorVerifyRequest } from "@/types/auth";
import { useToken } from "@/context/TokenContext";
import toast from "react-hot-toast";

const Select = dynamic(() => import("react-select"), {
  ssr: false,
  loading: () => null,
});

export default function Setup2FA() {
  const [method, setMethod] = useState<string>("sms");
  const [phoneNumber, setPhoneNumber] = useState<string>("");
  const [region, setRegion] = useState<string>("BA");
  const [code, setCode] = useState<string>("");
  const [step, setStep] = useState<"select" | "verify">("select");
  const [loading, setLoading] = useState<boolean>(false);
  const [error, setError] = useState<string>("");
  const [success, setSuccess] = useState<string>("");
  const [qrCodeUrl, setQrCodeUrl] = useState<string>("");
  const [secret, setSecret] = useState<string>("");
  const [copied, setCopied] = useState<{ secret: boolean }>({
    secret: false,
  });
  const [userEmail, setUserEmail] = useState<string>("");

  const { setToken } = useToken();
  const { user } = useAuth();
  const router = useRouter();

  useEffect(() => {
    if (user && user.phone_number) {
      setPhoneNumber(user.phone_number);
    }

    if (user && user.email) {
      setUserEmail(user.email);
    } else {
      try {
        const storedUser = localStorage.getItem("user");
        if (storedUser) {
          const userData = JSON.parse(storedUser);
          if (userData && userData.email) {
            setUserEmail(userData.email);
          }
        }
      } catch (e: any) {
        toast.error(e?.response?.data?.message || "Error parsing stored user:");
      }
    }
  }, [user]);

  const handleMethodChange = (e: React.ChangeEvent<HTMLSelectElement>) => {
    setMethod(e.target.value);
  };

  const handleSetup = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError("");

    if (method === "sms" && !phoneNumber) {
      setError("Please enter your phone number");
      setLoading(false);
      return;
    }

    try {
      const requestData = {
        method,
        ...(method === "sms" ? { phone_number: phoneNumber, region } : {}),
      };

      const response = await api.post("/setup-2fa", requestData);

      if (response.data.status === "success") {
        setStep("verify");

        if (method === "totp" && response.data.data) {
          if (response.data.data.qr_code_url) {
            setQrCodeUrl(response.data.data.qr_code_url);
          }
          if (response.data.data.secret) {
            setSecret(response.data.data.secret);
          }
        }
        setSuccess(
          "Verification code has been sent. Please verify to complete setup."
        );
      } else {
        setError(response.data.message || "Failed to set up 2FA");
      }
    } catch (err) {
      const axiosError = err as AxiosError<{ message?: string }>;
      setError(
        axiosError.response?.data?.message ||
          "An error occurred during 2FA setup"
      );
    } finally {
      setLoading(false);
    }
  };

  const handleGoBack = () => {
    setStep("select");
    setError("");
    setSuccess("");
    setCode("");
  };

  const handleVerify = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError("");

    const data: TwoFactorVerifyRequest = {
      method: method as TwoFactorMethodType,
      code,
    };
    if (method === "sms") {
      data.phone_number = phoneNumber;
      data.region = region;
    }

    try {
      const response = await authServiceInstance.validateOTP(data);

      if (response.status === "success") {
        setSuccess("Two-factor authentication has been successfully set up!");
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
      } else {
        setError(response.message || "Failed to verify 2FA code");
      }
    } catch (err) {
      const axiosError = err as AxiosError<{ message?: string }>;
      setError(
        axiosError.response?.data?.message ||
          "An error occurred during 2FA verification"
      );
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    const token = localStorage.getItem("session_token");
    if (!token) {
      setError("You need to be logged in to set up 2FA");
    }
  }, []);

  return (
    <AuthLayout
      title="Set Up Two-Factor Authentication"
      subtitle="Enhance your account security with 2FA"
    >
      {error && (
        <div className="p-3 mb-4 text-sm text-red-700 bg-red-100 rounded-md">
          {error}
        </div>
      )}

      {success && (
        <div className="p-3 mb-4 text-sm text-green-700 bg-green-100 rounded-md">
          {success}
        </div>
      )}

      {step === "select" ? (
        <form onSubmit={handleSetup} className="space-y-6">
          <div>
            <label
              htmlFor="method"
              className="block text-sm font-medium text-gray-700"
            >
              Authentication Method
            </label>
            <select
              id="method"
              name="method"
              value={method}
              onChange={handleMethodChange}
              className="w-full px-3 py-2 mt-1 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
            >
              <option value="sms">SMS</option>
              <option value="totp">Authenticator App (TOTP)</option>
              <option value="email">Email</option>
            </select>
            <p className="mt-1 text-xs text-gray-500">
              Choose the method you prefer for two-factor authentication
            </p>
          </div>

          {/* Only show phone number field for SMS method */}
          {method === "sms" && (
            <div className="space-y-4">
              <div>
                <label
                  htmlFor="region"
                  className="block text-sm font-medium text-gray-700 mb-1"
                >
                  Region
                </label>
                <Suspense fallback={null}>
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
                      } else {
                        setRegion("BA");
                      }
                    }}
                    className="basic-single"
                    classNamePrefix="select"
                    placeholder="Select country"
                    instanceId="region-select"
                    defaultValue={{
                      value: "BA",
                      label: "Bosnia and Herzegovina",
                    }}
                  />
                </Suspense>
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
                  type="tel"
                  id="phoneNumber"
                  value={phoneNumber}
                  onChange={(e) => setPhoneNumber(e.target.value)}
                  className="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
                  placeholder="Enter your phone number"
                  required
                />
                <p className="mt-1 text-xs text-gray-500">
                  We&apos;ll send a verification code to this number
                </p>
              </div>
            </div>
          )}

          {/* Information about each method */}
          {method === "email" && (
            <div className="p-3 bg-blue-50 rounded-md">
              <p className="text-sm text-blue-700">
                A verification code will be sent to your email address:{" "}
                <span className="font-medium">{userEmail || user?.email}</span>
              </p>
            </div>
          )}

          {method === "totp" && (
            <div className="p-3 bg-blue-50 rounded-md">
              <p className="text-sm text-blue-700">
                You&apos;ll need to install an authenticator app like Google
                Authenticator, Microsoft Authenticator, or Authy on your mobile
                device.
              </p>
            </div>
          )}

          <div>
            <button
              type="submit"
              disabled={loading}
              className="w-full px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
            >
              {loading ? "Setting Up..." : "Set Up 2FA"}
            </button>
          </div>
        </form>
      ) : (
        <form onSubmit={handleVerify} className="space-y-6">
          {method === "totp" && qrCodeUrl && (
            <div className="flex flex-col items-center mb-4">
              <p className="mb-2 text-sm text-gray-700">
                Scan this QR code with your authenticator app:
              </p>
              <Image
                src={qrCodeUrl}
                alt="QR Code"
                width={200}
                height={200}
                className="w-48 h-48"
              />
              {secret && (
                <div className="mt-4 w-full">
                  <p className="text-sm text-gray-700 mb-1">
                    Or enter this secret key manually:
                  </p>
                  <div className="flex items-center">
                    <input
                      type="text"
                      readOnly
                      value={secret}
                      className="flex-1 px-3 py-2 border border-gray-300 rounded-l-md bg-gray-50 text-sm"
                    />
                    <button
                      type="button"
                      onClick={() => {
                        navigator.clipboard.writeText(secret);
                        setCopied({ ...copied, secret: true });
                        setTimeout(
                          () => setCopied({ ...copied, secret: false }),
                          2000
                        );
                      }}
                      className="inline-flex items-center px-3 py-2 border border-l-0 border-gray-300 rounded-r-md bg-gray-50 text-gray-700 hover:bg-gray-100"
                    >
                      {copied.secret ? (
                        <CheckIcon className="h-5 w-5 text-green-600" />
                      ) : (
                        <ClipboardIcon className="h-5 w-5" />
                      )}
                    </button>
                  </div>
                </div>
              )}
            </div>
          )}

          <div className="mb-4">
            <p className="text-sm font-medium text-gray-700 mb-2">
              Selected Method:{" "}
              <span className="font-semibold">
                {method === "sms"
                  ? "SMS"
                  : method === "email"
                  ? "Email"
                  : "Authenticator App"}
              </span>
            </p>
            <p className="text-xs text-gray-500">
              {method === "sms"
                ? `A verification code has been sent to your phone number: ${phoneNumber}`
                : method === "email"
                ? `A verification code has been sent to your email address: ${
                    userEmail || user?.email
                  }`
                : "Please enter the code from your authenticator app"}
            </p>
          </div>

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
              value={code}
              onChange={(e) => setCode(e.target.value)}
              className="w-full px-3 py-2 mt-1 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500"
              placeholder="Enter verification code"
              required
            />
            <p className="mt-1 text-xs text-gray-500">
              {method === "sms"
                ? "Enter the code sent to your phone"
                : method === "email"
                ? "Enter the code sent to your email"
                : "Enter the code from your authenticator app"}
            </p>
          </div>

          <div className="space-y-3">
            <button
              type="submit"
              disabled={loading}
              className="w-full px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
            >
              {loading ? "Verifying..." : "Verify Code"}
            </button>

            <button
              type="button"
              onClick={handleGoBack}
              disabled={loading}
              className="w-full px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
            >
              Go Back to Method Selection
            </button>
          </div>
        </form>
      )}
    </AuthLayout>
  );
}
