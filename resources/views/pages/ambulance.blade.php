@extends('layouts.app')

@section('content')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

<style>
    .premium-container { font-family: 'Inter', sans-serif; background-color: #f8fafc; padding-top: 2rem; padding-bottom: 5rem; }
    .luxury-shadow { box-shadow: 0 20px 40px rgba(15, 23, 42, 0.04), 0 1px 3px rgba(15, 23, 42, 0.02); }
    .hero-gradient { background: linear-gradient(135deg, #fff5f5 0%, #ffffff 100%); border: 1px solid rgba(220, 53, 69, 0.1); border-radius: 32px; position: relative; overflow: hidden; }
    .glass-card { background: rgba(255, 255, 255, 0.95); backdrop-filter: blur(20px); border: 1px solid rgba(255, 255, 255, 0.8); border-radius: 28px; }
    .map-container { border-radius: 28px; overflow: hidden; border: 1px solid rgba(0, 0, 0, 0.05); }
    .btn-kirim { background: linear-gradient(135deg, #dc3545 0%, #a71d2a 100%); border: none; padding: 16px; border-radius: 16px; font-weight: 700; color: white; transition: all 0.4s ease; }
    .btn-kirim:hover:not(:disabled) { transform: translateY(-4px); box-shadow: 0 15px 30px rgba(220, 53, 69, 0.3); }
    .form-control { border-radius: 14px; padding: 14px 16px; border: 2px solid #e2e8f0; background-color: #f8fafc; transition: all 0.3s ease; font-weight: 500; }
    .form-control:focus { background-color: #ffffff; border-color: #dc3545; box-shadow: 0 0 0 4px rgba(220, 53, 69, 0.1); }
    .form-control::placeholder { color: #b2bbcaff; opacity: 1; }
    @media (max-width: 768px) { .map-container { min-height: 400px !important; } }

    /* Pulse Animation */
    @keyframes pulse-red {
        0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.7); }
        70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(220, 53, 69, 0); }
        100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(220, 53, 69, 0); }
    }
    .pulse-indicator-red {
        width: 10px; height: 10px; background: #dc3545; border-radius: 50%;
        display: inline-block; animation: pulse-red 2s infinite; margin-right: 8px;
    }
    .status-badge-red {
        background: rgba(220, 53, 69, 0.08); color: #dc3545; font-size: 0.65rem;
        font-weight: 800; padding: 6px 12px; border-radius: 50px; text-transform: uppercase;
        letter-spacing: 0.5px; border: 1px solid rgba(220, 53, 69, 0.2);
    }
</style>

<div class="container premium-container py-4">
    <div class="row g-4 justify-content-center" data-aos="fade-up">
        <div class="col-lg-5">
            <div class="form-section p-4 luxury-shadow glass-card border-0" style="border-left: 8px solid #dc3545 !important;">
                <h5 class="fw-bold mb-4 d-flex align-items-center text-danger">
                    <span class="bg-danger text-white rounded-circle p-2 me-3 d-flex shadow-sm">
                        <i class="bi bi-truck fs-6"></i>
                    </span>
                    Ambulan Jemput Gratis
                </h5>

                <div class="mb-4 text-center">
                    <span class="status-badge-red text-shadow-none">
                        <span class="pulse-indicator-red"></span> SIAGA 24 JAM - EMERGENCY READY
                    </span>
                </div>
                
                <form id="ambulanForm">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary text-uppercase">Nama Lengkap Pasien</label>
                        <input type="text" id="amb_name" class="form-control" placeholder="Nama pasien sesuai KTP" oninput="validateForm()">
                    </div>
                    <div class="mb-3 text-center">
                        <button type="button" onclick="getLocation()" class="btn btn-outline-danger btn-sm rounded-pill px-4 shadow-sm">
                            <i class="bi bi-crosshair me-2"></i> Gunakan Lokasi GPS Saya
                        </button>
                    </div>
                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label small fw-bold text-secondary text-uppercase mb-0">Alamat Jemput</label>
                            <span class="badge bg-light text-muted border text-[11px] font-normal">
                                <i class="bi bi-geo-alt text-danger me-1"></i>Hitung Jarak Otomatis
                            </span>
                        </div>
                        <div class="position-relative">
                            <textarea id="amb_address" class="form-control" rows="3" placeholder="Ketik nama jalan, desa, kelurahan, atau kecamatan (misal: Jl. Hayam Wuruk, Kaliwates)..."></textarea>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-1">
                            <small class="text-muted" style="font-size: 11px;">
                                <i class="bi bi-info-circle me-1"></i>Ketik alamat atau klik di peta untuk menghitung jarak.
                            </small>
                            <button type="button" onclick="forceCheckAddressDistance()" class="btn btn-link btn-sm p-0 text-danger text-decoration-none fw-semibold" style="font-size: 11px;">
                                <i class="bi bi-arrow-repeat me-1"></i>Cek Jarak Sekarang
                            </button>
                        </div>
                        <div id="amb_dist-status" class="mt-2 text-center"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary text-uppercase">Detail Rumah</label>
                        <textarea id="amb_detail" class="form-control" rows="2" placeholder="Contoh: Depan Mushola, Pagar Hitam No. 12" oninput="validateForm()"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary text-uppercase">No. Telepon / WhatsApp</label>
                        <input type="tel" id="amb_phone" class="form-control" placeholder="Contoh: 081234567890" oninput="validateForm()">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-secondary text-uppercase">Gejala</label>
                        <textarea id="amb_gejala" class="form-control" rows="3" placeholder="Contoh: Batuk, meriang, panas, tidak sadar, kejang" oninput="validateForm()"></textarea>
                    </div>
                    <button type="button" id="amb_btnSubmit" onclick="handleSubmit()" class="btn btn-danger btn-kirim w-100 shadow" disabled>
                        <i class="bi bi-send me-2"></i> <span id="amb_btnText">KIRIM DATA PERMINTAAN AMBULAN</span>
                    </button>
                    <p id="amb_error-msg" class="text-danger small mt-3 text-center fw-bold">Lengkapi data & titik peta (Maks. 15KM)</p>
                </form>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="map-container luxury-shadow glass-card h-100" style="min-height: 500px;">
                <div id="map" style="height: 100%; width: 100%; min-height: 500px;"></div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Success -->
<div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
            <div class="modal-body text-center p-5">
                <div class="mb-4">
                    <i class="bi bi-check-circle-fill text-success" style="font-size: 5rem;"></i>
                </div>
                <h3 class="fw-bold text-dark mb-3">Permintaan Terkirim!</h3>
                <p class="text-muted mb-4">Silahkan tunggu, petugas kami akan menghubungi anda.</p>
                <button type="button" class="btn btn-success px-5 rounded-pill" data-bs-dismiss="modal">OKE</button>
            </div>
        </div>
    </div>
</div>

<script>
    const RS_COORDS = [-8.1639486, 113.7061723];
    const CONFIG = {
        radius: 15000,
        prefix: "amb_"
    };

    let isWithinRadius = true;
    let userMarker = null;
    let rsCircle = null;
    let routeLine = null;
    let map = null;
    let currentDistanceKm = null;
    let geocodeTimeout = null;
    let isProgrammaticAddressChange = false;
    const geocodeCache = {};

    function initMap() {
        map = L.map('map', { zoomControl: false }).setView(RS_COORDS, 13);
        L.control.zoom({ position: 'topright' }).addTo(map);
        L.tileLayer('https://{s}.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', {
            maxZoom: 20,
            subdomains: ['mt0','mt1','mt2','mt3'],
            attribution: '&copy; <a href="https://maps.google.com">Google Maps</a>'
        }).addTo(map);

        const rsIcon = L.divIcon({
            html: '<i class="bi bi-hospital-fill text-danger fs-3"></i>',
            className: 'custom-div-icon',
            iconSize: [30, 30],
            iconAnchor: [15, 15]
        });
        L.marker(RS_COORDS, {icon: rsIcon}).addTo(map).bindPopup("<b>RS Baladhika Husada</b><br><small class='text-muted'>Pusat Siaga Ambulan 24 Jam</small>");
        
        rsCircle = L.circle(RS_COORDS, { 
            color: '#dc3545', fillColor: '#dc3545', fillOpacity: 0.05, radius: CONFIG.radius, weight: 2, dashArray: '5, 10'
        }).addTo(map);

        map.on('click', function(e) {
            applyLocationAndDistance(e.latlng, null, false);
            // Reverse geocoding
            fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${e.latlng.lat}&lon=${e.latlng.lng}`)
                .then(r => r.json())
                .then(data => {
                    if (data && data.display_name) {
                        applyLocationAndDistance(e.latlng, data.display_name, true);
                    }
                })
                .catch(err => console.log("Reverse geocode error:", err));
        });

        setupAddressInputListener();
    }

    function applyLocationAndDistance(latlng, displayName = null, updateAddressField = true) {
        const distance = map.distance(latlng, RS_COORDS);
        const distKm = (distance / 1000).toFixed(1);
        currentDistanceKm = distKm;

        const statusEl = document.getElementById('amb_dist-status');
        const addrField = document.getElementById('amb_address');

        // Update / create marker
        if (userMarker) map.removeLayer(userMarker);
        userMarker = L.marker(latlng).addTo(map);
        userMarker.bindPopup(`<b>Lokasi Penjemputan Ambulan</b><br>Jarak: <strong>${distKm} km</strong> dari RS`).openPopup();

        // Update / create dashed connecting line
        if (routeLine) map.removeLayer(routeLine);
        routeLine = L.polyline([RS_COORDS, latlng], {
            color: '#dc3545',
            weight: 3,
            dashArray: '6, 8',
            opacity: 0.85
        }).addTo(map);

        map.flyTo(latlng, Math.max(map.getZoom(), 14));

        if (updateAddressField && displayName) {
            isProgrammaticAddressChange = true;
            addrField.value = displayName;
        }

        if (distance > CONFIG.radius) {
            statusEl.innerHTML = `
                <div class="alert alert-danger py-2 px-3 mb-0 mt-2 text-start rounded-3 shadow-sm border-danger">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-exclamation-triangle-fill fs-5 text-danger flex-shrink-0"></i>
                        <div>
                            <span class="fw-bold text-danger">Jarak: ${distKm} km</span>
                            <span class="badge bg-danger ms-1">Di Luar Jangkauan</span>
                            <div class="small text-danger opacity-90">Maksimal jarak penjemputan ambulan gratis adalah 15 km dari RS Baladhika Husada.</div>
                        </div>
                    </div>
                </div>`;
            isWithinRadius = false;
        } else {
            statusEl.innerHTML = `
                <div class="alert alert-success py-2 px-3 mb-0 mt-2 text-start rounded-3 shadow-sm border-success">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-check-circle-fill fs-5 text-success flex-shrink-0"></i>
                        <div>
                            <span class="fw-bold text-success">Jarak: ${distKm} km</span>
                            <span class="badge bg-success ms-1">Lokasi Terjangkau (Maks 15 KM)</span>
                            <div class="small text-muted text-truncate" style="max-width: 270px;" title="${displayName || ''}">
                                ${displayName ? displayName : 'Titik lokasi terpilih di peta'}
                            </div>
                        </div>
                    </div>
                </div>`;
            isWithinRadius = true;
        }
        validateForm();
    }

    function setupAddressInputListener() {
        const addrField = document.getElementById('amb_address');
        if (!addrField) return;

        addrField.addEventListener('input', function () {
            if (isProgrammaticAddressChange) {
                isProgrammaticAddressChange = false;
                validateForm();
                return;
            }

            const query = addrField.value.trim();
            validateForm();

            if (geocodeTimeout) clearTimeout(geocodeTimeout);

            const statusEl = document.getElementById('amb_dist-status');

            if (query.length < 3) {
                statusEl.innerHTML = '';
                currentDistanceKm = null;
                isWithinRadius = true;
                if (userMarker) {
                    map.removeLayer(userMarker);
                    userMarker = null;
                }
                if (routeLine) {
                    map.removeLayer(routeLine);
                    routeLine = null;
                }
                validateForm();
                return;
            }

            statusEl.innerHTML = `
                <div class="d-flex align-items-center justify-content-center gap-2 text-muted small py-2">
                    <span class="spinner-border spinner-border-sm text-danger" role="status"></span>
                    <span>Menghitung jarak otomatis dari alamat...</span>
                </div>`;

            geocodeTimeout = setTimeout(() => {
                geocodeAddress(query);
            }, 600);
        });

        addrField.addEventListener('change', function () {
            const query = addrField.value.trim();
            if (query.length >= 3 && (!currentDistanceKm || isWithinRadius === false)) {
                geocodeAddress(query);
            }
        });
    }

    function forceCheckAddressDistance() {
        const addrField = document.getElementById('amb_address');
        const query = addrField.value.trim();
        if (query.length >= 3) {
            geocodeAddress(query);
        } else {
            alert("Silakan ketikkan alamat lengkap terlebih dahulu.");
            addrField.focus();
        }
    }

    async function geocodeAddress(query) {
        const statusEl = document.getElementById('amb_dist-status');
        const cleanQuery = query.trim();

        if (geocodeCache[cleanQuery]) {
            const cached = geocodeCache[cleanQuery];
            applyLocationAndDistance(cached.latlng, cached.display_name, false);
            return;
        }

        let searchQuery = cleanQuery;
        if (!cleanQuery.toLowerCase().includes('jember')) {
            searchQuery = `${cleanQuery}, Jember`;
        }

        try {
            const url = `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(searchQuery)}&countrycodes=id&limit=3`;
            const res = await fetch(url);
            const results = await res.json();

            let target = null;
            if (results && results.length > 0) {
                target = results[0];
            } else if (searchQuery !== cleanQuery) {
                const fallbackUrl = `https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(cleanQuery)}&countrycodes=id&limit=1`;
                const fallbackRes = await fetch(fallbackUrl);
                const fallbackResults = await fallbackRes.json();
                if (fallbackResults && fallbackResults.length > 0) {
                    target = fallbackResults[0];
                }
            }

            if (target) {
                const latlng = { lat: parseFloat(target.lat), lng: parseFloat(target.lon) };
                geocodeCache[cleanQuery] = { latlng, display_name: target.display_name };
                applyLocationAndDistance(latlng, target.display_name, false);
            } else {
                statusEl.innerHTML = `
                    <div class="alert alert-warning py-2 px-3 text-start small mb-0 mt-2 rounded-3">
                        <div class="d-flex align-items-center gap-1.5 fw-semibold text-dark mb-1">
                            <i class="bi bi-info-circle-fill text-warning"></i> Alamat belum terdeteksi otomatis
                        </div>
                        <div>Ketik nama kelurahan/jalan utama, atau <strong>klik titik rumah Anda langsung di peta sebelah kanan</strong> untuk menghitung jarak akurat.</div>
                    </div>`;
                isWithinRadius = true;
                validateForm();
            }
        } catch (err) {
            console.error("Geocoding error:", err);
            statusEl.innerHTML = `
                <div class="text-muted small mt-1">
                    <i class="bi bi-info-circle me-1"></i> Klik titik lokasi rumah di peta untuk menghitung jarak.
                </div>`;
            validateForm();
        }
    }

    function getLocation() {
        const statusEl = document.getElementById('amb_dist-status');
        statusEl.innerHTML = `
            <div class="d-flex align-items-center justify-content-center gap-2 text-muted small py-2">
                <span class="spinner-border spinner-border-sm text-danger" role="status"></span>
                <span>Mengakses GPS perangkat Anda...</span>
            </div>`;

        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(function(position) {
                const latlng = { lat: position.coords.latitude, lng: position.coords.longitude };
                applyLocationAndDistance(latlng, "Lokasi GPS Anda", false);
                map.flyTo(latlng, 16);
                fetch(`https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${latlng.lat}&lon=${latlng.lng}`)
                    .then(r => r.json())
                    .then(data => {
                        if (data && data.display_name) {
                            applyLocationAndDistance(latlng, data.display_name, true);
                        }
                    })
                    .catch(err => console.log(err));
            }, () => {
                alert("Gagal mendapatkan lokasi GPS. Pastikan izin lokasi aktif di browser.");
                statusEl.innerHTML = '';
            });
        } else {
            alert("Browser Anda tidak mendukung fitur GPS.");
            statusEl.innerHTML = '';
        }
    }

    function validateForm() {
        const name = document.getElementById('amb_name').value.trim();
        const address = document.getElementById('amb_address').value.trim();
        const detail = document.getElementById('amb_detail').value.trim();
        const phone = document.getElementById('amb_phone').value.trim();
        const gejala = document.getElementById('amb_gejala').value.trim();
        const btn = document.getElementById('amb_btnSubmit');
        const errMsg = document.getElementById('amb_error-msg');

        const phoneRegex = /^[0-9]+$/;
        const isPhoneValid = phoneRegex.test(phone) && phone.length >= 10;

        if (name && address && detail && gejala && isPhoneValid && isWithinRadius) {
            btn.disabled = false;
            errMsg.style.display = 'none';
        } else {
            btn.disabled = true;
            errMsg.style.display = 'block';
            if (!isWithinRadius) {
                errMsg.innerText = "Lokasi di luar jangkauan (Maks 15 KM)";
            } else if (phone && !isPhoneValid) {
                errMsg.innerText = "Nomor WhatsApp harus angka (Min. 10 digit)";
            } else {
                errMsg.innerText = "Lengkapi data & titik peta (Maks. 15KM)";
            }
        }
    }

    async function handleSubmit() {
        const name = document.getElementById('amb_name').value.trim();
        const address = document.getElementById('amb_address').value.trim();
        const detail = document.getElementById('amb_detail').value.trim();
        const phone = document.getElementById('amb_phone').value.trim();
        const gejala = document.getElementById('amb_gejala').value.trim();
        const btn = document.getElementById('amb_btnSubmit');
        const btnText = document.getElementById('amb_btnText');

        btn.disabled = true;
        btnText.innerText = "MENGIRIM...";

        try {
            const response = await fetch("{{ route('ambulance.submit') }}", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ name, address, detail, phone, gejala })
            });

            const result = await response.json();

            if (result.success) {
                // WA Notification
                const jarakText = currentDistanceKm ? `${currentDistanceKm} km` : '-';
                const waNumber = "628113650118";
                const waMessage = `*Pesan Ambulan RS Baladhika*\n\n- Nama Pasien: ${name}\n- Gejala: ${gejala}\n- Alamat Jemput: ${address}\n- Detail Rumah: ${detail}\n- Estimasi Jarak: ${jarakText}\n- WA: ${phone}`;
                const waUrl = `https://wa.me/${waNumber}?text=${encodeURIComponent(waMessage)}`;
                
                const myModal = new bootstrap.Modal(document.getElementById('successModal'));
                myModal.show();
                
                setTimeout(() => {
                    window.open(waUrl, '_blank');
                }, 1000);

                document.getElementById('ambulanForm').reset();
                if (userMarker) { map.removeLayer(userMarker); userMarker = null; }
                if (routeLine) { map.removeLayer(routeLine); routeLine = null; }
                document.getElementById('amb_dist-status').innerHTML = '';
                currentDistanceKm = null;
                validateForm();
            } else {
                alert("Gagal menyimpan pesanan: " + (result.message || "Unknown error"));
            }
        } catch (error) {
            console.error("Error submitting form:", error);
            alert("Terjadi kesalahan teknis. Silakan coba lagi.");
        } finally {
            btn.disabled = false;
            btnText.innerText = "PESAN AMBULAN SEKARANG";
        }
    }

    document.addEventListener('DOMContentLoaded', initMap);
</script>
@endsection
