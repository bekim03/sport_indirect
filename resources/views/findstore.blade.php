<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Find Store - Sport Indirect</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.3/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.3/dist/leaflet.js"></script>  
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <link rel="stylesheet" href="{{ asset('css/findstore.css') }}">
  <style>
    #map {
      height: 500px;
    }
    .store-list {
      max-height: 500px;
      overflow-y: auto;
      padding-right: 10px;
    }
    .store-item {
      cursor: pointer;
      color:black;
    }
    .store-item p {
      margin-bottom: 0.5rem;
      font-size: 0.9rem;
    }
    .store-item h5 {
      font-size: 1.1rem;
      font-weight: bold;
    }
    @media (max-width: 767.98px) {
      .store-list {
        max-height: 300px;
        margin-bottom: 20px;
      }
      #map {
        height: 300px;
      }
      .store-item p {
        font-size: 0.85rem;
      }
      .store-item h5 {
        font-size: 1rem;
      }
    }
  </style>
</head>

@extends('layout.userlayout')

@section('content')

<body>
    <div class="container shadow-lg p-4 rounded bg-white">
        <div class="row">
            <!-- Store List -->
            <div class="col-md-4 store-list">
                <h2 class="available-header text-center">Available Stores</h2>
                <div id="store-list"></div>
            </div>

            <!-- Map -->
            <div class="col-md-8">
                <div id="map" class="rounded"></div>
            </div>
        </div>
    </div>

    <script>
        var map = L.map('map').setView([3.1390, 101.6869], 12); // Default center: Kuala Lumpur
        var userMarker, storeMarker; // Markers for user and selected store

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap contributors'
        }).addTo(map);

        // Get User Location
        let userLocation = null;
        if (navigator.geolocation) {
            navigator.geolocation.getCurrentPosition(
                function(position) {
                    userLocation = { lat: position.coords.latitude, lng: position.coords.longitude };

                    userMarker = L.marker([userLocation.lat, userLocation.lng], {
                        icon: L.icon({
                            iconUrl: "https://maps.google.com/mapfiles/ms/icons/blue-dot.png",
                            iconSize: [25, 41],
                            iconAnchor: [12, 41]
                        })
                    }).addTo(map).bindPopup("You are here").openPopup();

                    map.setView([userLocation.lat, userLocation.lng], 13);
                },
                function() {
                    alert("Could not get your location.");
                }
            );
        }

        // Fetch store locations from the database
        $(document).ready(function() {
            $.ajax({
                url: '/api/location',
                method: 'GET',
                success: function(response) {
                    if (response && Array.isArray(response)) {
                        populateStoreList(response);
                    } else {
                        console.error('Invalid store locations response:', response);
                        alert('Failed to load store locations: Invalid response format');
                        $('#store-list').html('<p class="text-center text-muted">No stores available.</p>');
                    }
                },
                error: function(xhr) {
                    console.error('Error fetching store locations:', xhr.status, xhr.statusText, xhr.responseJSON);
                    alert('Failed to fetch store locations: ' + (xhr.responseJSON?.message || 'Unknown error'));
                    $('#store-list').html('<p class="text-center text-muted">Error loading stores.</p>');
                }
            });
        });

        // Populate store list dynamically
        function populateStoreList(stores) {
            const storeList = $('#store-list');
            storeList.empty();

            if (stores.length === 0) {
                storeList.html('<p class="text-center text-muted">No stores available.</p>');
                return;
            }

            stores.forEach(store => {
                // Ensure store has required fields and valid coordinates
                if (store.storeName && store.address && store.latitude && store.longitude) {
                    const storeItem = `
                        <div class="store-item p-3 border rounded mb-2" onclick="showStore(${store.latitude}, ${store.longitude}, '${store.storeName.replace(/'/g, "\\'")}', '${store.address.replace(/'/g, "\\'")}', '${store.operationHour.replace(/'/g, "\\'")}', '${store.phoneNo ? store.phoneNo.replace(/'/g, "\\'") : 'N/A'}')">
                            <h5 class="mb-1">${store.storeName}</h5>
                            <p><strong>Address:</strong> ${store.address}</p>
                            <p><strong>Operating Hours:</strong> ${store.operationHour}</p>
                            <p><strong>Phone:</strong> ${store.phoneNo || 'N/A'}</p>
                        </div>`;
                    storeList.append(storeItem);
                }
            });
        }

        // Show store details on map
        function showStore(lat, lng, name, address, operationHour, phoneNo) {
            if (storeMarker) map.removeLayer(storeMarker); // Remove previous marker

            const popupContent = `
                <b>${name}</b><br>
                ${address}<br>
                <b>Operating Hours:</b> ${operationHour}<br>
                <b>Phone:</b> ${phoneNo}
                ${userLocation ? '<br><b>Distance:</b> ' + getDistance(userLocation.lat, userLocation.lng, lat, lng).toFixed(2) + ' km' : ''}
            `;
            storeMarker = L.marker([lat, lng]).addTo(map).bindPopup(popupContent).openPopup();
            map.setView([lat, lng], 14);
        }

        // Calculate distance between two coordinates (Haversine Formula)
        function getDistance(lat1, lon1, lat2, lon2) {
            const R = 6371; // Radius of Earth in km
            const dLat = (lat2 - lat1) * (Math.PI / 180);
            const dLon = (lon2 - lon1) * (Math.PI / 180);
            const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                      Math.cos(lat1 * (Math.PI / 180)) * Math.cos(lat2 * (Math.PI / 180)) *
                      Math.sin(dLon / 2) * Math.sin(dLon / 2);
            const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
            return R * c; // Distance in km
        }
    </script>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
@endsection