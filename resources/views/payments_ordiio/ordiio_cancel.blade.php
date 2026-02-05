<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment Cancelled | Ordiio</title>

  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
    }

    body {
      background: #12151d;
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      padding: 20px;
    }

    .container {
      background: #1b1f2a;
      padding: 45px 30px;
      border-radius: 18px;
      box-shadow: 0 8px 30px rgba(0,0,0,0.35);
      max-width: 450px;
      width: 100%;
      text-align: center;
      border: 1px solid rgba(255,255,255,0.06);
      animation: fadeIn .7s ease;
    }

    .icon {
      font-size: 85px;
      color: #ff3e4e;
      margin-bottom: 15px;
      animation: pulse 1.2s ease-in-out infinite;
    }

    h1 {
      font-size: 30px;
      font-weight: 700;
      margin-bottom: 10px;
      color: #ff4e4e;
    }

    p {
      font-size: 16px;
      opacity: .85;
      margin-bottom: 28px;
      line-height: 1.5;
    }

    a {
      display: inline-block;
      padding: 14px 30px;
      background: #ffd644;
      color: #000;
      text-decoration: none;
      border-radius: 30px;
      transition: .25s;
      font-size: 16px;
      font-weight: 600;
    }

    a:hover {
      background: #ffcb00;
      transform: translateY(-2px);
    }

    @keyframes fadeIn {
      from { opacity:0; transform:translateY(10px); }
      to { opacity:1; transform:translateY(0); }
    }

    @keyframes pulse {
      0% { transform:scale(1); }
      50% { transform:scale(1.08); }
      100% { transform:scale(1); }
    }

    @media(max-width: 500px) {
      .container {
        padding: 35px 20px;
      }
      h1 {
        font-size: 26px;
      }
      p {
        font-size: 14px;
      }
      .icon {
        font-size: 70px;
      }
    }
  </style>
</head>
<body>

  <div class="container">
    <div class="icon">❌</div>
    <h1>Payment Cancelled</h1>
    <p>It looks like you cancelled your payment process. No worries — you can try again anytime.</p>
    <a href="https://app.ordiio.com/">Return to Ordiio</a>
  </div>

</body>
</html>
