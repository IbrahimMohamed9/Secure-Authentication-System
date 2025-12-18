import type { Metadata } from "next";
import { Geist, Geist_Mono } from "next/font/google";
import "./globals.css";
import { AuthProviders } from "@/providers/AuthProviders";
import Navigation from "@/components/Navigation";
import TwoFactorSetupWrapper from "@/components/TwoFactorSetupWrapper";

const geistSans = Geist({
  variable: "--font-geist-sans",
  subsets: ["latin"],
});

const geistMono = Geist_Mono({
  variable: "--font-geist-mono",
  subsets: ["latin"],
});

export const metadata: Metadata = {
  title: "Secure Authentication System",
  description: "A secure authentication system with email verification and 2FA",
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="en">
      <body
        className={`${geistSans.variable} ${geistMono.variable} antialiased bg-gray-50 min-h-screen`}
        suppressHydrationWarning
      >
        <AuthProviders>
          <TwoFactorSetupWrapper>
            <div className="flex flex-col min-h-screen">
              <Navigation />
              <main>{children}</main>
              <footer className="py-4 text-center text-sm text-gray-500 border-t">
                <div className="container mx-auto">
                  <span suppressHydrationWarning>
                    &copy; {new Date().getFullYear()} Secure Authentication
                    System
                  </span>
                </div>
              </footer>
            </div>
          </TwoFactorSetupWrapper>
        </AuthProviders>
      </body>
    </html>
  );
}
