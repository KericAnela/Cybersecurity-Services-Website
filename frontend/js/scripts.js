/*!
* Start Bootstrap - Small Business v5.0.6 (https://startbootstrap.com/template/small-business)
* Copyright 2013-2023 Start Bootstrap
* Licensed under MIT (https://github.com/StartBootstrap/startbootstrap-small-business/blob/master/LICENSE)
*/
// This file is intentionally blank
// Use this file to add JavaScript to your project

const AUTH_TOKEN_KEY = "auth_token";
const AUTH_USER_KEY = "auth_user";

function getApiBaseUrl() {
  const metaBase = document.querySelector('meta[name="api-base"]')?.getAttribute("content")?.trim();
  const globalBase = typeof window.APP_API_BASE === "string" ? window.APP_API_BASE.trim() : "";
  const rawBase = metaBase || globalBase || "";
  return rawBase.replace(/\/+$/, "");
}

function buildApiUrl(path) {
  const base = getApiBaseUrl();
  const normalizedPath = path.startsWith("/") ? path : `/${path}`;
  return base ? `${base}${normalizedPath}` : normalizedPath;
}

function saveAuthSession(data, remember = false) {
  const token = data?.token || data?.jwt || null;
  if (!token) {
    return;
  }

  // Clear from both storages first so stale sessions do not linger
  localStorage.removeItem(AUTH_TOKEN_KEY);
  sessionStorage.removeItem(AUTH_TOKEN_KEY);
  localStorage.removeItem(AUTH_USER_KEY);
  sessionStorage.removeItem(AUTH_USER_KEY);

  const storage = remember ? localStorage : sessionStorage;
  storage.setItem(AUTH_TOKEN_KEY, token);

  if (data?.user && typeof data.user === "object") {
    storage.setItem(AUTH_USER_KEY, JSON.stringify(data.user));
  }
}

function getAuthToken() {
  return localStorage.getItem(AUTH_TOKEN_KEY) || sessionStorage.getItem(AUTH_TOKEN_KEY);
}

function getAuthHeaders(includeJson = true) {
  const headers = {
    Accept: "application/json",
  };

  if (includeJson) {
    headers["Content-Type"] = "application/json";
  }

  const token = getAuthToken();
  if (token) {
    headers.Authorization = `Bearer ${token}`;
  }

  return headers;
}

