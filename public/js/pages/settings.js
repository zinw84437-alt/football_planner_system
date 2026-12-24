(function () {
    "use strict";

    function showStatus(message, isError) {
        var box = document.getElementById("settingsStatus");
        if (!box) return;
        box.textContent = message;
        box.className = "status-msg " + (isError ? "is-error" : "is-success");
        box.hidden = false;
    }

    document.addEventListener("DOMContentLoaded", function () {
        var csrf = document.querySelector('meta[name="csrf-token"]')?.content || "";
        var profileForm = document.getElementById("clubSettingsForm");
        var logoForm = document.getElementById("clubLogoForm");

        if (profileForm) {
            profileForm.addEventListener("submit", async function (e) {
                e.preventDefault();
                var payload = {
                    team_name: document.getElementById("team_name").value,
                    coach_name: document.getElementById("coach_name").value,
                    home_venue: document.getElementById("home_venue").value,
                    competition: document.getElementById("competition").value,
                    season: document.getElementById("season").value,
                    description: document.getElementById("description").value,
                };

                var res = await fetch("/api/club-settings", {
                    method: "PUT",
                    headers: {
                        "Content-Type": "application/json",
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": csrf,
                    },
                    body: JSON.stringify(payload),
                });

                var data = await res.json();
                if (!res.ok) {
                    showStatus(data.message || "Could not save settings.", true);
                    return;
                }
                showStatus("Club settings saved successfully.", false);
            });
        }

        if (logoForm) {
            logoForm.addEventListener("submit", async function (e) {
                e.preventDefault();
                var fileInput = document.getElementById("logoInput");
                if (!fileInput || !fileInput.files.length) {
                    showStatus("Please select an image file.", true);
                    return;
                }

                var formData = new FormData();
                formData.append("logo", fileInput.files[0]);

                var res = await fetch("/api/club-settings/logo", {
                    method: "POST",
                    headers: {
                        "Accept": "application/json",
                        "X-CSRF-TOKEN": csrf,
                    },
                    body: formData,
                });

                var data = await res.json();
                if (!res.ok) {
                    showStatus(data.message || "Logo upload failed.", true);
                    return;
                }

                var preview = document.getElementById("clubLogoPreview");
                var holder = document.getElementById("clubLogoPlaceholder");
                if (preview && data.team_profile?.team_logo) {
                    preview.src = "/" + data.team_profile.team_logo;
                    preview.hidden = false;
                }
                if (holder) {
                    holder.hidden = true;
                }
                showStatus("Club logo updated successfully.", false);
            });
        }
    });
})();
