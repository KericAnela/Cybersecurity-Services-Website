/*!
* Start Bootstrap - Small Business v5.0.6 (https://startbootstrap.com/template/small-business)
* Copyright 2013-2023 Start Bootstrap
* Licensed under MIT (https://github.com/StartBootstrap/startbootstrap-small-business/blob/master/LICENSE)
*/
// This file is intentionally blank
// Use this file to add JavaScript to your project

(() => {
  const BACKEND_BASE_URL = "http://localhost:8000";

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

    // Avoid binding twice if the view is re-initialized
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

        const endpoint = `${BACKEND_BASE_URL.replace(/\/+$/, "")}/nvd?${params.toString()}`;
        const response = await fetch(endpoint);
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
})();