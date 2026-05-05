<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Layar Kasir - RFID Midtrans</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Midtrans Snap JS -->
    <script type="text/javascript"
      src="{{ env('MIDTRANS_IS_PRODUCTION') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
      data-client-key="{{ env('MIDTRANS_CLIENT_KEY') }}"></script>
</head>
<body class="bg-slate-100 flex items-center justify-center min-h-screen font-sans">

    <div class="bg-white p-10 rounded-2xl shadow-xl w-full max-w-lg text-center border border-gray-100">
        <div class="mb-6 flex justify-center">
            <svg class="w-16 h-16 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
            </svg>
        </div>
        <h1 class="text-3xl font-extrabold text-gray-800 mb-2">Kasir RFID</h1>
        
        <!-- Status: Waiting for tap -->
        <div id="waiting-status" class="mt-8">
            <div class="relative w-24 h-24 mx-auto mb-4">
                <div class="absolute inset-0 bg-blue-100 rounded-full animate-ping opacity-75"></div>
                <div class="relative flex items-center justify-center w-24 h-24 bg-blue-50 text-blue-500 rounded-full border-4 border-white shadow-sm">
                    <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4"></path>
                    </svg>
                </div>
            </div>
            <p class="text-gray-500 text-lg">Silakan <span class="font-bold text-blue-600">TAP</span> kartu pada scanner...</p>
        </div>
        
        <!-- Status: Processing -->
        <div id="processing-status" class="mt-8 hidden">
            <svg class="animate-spin h-12 w-12 text-blue-600 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            <p class="mt-4 text-blue-600 font-semibold text-lg animate-pulse">Menunggu pembayaran diselesaikan...</p>
        </div>
        
        <!-- Status: Success -->
        <div id="success-status" class="mt-8 hidden">
            <div class="flex items-center justify-center w-20 h-20 bg-green-100 text-green-500 rounded-full mx-auto mb-4">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                </svg>
            </div>
            <p class="text-green-600 font-bold text-xl">Transaksi Berhasil!</p>
            <p class="text-gray-500 mt-2">Menyiapkan transaksi baru...</p>
        </div>
    </div>

    <script>
        let isPolling = true;
        let isPaymentOpen = false;

        function checkPayment() {
            if (!isPolling || isPaymentOpen) return;

            fetch('{{ route("layar-kasir") }}', {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.snap_token) {
                    isPaymentOpen = true;
                    
                    // Update UI State
                    document.getElementById('waiting-status').classList.add('hidden');
                    document.getElementById('processing-status').classList.remove('hidden');

                    // Trigger Midtrans Snap Popup
                    window.snap.pay(data.snap_token, {
                        onSuccess: function(result) {
                            console.log(result);
                            document.getElementById('processing-status').classList.add('hidden');
                            document.getElementById('success-status').classList.remove('hidden');
                            isPolling = false; 
                            
                            // Reload back to waiting state
                            setTimeout(() => {
                                window.location.reload();
                            }, 3000);
                        },
                        onPending: function(result) {
                            console.log(result);
                            alert('Pembayaran pending/tertunda. Silakan selesaikan!');
                            isPaymentOpen = false; // Allow checking again or let user interact
                        },
                        onError: function(result) {
                            console.log(result);
                            alert('Pembayaran gagal!');
                            window.location.reload();
                        },
                        onClose: function() {
                            console.log('Customer closed the popup without finishing the payment');
                            alert('Anda menutup popup tanpa menyelesaikan pembayaran.');
                            window.location.reload();
                        }
                    });
                }
            })
            .catch(error => {
                console.error('Error during polling:', error);
            });
        }

        // Jalankan polling setiap 3 detik
        setInterval(checkPayment, 3000);
    </script>
</body>
</html>
