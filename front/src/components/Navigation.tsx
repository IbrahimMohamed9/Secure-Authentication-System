"use client";

import { useState, useEffect } from "react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { useAuth } from "@/context/AuthContext";

export default function Navigation() {
  const { isLoggedIn, logout } = useAuth();
  const pathname = usePathname();
  const [isMenuOpen, setIsMenuOpen] = useState(false);
  const [mounted, setMounted] = useState(false);

  useEffect(() => {
    setMounted(true);
  }, []);

  useEffect(() => {
    setIsMenuOpen(false);
  }, [pathname]);

  return (
    <nav className="bg-white shadow-md">
      <div className="container px-4 mx-auto">
        <div className="flex items-center justify-between h-16">
          <div className="flex items-center">
            <Link href="/" className="flex items-center">
              <span className="text-xl font-bold text-indigo-600">
                SecureApp
              </span>
            </Link>
          </div>

          {/* Desktop menu */}
          <div className="hidden md:block">
            <div className="flex items-center ml-4 space-x-4">
              <Link
                href="/"
                className={`px-3 py-2 text-sm font-medium rounded-md ${
                  pathname === "/"
                    ? "text-white bg-indigo-600"
                    : "text-gray-700 hover:bg-gray-100"
                }`}
              >
                Home
              </Link>

              {/* Only render auth-dependent content after client-side hydration */}
              {mounted ? (
                isLoggedIn ? (
                  <>
                    <Link
                      href="/dashboard"
                      className={`px-3 py-2 text-sm font-medium rounded-md ${
                        pathname === "/dashboard"
                          ? "text-white bg-indigo-600"
                          : "text-gray-700 hover:bg-gray-100"
                      }`}
                    >
                      Dashboard
                    </Link>
                    <button
                      onClick={logout}
                      className="px-3 py-2 text-sm font-medium text-gray-700 rounded-md hover:bg-gray-100"
                    >
                      Logout
                    </button>
                  </>
                ) : (
                  <>
                    <Link
                      href="/auth/login"
                      className={`px-3 py-2 text-sm font-medium rounded-md ${
                        pathname === "/auth/login"
                          ? "text-white bg-indigo-600"
                          : "text-gray-700 hover:bg-gray-100"
                      }`}
                    >
                      Login
                    </Link>
                    <Link
                      href="/auth/register"
                      className={`px-3 py-2 text-sm font-medium rounded-md ${
                        pathname === "/auth/register"
                          ? "text-white bg-indigo-600"
                          : "text-gray-700 hover:bg-gray-100"
                      }`}
                    >
                      Register
                    </Link>
                  </>
                )
              ) : (
                <>
                  {/* Show skeleton placeholders during SSR/hydration */}
                  <div className="px-3 py-2 text-sm font-medium rounded-md text-gray-700 hover:bg-gray-100">
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                  </div>
                  <div className="px-3 py-2 text-sm font-medium rounded-md text-gray-700 hover:bg-gray-100">
                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                  </div>
                </>
              )}
            </div>
          </div>

          {/* Mobile menu button */}
          <div className="flex -mr-2 md:hidden">
            <button
              onClick={() => setIsMenuOpen(!isMenuOpen)}
              className="inline-flex items-center justify-center p-2 text-gray-400 rounded-md hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-indigo-500"
            >
              <span className="sr-only">Open main menu</span>
              {isMenuOpen ? (
                <svg
                  className="block w-6 h-6"
                  xmlns="http://www.w3.org/2000/svg"
                  fill="none"
                  viewBox="0 0 24 24"
                  stroke="currentColor"
                  aria-hidden="true"
                >
                  <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    strokeWidth="2"
                    d="M6 18L18 6M6 6l12 12"
                  />
                </svg>
              ) : (
                <svg
                  className="block w-6 h-6"
                  xmlns="http://www.w3.org/2000/svg"
                  fill="none"
                  viewBox="0 0 24 24"
                  stroke="currentColor"
                  aria-hidden="true"
                >
                  <path
                    strokeLinecap="round"
                    strokeLinejoin="round"
                    strokeWidth="2"
                    d="M4 6h16M4 12h16M4 18h16"
                  />
                </svg>
              )}
            </button>
          </div>
        </div>
      </div>

      {/* Mobile menu */}
      {isMenuOpen && (
        <div className="md:hidden">
          <div className="px-2 pt-2 pb-3 space-y-1 sm:px-3">
            <Link
              href="/"
              className={`block px-3 py-2 text-base font-medium rounded-md ${
                pathname === "/"
                  ? "text-white bg-indigo-600"
                  : "text-gray-700 hover:bg-gray-100"
              }`}
            >
              Home
            </Link>

            {/* Only render auth-dependent content after client-side hydration */}
            {mounted ? (
              isLoggedIn ? (
                <>
                  <Link
                    href="/dashboard"
                    className={`block px-3 py-2 text-base font-medium rounded-md ${
                      pathname === "/dashboard"
                        ? "text-white bg-indigo-600"
                        : "text-gray-700 hover:bg-gray-100"
                    }`}
                  >
                    Dashboard
                  </Link>
                  <button
                    onClick={logout}
                    className="block w-full px-3 py-2 text-base font-medium text-left text-gray-700 rounded-md hover:bg-gray-100"
                  >
                    Logout
                  </button>
                </>
              ) : (
                <>
                  <Link
                    href="/auth/login"
                    className={`block px-3 py-2 text-base font-medium rounded-md ${
                      pathname === "/auth/login"
                        ? "text-white bg-indigo-600"
                        : "text-gray-700 hover:bg-gray-100"
                    }`}
                  >
                    Login
                  </Link>
                  <Link
                    href="/auth/register"
                    className={`block px-3 py-2 text-base font-medium rounded-md ${
                      pathname === "/auth/register"
                        ? "text-white bg-indigo-600"
                        : "text-gray-700 hover:bg-gray-100"
                    }`}
                  >
                    Register
                  </Link>
                </>
              )
            ) : (
              <>
                {/* Show skeleton placeholders during SSR/hydration */}
                <div className="block px-3 py-2 text-base font-medium rounded-md text-gray-700">
                  &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                </div>
                <div className="block px-3 py-2 text-base font-medium rounded-md text-gray-700">
                  &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;
                </div>
              </>
            )}
          </div>
        </div>
      )}
    </nav>
  );
}
