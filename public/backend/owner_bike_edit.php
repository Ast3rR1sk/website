<?php
/**
 * owner_bike_edit.php
 *
 * Page to view and edit a single bike's details. Submits updates via
 * AJAX to owner_bikes_api.php?action=update
 */

require __DIR__ . '/auth.php';
require_role('owner');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Edit Bike</title>
    <link rel="stylesheet" href="../assets/css/stylesheet.css">
    <style>
        body { font-family: Poppins, sans-serif; background:#f3f4f6; margin:0; padding:2rem; }
        .container { max-width:900px; margin:0 auto; background:#fff; padding:1.5rem; border-radius:12px; }
        .row { display:grid; grid-template-columns:1fr 1fr; gap:1rem; }
        label { font-weight:600; margin-bottom:0.25rem; display:block; }
        input, select { width:100%; padding:0.6rem; border-radius:8px; border:1px solid #cbd5e1; }
        .actions { margin-top:1rem; display:flex; gap:0.5rem; }
        .btn { padding:0.7rem 1rem; border-radius:8px; border:none; cursor:pointer; }
        .btn-primary { background:#16318c; color:#fff; }
        .btn-secondary { background:#e5e7eb; }
        #status { margin-top:1rem; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Edit Bike</h1>
        <p id="subtitle">Loading...</p>

        <form id="editForm">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="bike_id" id="bike_id" value="">
            <div class="row">
                <div>
                    <label for="brand">Brand</label>
                    <input id="brand" name="brand" required>

                    <label for="model">Model</label>
                    <input id="model" name="model" required>

                    <label for="type">Type</label>
                    <input id="type" name="type" required>

                    <label for="wheel_size">Wheel Size</label>
                    <input id="wheel_size" name="wheel_size" type="number" step="0.5">
                </div>
                <div>
                    <label for="colour">Colour</label>
                    <input id="colour" name="colour">

                    <label for="mpn">MPN</label>
                    <input id="mpn" name="mpn">

                    <label for="no_gears">Gears</label>
                    <input id="no_gears" name="no_gears" type="number" min="0">

                    <label for="brake_type">Brake Type</label>
                    <input id="brake_type" name="brake_type">
                </div>
            </div>

            <div style="margin-top:1rem;">
                <label for="suspension">Suspension</label>
                <input id="suspension" name="suspension">

                <label for="gender" style="margin-top:0.5rem;">Gender</label>
                <input id="gender" name="gender">

                <label for="age_group" style="margin-top:0.5rem;">Age Group</label>
                <input id="age_group" name="age_group">

                <label for="images" style="margin-top:0.5rem;">Upload images (optional)</label>
                <input id="images" name="images[]" type="file" accept="image/*" multiple>
                <div id="existingImages" style="margin-top:0.75rem; display:flex; gap:0.5rem; flex-wrap:wrap;"></div>
                <small style="color:#475569; display:block; margin-top:0.5rem;">Click an image to mark it for removal; new images will be appended.</small>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">Save changes</button>
                <a href="owner_bikes.php" class="btn btn-secondary" style="text-decoration:none; display:inline-flex; align-items:center; justify-content:center;">Back</a>
            </div>
            <div id="status"></div>
        </form>
    </div>

    <script>
        const params = new URLSearchParams(window.location.search);
        const bikeId = params.get('bike_id');
        const status = document.getElementById('status');
        const subtitle = document.getElementById('subtitle');

        if (!bikeId) {
            subtitle.textContent = 'Missing bike id.';
            document.getElementById('editForm').style.display = 'none';
        } else {
            document.getElementById('bike_id').value = bikeId;
            fetch('owner_bikes_api.php?bike_id=' + encodeURIComponent(bikeId), { credentials: 'same-origin' })
                .then(r => r.json())
                .then(data => {
                    if (!data.success) throw new Error(data.message || 'Failed to load');
                    const b = data.bike;
                    const imgs = data.images || [];
                    subtitle.textContent = `${b.Brand} ${b.Model} — ${b.MPN || ''}`;
                    document.getElementById('brand').value = b.Brand || '';
                    document.getElementById('model').value = b.Model || '';
                    document.getElementById('type').value = b.Type || '';
                    document.getElementById('wheel_size').value = b.WheelSize || '';
                    document.getElementById('colour').value = b.Colour || '';
                    document.getElementById('mpn').value = b.MPN || '';
                    document.getElementById('no_gears').value = b.NoGears || '';
                    document.getElementById('brake_type').value = b.BrakeType || '';
                    document.getElementById('suspension').value = b.Suspension || '';
                    document.getElementById('gender').value = b.Gender || '';
                    document.getElementById('age_group').value = b.AgeGroup || '';

                    // Render existing images
                    const existing = document.getElementById('existingImages');
                    existing.innerHTML = '';
                    imgs.forEach(id => {
                        const wrap = document.createElement('div');
                        wrap.style.position = 'relative';
                        wrap.style.cursor = 'pointer';

                        const img = document.createElement('img');
                        img.src = 'owner_bike_image.php?image_id=' + encodeURIComponent(id);
                        img.style.width = '120px';
                        img.style.height = '84px';
                        img.style.objectFit = 'cover';
                        img.style.borderRadius = '8px';
                        img.dataset.imageId = id;

                        const badge = document.createElement('div');
                        badge.textContent = 'Remove';
                        badge.style.position = 'absolute';
                        badge.style.top = '6px';
                        badge.style.right = '6px';
                        badge.style.background = 'rgba(0,0,0,0.6)';
                        badge.style.color = '#fff';
                        badge.style.padding = '3px 6px';
                        badge.style.fontSize = '12px';
                        badge.style.borderRadius = '6px';
                        badge.style.display = 'none';

                        wrap.appendChild(img);
                        wrap.appendChild(badge);

                        // toggle removal on click
                        wrap.addEventListener('click', () => {
                            const id = img.dataset.imageId;
                            if (wrap.dataset.removed === '1') {
                                wrap.dataset.removed = '0';
                                wrap.style.opacity = '1';
                                badge.style.display = 'none';
                                removedIds.delete(id);
                            } else {
                                wrap.dataset.removed = '1';
                                wrap.style.opacity = '0.35';
                                badge.style.display = 'block';
                                removedIds.add(id);
                            }
                        });

                        existing.appendChild(wrap);
                    });
                })
                .catch(err => {
                    subtitle.textContent = 'Failed to load bike: ' + err.message;
                    document.getElementById('editForm').style.display = 'none';
                });
        }

        const removedIds = new Set();

        document.getElementById('editForm').addEventListener('submit', function (e) {
            e.preventDefault();
            status.textContent = 'Saving...';

            const form = document.getElementById('editForm');
            const fd = new FormData(form);

            // append remove_image_ids[] for any images marked for deletion
            removedIds.forEach(id => fd.append('remove_image_ids[]', id));

            fetch('owner_bikes_api.php', {
                method: 'POST',
                credentials: 'same-origin',
                body: fd
            }).then(r => r.json())
              .then(data => {
                  if (data.success) {
                      status.style.color = 'green';
                      status.textContent = data.message || 'Saved.';
                      setTimeout(() => { window.location.href = 'owner_bikes.php'; }, 900);
                  } else {
                      status.style.color = 'red';
                      status.textContent = data.message || 'Failed to save.';
                  }
              }).catch(err => {
                  status.style.color = 'red';
                  status.textContent = 'Error: ' + err.message;
              });
        });
    </script>
</body>
</html>
