<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Camera Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { background: #0f172a; color: white; font-family: 'Segoe UI', Arial, sans-serif; }
        .header { background: linear-gradient(135deg, #1e293b 0%, #334155 100%); padding: 20px 30px; margin-bottom: 30px; }
        .container { max-width: 1200px; }
        .camera-card { background: #1e293b; border-radius: 12px; padding: 20px; margin-bottom: 15px; display: flex; justify-content: space-between; align-items: center; border: 2px solid transparent; transition: all 0.3s; }
        .camera-card:hover { border-color: #3b82f6; transform: translateX(5px); }
        .camera-info h5 { margin: 0 0 5px 0; }
        .camera-info small { color: #94a3b8; }
        .status-badge { padding: 5px 12px; border-radius: 20px; font-size: 0.85rem; margin-left: 10px; }
        .status-online { background: rgba(34, 197, 94, 0.2); color: #22c55e; }
        .status-offline { background: rgba(239, 68, 68, 0.2); color: #ef4444; }
        .status-maintenance { background: rgba(249, 115, 22, 0.2); color: #f97316; }
        .btn-action { padding: 8px 15px; border: none; border-radius: 8px; margin: 0 3px; cursor: pointer; transition: all 0.3s; }
        .btn-edit { background: #3b82f6; color: white; }
        .btn-edit:hover { background: #2563eb; }
        .btn-delete { background: #ef4444; color: white; }
        .btn-delete:hover { background: #dc2626; }
        .btn-add { background: #22c55e; color: white; padding: 12px 24px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; }
        .btn-add:hover { background: #16a34a; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 1000; }
        .modal.active { display: flex; align-items: center; justify-content: center; }
        .modal-content { background: #1e293b; padding: 30px; border-radius: 12px; width: 90%; max-width: 500px; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 500; }
        .form-group input, .form-group select { width: 100%; padding: 10px; border-radius: 8px; border: 1px solid #334155; background: #0f172a; color: white; }
        .form-group input:focus, .form-group select:focus { outline: none; border-color: #3b82f6; }
    </style>
</head>
<body>
    <div class="header">
        <div class="d-flex justify-content-between align-items-center">
            <h2><i class="bi bi-camera-video"></i> Camera Management</h2>
            <a href="index.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Back</a>
        </div>
    </div>

    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4>All Cameras (<span id="camera-count">0</span>)</h4>
            <button class="btn-add" onclick="openAddModal()">
                <i class="bi bi-plus-circle"></i> Add Camera
            </button>
        </div>

        <div id="camera-list">
            <div class="text-center p-5">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="mt-3">Loading...</p>
            </div>
        </div>
    </div>

    <div class="modal" id="camera-modal">
        <div class="modal-content">
            <h4 id="modal-title">Add Camera</h4>
            <form id="camera-form">
                <input type="hidden" id="camera-id">
                <div class="form-group">
                    <label>Camera Name *</label>
                    <input type="text" id="camera-name" required placeholder="e.g., Front Left Camera">
                </div>
                <div class="form-group">
                    <label>Camera IP *</label>
                    <input type="text" id="camera-ip" required placeholder="e.g., 192.168.1.101">
                </div>
                <div class="form-group">
                    <label>Position</label>
                    <input type="text" id="camera-position" placeholder="e.g., Front Left Corner">
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select id="camera-status">
                        <option value="online">Online</option>
                        <option value="offline">Offline</option>
                        <option value="maintenance">Maintenance</option>
                    </select>
                </div>
                <div class="d-flex gap-2 mt-4">
                    <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-check-circle"></i> Save</button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let cameras = [];
        document.addEventListener('DOMContentLoaded', loadCameras);

        async function loadCameras() {
            try {
                const response = await fetch('api.php?action=get_all_cameras');
                const data = await response.json();
                if (data.success) {
                    cameras = data.cameras || [];
                    renderCameras();
                }
            } catch (error) {
                console.error('Error:', error);
                document.getElementById('camera-list').innerHTML = '<p class="text-danger text-center">Failed to load</p>';
            }
        }

        function renderCameras() {
            const list = document.getElementById('camera-list');
            document.getElementById('camera-count').textContent = cameras.length;
            
            if (cameras.length === 0) {
                list.innerHTML = '<div class="text-center p-5"><p>No cameras. Add your first!</p></div>';
                return;
            }
            
            list.innerHTML = cameras.map(c => `
                <div class="camera-card">
                    <div class="camera-info">
                        <h5>${c.camera_name} <span class="status-badge status-${c.status}">${c.status.toUpperCase()}</span></h5>
                        <small><i class="bi bi-globe"></i> ${c.camera_ip} | <i class="bi bi-geo-alt"></i> ${c.position || 'No position'}</small>
                    </div>
                    <div>
                        <button class="btn-action btn-edit" onclick="editCamera(${c.id})"><i class="bi bi-pencil"></i> Edit</button>
                        <button class="btn-action btn-delete" onclick="deleteCamera(${c.id}, '${c.camera_name}')"><i class="bi bi-trash"></i> Delete</button>
                    </div>
                </div>
            `).join('');
        }

        function openAddModal() {
            document.getElementById('modal-title').textContent = 'Add Camera';
            document.getElementById('camera-form').reset();
            document.getElementById('camera-id').value = '';
            document.getElementById('camera-modal').classList.add('active');
        }

        function editCamera(id) {
            const c = cameras.find(cam => cam.id === id);
            if (!c) return;
            document.getElementById('modal-title').textContent = 'Edit Camera';
            document.getElementById('camera-id').value = c.id;
            document.getElementById('camera-name').value = c.camera_name;
            document.getElementById('camera-ip').value = c.camera_ip;
            document.getElementById('camera-position').value = c.position || '';
            document.getElementById('camera-status').value = c.status;
            document.getElementById('camera-modal').classList.add('active');
        }

        function closeModal() {
            document.getElementById('camera-modal').classList.remove('active');
        }

        document.getElementById('camera-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const id = document.getElementById('camera-id').value;
            const data = {
                camera_name: document.getElementById('camera-name').value,
                camera_ip: document.getElementById('camera-ip').value,
                position: document.getElementById('camera-position').value,
                status: document.getElementById('camera-status').value
            };
            
            try {
                const action = id ? 'update_camera' : 'add_camera';
                if (id) data.camera_id = id;
                
                const response = await fetch('api.php?action=' + action, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(data)
                });
                
                const result = await response.json();
                if (result.success) {
                    alert(id ? 'Camera updated!' : 'Camera added!');
                    closeModal();
                    loadCameras();
                } else {
                    alert('Error: ' + result.message);
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        });

        async function deleteCamera(id, name) {
            if (!confirm(`Delete "${name}"?\n\nThis will delete all incidents and recordings.`)) return;
            
            try {
                const response = await fetch('api.php?action=delete_camera', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({camera_id: id})
                });
                const data = await response.json();
                if (data.success) {
                    alert('Deleted!');
                    loadCameras();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }
    </script>
</body>
</html>
