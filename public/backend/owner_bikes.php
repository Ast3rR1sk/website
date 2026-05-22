<?php
session_start();
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'owner') {
    header('Location: ../frontend/login.html');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bikes - Bike Registry</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="../assets/css/all.css">
    <link href="https://fonts.googleapis.com/css2?family=Odibee+Sans&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">
</head>
<body>
    <header class="site-header">
        <div class="nav-buttons">
            <button class="nav-button" onclick="window.location.href='../frontend/index.html'">Home</button>
            <button class="nav-button" onclick="window.location.href='owner_reports.php'">My Reports</button>
        </div>
        <div class="profile-icon" onclick="window.location.href='../frontend/owner_profile.html'">👤</div>
    </header>

    <main class="main-panel">
        <div class="summary">
            <div>
                <h1>My Bikes</h1>
                <p>Register a new bike and monitor your entire collection from one modern owner dashboard.</p>
            </div>
            <div class="current-date" id="currentDate"></div>
        </div>

        <section class="bike-overview">
            <div class="bike-card">
                <h2>Registered bikes</h2>
                <ul class="bike-list" id="bikeList">
                    <li style="color:#64748b; padding:1rem 0;">Loading bikes...</li>
                </ul>
            </div>

            <div class="bike-card">
                <button class="register-toggle" id="toggleRegister">
                    Enter New Bike
                    <span>Click here to add a new bike to your profile</span>
                </button>
                <form class="register-form" id="bikeForm">
                    <div class="form-fields">
                        <div class="field">
                            <label for="brand">Brand</label>
                            <input id="brand" name="brand" required placeholder="e.g. Trek">
                        </div>
                        <div class="field">
                            <label for="model">Model</label>
                            <input id="model" name="model" required placeholder="e.g. Domane AL2">
                        </div>
                        <div class="field">
                            <label for="type">Type</label>
                            <input id="type" name="type" required placeholder="Road, Hybrid, Mountain">
                        </div>
                        <div class="field">
                            <label for="wheel_size">Wheel Size</label>
                            <input id="wheel_size" name="wheel_size" type="number" step="0.5" placeholder="e.g. 28">
                        </div>
                        <div class="field">
                            <label for="colour">Colour</label>
                            <input id="colour" name="colour" placeholder="e.g. Red">
                        </div>
                        <div class="field">
                            <label for="gears">Gears</label>
                            <input id="gears" name="gears" type="number" placeholder="e.g. 18">
                        </div>
                        <div class="field">
                            <label for="brake_type">Brake Type</label>
                            <input id="brake_type" name="brake_type" placeholder="e.g. Disc, Rim">
                        </div>
                        <div class="field">
                            <label for="suspension">Suspension</label>
                            <input id="suspension" name="suspension" placeholder="e.g. Front, Full, None">
                        </div>
                    </div>
                    <button type="submit">Register Bike</button>
                </form>

            <script>
            // Build review panel
            aiSuggestionsBox.innerHTML = "";
            aiPanel.style.display = "block";

            const fields = {
                brand: "Brand",
                model: "Model",
                type: "Type",
                wheel_size: "Wheel Size",
                colour: "Colour",
                gears: "Gears",
                brake_type: "Brake Type",
                suspension: "Suspension"
            };

            Object.keys(fields).forEach(key => {
                if (!data[key]) return;

                const row = document.createElement("div");
                row.className = "ai-row";
                row.style.marginBottom = "0.75rem";
                row.style.padding = "0.75rem";
                row.style.background = "#fff";
                row.style.borderRadius = "10px";
                row.style.display = "flex";
                row.style.justifyContent = "space-between";
                row.style.alignItems = "center";

                row.innerHTML = `
                    <div>
                        <div class="ai-label">${fields[key]}</div>
                        <div class="ai-value">${data[key]}</div>
                    </div>
                    <div class="ai-buttons">
                        <button type="button" class="ai-accept" data-field="${key}">Accept</button>
                        <button type="button" class="ai-reject">Reject</button>
                    </div>
                `;

                aiSuggestionsBox.appendChild(row);
            });

            // Accept buttons fill the form (user-controlled)
            document.querySelectorAll(".accept-btn").forEach(btn => {
                btn.addEventListener("click", () => {
                    const field = btn.dataset.field;
                    const input = document.getElementById(field.replace("_", ""));
                    if (input) input.value = data[field];
                    btn.textContent = "Applied";
                    btn.disabled = true;
                });
            });

            // Reject buttons simply disable themselves
            document.querySelectorAll(".reject-btn").forEach(btn => {
                btn.addEventListener("click", () => {
                    btn.textContent = "Ignored";
                    btn.disabled = true;
                });
            });

            aiBtn.textContent = "AI Suggestions Ready";
            aiHint.textContent = "Review suggestions below";
        });

        bikeForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            clearMessage();

            const formData = new FormData(bikeForm);
            try {
                const response = await fetch('../backend/owner_bikes_api.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    body: formData
                });
                if (response.status === 401) {
                    showMessage('Please log in as an owner to register a bike.', 'error');
                    return;
                }
                const data = await response.json();
                if (data.success) {
                    showMessage(data.message, 'success');
                    bikeForm.reset();
                    aiPanel.style.display = "none";
                    imagePreview.innerHTML = "";
                    aiBtn.disabled = true;
                    aiHint.textContent = "AI disabled if any fields are filled";
                    fetchBikes();
                } else {
                    showMessage(data.message, 'error');
                }
            } catch (error) {
                showMessage('Could not register bike. Please try again.', 'error');
                console.error(error);
            }
        });

        toggleRegister.addEventListener('click', () => {
            registerForm.classList.toggle('active');
            if (registerForm.classList.contains('active')) {
                toggleRegister.textContent = 'Hide bike form';
            } else {
                toggleRegister.innerHTML = 'Enter New Bike<span>Click here to add a new bike to your profile</span>';
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            const now = new Date();
            currentDate.textContent = now.toLocaleDateString('en-GB', { day: '2-digit', month: '2-digit', year: 'numeric' });
            fetchBikes();
        });
    </script>
</body>
</html>
