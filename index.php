<?php require_once 'config.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exam Monitoring System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #0f172a; color: white; font-family: 'Segoe UI', Arial, sans-serif; }
        .header { background: linear-gradient(135deg, #1e293b 0%, #334155 100%); padding: 20px 30px; box-shadow: 0 4px 20px rgba(0,0,0,0.5); position: sticky; top: 0; z-index: 100; }
        .header h1 { font-size: 1.8rem; font-weight: 600; }
        .stats-bar { background: #1e293b; padding: 15px 30px; display: flex; gap: 30px; border-bottom: 1px solid #334155; }
        .stat-item { display: flex; align-items: center; gap: 10px; }
        .stat-icon { width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
        .stat-icon.green { background: rgba(34, 197, 94, 0.2); color: #22c55e; }
        .stat-icon.blue { background: rgba(59, 130, 246, 0.2); color: #3b82f6; }
        .stat-icon.orange { background: rgba(249, 115, 22, 0.2); color: #f97316; }
        .camera-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; padding: 30px; max-width: 1600px; margin: 0 auto; }
        @media (max-width: 1200px) { .camera-grid { grid-template-columns: 1fr; } }
        .camera-card { background: #1e293b; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.3); transition: transform 0.3s; }
        .camera-card:hover { transform: translateY(-5px); }
        .video-container { position: relative; width: 100%; padding-bottom: 56.25%; background: #000; }
        .video-container video { position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; }
        .camera-overlay { position: absolute; top: 0; left: 0; right: 0; padding: 15px; background: linear-gradient(180deg, rgba(0,0,0,0.8) 0%, transparent 100%); z-index: 10; }
        .camera-name { font-size: 1.1rem; font-weight: 600; display: flex; align-items: center; gap: 10px; }
        .status-badge { display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: 20px; font-size: 0.85rem; background: rgba(34, 197, 94, 0.2); color: #22c55e; }
        .status-dot { width: 8px; height: 8px; border-radius: 50%; background: #22c55e; animation: pulse 2s infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
        .camera-controls { padding: 15px; background: #0f172a; display: flex; gap: 8px; }
        .btn-cam { flex: 1; padding: 10px; border: none; border-radius: 8px; cursor: pointer; font-size: 0.9rem; font-weight: 500; transition: all 0.3s; display: flex; align-items: center; justify-content: center; gap: 5px; }
        .btn-record { background: #3b82f6; color: white; }
        .btn-record:hover { background: #2563eb; }
        .btn-record.recording { background: #ef4444; animation: blink 1s infinite; }
        @keyframes blink { 0%, 50% { opacity: 1; } 51%, 100% { opacity: 0.7; } }
        .btn-snapshot { background: #8b5cf6; color: white; }
        .btn-snapshot:hover { background: #7c3aed; }
        .btn-flag { background: #f59e0b; color: white; }
        .btn-flag:hover { background: #d97706; }
        .incidents-panel { position: fixed; right: -400px; top: 0; width: 400px; height: 100vh; background: #1e293b; box-shadow: -4px 0 20px rgba(0,0,0,0.5); transition: right 0.3s; z-index: 200; overflow-y: auto; }
        .incidents-panel.open { right: 0; }
        .panel-header { padding: 20px; background: #0f172a; position: sticky; top: 0; z-index: 10; display: flex; justify-content: space-between; align-items: center; }
        .incident-item { background: #0f172a; padding: 15px; margin: 10px 15px; border-radius: 8px; border-left: 4px solid #f59e0b; }
        .incident-item.high { border-left-color: #ef4444; }
        .incident-item.critical { border-left-color: #dc2626; }
        .incident-item.low { border-left-color: #3b82f6; }
        .btn-top { padding: 10px 20px; border: none; border-radius: 8px; cursor: pointer; font-weight: 500; transition: all 0.3s; display: inline-flex; align-items: center; gap: 8px; }
        .btn-warning { background: #f59e0b; color: white; }
        .btn-warning:hover { background: #d97706; }
        .btn-primary { background: #3b82f6; color: white; }
        .btn-primary:hover { background: #2563eb; }
        .btn-success { background: #22c55e; color: white; }
        .btn-success:hover { background: #16a34a; }
        .btn-secondary { background: #64748b; color: white; }
        .btn-secondary:hover { background: #475569; }
        .loading { text-align: center; padding: 50px; font-size: 1.2rem; color: #64748b; }
    </style>
</head>
<body>
    <div class="header">
        <div class="d-flex justify-content-between align-items-center">
            <h1><i class="bi bi-camera-video-fill"></i> Exam Monitoring System</h1>
            <div class="d-flex gap-2">
                <button class="btn-top btn-secondary" onclick="location.href='cameras.php'">
                    <i class="bi bi-gear-fill"></i> Manage
                </button>
                <button class="btn-top btn-success" onclick="recordAll()">
                    <i class="bi bi-record-circle"></i> Record All
                </button>
                <button class="btn-top btn-warning" onclick="toggleIncidents()">
                    <i class="bi bi-exclamation-triangle-fill"></i> Incidents (<span id="incident-count">0</span>)
                </button>
                <button class="btn-top btn-primary" onclick="location.reload()">
                    <i class="bi bi-arrow-clockwise"></i> Refresh
                </button>
            </div>
        </div>
    </div>

    <div class="stats-bar">
        <div class="stat-item">
            <div class="stat-icon green"><i class="bi bi-camera-video"></i></div>
            <div>
                <div style="font-size: 0.85rem; color: #94a3b8;">Online Cameras</div>
                <div style="font-size: 1.3rem; font-weight: 600;" id="online-cameras">0</div>
            </div>
        </div>
        <div class="stat-item">
            <div class="stat-icon blue"><i class="bi bi-record-circle"></i></div>
            <div>
                <div style="font-size: 0.85rem; color: #94a3b8;">Recording</div>
                <div style="font-size: 1.3rem; font-weight: 600;" id="recording-count">0</div>
            </div>
        </div>
        <div class="stat-item">
            <div class="stat-icon orange"><i class="bi bi-exclamation-triangle"></i></div>
            <div>
                <div style="font-size: 0.85rem; color: #94a3b8;">Total Incidents</div>
                <div style="font-size: 1.3rem; font-weight: 600;" id="total-incidents">0</div>
            </div>
        </div>
    </div>

    <div class="camera-grid" id="camera-grid">
        <div class="loading">
            <div class="spinner-border text-primary" role="status"></div>
            <p class="mt-3">Loading cameras...</p>
        </div>
    </div>

    <div class="incidents-panel" id="incidents-panel">
        <div class="panel-header">
            <h5><i class="bi bi-exclamation-triangle-fill"></i> Recent Incidents</h5>
            <button class="btn-close btn-close-white" onclick="toggleIncidents()"></button>
        </div>
        <div id="incidents-list" style="padding-bottom: 20px;">
            <p style="text-align: center; color: #64748b; padding: 20px;">No incidents</p>
        </div>
    </div>

    <script>
        let cameras = [];
        let recordingStates = {};
        let mediaRecorders = {};
        let recordingStartTimes = {};

        document.addEventListener('DOMContentLoaded', () => {
            console.log('App starting...');
            loadCameras();
            loadIncidents();
            updateStats();
            setInterval(loadIncidents, 10000);
            setInterval(updateStats, 5000);
        });

        async function loadCameras() {
            try {
                const response = await fetch('api.php?action=get_cameras');
                const data = await response.json();
                
                if (data.success) {
                    cameras = data.cameras || [];
                    console.log('Loaded cameras:', cameras.length);
                    renderCameras();
                } else {
                    showError('Failed to load cameras');
                }
            } catch (error) {
                console.error('Error loading cameras:', error);
                showError('Error: ' + error.message);
            }
        }

        function renderCameras() {
            const grid = document.getElementById('camera-grid');
            
            if (cameras.length === 0) {
                grid.innerHTML = '<div class="loading"><p>No cameras. <a href="cameras.php" style="color: #3b82f6;">Add cameras</a></p></div>';
                return;
            }
            
            grid.innerHTML = cameras.map(camera => `
                <div class="camera-card">
                    <div class="video-container">
                        <div class="camera-overlay">
                            <div class="camera-name">
                                <span>${camera.camera_name}</span>
                                <span class="status-badge"><span class="status-dot"></span> LIVE</span>
                            </div>
                            <small style="color: #94a3b8;">${camera.position || 'No position'}</small>
                        </div>
                        <video id="video-${camera.id}" autoplay muted playsinline></video>
                    </div>
                    <div class="camera-controls">
                        <button class="btn-cam btn-record" onclick="toggleRecord(${camera.id})" id="rec-btn-${camera.id}">
                            <i class="bi bi-record-circle"></i> Record
                        </button>
                        <button class="btn-cam btn-snapshot" onclick="takeSnapshot(${camera.id})">
                            <i class="bi bi-camera-fill"></i> Snap
                        </button>
                        <button class="btn-cam btn-flag" onclick="flagIncident(${camera.id})">
                            <i class="bi bi-flag-fill"></i> Flag
                        </button>
                    </div>
                </div>
            `).join('');

            cameras.forEach(camera => startVideoStream(camera.id));
        }

        async function startVideoStream(cameraId) {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ 
                    video: { width: { ideal: 1280 }, height: { ideal: 720 } }, 
                    audio: false 
                });
                const video = document.getElementById(`video-${cameraId}`);
                if (video) video.srcObject = stream;
                console.log('Started stream for camera', cameraId);
            } catch (error) {
                console.error('Camera access error:', error);
            }
        }

        async function toggleRecord(cameraId) {
            const btn = document.getElementById(`rec-btn-${cameraId}`);
            
            if (recordingStates[cameraId]) {
                if (mediaRecorders[cameraId]) {
                    const stopTime = Date.now();
                    const startTime = recordingStartTimes[cameraId];
                    const durationSeconds = Math.floor((stopTime - startTime) / 1000);
                    console.log(`Stopping camera ${cameraId}, duration: ${durationSeconds}s`);
                    mediaRecorders[cameraId].duration = durationSeconds;
                    mediaRecorders[cameraId].stop();
                }
                recordingStates[cameraId] = false;
                btn.classList.remove('recording');
                btn.innerHTML = '<i class="bi bi-record-circle"></i> Record';
            } else {
                const video = document.getElementById(`video-${cameraId}`);
                const stream = video.srcObject;
                
                if (!stream) {
                    alert('Camera not ready');
                    return;
                }
                
                try {
                    const recorder = new MediaRecorder(stream);
                    const chunks = [];
                    recordingStartTimes[cameraId] = Date.now();
                    console.log(`Starting camera ${cameraId}`);
                    
                    recorder.ondataavailable = (e) => {
                        if (e.data.size > 0) chunks.push(e.data);
                    };
                    
                    recorder.onstop = async () => {
                        const blob = new Blob(chunks, { type: 'video/webm' });
                        const duration = recorder.duration || 0;
                        console.log(`Saving: ${blob.size} bytes, ${duration}s`);
                        await saveRecording(cameraId, blob, duration);
                    };
                    
                    recorder.start();
                    mediaRecorders[cameraId] = recorder;
                    recordingStates[cameraId] = true;
                    btn.classList.add('recording');
                    btn.innerHTML = '<i class="bi bi-stop-circle-fill"></i> Stop';
                } catch (error) {
                    console.error('Record error:', error);
                    alert('Failed to start: ' + error.message);
                }
            }
            updateStats();
        }

        async function saveRecording(cameraId, blob, durationSeconds) {
            const formData = new FormData();
            formData.append('recording', blob);
            formData.append('camera_id', cameraId);
            formData.append('duration_seconds', durationSeconds);
            
            console.log(`Uploading: ${blob.size} bytes, ${durationSeconds}s`);
            
            try {
                const response = await fetch('api.php?action=save_recording', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                console.log('Save response:', data);
                
                if (data.success) {
                    const m = Math.floor(durationSeconds / 60);
                    const s = durationSeconds % 60;
                    alert(`Saved! ${m}m ${s}s (${data.size_mb} MB)`);
                } else {
                    alert('Save failed: ' + data.message);
                }
            } catch (error) {
                console.error('Save error:', error);
                alert('Save error: ' + error.message);
            }
        }

        async function takeSnapshot(cameraId) {
            const video = document.getElementById(`video-${cameraId}`);
            if (!video || !video.videoWidth) {
                alert('Camera not ready');
                return;
            }
            
            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            canvas.getContext('2d').drawImage(video, 0, 0);
            
            canvas.toBlob(async (blob) => {
                const formData = new FormData();
                formData.append('snapshot', blob);
                formData.append('camera_id', cameraId);
                
                try {
                    const response = await fetch('api.php?action=save_snapshot', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await response.json();
                    if (data.success) alert('Snapshot saved!');
                    else alert('Failed: ' + data.message);
                } catch (error) {
                    alert('Error: ' + error.message);
                }
            }, 'image/jpeg', 0.95);
        }

        async function flagIncident(cameraId) {
            const description = prompt('Describe incident:');
            if (!description) return;
            const severity = prompt('Severity (low/medium/high/critical):', 'medium');
            
            try {
                const response = await fetch('api.php?action=create_incident', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({
                        camera_id: cameraId,
                        incident_type: 'manual_flag',
                        severity: severity || 'medium',
                        description: description
                    })
                });
                const data = await response.json();
                if (data.success) {
                    alert('Incident flagged!');
                    loadIncidents();
                    updateStats();
                }
            } catch (error) {
                alert('Error: ' + error.message);
            }
        }

        function recordAll() {
            let count = 0;
            cameras.forEach(c => {
                if (!recordingStates[c.id]) {
                    toggleRecord(c.id);
                    count++;
                }
            });
            if (count > 0) alert(`Recording ${count} cameras`);
        }

        function toggleIncidents() {
            document.getElementById('incidents-panel').classList.toggle('open');
        }

        async function loadIncidents() {
            try {
                const response = await fetch('api.php?action=get_incidents');
                const data = await response.json();
                if (data.success) {
                    const incidents = data.incidents || [];
                    document.getElementById('incident-count').textContent = incidents.length;
                    const list = document.getElementById('incidents-list');
                    if (incidents.length === 0) {
                        list.innerHTML = '<p style="text-align: center; color: #64748b; padding: 20px;">No incidents</p>';
                    } else {
                        list.innerHTML = incidents.map(inc => `
                            <div class="incident-item ${inc.severity}">
                                <div class="d-flex justify-content-between mb-2">
                                    <strong>${inc.camera_name}</strong>
                                    <span class="badge bg-${getSeverityColor(inc.severity)}">${inc.severity.toUpperCase()}</span>
                                </div>
                                <p class="mb-1" style="font-size: 0.9rem;">${inc.description || inc.incident_type}</p>
                                <small style="color: #94a3b8;">${new Date(inc.timestamp).toLocaleString()}</small>
                            </div>
                        `).join('');
                    }
                }
            } catch (error) {
                console.error('Load incidents error:', error);
            }
        }

        async function updateStats() {
            document.getElementById('online-cameras').textContent = cameras.length;
            const rc = Object.values(recordingStates).filter(r => r).length;
            document.getElementById('recording-count').textContent = rc;
            try {
                const response = await fetch('api.php?action=get_incidents');
                const data = await response.json();
                if (data.success) {
                    document.getElementById('total-incidents').textContent = data.incidents.length;
                }
            } catch (error) {
                console.error('Update stats error:', error);
            }
        }

        function getSeverityColor(s) {
            const colors = { low: 'info', medium: 'warning', high: 'danger', critical: 'danger' };
            return colors[s] || 'secondary';
        }

        function showError(msg) {
            document.getElementById('camera-grid').innerHTML = `<div class="loading"><p style="color: #ef4444;">${msg}</p></div>`;
        }
    </script>
</body>
</html>
