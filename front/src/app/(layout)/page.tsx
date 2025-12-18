"use client";

import Link from "next/link";
import { useAuth } from "@/context/AuthContext";
import UserInfoCard from "@/components/UserInfoCard";
import { useEffect, useState } from "react";

export default function Home() {
  const { isLoggedIn } = useAuth();
  const [isMounted, setIsMounted] = useState(false);

  useEffect(() => {
    setIsMounted(true);
  }, []);

  return (
    <div className="w-full max-w-5xl mx-auto px-4">
      <div className="py-12 md:py-20 text-center w-full">
        {!isMounted ? (
          <div className="w-full max-w-md mx-auto bg-white rounded-xl shadow-md overflow-hidden md:max-w-2xl p-6 animate-pulse">
            <div className="flex justify-center items-center h-12 mb-4">
              <div className="h-8 w-48 bg-gray-200 rounded"></div>
            </div>
            <div className="space-y-4">
              <div className="h-4 bg-gray-200 rounded w-3/4"></div>
              <div className="h-4 bg-gray-200 rounded w-1/2"></div>
            </div>
          </div>
        ) : isLoggedIn ? (
          <UserInfoCard />
        ) : (
          <div className="flex flex-col sm:flex-row gap-4 justify-center">
            <Link
              href="/auth/login"
              className="inline-flex items-center justify-center px-6 py-3 border border-transparent text-base font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700 md:text-lg"
            >
              Sign In
            </Link>
            <Link
              href="/auth/register"
              className="inline-flex items-center justify-center px-6 py-3 border border-gray-300 text-base font-medium rounded-md text-indigo-600 bg-white hover:bg-gray-50 md:text-lg"
            >
              Create Account
            </Link>
          </div>
        )}
      </div>
    </div>
  );
}
