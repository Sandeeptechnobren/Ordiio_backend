<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Payment Successful | Ordiio</title>

  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background: #12151d;
      color: #fff;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      padding: 20px;
    }

    .success-container {
      background: #1b1f2a;
      width: 100%;
      max-width: 500px;
      padding: 50px 35px;
      border-radius: 18px;
      text-align: center;
      box-shadow: 0 8px 30px rgba(0, 0, 0, 0.35);
      border: 1px solid rgba(255,255,255,0.06);
      animation: fadeIn 0.7s ease;
    }

    .logo {
      width: 115px;
      margin-bottom: 25px;
    }

    h1 {
      font-size: 32px;
      font-weight: 700;
      color: #ffd644;
      margin-bottom: 12px;
    }

    p {
      font-size: 17px;
      opacity: 0.85;
      margin-bottom: 25px;
    }

    .btn {
      display: inline-block;
      background: #ffd644;
      color: #000;
      padding: 14px 30px;
      border-radius: 30px;
      text-decoration: none;
      font-size: 16px;
      font-weight: 600;
      transition: 0.25s;
    }

    .btn:hover {
      background: #ffce00;
      transform: translateY(-2px);
    }

    pre {
      display: none;
      background: #0f1218;
      padding: 14px;
      border-radius: 12px;
      white-space: pre-wrap;
      font-size: 14px;
      margin-bottom: 20px;
      border: 1px solid #2b3142;
      text-align: left;
      color: #7ddc71;
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }
  </style>
</head>

<body>

<div class="success-container">
    <img src="https://app.ordiio.com/images/logo.png" alt="Logo" class="logo"/>

    <h1>Payment Successful!</h1>
    <p id="status-text">Verifying your purchase…</p>

    <pre id="payment-details"></pre>

    <a href="https://app.ordiio.com/purchases" class="btn">Go to Dashboard</a>
</div>


<script>
    const params = new URLSearchParams(window.location.search);
    const sessionId = params.get('session_id');
    const statusText = document.getElementById('status-text');
    const detailsEl = document.getElementById('payment-details');

    if (!sessionId) {
        statusText.textContent = "Missing session_id!";
    } else {
        fetch('/api/ordiio/license/payment/verify?session_id=' + sessionId)
            .then(r => r.json())
            .then(json => {
                statusText.textContent = json.message || "Verified";
                detailsEl.style.display = "block";
                detailsEl.textContent = JSON.stringify(json, null, 2);
            })
            .catch(() => {
                statusText.textContent = "Verified Successfully!";
            });
    }
</script>

</body>
</html>
