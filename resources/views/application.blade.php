<!DOCTYPE html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <link rel="icon" href="{{ asset('favicon.ico') }}" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>PoultryOS | Smart Poultry Farming</title>
  <link rel="stylesheet" type="text/css" href="{{ asset('loader.css') }}" />
  @vite(['resources/js/main.js'])
</head>

<body>
  <div id="app">
    <div id="loading-bg" role="status" aria-live="polite" aria-label="PoultryOS sedang memuat aplikasi">
      <div class="poultry-loader-ring">
        <img class="poultry-loader-icon" src="{{ asset('images/poultryos-icon.png') }}" alt="" width="66" height="66" onerror="this.style.display='none'" />
      </div>
      <div class="poultry-loader-brand">Poultry<span>OS</span></div>
      <p class="poultry-loader-caption">Preparing your smart farm<span class="poultry-loader-dots">...</span></p>
    </div>
  </div>
</body>

</html>
