<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Ready</title>
    <link href="{{ asset('assets/vendor/bootstrap-5.3.0/bootstrap.min.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/vendor/fonts/roboto-open-sans.css') }}" rel="stylesheet">
    <meta http-equiv="refresh" content="20"> 
    <style>
        :root {
            --primary-color: #1a5fb4;
            --secondary-color: #f8f9fa;
            --accent-color: #1a5fb4;
            --light-color: #ffffff;
            --text-color: #333333;
            --border-color: #dee2e6;
            --ready-color: #2e7d32;
            --table-header: #e9ecef;
            --row-hover: #f1f7fe;
        }
        
        body {
            padding: 0;
            margin: 0;
            font-family: 'Roboto', sans-serif;
            background-color: var(--secondary-color);
            overflow: hidden;
            color: var(--text-color);
        }
        
        .header-row {
            height: 100px;
            border-bottom: 2px solid var(--border-color);
            background-color: var(--light-color);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            position: relative;
            z-index: 10;
        }
        
        .logo-container {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100%;
            border-right: 1px solid var(--border-color);
            padding: 10px;
        }
        
        .title-container {
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100%;
            border-right: 1px solid var(--border-color);
        }
        
        .clock-container {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            height: 100%;
            padding: 0 20px;
            background-color: var(--light-color);
        }
        
        h1 {
            font-family: 'Open Sans', sans-serif;
            font-weight: 700;
            color: var(--primary-color);
            margin: 0;
            font-size: 2.5rem;
            letter-spacing: 1px;
        }
        
        .date-display {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--text-color);
        }
        
        .time-display {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
        }
        
        .table-container {
            padding: 0;
            margin-bottom: 60px;
            background-color: var(--secondary-color);
            height: calc(100vh - 160px); /* Full height minus header and footer */
            overflow-y: auto;
        }
        
        .monitor-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            background-color: var(--light-color);
            overflow: hidden;
            box-shadow: none;
            border: none;
        }
        
        .monitor-table thead {
            background-color: var(--table-header);
        }
        
        .monitor-table th {
            padding: 15px 15px;
            font-family: 'Open Sans', sans-serif;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-color);
            border-bottom: 2px solid var(--border-color);
            font-size: 0.95rem;
        }
        
        .monitor-table td {
            padding: 15px 15px;
            vertical-align: middle;
            border-bottom: 1px solid var(--border-color);
            font-size: 1.05rem;
        }
        
        .monitor-table tbody tr {
            transition: background-color 0.2s ease;
        }
        
        .monitor-table tbody tr:hover {
            background-color: var(--row-hover);
        }
        
        .monitor-table tr:last-child td {
            border-bottom: none;
        }
        
        .monitor-table .no-orders {
            text-align: center;
            padding: 40px;
            font-style: italic;
            color: #6c757d;
            font-size: 1.2rem;
        }
        
        .item-list {
            padding-left: 0;
            margin-bottom: 0;
            list-style-type: none;
        }
        
        .item-list li {
            margin-bottom: 8px;
            position: relative;
            padding-left: 18px;
            line-height: 1.4;
        }
        
        .item-list li:before {
            content: "►";
            color: var(--accent-color);
            font-size: 0.8rem;
            position: absolute;
            left: 0;
            top: 2px;
        }
        
        .item-list li:last-child {
            margin-bottom: 0;
        }
        
        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            background-color: var(--primary-color);
            color: white;
            padding: 12px 0;
            text-align: center;
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);
        }
        
        .footer h5 {
            font-family: 'Open Sans', sans-serif;
            font-weight: 600;
            margin: 0;
            letter-spacing: 0.5px;
            font-size: 1rem;
        }
        
        .vertical-divider {
            height: 100%;
            width: 1px;
            background-color: var(--border-color);
        }
        
        .order-number {
            background-color: var(--primary-color);
            color: white;
            font-weight: 700;
            padding: 8px;
            border-radius: 5px;
            display: inline-block;
            min-width: 30px;
            text-align: center;
        }
        
        .department-name {
            font-weight: 600;
            color: var(--text-color);
        }
        
        .date-time-container {
            border-radius: 5px;
            padding: 5px 0;
        }
        
        .date-value {
            font-weight: 500;
            color: var(--text-color);
            font-size: 1rem;
        }
        
        .time-value {
            font-size: 0.95rem;
            color: var(--ready-color);
            font-weight: 600;
        }
        
        .ready-indicator {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: var(--ready-color);
            margin-right: 8px;
        }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <!-- Header Section -->
        <div class="row g-0 header-row">
            <div class="col-2 p-0" style="height: 100%; border-right: 1px solid var(--border-color);">
                <div class="logo-container">
                    <img src="{{ asset('images/logo.png') }}" alt="Logo" class="img-fluid" style="max-height: 70px;">
                </div>
            </div>
            <div class="col-7 p-0" style="height: 100%; border-right: 1px solid var(--border-color);">
                <div class="title-container">
                    <h1>ORDERS READY</h1>
                </div>
            </div>
            <div class="col-3 p-0" style="height: 100%;">
                <div class="clock-container">
                    <div class="date-display" id="date"></div>
                    <div class="time-display" id="time"></div>
                </div>
            </div>
        </div>

        <!-- Table Section -->
        <div class="table-container">
            <table class="monitor-table">
                <thead>
                    <tr>
                        <th width="6%">NO</th>
                        <th width="25%">DEPARTMENT</th>
                        <th width="35%">REQUESTED ITEMS</th>
                        <th width="17%">REQUEST DATE</th>
                        <th width="17%">READY SINCE</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($readyOrders as $index => $order)
                        <tr>
                            <td><div class="order-number">{{ $index + 1 }}</div></td>
                            <td><div class="department-name">{{ $order->department->nama_departemen }}</div></td>
                            <td>
                                <ul class="item-list">
                                    @foreach($order->orderItems as $item)
                                        <li>{{ $item->barang->nama_barang }} ({{ $item->quantity }})</li>
                                    @endforeach
                                </ul>
                            </td>
                            <td>
                                <div class="date-time-container">
                                    <div class="date-value">{{ $order->created_at->locale('id')->isoFormat('D MMM YYYY') }}</div>
                                    <div class="time-value">{{ $order->created_at->locale('id')->isoFormat('HH:mm') }}</div>
                                </div>
                            </td>
                            <td>
                                <div class="date-time-container">
                                    <div class="date-value">
                                        <span class="ready-indicator"></span>
                                        {{ $order->updated_at->locale('id')->isoFormat('D MMM YYYY') }}
                                    </div>
                                    <div class="time-value">{{ $order->updated_at->locale('id')->isoFormat('HH:mm') }}</div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="no-orders">No orders ready for pickup at the moment</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Footer Section -->
        <div class="footer">
            <h5>Jika ada keluhan, silahkan hubungi ig: @chandratz</h5>
        </div>
    </div>

    <script>
        // Format date as "Thursday, April 24, 2025"
        function formatDate(date) {
            const options = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
            return date.toLocaleDateString('id-ID', options);
        }
        
        // Format time as "10:59:36"
        function formatTime(date) {
            let hours = date.getHours();
            let minutes = date.getMinutes();
            let seconds = date.getSeconds();
            
            // Add leading zeros
            hours = hours < 10 ? '0' + hours : hours;
            minutes = minutes < 10 ? '0' + minutes : minutes;
            seconds = seconds < 10 ? '0' + seconds : seconds;
            
            return hours + ':' + minutes + ':' + seconds;
        }
        
        // Update date and time
        function updateDateTime() {
            const now = new Date();
            document.getElementById('date').textContent = formatDate(now);
            document.getElementById('time').textContent = formatTime(now);
        }

        // Initial call
        updateDateTime();
        
        // Update every second
        setInterval(updateDateTime, 1000);

        // Go to fullscreen mode
        document.addEventListener('DOMContentLoaded', function() {
            document.documentElement.requestFullscreen().catch(e => {
                console.log('Fullscreen request failed: ', e);
            });
        });
    </script>
</body>
</html>