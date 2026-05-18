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
            justify-items: start; /* keep inputs aligned to left so they can be narrower than the column */
        }
        .form-fields label {
            color: #334155;
            font-weight: 600;
        }
        .form-fields input,
        .form-fields select {
            width: 85%;
            max-width: 360px; /* keep inputs visually thinner on wide screens */
            border-radius: 12px;
            border: 1px solid #cbd5e1;
            padding: 0.9rem 0.6rem; /* taller inputs */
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
            padding: 0.95rem 0.9rem; /* slightly taller button */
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
            <button class="nav-button" onclick="window.location.href='owner_dashboard.php'">My Reports</button>
        </div>
        <div class="profile-icon" title="Owner profile">👤</div>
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
                                <button type="button" id="aiFillBtn" style="background:#0f2a7a;color:#fff;border:none;border-radius:10px;padding:0.5rem 0.65rem;cursor:pointer;" disabled>Auto-fill from images (AI)</button>
                                <small id="aiHint" style="color:#475569;margin-left:0.5rem;">AI disabled if any fields are filled</small>
                            </div>
                            <div id="imagePreview" style="margin-top:0.75rem; display:flex; gap:0.5rem; flex-wrap:wrap;"></div>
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
