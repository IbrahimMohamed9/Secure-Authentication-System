/* eslint-disable @typescript-eslint/no-explicit-any */

export interface User {
  id: number;
  email: string;
  name: string;
  surname: string;
  username: string;
  phone_number: string;
  region: string;
  is_email_verified: number;
  created_at: string;
  updated_at: string;
  has_2fa?: boolean;
  [key: string]: any;
}

export type TokenType = "long" | "temp" | null;

export interface TokenData {
  session_token: string | null;
  token_type: TokenType;
  user_id: number | null;
}

export interface LoginRequest {
  login: string;
  password: string;
  captchaToken?: string;
}

export interface LoginResponse {
  status: string;
  session_token: string;
  token_type: TokenType;
  user?: User;
  user_id: number;
  requires_2fa?: boolean;
  two_factor_method?: TwoFactorMethodType;
  has_2fa?: boolean;
}

export type TwoFactorMethodType = "sms" | "totp" | "email" | "recovery_code";

export interface TwoFactorMethod {
  id: number;
  method: TwoFactorMethodType;
  active: boolean;
  created_at: string;
}

export interface TwoFactorSetupRequest {
  method: TwoFactorMethodType;
  phone_number?: string;
  region?: string;
}

export interface TwoFactorVerifyRequest {
  code: string;
  method: TwoFactorMethodType;
  phone_number?: string;
  region?: string;
}

export interface RegisterRequest {
  email: string;
  password: string;
  first_name: string;
  last_name: string;
}

export interface ForgotPasswordRequest {
  email: string;
}

export interface ResetPasswordRequest {
  token: string;
  password: string;
}
