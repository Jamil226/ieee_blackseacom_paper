<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>V2X Data Monitor</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .type-telemetry { color: #0d6efd; font-weight: bold; }
        .type-emergency { color: #dc3545; font-weight: bold; background-color: #ffe6e6; }
        pre { margin: 0; font-size: 0.85em; }
    </style>
</head>
<body class="bg-light">

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>V2X Communication Monitor</h1>
        <div>
            <span class="badge bg-secondary" id="last-updated">Last Updated: Never</span>
            <button class="btn btn-sm btn-outline-primary ms-2" onclick="fetchData()">Refresh Now</button>
        </div>
    </div>
    
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <table class="table table-hover table-striped mb-0">
                <thead class="table-dark">
                    <tr>
                        <th scope="col" style="width: 180px;">Timestamp</th>
                        <th scope="col" style="width: 200px;">Device ID</th>
                        <th scope="col" style="width: 150px;">Type</th>
                        <th scope="col">Payload</th>
                    </tr>
                </thead>
                <tbody id="log-table-body">
                    <tr><td colspan="4" class="text-center py-3">Loading logs...</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    const API_URL = '/api/v1/monitor/data';

    async function fetchData() {
        try {
            const res = await fetch(API_URL);
            const data = await res.json();
            renderTable(data);
            document.getElementById('last-updated').textContent = 'Last Updated: ' + new Date().toLocaleTimeString();
        } catch (e) {
            console.error('Fetch error:', e);
        }
    }

    function renderTable(logs) {
        const tbody = document.getElementById('log-table-body');
        tbody.innerHTML = '';
        
        if (logs.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center py-3">No logs found.</td></tr>';
            return;
        }

        logs.forEach(log => {
            const isEmergency = log.type.includes('EMERGENCY');
            const rowClass = isEmergency ? 'table-danger' : '';
            const typeClass = isEmergency ? 'type-emergency' : 'type-telemetry';
            
            const tr = document.createElement('tr');
            tr.className = rowClass;
            tr.innerHTML = `
                <td>${new Date(log.created_at).toLocaleString()}</td>
                <td><span class="font-monospace">${log.device_id}</span></td>
                <td><span class="${typeClass}">${log.type}</span></td>
                <td><pre>${JSON.stringify(log.payload, null, 2)}</pre></td>
            `;
            tbody.appendChild(tr);
        });
    }

    // Initial fetch
    fetchData();

    // Auto-refresh every 2 seconds
    setInterval(fetchData, 2000);
</script>

</body>
</html>
