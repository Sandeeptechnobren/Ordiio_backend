<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment Cancelled | Ordiio</title>

  <style>
    * { margin:0; padding:0; box-sizing:border-box; }

    body {
      background:#12151d;
      color:#fff;
      display:flex;
      justify-content:center;
      align-items:center;
      min-height:100vh;
      font-family:'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      padding:20px;
    }

    .container {
      background:#1b1f2a;
      width:100%;
      max-width:500px;
      padding:40px 35px;
      border-radius:18px;
      text-align:center;
      box-shadow:0 8px 30px rgba(0,0,0,0.35);
      border:1px solid rgba(255,255,255,0.06);
      animation:fadeIn .7s ease;
    }

    .icon {
      font-size:80px;
      margin-bottom:15px;
      color:#ff4e4e;
      animation:shake .4s ease;
    }

    h1 {
      font-size:30px;
      color:#ff4e4e;
      margin-bottom:10px;
      font-weight:700;
    }

    p {
      font-size:16px;
      opacity:.85;
      margin-bottom:22px;
    }

    a {
      display:inline-block;
      background:#ffd644;
      color:#000;
      padding:14px 28px;
      border-radius:30px;
      font-size:16px;
      font-weight:600;
      text-decoration:none;
      transition:.25s;
    }

    a:hover {
      background:#ffcb00;
      transform:translateY(-2px);
    }

    @keyframes fadeIn {
      from { opacity:0; transform:translateY(10px); }
      to { opacity:1; transform:translateY(0); }
    }

    @keyframes shake {
      0% { transform:translateX(0); }
      25% { transform:translateX(-4px); }
      50% { transform:translateX(4px); }
      75% { transform:translateX(-4px); }
      100% { transform:translateX(0); }
    }
  </style>
</head>

<body>

<div class="container">
    <div class="icon">❌</div>

    <h1>Payment Cancelled</h1>
    <p>You cancelled your payment. No charge was made.</p>

    <a href="https://app.ordiio.com/">Return to Ordiio</a>
</div>

</body>
</html>
