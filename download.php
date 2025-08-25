<!DOCTYPE HTML>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BAT BISTRO</title>
  <link rel="manifest" href="./manifest.json">
  <link rel="stylesheet" href="./assets/css/style.css">
  <style>
    body {
      font-family: 'Arial', sans-serif;
      background-color: #0e2b63;
      color: #fff;
      margin: 0;
      padding: 0;
      display: flex;
      flex-direction: column;
      align-items: center;
      min-height: 100vh;
    }

    .navbar {
      background: linear-gradient(to right, #0e2b63, #004f9f);
      padding: 15px 20px;
      display: flex;
      align-items: center;
      width: 100%;
      position: fixed;
      top: 0;
      left: 0;
      z-index: 1000;
      height: 80px;
      box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.3);
    }

    .navbar img {
      height: 50px;
    }

    .container {
      display: flex;
      justify-content: center;
      align-items: flex-start;
      width: 100%;
      max-width: 1200px;
      margin-top: 125px;
      flex-wrap: wrap;
    }

    .download-container {
      width: 50%;
      display: flex;
      justify-content: center;
      align-items: center;
      padding: 15px;
      box-sizing: border-box;
    }

    .setup-container {
      width: 50%;
      padding: 15px;
      box-sizing: border-box;
    }

    .card {
      background: linear-gradient(to bottom, #004f9f, #00b1eb);
      color: white;
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0px 6px 15px rgba(0, 0, 0, 0.3);
      width: 100%;
      max-width: 500px;
      text-align: center;
      transition: transform 0.3s ease-in-out;
      min-width: 300px;
    }

    .card:hover {
      transform: scale(1.02);
    }

    p {
      font-size: 14px;
      color: #fff;
    }

    .download-button {
      display: inline-block;
      padding: 15px 30px;
      font-size: 18px;
      font-weight: bold;
      color: #fff;
      background-color: #004f9f;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      text-decoration: none;
      transition: all 0.3s ease-in-out;
    }

    .download-button:hover {
      background-color: #00b1eb;
      transform: scale(1.05);
    }

    .setup-instructions {
      background: linear-gradient(to bottom, #004080, #0080c0);
      padding: 30px;
      border-radius: 12px;
      box-shadow: 0px 6px 15px rgba(0, 0, 0, 0.3);
      width: 100%;
      text-align: center;
    }

    .setup-cards {
      display: flex;
      justify-content: center;
      gap: 15px;
      flex-wrap: wrap;
      margin-top: 20px;
    }

    .setup-card {
      background: linear-gradient(to bottom, #003c7a, #007bbd);
      padding: 20px 10px 10px;
      border-radius: 12px;
      box-shadow: 0px 4px 8px rgba(0, 0, 0, 0.3);
      width: 48%;
      min-width: 280px;
      text-align: left;
      border: 2px solid transparent;
      position: relative;
    }

    .setup-card-header {
      position: absolute;
      top: -18px;
      left: 50%;
      transform: translateX(-50%);
      background: linear-gradient(to right, #afca0b, #50af47);
      padding: 5px 10px;
      border: 2px solid;
      border-image: linear-gradient(to right, #afca0b, #50af47);
      border-radius: 10px;
      font-weight: bold;
      color: #FFFFFF;
      font-size: 14px;
    }

    .setup-card p {
      font-size: 12px;
      line-height: 1.6;
      color: #fff;
      margin: 10px 0;
    }

    /* Mobile Devices: Up to 600px wide */
    @media only screen and (max-width: 600px) {
      .navbar {
        flex-direction: column;
        height: auto;
        padding: 10px;
      }

      .navbar img {
        height: 40px;
      }

      .container {
        flex-direction: column-reverse;
        align-items: center;
        margin-top: 100px;
        padding: 10px;
      }

      .download-container,
      .setup-container {
        width: 100% !important;
        padding: 10px !important;
      }

      .card,
      .setup-instructions {
        padding: 20px !important;
        max-width: 100% !important;
      }

      .download-button {
        padding: 12px 24px !important;
        font-size: 16px !important;
        width: 100%;
      }

      .setup-cards {
        flex-direction: column !important;
        align-items: center;
      }

      .setup-card {
        width: 95% !important;
        min-width: unset !important;
        padding: 15px !important;
      }

      .setup-card p {
        font-size: 13px !important;
      }

      .setup-card-header {
        font-size: 13px !important;
        padding: 4px 8px;
      }

      h2 {
        font-size: 20px !important;
      }

      p {
        font-size: 13px !important;
      }
    }

    /* Tablets & Medium Devices: 601px–900px */
    /* @media only screen and (min-width: 601px) and (max-width: 900px) {
      .container {
        flex-direction: column-reverse;
        align-items: center;
        padding: 20px;
        margin-top: 110px;
      }

      .download-container,
      .setup-container {
        width: 90% !important;
      }

      .setup-cards {
        flex-wrap: wrap;
        justify-content: center;
      }

      .setup-card {
        width: 45% !important;
      }
    } */

    /* Larger Tablets & Small Laptops: 901px–1200px */
    /* @media only screen and (min-width: 901px) and (max-width: 1200px) {
      .container {
        padding: 20px 40px;
        margin-top: 120px;
      }

      .setup-card {
        width: 48% !important;
      }
    } */
  </style>
</head>
<script>
  if (
    window.matchMedia('(display-mode: standalone)').matches ||
    window.navigator.standalone === true
  ) {
    window.location.href = '/bat_pwa/index.php';
  }
</script>

<body>
  <div class="navbar">
    <img src="https://batcanteen.com/bat_pwa/assets/bat_bistro.png" alt="BAT Logo">
  </div>

  <div class="container">
    <div class="setup-container">
      <div class="setup-instructions">
        <h3 style="color: #FFFFFF">How to Install</h3>
        <div class="setup-cards">
          <div class="setup-card" style="margin-top: 15px;">
            <div class="setup-card-header">Android</div>
            <p>1. Click the Download Now button below</p>
            <p>2. After the prompt, click Install</p>
          </div>
          <div class="setup-card" style="margin-top: 20px;">
            <div class="setup-card-header">iPhone</div>
            <p>1. Open this page in browser(Safari/Chrome)</p>
            <p>2. Tap the Share (⬆️) button</p>
            <p>3. Select "Add to Home Screen"</p>
          </div>
        </div>
      </div>
    </div>
    <div class="download-container">
      <div class="card">
        <h2 style="color: #FFFFFF;margin-bottom: 10px;">BAT Canteen App</h2>
        <p>Book your special meal seamlessly with the app</p>
        <a href="#" id="installAppButton" class="download-button">Download</a>
      </div>
    </div>
  </div>
  <script>
    document.addEventListener("DOMContentLoaded", function() {
      let installButton = document.getElementById("installAppButton");

      function isIos() {
        return /iphone|ipad|ipod/i.test(navigator.userAgent);
      }

      function isInStandaloneMode() {
        return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone;
      }

      if (isIos() && !isInStandaloneMode()) {
        installButton.innerText = "Add to Home Screen";
        installButton.addEventListener("click", function() {
          alert("To install this app, tap the 'Share' button and select 'Add to Home Screen'.");
        });
      } else {
        let deferredPrompt;
        window.addEventListener('beforeinstallprompt', (event) => {
          event.preventDefault();
          deferredPrompt = event;
          installButton.style.display = 'block';
        });

        installButton.addEventListener('click', (event) => {
          event.preventDefault();
          if (deferredPrompt) {
            deferredPrompt.prompt();
            deferredPrompt.userChoice.then((choiceResult) => {
              deferredPrompt = null;
            });
          }
        });
      }
    });
  </script>
</body>

</html>