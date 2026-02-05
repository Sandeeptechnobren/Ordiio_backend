<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Payment Successful | Ordiio</title>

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
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      padding: 20px;
    }

    .success-container {
      background: #1b1f2a;
      width: 100%;
      max-width: 500px;
      padding: 45px 35px;
      border-radius: 18px;
      text-align: center;
      border: 1px solid rgba(255, 255, 255, 0.06);
      box-shadow: 0 8px 30px rgba(0, 0, 0, 0.35);
      animation: fadeIn .7s ease;
    }

    .logo {
      width: 105px;
      margin-bottom: 25px;
      animation: pop .8s ease;
    }

    h1 {
      font-size: 30px;
      font-weight: 700;
      margin-bottom: 10px;
      color: #ffd644;
    }

    p {
      font-size: 16px;
      opacity: .85;
      margin-bottom: 28px;
      line-height: 1.5;
    }

    .btn {
      display: inline-block;
      background: #ffd644;
      color: #000;
      padding: 14px 30px;
      border-radius: 30px;
      text-decoration: none;
      font-weight: 600;
      font-size: 16px;
      transition: 0.25s;
    }

    .btn:hover {
      background: #ffcb00;
      transform: translateY(-2px);
    }

    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }

    @keyframes pop {
      0% { transform: scale(0.7); opacity: 0; }
      100% { transform: scale(1); opacity: 1; }
    }

    @media(max-width: 600px) {
      h1 { font-size: 26px; }
      p { font-size: 14px; }
      .logo { width: 90px; }
    }
  </style>
</head>

<body>

  <div class="success-container">
    <img src="https://app.ordiio.com/images/logo.png" class="logo" alt="Ordiio Logo">

    <h1>Payment Successful!</h1>
    <p>Your Ordiio subscription has been activated successfully.</p>

    <a href="https://app.ordiio.com/subscriptions" class="btn">Go to Dashboard</a>
  </div>

</body>
</html>
