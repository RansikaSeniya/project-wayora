export const API_BASE_URL =
  process.env.NEXT_PUBLIC_API_URL || "http://127.0.0.1:8000/api";

export class ApiError extends Error {
  status: number;
  errorCode: string;
  errors?: Record<string, string[]>;

  constructor(
    message: string,
    status = 500,
    errorCode = "API_ERROR",
    errors?: Record<string, string[]>
  ) {
    super(message);
    this.name = "ApiError";
    this.status = status;
    this.errorCode = errorCode;
    this.errors = errors;
  }
}

export function sanitizeApiError(message: string, fallback: string): string {
  const lower = message.toLowerCase();
  if (
    lower.includes("sqlstate") ||
    lower.includes("select ") ||
    lower.includes("insert into") ||
    lower.includes("update ") ||
    lower.includes("connection: mysql") ||
    lower.includes("base table or view") ||
    lower.includes("pdoexception") ||
    lower.includes("stack trace")
  ) {
    return fallback;
  }
  return message;
}

export function extractApiError(data: unknown, fallback: string): {
  message: string;
  errorCode: string;
  errors?: Record<string, string[]>;
} {
  if (data && typeof data === "object") {
    const record = data as Record<string, unknown>;
    const errorCode =
      typeof record.error_code === "string" ? record.error_code : "API_ERROR";

    if (record.errors && typeof record.errors === "object") {
      const errorsObj = record.errors as Record<string, string[]>;
      const firstField = Object.values(errorsObj)[0];
      if (Array.isArray(firstField) && typeof firstField[0] === "string") {
        return {
          message: sanitizeApiError(firstField[0], fallback),
          errorCode,
          errors: errorsObj,
        };
      }
    }

    if (typeof record.message === "string" && record.message.trim() !== "") {
      return {
        message: sanitizeApiError(record.message, fallback),
        errorCode,
      };
    }
  }

  return { message: fallback, errorCode: "API_ERROR" };
}

export interface ApiRequestOptions {
  method?: "GET" | "POST" | "PATCH" | "PUT" | "DELETE";
  body?: unknown;
  token?: string | null;
  fallbackError?: string;
}

export async function apiRequest<T = unknown>(
  endpoint: string,
  options: ApiRequestOptions = {}
): Promise<T> {
  const {
    method = "GET",
    body,
    token,
    fallbackError = "Something went wrong while communicating with the server. Please try again.",
  } = options;

  const url = endpoint.startsWith("http")
    ? endpoint
    : `${API_BASE_URL}${endpoint.startsWith("/") ? endpoint : `/${endpoint}`}`;

  const headers: Record<string, string> = {
    Accept: "application/json",
  };

  if (body !== undefined) {
    headers["Content-Type"] = "application/json";
  }

  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }

  let res: Response;
  try {
    res = await fetch(url, {
      method,
      headers,
      body: body !== undefined ? JSON.stringify(body) : undefined,
    });
  } catch {
    throw new ApiError(
      "Cannot reach the Wayora API server. Please make sure `php artisan serve` is running on http://127.0.0.1:8000.",
      0,
      "NETWORK_ERROR"
    );
  }

  const data = await res.json().catch(() => ({}));

  if (!res.ok) {
    const parsed = extractApiError(data, fallbackError);
    throw new ApiError(parsed.message, res.status, parsed.errorCode, parsed.errors);
  }

  return data as T;
}
