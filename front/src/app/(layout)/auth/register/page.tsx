/* eslint-disable @typescript-eslint/no-unused-vars */
/* eslint-disable @typescript-eslint/no-explicit-any */
"use client";

import { useState } from "react";
import { useRouter } from "next/navigation";
import Link from "next/link";
import { useAuth } from "@/context/AuthContext";
import AuthLayout from "@/components/AuthLayout";
import Select from "react-select";
import countryList from "country-list";
import GoogleButton from "@/components/GoogleButton";
import googleAuthService from "@/services/google-auth.service";

export default function Register() {
  const [formData, setFormData] = useState({
    name: "",
    surname: "",
    email: "",
    username: "",
    password: "",
    phoneNumber: "",
    region: "BA",
  });
  const [error, setError] = useState("");
  const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
  const [success, setSuccess] = useState("");
  const [loading, setLoading] = useState(false);
  const router = useRouter();
  const { register } = useAuth();

  const handleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const { name, value } = e.target;
    setFormData((prev) => ({
      ...prev,
      [name]: value,
    }));
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);
    setError("");
    setFieldErrors({});
    setSuccess("");

    try {
      const response = await register(formData);

      if (response.data && response.data.userId && response.data.email) {
        localStorage.setItem(
          "pendingVerification",
          JSON.stringify({
            userId: response.data.userId,
            email: response.data.email,
          })
        );
      }

      setSuccess(
        "Registration successful! Please check your email to verify your account."
      );

      setFormData({
        name: "",
        surname: "",
        email: "",
        username: "",
        password: "",
        phoneNumber: "",
        region: "BA",
      });

      setTimeout(() => {
        router.push("/auth/login");
      }, 1000);
    } catch (err: any) {
      if (err.response && err.response.data) {
        const responseData = err.response.data;

        if (responseData.status === "error" && responseData.errors) {
          setFieldErrors(responseData.errors);
          setError("Please correct the errors below.");
        } else {
          setError(
            responseData.message ||
              err.message ||
              "An error occurred during registration."
          );
        }
      } else {
        setError(err.message || "An error occurred during registration.");
      }
    } finally {
      setLoading(false);
    }
  };

  return (
    <AuthLayout title="Create an Account" subtitle="Sign up to get started">
      {error && (
        <div className="p-3 text-sm text-red-700 bg-red-100 rounded-md">
          {error}
        </div>
      )}

      {success && (
        <div className="p-3 text-sm text-green-700 bg-green-100 rounded-md">
          {success}
        </div>
      )}

      <form onSubmit={handleSubmit} className="mt-8 space-y-6">
        <div className="grid grid-cols-2 gap-4">
          <div>
            <label
              htmlFor="name"
              className="block text-sm font-medium text-gray-700"
            >
              First Name
            </label>
            <input
              id="name"
              name="name"
              type="text"
              required
              value={formData.name}
              onChange={handleChange}
              className={`w-full px-3 py-2 mt-1 border ${
                fieldErrors.name ? "border-red-500" : "border-gray-300"
              } rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500`}
            />
            {fieldErrors.name && (
              <p className="mt-1 text-sm text-red-600">{fieldErrors.name}</p>
            )}
          </div>
          <div>
            <label
              htmlFor="surname"
              className="block text-sm font-medium text-gray-700"
            >
              Last Name
            </label>
            <input
              id="surname"
              name="surname"
              type="text"
              required
              value={formData.surname}
              onChange={handleChange}
              className={`w-full px-3 py-2 mt-1 border ${
                fieldErrors.surname ? "border-red-500" : "border-gray-300"
              } rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500`}
            />
            {fieldErrors.surname && (
              <p className="mt-1 text-sm text-red-600">{fieldErrors.surname}</p>
            )}
          </div>
        </div>

        <div className="grid grid-cols-2 gap-4">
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
              required
              value={formData.email}
              onChange={handleChange}
              className={`w-full px-3 py-2 mt-1 border ${
                fieldErrors.email ? "border-red-500" : "border-gray-300"
              } rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500`}
            />
            {fieldErrors.email && (
              <p className="mt-1 text-sm text-red-600">{fieldErrors.email}</p>
            )}
          </div>
          <div>
            <label
              htmlFor="username"
              className="block text-sm font-medium text-gray-700"
            >
              Username
            </label>
            <input
              id="username"
              name="username"
              type="text"
              required
              value={formData.username}
              onChange={handleChange}
              className={`w-full px-3 py-2 mt-1 border ${
                fieldErrors.username ? "border-red-500" : "border-gray-300"
              } rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500`}
            />
            {fieldErrors.username && (
              <p className="mt-1 text-sm text-red-600">
                {fieldErrors.username}
              </p>
            )}
          </div>
        </div>

        <div>
          <label
            htmlFor="password"
            className="block text-sm font-medium text-gray-700"
          >
            Password
          </label>
          <input
            id="password"
            name="password"
            type="password"
            required
            value={formData.password}
            onChange={handleChange}
            className={`w-full px-3 py-2 mt-1 border ${
              fieldErrors.password ? "border-red-500" : "border-gray-300"
            } rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500`}
          />
          {fieldErrors.password && (
            <p className="mt-1 text-sm text-red-600">{fieldErrors.password}</p>
          )}
        </div>

        <div className="grid grid-cols-2 gap-4">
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
              required
              value={formData.phoneNumber}
              onChange={handleChange}
              className={`w-full px-3 py-2 mt-1 border ${
                fieldErrors.phoneNumber ? "border-red-500" : "border-gray-300"
              } rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500`}
              placeholder="Enter phone number"
            />
            {fieldErrors.phoneNumber && (
              <p className="mt-1 text-sm text-red-600">
                {fieldErrors.phoneNumber}
              </p>
            )}
          </div>
          <div>
            <label
              htmlFor="region"
              className="block text-sm font-medium text-gray-700"
            >
              Region
            </label>
            <div
              className={
                fieldErrors.region ? "border border-red-500 rounded-md" : ""
              }
            >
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
                  value: formData.region,
                  label:
                    countryList.getName(formData.region) ||
                    "Bosnia and Herzegovina",
                }}
                onChange={(
                  selectedOption: { value: string; label: string } | null
                ) => {
                  setFormData((prev) => ({
                    ...prev,
                    region: selectedOption?.value || "BA",
                  }));
                }}
                className="basic-single"
                classNamePrefix="select"
                placeholder="Select country"
                defaultValue={{ value: "BA", label: "Bosnia and Herzegovina" }}
              />
              {fieldErrors.region && (
                <p className="mt-1 text-sm text-red-600">
                  {fieldErrors.region}
                </p>
              )}
            </div>
          </div>
        </div>

        <div>
          <button
            type="submit"
            disabled={loading}
            className="w-full px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-md shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 disabled:opacity-50"
          >
            {loading ? "Creating Account..." : "Create Account"}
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
            label="Sign up with Google"
            onClick={async () => {
              try {
                await googleAuthService.initiateGoogleLogin();
              } catch (_err) {
                setError("Failed to initiate Google signup. Please try again.");
              }
            }}
          />
        </div>

        <div className="text-center">
          <p className="text-sm text-gray-600">
            Already have an account?{" "}
            <Link
              href="/auth/login"
              className="font-medium text-indigo-600 hover:text-indigo-500"
            >
              Sign in
            </Link>
          </p>
        </div>
      </form>
    </AuthLayout>
  );
}
