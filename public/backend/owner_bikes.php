<?php
/**
 * owner_bikes.php
 *
 * Displays the list of bikes for the currently authenticated owner.
 * Protects access to owner-only pages and prepares data for the view.
 */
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
    <link rel="stylesheet" href="../assets/css/fonts.css">
    <link rel="stylesheet" href="../assets/css/stylesheet.css">
    <link href="https://fonts.googleapis.com/css2?family=Odibee+Sans&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:ital,wght@0,100;0,200;0,300;0,400;0,500;0,600;0,700;0,800;0,900;1,100;1,200;1,300;1,400;1,500;1,600;1,700;1,800;1,900&display=swap" rel="stylesheet">
    <style>
        :root {
            color-scheme: dark;
        }
        body {
            margin: 0;
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(180deg, #10204a 0%, #091224 100%);
            color: #edf2f7;
        }
        .site-header {
            background: #16318c;
            padding: 1rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.2);
        }
        .nav-buttons {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .nav-button {
            background: #ffffff;
            color: #0f172a;
            border: none;
            border-radius: 18px;
            padding: 0.95rem 1.4rem;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            transition: transform 0.2s ease, background 0.2s ease;
        }
        .nav-button:hover {
            transform: translateY(-2px);
            background: #f1f5f9;
        }
        .profile-icon {
            width: 48px;
            height: 48px;
            border-radius: 16px;
            background: #ffffff;
            display: grid;
            place-items: center;
            color: #0f172a;
            font-size: 1.25rem;
            cursor: pointer;
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.18);
        }
        .main-panel {
            max-width: 1100px;
            margin: 2rem auto 3rem;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.96);
            border-radius: 32px;
            box-shadow: 0 35px 80px rgba(0, 0, 0, 0.18);
            color: #0f172a;
        }
        .main-panel h1 {
            margin: 0;
            font-family: 'Odibee Sans', cursive;
            font-size: clamp(2.5rem, 4vw, 4rem);
            letter-spacing: -0.04em;
        }
        .main-panel .summary {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            margin: 1rem 0 2rem;
            color: #334155;
        }
        .main-panel .summary p {
            margin: 0;
            font-size: 1rem;
            line-height: 1.7;
        }
        .bike-overview {
            display: grid;
            gap: 1.5rem;
        }
        .bike-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 28px;
            padding: 1.75rem;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.08);
        }
        .bike-card + .bike-card {
            margin-top: 1rem;
        }
        .bike-card h2 {
            margin: 0 0 1rem;
            color: #0f172a;
        }
        .bike-list {
            list-style: none;
            margin: 0;
            padding: 0;
            display: grid;
            gap: 1rem;
        }
        .bike-item {
            padding: 1.25rem 1.5rem;
            border-radius: 24px;
            border: 1px solid #cbd5e1;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            background: #f8fafc;
        }
        .bike-meta {
            display: grid;
            gap: 0.3rem;
        }
        .bike-meta strong {
            font-size: 1.1rem;
            display: block;
            color: #0f172a;
        }
        .bike-meta span {
            color: #475569;
            font-size: 0.95rem;
        }
        .bike-date {
            text-align: right;
            color: #475569;
            min-width: 140px;
        }
        .register-panel {
            display: grid;
            gap: 1rem;
            margin-top: 1.5rem;
        }
        .register-toggle {
            width: 100%;
            padding: 1.1rem 1.4rem;
            border-radius: 24px;
            border: 1px solid #cbd5e1;
            background: #e2e8f0;
            color: #0f172a;
            font-size: 1rem;
            font-weight: 700;
            text-align: left;
            cursor: pointer;
        }
        .register-toggle span {
            display: block;
            margin-top: 0.4rem;
            font-weight: 500;
            color: #475569;
            font-size: 0.95rem;
        }
        .register-form {
            background: #f8fafc;
            padding: 1rem;
            border-radius: 20px;
            border: 1px solid #cbd5e1;
            display: none;
            animation: fadeIn 0.25s ease-in;
        }
        .register-form.active {
            display: block;
        }
        .form-fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }
        .form-fields .field {
            display: grid;
            gap: 0.35rem;
            justify-items: start;
        }
        .form-fields label {
            color: #334155;
            font-weight: 600;
        }
        .form-fields input,
        .form-fields select {
            width: 85%;
            max-width: 360px;
            border-radius: 12px;
            border: 1px solid #cbd5e1;
            padding: 0.9rem 0.6rem;
            font: inherit;
            background: #ffffff;
            color: #0f172a;
            line-height: 1.2;
            box-sizing: border-box;
        }
        .form-actions {
            display: block;
            margin-top: 0.75rem;
        }
        .form-actions button {
            width: 100%;
            border-radius: 12px;
            padding: 0.95rem 0.9rem;
            font-weight: 700;
            background: #16318c;
            color: #ffffff;
            border: none;
            cursor: pointer;
            line-height: 1;
        }
        .form-actions button:hover {
            background: #0f2a7a;
        }
        .current-date {
            color: #0f172a;
            font-weight: 600;
        }
        @media (max-width: 820px) {
            .site-header {
                flex-direction: column;
                align-items: stretch;
            }
            .nav-buttons {
                justify-content: center;
            }
            .main-panel {
                margin: 1rem;
                padding: 1.5rem;
            }
            .form-fields {
                grid-template-columns: 1fr;
            }
            .form-fields input,
            .form-fields select {
                width: 100%;
                max-width: none;
            }
            .bike-item {
                flex-direction: column;
                align-items: flex-start;
            }
            .bike-date {
                width: 100%;
                text-align: left;
            }
            .ai-row {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 14px;
    padding: 1rem;
    margin-bottom: 0.75rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    transition: box-shadow 0.2s ease;
}
.ai-row:hover {
    box-shadow: 0 4px 14px rgba(0,0,0,0.08);
}

.ai-label {
    font-weight: 700;
    color: #0f172a;
}

.ai-value {
    color: #334155;
    font-size: 0.95rem;
}

.ai-buttons button {
    padding: 0.45rem 0.8rem;
    border-radius: 10px;
    font-weight: 600;
    border: none;
    cursor: pointer;
}

.ai-accept {
    background: #16a34a;
    color: white;
}

.ai-reject {
    background: #dc2626;
    color: white;
}


        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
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
                            <input id="colour" name="colour" placeholder="e.g. Blue">
                        </div>
                        <div class="field">
                            <label for="mpn">MPN</label>
                            <input id="mpn" name="mpn" placeholder="Manufacturer part number">
                        </div>
                        <div class="field">
                            <label for="no_gears">Gears</label>
                            <input id="no_gears" name="no_gears" type="number" min="0" placeholder="e.g. 16">
                        </div>
                        <div class="field">
                            <label for="brake_type">Brake Type</label>
                            <input id="brake_type" name="brake_type" placeholder="e.g. Disc">
                        </div>
                        <div class="field">
                            <label for="suspension">Suspension</label>
                            <input id="suspension" name="suspension" placeholder="e.g. Front">
                        </div>
                        <div class="field">
                            <label for="gender">Gender</label>
                            <input id="gender" name="gender" placeholder="e.g. Unisex">
                        </div>
                        <div class="field">
                            <label for="age_group">Age Group</label>
                            <input id="age_group" name="age_group" placeholder="e.g. Adult">
                        </div>
                        <div class="field">
                            <label for="images">Images</label>
                            <input id="images" name="images[]" type="file" accept="image/*" multiple>
                            <div style="margin-top:0.5rem; display:flex; gap:0.5rem; align-items:center;">
                                <button type="button" id="aiFillBtn" style="background:#0f2a7a;color:#fff;border:none;border-radius:10px;padding:0.5rem 0.65rem;cursor:pointer;" disabled>
                                    Auto-fill from images (AI)
                                </button>
                                <small id="aiHint" style="color:#475569;margin-left:0.5rem;">AI disabled if any fields are filled</small>
                            </div>
                            <div id="imagePreview" style="margin-top:0.75rem; display:flex; gap:0.5rem; flex-wrap:wrap;"></div>
                            <div id="aiReviewPanel" style="display:none; margin-top:1rem; padding:1rem; background:#e2e8f0; border-radius:12px;">
                                <h3 style="margin-top:0; color:#0f172a;">AI Suggestions</h3>
                                <div id="aiConfidence" style="margin-bottom:1rem; font-weight:600; color:#0f172a;"></div>
                                <p style="color:#475569; margin-bottom:1rem;">Review each field and choose whether to apply it.</p>
                                <div id="aiSuggestions"></div>
                            </div>
                        </div>
                    </div>
                    <div class="form-actions">
                        <button type="submit">Register Bike</button>
                    </div>
                </form>
                <div id="statusMessage" class="message" style="display:none"></div>
            </div>
        </section>
    </main>

    <script src="../assets/js/nav.js"></script>
    <script src="../assets/js/menubar.js"></script>
    <script>
        const statusMessage = document.getElementById('statusMessage');
        const bikeList = document.getElementById('bikeList');
        const bikeForm = document.getElementById('bikeForm');
        const toggleRegister = document.getElementById('toggleRegister');
        const registerForm = document.getElementById('bikeForm');
        const currentDate = document.getElementById('currentDate');

        const imageInput = document.getElementById("images");
        const aiBtn = document.getElementById("aiFillBtn");
        const aiHint = document.getElementById("aiHint");
        const imagePreview = document.getElementById("imagePreview");
        const aiPanel = document.getElementById("aiReviewPanel");
        const aiSuggestionsBox = document.getElementById("aiSuggestions");

        function showMessage(text, type = 'success') {
            statusMessage.textContent = text;
            statusMessage.className = 'message ' + type;
            statusMessage.style.display = 'block';
        }

        function clearMessage() {
            statusMessage.style.display = 'none';
        }

        function formatDate(dateString) {
            const date = new Date(dateString);
            return new Intl.DateTimeFormat('en-GB', { year: 'numeric', month: 'short', day: '2-digit' }).format(date);
        }

        function renderBikes(bikes) {
            if (!bikes.length) {
                bikeList.innerHTML = '<li style="color:#475569; padding:1rem 0;">No bikes registered yet.</li>';
                return;
            }

            bikeList.innerHTML = bikes.map(bike => `
                <li class="bike-item">
                    <div class="bike-meta">
                        <strong>${bike.Brand || 'Unknown'} ${bike.Model || ''}</strong>
                        <span>${bike.Type || 'Type unavailable'} · ${bike.Colour || 'Colour unavailable'}</span>
                    </div>
                    <div class="bike-date">
                        <span>${formatDate(bike.DateRegistered)}</span>
                        <div style="margin-top:0.4rem; color:#64748b; font-size:0.95rem;">${bike.MPN ? 'MPN: ' + bike.MPN : ''}</div>
                    </div>
                </li>
            `).join('');
        }

        async function fetchBikes() {
            try {
                const response = await fetch('../backend/owner_bikes_api.php', {
                    method: 'GET',
                    credentials: 'same-origin'
                });
                if (response.status === 401) {
                    bikeList.innerHTML = '<li style="color:#f43f5e; padding:1rem 0;">Please log in as an owner to view your bikes.</li>';
                    return;
                }
                const data = await response.json();
                if (data.success) {
                    renderBikes(data.bikes);
                } else {
                    bikeList.innerHTML = `<li style="color:#f43f5e; padding:1rem 0;">${data.message}</li>`;
                }
            } catch (error) {
                bikeList.innerHTML = '<li style="color:#f43f5e; padding:1rem 0;">Failed to load bikes.</li>';
                console.error(error);
            }
        }

        // Client-side image compression for faster AI
        async function compressImage(file, maxWidth = 1200) {
            return new Promise(resolve => {
                const img = new Image();
                img.onload = () => {
                    const canvas = document.createElement("canvas");
                    const scale = maxWidth / img.width;
                    canvas.width = maxWidth;
                    canvas.height = img.height * scale;

                    const ctx = canvas.getContext("2d");
                    ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

                    canvas.toBlob(blob => resolve(blob), "image/jpeg", 0.7);
                };
                img.src = URL.createObjectURL(file);
            });
        }

        // Enable AI button only when fields are empty
        function checkFieldsEmpty() {
            const fields = ["brand","model","type","wheel_size","colour","mpn","no_gears","brake_type","suspension","gender","age_group"];
            return fields.every(id => document.getElementById(id).value.trim() === "");
        }

        imageInput.addEventListener("change", () => {
            imagePreview.innerHTML = "";
            const files = Array.from(imageInput.files);

            files.forEach(file => {
                const img = document.createElement("img");
                img.src = URL.createObjectURL(file);
                img.style.width = "90px";
                img.style.height = "90px";
                img.style.objectFit = "cover";
                img.style.borderRadius = "10px";
                imagePreview.appendChild(img);
            });

            aiBtn.disabled = !checkFieldsEmpty();
            aiHint.textContent = aiBtn.disabled ? "AI disabled if any fields are filled" : "AI ready";
        });

        // AI button: show suggestions only (no auto-fill)
        aiBtn.addEventListener("click", async () => {
            if (!imageInput.files.length) {
                alert("Please upload at least one image.");
                return;
            }

            aiBtn.textContent = "Identifying...";
            aiBtn.disabled = true;
            aiHint.textContent = "Contacting AI…";

            const originalFile = imageInput.files[0];
            const compressed = await compressImage(originalFile);
            const formData = new FormData();
            formData.append("bikeImage", compressed, "compressed.jpg");

            const response = await fetch("identify-bike.php", {
                method: "POST",
                body: formData
            });

            const data = await response.json();

            if (data.error) {
                alert("AI could not identify the bike.");
                aiBtn.textContent = "Auto-fill from images (AI)";
                aiBtn.disabled = false;
                aiHint.textContent = "AI disabled if any fields are filled";
                return;
            }

            if (data.confidence) {
                const pct = Math.round(data.confidence * 100);
                document.getElementById("aiConfidence").innerHTML =
                    `AI Confidence: <span style="color:#16318c">${pct}%</span>`;
            } else {
                document.getElementById("aiConfidence").textContent = "";
            }

            async function tryImage(file) {
                const compressed = await compressImage(file);
                const formData = new FormData();
                formData.append("bikeImage", compressed, "compressed.jpg");

                const response = await fetch("../backend/identify-bike.php", {
                    method: "POST",
                    body: formData
                });

                return response.json();
            }

            aiBtn.addEventListener("click", async () => {
                aiBtn.textContent = "Identifying...";
                aiBtn.disabled = true;

                const files = Array.from(imageInput.files);
                let data = null;

                for (let i = 0; i < files.length; i++) {
                    data = await tryImage(files[i]);
                    if (!data.error) break; // success
                }

                if (!data || data.error) {
                    alert("AI could not identify the bike from any image.");
                    aiBtn.textContent = "Auto-fill from images (AI)";
                    aiBtn.disabled = false;
                    return;
                }
            });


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
