/* eslint-disable @typescript-eslint/no-explicit-any */
import toast from "react-hot-toast";
import api from "./api";

class GoogleAuthService {
  async getAuthUrl() {
    try {
      const response = await api.get("/google-login");
      return response.data.authUrl;
    } catch (error: any) {
      toast.error(
        error?.response?.data?.message || "Error getting Google auth URL:"
      );
      throw error;
    }
  }

  async handleCallback(code: string) {
    try {
      const response = await api.get(`/google-callback?code=${code}`);
      return response.data;
    } catch (error: any) {
      toast.error(
        error?.response?.data?.message || "Error handling Google callback:"
      );
      throw error;
    }
  }

  async initiateGoogleLogin() {
    try {
      const authUrl = await this.getAuthUrl();
      window.location.href = authUrl;
    } catch (error: any) {
      toast.error(
        error?.response?.data?.message || "Error initiating Google login:"
      );
      throw error;
    }
  }
}

const googleAuthService = new GoogleAuthService();
export default googleAuthService;