(() => {
  const SEVERITY_BADGES = {
    CRITICAL: "bg-danger",
    HIGH: "bg-warning text-dark",
    MEDIUM: "bg-info text-dark",
    LOW: "bg-secondary",
    UNKNOWN: "bg-light text-dark border",
  };

  function escapeHtml(value = "") {
    return String(value)
      .replaceAll("&", "&amp;")
      .replaceAll("<", "&lt;")
      .replaceAll(">", "&gt;")
      .replaceAll('"', "&quot;")
      .replaceAll("'", "&#39;");
  }

  function initNvdLookup() {
    const form = document.getElementById("nvdSearchForm");
    const queryInput = document.getElementById("nvdQueryInput");
    const severitySelect = document.getElementById("nvdSeveritySelect");
    const clearBtn = document.getElementById("nvdClearBtn");
    const statusBadge = document.getElementById("nvdStatusBadge");
    const resultsBody = document.getElementById("nvdResultsBody");

    if (!form || !queryInput || !severitySelect || !clearBtn || !statusBadge || !resultsBody) {
      return;
    }

    if (form.dataset.nvdBound === "true") {
      return;
    }
    form.dataset.nvdBound = "true";

    function setStatus(text, badgeClasses = "bg-light text-dark border") {
      statusBadge.className = `badge ${badgeClasses}`;
      statusBadge.textContent = text;
    }

    function renderMessageRow(message, isError = false) {
      const textClass = isError ? "text-danger" : "text-muted";
      resultsBody.innerHTML = `
        <tr>
          <td colspan="5" class="text-center ${textClass} py-3">${escapeHtml(message)}</td>
        </tr>
      `;
    }

    function renderResults(results) {
      if (!Array.isArray(results) || results.length === 0) {
        renderMessageRow("No matching CVEs found for that query.");
        return;
      }

      resultsBody.innerHTML = results
        .map((item) => {
          const severityKey = String(item.severity || "UNKNOWN").toUpperCase();
          const badgeClass = SEVERITY_BADGES[severityKey] || SEVERITY_BADGES.UNKNOWN;
          const description = String(item.description || "No description available.");
          const summary =
            description.length > 160
              ? `${description.slice(0, 160).trim()}...`
              : description;
          const nvdUrl = item.nvdUrl || "#";

          return `
            <tr>
              <td class="fw-semibold text-nowrap">${escapeHtml(item.id || "N/A")}</td>
              <td class="text-nowrap">${escapeHtml(item.published || "N/A")}</td>
              <td><span class="badge ${badgeClass}">${escapeHtml(severityKey)}</span></td>
              <td>${escapeHtml(summary)}</td>
              <td class="text-nowrap">
                <a href="${escapeHtml(nvdUrl)}" target="_blank" rel="noopener noreferrer"
                   class="btn btn-sm btn-outline-primary py-0 px-2">
                  NVD Link
                </a>
              </td>
            </tr>
          `;
        })
        .join("");
    }

    form.addEventListener("submit", async (event) => {
      event.preventDefault();

      const q = queryInput.value.trim();
      const severity = severitySelect.value.trim();

      if (!q) {
        setStatus("Enter query", "bg-warning text-dark");
        renderMessageRow("Please enter a CVE ID or software keyword first.");
        queryInput.focus();
        return;
      }

      setStatus("Searching...", "bg-primary");
      renderMessageRow("Querying NIST NVD...");

      try {
        const params = new URLSearchParams({ q });
        if (severity) {
          params.set("severity", severity);
        }

        const endpoint = `${buildApiUrl("/nvd")}?${params.toString()}`;
        const response = await fetch(endpoint, {
          headers: getAuthHeaders(false),
        });
        const rawText = await response.text();

        let data = {};
        try {
          data = rawText ? JSON.parse(rawText) : {};
        } catch (_) {
          data = { error: rawText };
        }

        if (!response.ok) {
          throw new Error(data.error || `Request failed (HTTP ${response.status})`);
        }

        const results = data.results || [];
        renderResults(results);
        setStatus(`${results.length} found`, "bg-success");
      } catch (err) {
        setStatus("Error", "bg-danger");
        renderMessageRow(err.message || "Could not load NVD results.", true);
      }
    });

    clearBtn.addEventListener("click", () => {
      queryInput.value = "";
      severitySelect.value = "";
      setStatus("Ready");
      renderMessageRow("Enter a CVE ID or software keyword to query NVD.");
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initNvdLookup);
  } else {
    initNvdLookup();
  }

  window.addEventListener("hashchange", initNvdLookup);
  document.addEventListener("spapp:viewChanged", initNvdLookup);
})();

function showFeedback(type, message) {
  const feedbackEl = document.getElementById("feedback");
  if (!feedbackEl) {
    return;
  }

  feedbackEl.className = `alert alert-${type}`;
  feedbackEl.textContent = message;
  feedbackEl.classList.remove("d-none");
}

async function postJson(path, payload) {
  const response = await fetch(buildApiUrl(path), {
    method: "POST",
    headers: getAuthHeaders(true),
    body: JSON.stringify(payload),
  });

  const text = await response.text();
  let data = null;

  try {
    data = text ? JSON.parse(text) : null;
  } catch {
    data = null;
  }

  const message =
    (data && (data.error || data.message)) ||
    text ||
    `Request failed (${response.status})`;

  if (!response.ok) {
    throw new Error(message);
  }

  return data ?? {};
}

async function handleRegistrationSubmit(form) {
  if (!form.checkValidity()) {
    form.classList.add("was-validated");
    return;
  }

  const formData = new FormData(form);
  const payload = {
    full_name: String(formData.get("full_name") || "").trim(),
    email: String(formData.get("email") || "").trim(),
    username: String(formData.get("username") || "").trim(),
    password: String(formData.get("password") || ""),
    phone: String(formData.get("phone") || "").trim() || null,
    account_type: String(formData.get("account_type") || "").trim(),
  };

  try {
    const data = await postJson("/Cybersecurity-Services-Website/backend/auth/register", payload);
    if (data?.token) {
      saveAuthSession(data, false);
    }
    form.classList.remove("was-validated");
    showFeedback("success", data.message || "Account created.");
    form.reset();
  } catch (error) {
    showFeedback("danger", error.message || "Registration failed.");
  }
}

async function handleLoginSubmit(form) {
  if (!form.checkValidity()) {
    form.classList.add("was-validated");
    return;
  }

  const formData = new FormData(form);
  const identifier = String(formData.get("identifier") || "").trim();
  const remember = formData.get("remember") === "1" || formData.get("remember") === "on";
  const payload = {
    identifier,
    email: identifier,
    username: identifier,
    password: String(formData.get("password") || ""),
    remember,
  };

  try {
    const data = await postJson("/Cybersecurity-Services-Website/backend/auth/login", payload);
    saveAuthSession(data, remember);
    form.classList.remove("was-validated");
    showFeedback("success", data.message || "Signed in successfully.");
  } catch (error) {
    showFeedback("danger", error.message || "Sign in failed.");
  }
}

document.addEventListener("submit", (event) => {
  const registrationForm = event.target.closest("#registrationForm");
  if (registrationForm) {
    event.preventDefault();
    handleRegistrationSubmit(registrationForm);
    return;
  }

  const loginForm = event.target.closest("#loginForm");
  if (loginForm) {
    event.preventDefault();
    handleLoginSubmit(loginForm);
  }
});
