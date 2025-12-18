/* eslint-disable @typescript-eslint/no-explicit-any */
"use client";

import { useRouter } from "next/navigation";
import { useAuth } from "@/context/AuthContext";
import ProtectedRoute from "@/components/ProtectedRoute";
import toast from "react-hot-toast";

export default function Dashboard() {
  const { user, logout, sendVerificationEmail } = useAuth();
  const router = useRouter();

  const handleLogout = async () => {
    try {
      await logout();
      router.push("/auth/login");
    } catch (error: any) {
      toast.error(error?.response?.data?.message || "Logout failed");
    }
  };

  return (
    <ProtectedRoute>
      <div className="container px-4 py-8 mx-auto">
        <div className="flex items-center justify-between mb-8">
          <h1 className="text-3xl font-bold">Dashboard</h1>
          <button
            onClick={handleLogout}
            className="px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
          >
            Logout
          </button>
        </div>

        <div className="grid grid-cols-1 gap-6 md:grid-cols-2">
          <div className="p-6 bg-white rounded-lg shadow-md">
            <h2 className="mb-4 text-xl font-semibold">User Profile</h2>
            {user && (
              <div className="space-y-4">
                <div>
                  <p className="text-sm text-gray-500">Name</p>
                  <p className="font-medium">
                    {user.name} {user.surname}
                  </p>
                </div>
                <div>
                  <p className="text-sm text-gray-500">Email</p>
                  <p className="font-medium">{user.email}</p>
                  <div className="mt-2">
                    {user.is_email_verified ? (
                      <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                        Verified
                      </span>
                    ) : (
                      <>
                        <span className="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                          Not Verified
                        </span>
                        <button
                          onClick={async () => {
                            try {
                              await sendVerificationEmail();
                              toast.success("Verification email sent!");
                            } catch (error: any) {
                              toast.error(
                                error.response?.data?.message ||
                                  "Failed to send verification email"
                              );
                            }
                          }}
                          className="ml-2 text-xs text-indigo-600 hover:text-indigo-500"
                        >
                          Resend Verification
                        </button>
                      </>
                    )}
                  </div>
                </div>
              </div>
            )}
          </div>
          {/* Security Settings Card */}
          <div className="p-6 bg-white rounded-lg shadow-md">
            <h2 className="mb-4 text-xl font-semibold">Security Settings</h2>
            <div className="space-y-4">
              <div className="mb-4">
                <h3 className="text-lg font-medium">
                  Two-Factor Authentication
                </h3>
                <p className="text-sm text-gray-500">
                  Add an extra layer of security to your account
                </p>
              </div>

              <div className="p-4 border rounded-lg mb-4">
                <p className="mb-4">
                  Manage your two-factor authentication settings to enhance your
                  account security.
                </p>
                <button
                  onClick={() => router.push("/auth/2fa/config")}
                  className="px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                >
                  Manage 2FA Settings
                </button>
              </div>

              <div className="p-4 border rounded-lg">
                <div className="mb-4">
                  <h3 className="text-lg font-medium">Password Security</h3>
                  <p className="text-sm text-gray-500">
                    Change your password regularly to keep your account secure
                  </p>
                </div>
                <p className="mb-4">
                  We recommend changing your password periodically and using a
                  strong, unique password.
                </p>
                <button
                  onClick={() => router.push("/dashboard/reset-password")}
                  className="px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                >
                  Change Password
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </ProtectedRoute>
  );
}
