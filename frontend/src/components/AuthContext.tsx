"use client";

import React, { createContext, useContext, useEffect, useState } from "react";

export interface AuthUser {
  id: number;
  name: string;
  email: string;
  pet_name?: string | null;
  pet_type?: "cat" | "dog" | null;
}

export interface RegisterPayload {
  name: string;
  email: string;
  password: string;
  pet_name: string;
  pet_type: "cat" | "dog";
}

interface AuthContextType {
  user: AuthUser | null;
  token: string | null;
  loading: boolean;
  login: (email: string, password: string) => Promise<AuthUser>;
  register: (payload: RegisterPayload) => Promise<AuthUser>;
  logout: () => Promise<void>;
}

const API_BASE_URL =
  process.env.NEXT_PUBLIC_API_URL || "http://127.0.0.1:8000/api";

const TOKEN_KEY = "wayora_auth_token";
const USER_KEY = "wayora_auth_user";

const AuthContext = createContext<AuthContextType | null>(null);

export function useAuth() {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error("useAuth must be used within AuthProvider");
  }
  return ctx;
}

function sanitizeMessage(msg: string, fallback: string): string {
  const lower = msg.toLowerCase();
  if (
    lower.includes("sqlstate") ||
    lower.includes("select ") ||
    lower.includes("insert into") ||
    lower.includes("connection: mysql") ||
    lower.includes("base table or view") ||
    lower.includes("pdoexception")
  ) {
    return fallback;
  }
  return msg;
}

function extractErrorMessage(data: unknown, fallback: string): string {
  if (data && typeof data === "object") {
    const record = data as Record<string, unknown>;
    if (record.errors && typeof record.errors === "object") {
      const firstField = Object.values(
        record.errors as Record<string, unknown>
      )[0];
      if (Array.isArray(firstField) && typeof firstField[0] === "string") {
        return sanitizeMessage(firstField[0], fallback);
      }
    }
    if (typeof record.message === "string" && record.message.trim() !== "") {
      return sanitizeMessage(record.message, fallback);
    }
  }
  return fallback;
}

export function AuthProvider({ children }: { children: React.ReactNode }) {
  const [user, setUser] = useState<AuthUser | null>(null);
  const [token, setToken] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    const savedToken = localStorage.getItem(TOKEN_KEY);
    const savedUser = localStorage.getItem(USER_KEY);

    if (savedUser) {
      try {
        setUser(JSON.parse(savedUser) as AuthUser);
      } catch {
        localStorage.removeItem(USER_KEY);
      }
    }

    if (!savedToken) {
      setLoading(false);
      return;
    }

    setToken(savedToken);

    fetch(`${API_BASE_URL}/user`, {
      method: "GET",
      headers: {
        Accept: "application/json",
        Authorization: `Bearer ${savedToken}`,
      },
    })
      .then(async (res) => {
        if (res.status === 401) {
          localStorage.removeItem(TOKEN_KEY);
          localStorage.removeItem(USER_KEY);
          setToken(null);
          setUser(null);
          return;
        }
        if (res.ok) {
          const data = await res.json();
          const freshUser: AuthUser = data.user ?? data;
          setUser(freshUser);
          localStorage.setItem(USER_KEY, JSON.stringify(freshUser));
        }
      })
      .catch(() => {
        // Keep local session if backend is temporarily unreachable
      })
      .finally(() => {
        setLoading(false);
      });
  }, []);

  const login = async (email: string, password: string): Promise<AuthUser> => {
    let res: Response;
    try {
      res = await fetch(`${API_BASE_URL}/login`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({ email, password }),
      });
    } catch {
      throw new Error(
        "Cannot reach the Laravel API server. Make sure `php artisan serve` is running on http://127.0.0.1:8000."
      );
    }

    const data = await res.json().catch(() => ({}));

    if (!res.ok) {
      throw new Error(
        extractErrorMessage(data, "Invalid email or password. Please try again.")
      );
    }

    const authToken = data.token as string;
    const authUser = data.user as AuthUser;

    setToken(authToken);
    setUser(authUser);
    localStorage.setItem(TOKEN_KEY, authToken);
    localStorage.setItem(USER_KEY, JSON.stringify(authUser));

    return authUser;
  };

  const register = async (payload: RegisterPayload): Promise<AuthUser> => {
    let res: Response;
    try {
      res = await fetch(`${API_BASE_URL}/register`, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({
          ...payload,
          password_confirmation: payload.password,
        }),
      });
    } catch {
      throw new Error(
        "Cannot reach the Laravel API server. Make sure `php artisan serve` is running on http://127.0.0.1:8000."
      );
    }

    const data = await res.json().catch(() => ({}));

    if (!res.ok) {
      throw new Error(
        extractErrorMessage(
          data,
          "Unable to create account. Please check your details."
        )
      );
    }

    const authToken = data.token as string;
    const authUser = data.user as AuthUser;

    setToken(authToken);
    setUser(authUser);
    localStorage.setItem(TOKEN_KEY, authToken);
    localStorage.setItem(USER_KEY, JSON.stringify(authUser));

    return authUser;
  };

  const logout = async (): Promise<void> => {
    const currentToken = token || localStorage.getItem(TOKEN_KEY);
    if (currentToken) {
      try {
        await fetch(`${API_BASE_URL}/logout`, {
          method: "POST",
          headers: {
            Accept: "application/json",
            Authorization: `Bearer ${currentToken}`,
          },
        });
      } catch {
        // Ignore network errors during logout cleanup
      }
    }
    setToken(null);
    setUser(null);
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
  };

  return (
    <AuthContext.Provider
      value={{
        user,
        token,
        loading,
        login,
        register,
        logout,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}
