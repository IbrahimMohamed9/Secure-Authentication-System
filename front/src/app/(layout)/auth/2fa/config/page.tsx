/* eslint-disable @typescript-eslint/no-explicit-any */
"use client";

import React, { useState, useEffect } from "react";
import { ArrowPathIcon } from "@heroicons/react/24/outline";
import AuthLayout from "@/components/AuthLayout";
import authService from "@/services/auth.service";
import api from "@/services/api";
import { toast } from "react-hot-toast";
import { TwoFactorMethodType, TwoFactorVerifyRequest } from "@/types/auth";
import {
  clearTwoFactorMethodsCache,
  getCachedTwoFactorMethods,
} from "@/utils/cacheUtils";
import Image from "next/image";
import Select from "react-select";
import countryList from "country-list";

type TwoFactorMethod = {
  method: TwoFactorMethodType;
  active: boolean;
};

export default function TwoFactorConfig() {
  const [availableMethods, setAvailableMethods] = useState<TwoFactorMethod[]>(
    []
  );
  const [loadingMethods, setLoadingMethods] = useState(true);
  const [activatingMethod, setActivatingMethod] = useState<string | null>(null);
  const [loadingTotp, setLoadingTotp] = useState(false);
  const [disablingMethod, setDisablingMethod] = useState<string | null>(null);
  const [selectedMethod, setSelectedMethod] =
    useState<TwoFactorMethodType | null>(null);
  const [qrCodeUrl, setQrCodeUrl] = useState<string | null>(null);
  const [secretKey, setSecretKey] = useState<string | null>(null);
  const [secretCopied, setSecretCopied] = useState(false);
  const [recoveryCodes, setRecoveryCodes] = useState<string[]>([]);
  const [loadingRecoveryCodes, setLoadingRecoveryCodes] = useState(false);
  const [copiedIndex, setCopiedIndex] = useState<number | null>(null);
  const [verificationCode, setVerificationCode] = useState("");
  const [phoneNumber, setPhoneNumber] = useState("");
  const [region, setRegion] = useState("BA");
  const [isMounted, setIsMounted] = useState(false);
  const [sendingCode, setSendingCode] = useState(false);

  useEffect(() => {
    setIsMounted(true);
    if (isMounted) {
      const token = localStorage.getItem("session_token");
      if (!token) {
        toast.error("You need to be logged in to configure 2FA");
        return;
      }
      refreshMethods();
    }
  }, [isMounted]);

  const refreshMethods = async () => {
    try {
      setLoadingMethods(true);
      clearTwoFactorMethodsCache();
      const { methods } = await getCachedTwoFactorMethods();

      if (methods && Array.isArray(methods)) {
        setAvailableMethods(methods as TwoFactorMethod[]);
      }
      toast.success("2FA methods refreshed");
    } catch (error: any) {
      toast.error(error.response.data.message || "Failed to load 2FA methods");
    } finally {
      setLoadingMethods(false);
    }
  };

  const handleDisableMethod = async (method: string) => {
    try {
      setDisablingMethod(method);

      const response = await api.post("/disable-method", { method });
      const data = response.data;

      if (data.status === "success") {
        toast.success(data.message || "2FA method disabled successfully");

        setTimeout(async () => {
          await refreshMethods();
          setDisablingMethod(null);
        }, 1000);
        return;
      } else {
        toast.error(data.message || "Failed to disable 2FA method");
        setDisablingMethod(null);
      }
    } catch (error: any) {
      toast.error(
        error.response.data.message || "Failed to disable 2FA method"
      );
      setDisablingMethod(null);
    }
  };

  const handleSetupMethod = async (method: TwoFactorMethodType) => {
    setSelectedMethod(method);
    setActivatingMethod(method);

    try {
      if (method === "sms") {
        setActivatingMethod(null);
        return;
      }

      if (method === "recovery_code") {
        setLoadingRecoveryCodes(true);
      }

      if (method === "totp") {
        setLoadingTotp(true);
      }

      const response = await authService.setupTwoFactor({ method });

      const data = response.data;

      if (response && response.status === "success") {
        if (method === "totp" && response.data.qr_code_url) {
          setQrCodeUrl(response.data.qr_code_url);
          if (response.data.secret) {
            setSecretKey(response.data.secret);
          }
        } else if (method === "recovery_code" && data.recovery_codes) {
          setRecoveryCodes(data.recovery_codes);
        }

        toast.success(response.message || "2FA method setup initiated");
      } else {
        toast.error(response.message || "Failed to setup 2FA method");
        setSelectedMethod(null);
      }
    } catch (error: any) {
      toast.error(error.response.data.message || "Failed to setup 2FA method");
      setSelectedMethod(null);
    } finally {
      setActivatingMethod(null);
      if (method === "recovery_code") {
        setLoadingRecoveryCodes(false);
      }
      if (method === "totp") {
        setLoadingTotp(false);
      }
    }
  };

  const handleVerifySetup = async (e: React.FormEvent) => {
    e.preventDefault();

    if (!selectedMethod || !verificationCode) return;

    const data: TwoFactorVerifyRequest = {
      code: verificationCode,
      method: selectedMethod as TwoFactorMethodType,
    };
    if (selectedMethod === "sms") {
      if (!phoneNumber || !region) {
        toast.error("Please enter your phone number and region");
        return;
      }
      data.phone_number = phoneNumber;
      data.region = region;
    }
    try {
      const response = await authService.validateOTP(data);

      if (response.status === "success") {
        toast.success("2FA method activated successfully");

        setAvailableMethods((prev) =>
          prev.map((m) =>
            m.method === selectedMethod ? { ...m, active: true } : m
          )
        );

        setVerificationCode("");
        setPhoneNumber("");
        setRegion("BA");

        setTimeout(() => {
          setQrCodeUrl(null);
          setRecoveryCodes([]);
          setSelectedMethod(null);
          setSecretKey(null);
          setSecretCopied(false);
        }, 1000);

        refreshMethods();
      } else {
        toast.error(response.message || "Invalid verification code");
      }
    } catch (error: any) {
      toast.error(error.response.data.message || "Failed to verify 2FA setup");
    }
  };

  const getMethodName = (method: string): string => {
    switch (method) {
      case "email":
        return "Email";
      case "sms":
        return "SMS";
      case "totp":
        return "Authenticator App";
      case "recovery_code":
        return "Recovery Codes";
      default:
        return method;
    }
  };

  const renderSetupContent = () => {
    if (!selectedMethod) return null;

    switch (selectedMethod) {
      case "totp":
        return (
          <div className="mt-6 p-4 border rounded-md">
            <h3 className="text-lg font-medium mb-4">
              Set up Authenticator App
            </h3>
            {loadingTotp ? (
              <div className="flex flex-col items-center mb-4">
                <div className="flex items-center justify-center">
                  <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-indigo-600 mb-4"></div>
                </div>
                <p className="text-gray-600">Generating QR code...</p>
              </div>
            ) : qrCodeUrl ? (
              <div className="flex flex-col items-center mb-4">
                <p className="mb-2">
                  Scan this QR code with your authenticator app
                </p>
                <Image
                  src={qrCodeUrl}
                  alt="QR Code"
                  width={192}
                  height={192}
                  className="mb-4"
                />
                {secretKey && (
                  <div className="w-full max-w-md">
                    <p className="text-sm mb-1 text-gray-700">
                      Secret key (for manual entry):
                    </p>
                    <div className="flex items-center mb-4">
                      <input
                        type="text"
                        value={secretKey}
                        readOnly
                        className="flex-grow px-3 py-2 border border-gray-300 rounded-l-md bg-gray-50 text-sm font-mono"
                      />
                      <button
                        type="button"
                        onClick={() => {
                          navigator.clipboard.writeText(secretKey);
                          setSecretCopied(true);
                          setTimeout(() => setSecretCopied(false), 2000);
                        }}
                        className="px-3 py-2 bg-gray-200 hover:bg-gray-300 rounded-r-md border border-l-0 border-gray-300"
                      >
                        {secretCopied ? (
                          <span className="text-green-600">✓ Copied</span>
                        ) : (
                          <span>Copy</span>
                        )}
                      </button>
                    </div>
                  </div>
                )}
              </div>
            ) : null}
            <form onSubmit={handleVerifySetup}>
              <div className="mb-4">
                <label
                  htmlFor="code"
                  className="block text-sm font-medium text-gray-700 mb-1"
                >
                  Verification Code
                </label>
                <input
                  id="code"
                  type="text"
                  value={verificationCode}
                  onChange={(e) => setVerificationCode(e.target.value)}
                  className="w-full px-3 py-2 border border-gray-300 rounded-md"
                  placeholder="Enter the 6-digit code"
                  required
                />
              </div>
              <button
                type="submit"
                className="w-full bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700"
              >
                Verify and Activate
              </button>
            </form>
          </div>
        );

      case "sms":
        return (
          <div className="mt-6 p-4 border rounded-md">
            <h3 className="text-lg font-medium mb-4">
              Set up SMS Authentication
            </h3>
            <div className="mb-4">
              <label
                htmlFor="region"
                className="block text-sm font-medium text-gray-700 mb-1"
              >
                Region
              </label>
              <div className="mb-4">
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
                  onChange={(
                    selectedOption: { value: string; label: string } | null
                  ) => {
                    setRegion(selectedOption?.value || "BA");
                  }}
                  className="basic-single"
                  classNamePrefix="select"
                  placeholder="Select country"
                  defaultValue={{
                    value: "BA",
                    label: "Bosnia and Herzegovina",
                  }}
                />
              </div>

              <label
                htmlFor="phone"
                className="block text-sm font-medium text-gray-700 mb-1"
              >
                Phone Number
              </label>
              <input
                id="phone"
                type="tel"
                value={phoneNumber}
                onChange={(e) => setPhoneNumber(e.target.value)}
                className="w-full px-3 py-2 border border-gray-300 rounded-md mb-4"
                placeholder="Enter phone number without country code"
                required
              />
              <button
                onClick={async () => {
                  if (phoneNumber.trim()) {
                    setSendingCode(true);
                    try {
                      const response = await authService.setupTwoFactor({
                        method: "sms",
                        phone_number: phoneNumber,
                        region: region,
                      });

                      if (response && response.status === "success") {
                        toast.success(
                          response.message ||
                            "Verification code sent to your phone"
                        );
                      } else {
                        toast.error(
                          response.message || "Failed to send verification code"
                        );
                      }
                    } catch (e: any) {
                      toast.error(
                        e.response.data.message ||
                          "Failed to send verification code"
                      );
                    } finally {
                      setSendingCode(false);
                    }
                  } else {
                    toast.error("Please enter a valid phone number");
                  }
                }}
                disabled={sendingCode}
                className={`w-full py-2 px-4 rounded-md mb-4 ${
                  sendingCode
                    ? "bg-gray-300 text-gray-500 cursor-not-allowed"
                    : "bg-gray-200 text-gray-800 hover:bg-gray-300"
                }`}
              >
                {sendingCode ? (
                  <span className="flex items-center justify-center">
                    <svg
                      className="animate-spin -ml-1 mr-2 h-4 w-4 text-gray-500"
                      xmlns="http://www.w3.org/2000/svg"
                      fill="none"
                      viewBox="0 0 24 24"
                    >
                      <circle
                        className="opacity-25"
                        cx="12"
                        cy="12"
                        r="10"
                        stroke="currentColor"
                        strokeWidth="4"
                      ></circle>
                      <path
                        className="opacity-75"
                        fill="currentColor"
                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                      ></path>
                    </svg>
                    Sending Code...
                  </span>
                ) : (
                  "Send Code"
                )}
              </button>
            </div>
            <form onSubmit={handleVerifySetup}>
              <div className="mb-4">
                <label
                  htmlFor="code"
                  className="block text-sm font-medium text-gray-700 mb-1"
                >
                  Verification Code
                </label>
                <input
                  id="code"
                  type="text"
                  value={verificationCode}
                  onChange={(e) => setVerificationCode(e.target.value)}
                  className="w-full px-3 py-2 border border-gray-300 rounded-md"
                  placeholder="Enter the code sent to your phone"
                  required
                />
              </div>
              <button
                type="submit"
                className="w-full bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700"
              >
                Verify and Activate
              </button>
            </form>
          </div>
        );

      case "email":
        return (
          <div className="mt-6 p-4 border rounded-md">
            <h3 className="text-lg font-medium mb-4">
              Set up Email Authentication
            </h3>
            <p className="mb-4">
              A verification code will be sent to your registered email address.
            </p>
            <button
              onClick={async () => {
                setSendingCode(true);
                try {
                  const response = await authService.setupTwoFactor({
                    method: "email",
                  });
                  const data = response.data;
                  if (data && data.status === "success") {
                    toast.success(
                      data.message || "Verification code sent to your email"
                    );
                  } else {
                    toast.error(
                      data?.message || "Failed to send verification code"
                    );
                  }
                } catch (e: any) {
                  toast.error(
                    e.response.data.message ||
                      "Failed to send verification code"
                  );
                } finally {
                  setSendingCode(false);
                }
              }}
              disabled={sendingCode}
              className={`w-full py-2 px-4 rounded-md mb-4 ${
                sendingCode
                  ? "bg-gray-300 text-gray-500 cursor-not-allowed"
                  : "bg-gray-200 text-gray-800 hover:bg-gray-300"
              }`}
            >
              {sendingCode ? (
                <span className="flex items-center justify-center">
                  <svg
                    className="animate-spin -ml-1 mr-2 h-4 w-4 text-gray-500"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                  >
                    <circle
                      className="opacity-25"
                      cx="12"
                      cy="12"
                      r="10"
                      stroke="currentColor"
                      strokeWidth="4"
                    ></circle>
                    <path
                      className="opacity-75"
                      fill="currentColor"
                      d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                    ></path>
                  </svg>
                  Sending Code...
                </span>
              ) : (
                "Send Code"
              )}
            </button>
            <form onSubmit={handleVerifySetup}>
              <div className="mb-4">
                <label
                  htmlFor="code"
                  className="block text-sm font-medium text-gray-700 mb-1"
                >
                  Verification Code
                </label>
                <input
                  id="code"
                  type="text"
                  value={verificationCode}
                  onChange={(e) => setVerificationCode(e.target.value)}
                  className="w-full px-3 py-2 border border-gray-300 rounded-md"
                  placeholder="Enter the code sent to your email"
                  required
                />
              </div>
              <button
                type="submit"
                className="w-full bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700"
              >
                Verify and Activate
              </button>
            </form>
          </div>
        );

      case "recovery_code":
        return (
          <div className="mt-6 p-4 border rounded-md">
            <h3 className="text-lg font-medium mb-4">Recovery Codes</h3>
            {loadingRecoveryCodes ? (
              <div className="flex justify-center items-center py-8">
                <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
              </div>
            ) : recoveryCodes.length > 0 ? (
              <>
                <p className="mb-2 text-red-600 font-medium">
                  Save these recovery codes in a secure location. They will only
                  be shown once!
                </p>
                <div className="bg-gray-100 p-3 rounded-md mb-4">
                  <ul className="grid grid-cols-2 gap-2">
                    {recoveryCodes.map((code, index) => (
                      <li
                        key={index}
                        className="font-mono text-sm flex items-center justify-between p-1"
                      >
                        <span>{code}</span>
                        <button
                          onClick={() => {
                            navigator.clipboard.writeText(code);
                            setCopiedIndex(index);
                            setTimeout(() => setCopiedIndex(null), 2000);
                          }}
                          className="text-xs text-gray-500 hover:text-indigo-600 ml-2"
                        >
                          {copiedIndex === index ? "Copied!" : "Copy"}
                        </button>
                      </li>
                    ))}
                  </ul>
                </div>
                <div className="flex flex-col space-y-2">
                  <button
                    onClick={() => {
                      navigator.clipboard.writeText(recoveryCodes.join("\n"));
                      toast.success("All recovery codes copied to clipboard");
                    }}
                    className="w-full bg-gray-200 text-gray-800 py-2 px-4 rounded-md hover:bg-gray-300"
                  >
                    Copy All Codes
                  </button>
                  <button
                    onClick={() => {
                      setSelectedMethod(null);
                      setRecoveryCodes([]);
                      refreshMethods();
                    }}
                    className="w-full bg-indigo-600 text-white py-2 px-4 rounded-md hover:bg-indigo-700"
                  >
                    I&apos;ve Saved My Recovery Codes
                  </button>
                </div>
              </>
            ) : (
              <p>No recovery codes available.</p>
            )}
          </div>
        );

      default:
        return null;
    }
  };

  return (
    <AuthLayout
      title="Two-Factor Authentication Settings"
      subtitle="Manage your 2FA methods for enhanced account security"
    >
      <div className="space-y-8">
        {/* Available 2FA Methods Container */}
        <div className="bg-white p-6 rounded-lg shadow-sm border">
          <div className="flex justify-between items-center mb-4">
            <h2 className="text-xl font-semibold">2FA Methods</h2>
            <button
              onClick={refreshMethods}
              className="flex items-center gap-1 px-3 py-1.5 text-sm bg-gray-100 hover:bg-gray-200 rounded-md transition-colors"
              disabled={loadingMethods}
            >
              <ArrowPathIcon
                className={`h-4 w-4 ${loadingMethods ? "animate-spin" : ""}`}
              />
              Refresh
            </button>
          </div>

          {loadingMethods ? (
            <div className="flex justify-center items-center py-8">
              <div className="animate-spin rounded-full h-8 w-8 border-b-2 border-indigo-600"></div>
            </div>
          ) : (
            <div className="space-y-4">
              {["email", "sms", "totp", "recovery_code"].map((method) => {
                const methodObj = availableMethods.find(
                  (m) => m.method === method
                );
                const isActive = methodObj?.active || false;
                const isDisabling = disablingMethod === method;
                const isActivating = activatingMethod === method;
                const isLoading = isDisabling || isActivating;

                return (
                  <div
                    key={method}
                    className="flex items-center justify-between p-3 border rounded-md"
                  >
                    <div>
                      <h3 className="font-medium">{getMethodName(method)}</h3>
                      <p className="text-sm text-gray-500">
                        {isActive ? "Active" : "Inactive"}
                      </p>
                    </div>
                    <div>
                      {isActive ? (
                        <button
                          onClick={() => handleDisableMethod(method)}
                          disabled={
                            isLoading ||
                            availableMethods.filter((m) => m.active).length <= 1
                          }
                          className={`px-4 py-2 rounded-md ${
                            isDisabling
                              ? disablingMethod === method
                                ? "bg-green-500 text-white"
                                : "bg-gray-300 text-gray-500"
                              : "bg-red-100 text-red-700 hover:bg-red-200"
                          }`}
                        >
                          {isDisabling ? "Disabling..." : "Disable"}
                        </button>
                      ) : (
                        <button
                          onClick={() =>
                            handleSetupMethod(method as TwoFactorMethodType)
                          }
                          disabled={
                            isLoading ||
                            availableMethods.filter((m) => m.active).length ===
                              0
                          }
                          className={`px-4 py-2 rounded-md ${
                            isLoading
                              ? "bg-gray-300 text-gray-500"
                              : "bg-green-100 text-green-700 hover:bg-green-200"
                          }`}
                        >
                          {isActivating ? "Setting up..." : "Enable"}
                        </button>
                      )}
                    </div>
                  </div>
                );
              })}
            </div>
          )}
        </div>

        {selectedMethod && renderSetupContent()}
      </div>
    </AuthLayout>
  );
}
