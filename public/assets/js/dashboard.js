/**
 * dashboard.js
 *
 * Client-side helpers for the owner dashboard: section switching,
 * data loading (profile, bikes, reports) and profile image upload.
 */

function showSection(id) {
  document.querySelectorAll('.section').forEach((s) => s.classList.remove('active'));
  document.getElementById(id).classList.add('active');
}

async function loadProfile() {
  const res = await fetch('../backend/owner_profile_api.php');
  const data = await res.json();
  if (data.success) {
    document.getElementById('fname').value = data.user.Fname;
    document.getElementById('lname').value = data.user.Lname;
    document.getElementById('email').value = data.user.Email;
  }
}

document.getElementById('profileForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const formData = new FormData(e.target);
  const res = await fetch('../backend/owner_profile_api.php', { method: 'POST', body: formData });
  const data = await res.json();
  document.getElementById('profileMessage').innerText = data.message;
});

document.getElementById('passwordForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const formData = new FormData(e.target);
  const res = await fetch('../backend/owner_password_api.php', { method: 'POST', body: formData });
  const data = await res.json();
  document.getElementById('passwordMessage').innerText = data.message;
});

async function loadBikes() {
  const res = await fetch('../backend/owner_bikes_list_api.php');
  const data = await res.json();
  document.getElementById('bikeList').innerHTML = data.bikes
    .map((b) => `<div>${b.Brand} ${b.Model}</div>`)
    .join('');
}

async function loadReports() {
  const res = await fetch('../backend/owner_reports_api.php');
  const data = await res.json();
  document.getElementById('reportList').innerHTML = data.reports
    .map((r) => `<div>${r.ReportDate} — ${r.ReportLatitude}, ${r.ReportLongitude}</div>`)
    .join('');
}

function logout() {
  window.location.href = 'logout.php';
}

async function uploadProfileImage() {
  const fileInput = document.getElementById('profileImage');
  if (!fileInput.files.length) {
    alert('Please select an image first');
    return;
  }

  const formData = new FormData();
  formData.append('image', fileInput.files[0]);

  const res = await fetch('../backend/owner_profile_image_api.php', {
    method: 'POST',
    body: formData,
  });

  const data = await res.json();
  alert(data.message);

  if (data.success) {
    loadProfile(); // refresh image
  }
}

if (data.user.ProfileImage) {
  document.getElementById('profilePreview').src = data.user.ProfileImage;
} else {
  document.getElementById('profilePreview').src = '../images/default_profile.png';
}

loadProfile();
loadBikes();
loadReports();
