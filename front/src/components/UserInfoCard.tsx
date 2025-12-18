/* eslint-disable @typescript-eslint/no-explicit-any */
"use client";

import React, { useEffect, useState } from "react";
import { useRouter } from "next/navigation";
import { getCachedUserInfo } from "@/utils/cacheUtils";
import { useAuth } from "@/context/AuthContext";
import api from "@/services/api";
import toast from "react-hot-toast";

interface UserInfoResponse {
  status: string;
  user: {
    id: number;
    name: string;
    surname: string;
    email: string;
    username: string;
    phone_number: string;
    region: string;
    is_email_verified: number;
    is_2fa_enabled?: number;
    created_at: string;
    updated_at: string;
  };
  greeting: string;
}

const UserInfoSkeleton = () => (
  <div className="w-full max-w-md mx-auto bg-white rounded-xl shadow-md overflow-hidden md:max-w-2xl p-6 animate-pulse">
    <div className="flex justify-center items-center h-12 mb-4">
      <div className="h-8 w-48 bg-gray-200 rounded"></div>
    </div>
    <div className="space-y-4">
      <div className="h-4 bg-gray-200 rounded w-3/4"></div>
      <div className="h-4 bg-gray-200 rounded w-1/2"></div>
      <div className="h-4 bg-gray-200 rounded w-5/6"></div>
      <div className="h-4 bg-gray-200 rounded w-2/3"></div>
    </div>
  </div>
);

const UserInfoCard: React.FC = () => {
  const { isLoggedIn } = useAuth();
  const router = useRouter();
  const [userInfo, setUserInfo] = useState<UserInfoResponse | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);

  const handleSetup2FA = () => {
    router.push("/auth/2fa/config");
  };

  const handleVerifyEmail = async () => {
    try {
      await api.post("/send-verification-email");
      toast.success("Verification email sent! Please check your inbox.");
    } catch (error: any) {
      toast.error(
        error.response?.data?.message || "Failed to send verification email"
      );
    }
  };

  const formatDate = (dateString: string) => {
    if (!dateString) return "N/A";
    const date = new Date(dateString);
    return date.toLocaleString();
  };

  useEffect(() => {
    const fetchUserInfo = async () => {
      if (!isLoggedIn) {
        setLoading(false);
        return;
      }

      try {
        const data = await getCachedUserInfo();
        setUserInfo(data);
      } catch (err: any) {
        toast.error(
          err?.response?.data?.message || "Error fetching user info:"
        );
        setError("Failed to load user information");
      } finally {
        setLoading(false);
      }
    };

    fetchUserInfo();
  }, [isLoggedIn]);

  if (loading) {
    return <UserInfoSkeleton />;
  }

  if (error) {
    return (
      <div className="w-full max-w-md mx-auto bg-white rounded-xl shadow-md overflow-hidden md:max-w-2xl p-6">
        <div className="text-red-500">{error}</div>
      </div>
    );
  }

  if (!userInfo || !userInfo.user) {
    return (
      <div className="w-full max-w-md mx-auto bg-white rounded-xl shadow-md overflow-hidden md:max-w-2xl p-6">
        <div className="text-gray-500">No user information available</div>
      </div>
    );
  }

  const { user, greeting } = userInfo;

  return (
    <div className="w-full max-w-md mx-auto bg-white rounded-xl shadow-md overflow-hidden md:max-w-2xl">
      {/* Greeting Banner */}
      <div className="bg-gradient-to-r from-indigo-500 to-purple-600 p-4 text-white">
        <h2 className="text-xl font-bold">{greeting}</h2>
      </div>

      <div className="p-6">
        {/* User Profile Header */}
        <div className="flex items-center justify-between mb-6">
          <div>
            <h3 className="text-2xl font-bold text-gray-800">
              {user.name} {user.surname}
            </h3>
            <p className="text-gray-600">@{user.username}</p>
          </div>
        </div>

        {/* Security Settings Section */}
        <div className="mt-4 mb-8">
          <h4 className="text-lg font-semibold text-gray-800 mb-4">
            Security Settings
          </h4>

          <div className="space-y-4">
            {/* Email Verification */}
            <div className="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
              <div className="flex items-center">
                <input
                  type="checkbox"
                  checked={!!user.is_email_verified}
                  disabled={true}
                  className="h-5 w-5 text-indigo-600 rounded"
                />
                <div className="ml-3">
                  <span className="font-medium">Email Verification</span>
                  <p className="text-sm text-gray-500">
                    Verify your email address to secure your account
                  </p>
                </div>
              </div>
              {!user.is_email_verified && (
                <button
                  onClick={handleVerifyEmail}
                  className="px-3 py-1 bg-indigo-600 text-white text-sm rounded hover:bg-indigo-700"
                >
                  Verify Now
                </button>
              )}
            </div>

            {/* Two-Factor Authentication */}
            <div className="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
              <div className="flex items-center">
                <input
                  type="checkbox"
                  checked={true}
                  disabled={true}
                  className="h-5 w-5 text-indigo-600 rounded"
                />
                <div className="ml-3">
                  <span className="font-medium">Two-Factor Authentication</span>
                  <p className="text-sm text-gray-500">
                    Add an extra layer of security to your account
                  </p>
                </div>
              </div>
              <button
                onClick={handleSetup2FA}
                className="px-3 py-1 bg-indigo-600 text-white text-sm rounded hover:bg-indigo-700"
              >
                Manage 2FA
              </button>
            </div>
          </div>
        </div>

        {/* User Details */}
        <div className="space-y-4">
          <div className="flex">
            <div className="w-1/3 text-gray-500">Email</div>
            <div className="w-2/3 font-medium">{user.email}</div>
          </div>

          <div className="flex">
            <div className="w-1/3 text-gray-500">Phone</div>
            <div className="w-2/3 font-medium">
              {user.phone_number || "Not provided"}
            </div>
          </div>

          <div className="flex">
            <div className="w-1/3 text-gray-500">Region</div>
            <div className="w-2/3 font-medium">
              {user.region || "Not specified"}
            </div>
          </div>

          <div className="flex">
            <div className="w-1/3 text-gray-500">User ID</div>
            <div className="w-2/3 font-medium">{user.id}</div>
          </div>

          <div className="flex">
            <div className="w-1/3 text-gray-500">Created</div>
            <div className="w-2/3 font-medium">
              {formatDate(user.created_at)}
            </div>
          </div>

          <div className="flex">
            <div className="w-1/3 text-gray-500">Last Updated</div>
            <div className="w-2/3 font-medium">
              {formatDate(user.updated_at)}
            </div>
          </div>
        </div>
      </div>
    </div>
  );
};

export default UserInfoCard;
